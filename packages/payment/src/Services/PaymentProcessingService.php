<?php

declare(strict_types=1);

namespace Shopper\Payment\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Shopper\Core\Actions\CompleteOrderIfFulfilledAction;
use Shopper\Core\Enum\OrderRefundStatus;
use Shopper\Core\Enum\OrderStatus;
use Shopper\Core\Enum\PaymentStatus;
use Shopper\Core\Enum\ShippingStatus;
use Shopper\Core\Events\Orders\OrderRefunded;
use Shopper\Core\Events\Orders\OrderRefundFailed;
use Shopper\Core\Jobs\SyncOrderPromotionsJob;
use Shopper\Core\Models\Contracts\Order;
use Shopper\Core\Models\PaymentMethod;
use Shopper\Core\Models\Zone;
use Shopper\Payment\Contracts\PaymentDriver;
use Shopper\Payment\DataTransferObjects\PaymentResult;
use Shopper\Payment\DataTransferObjects\WebhookResult;
use Shopper\Payment\Enum\RefundReason;
use Shopper\Payment\Enum\TransactionStatus;
use Shopper\Payment\Enum\TransactionType;
use Shopper\Payment\Enum\WebhookAction;
use Shopper\Payment\Events\PaymentFailed;
use Shopper\Payment\Exceptions\PaymentException;
use Shopper\Payment\Facades\Payment;
use Shopper\Payment\Models\PaymentTransaction;

final class PaymentProcessingService
{
    /**
     * Get the logo URL for a payment method from its driver.
     */
    public function getLogoUrl(PaymentMethod $method): ?string
    {
        return $method->logo();
    }

    /**
     * Get available payment methods for a zone.
     *
     * @return Collection<int, PaymentMethod>
     */
    public function getMethodsForZone(Zone $zone): Collection
    {
        return $zone->paymentMethods()
            ->where('is_enabled', true)
            ->get()
            ->filter(fn (PaymentMethod $method): bool => Payment::isConfigured($method->driver ?? 'manual'))
            ->values();
    }

    /**
     * Initiate a payment for an order using its payment method.
     *
     * @param  array<string, mixed>  $context
     */
    public function initiate(Order $order, array $context = []): PaymentResult
    {
        $order->refresh();
        $amount = $this->amountDue($order);

        if ($amount <= 0 || ! $order->isAwaitingPayment()) {
            throw PaymentException::initiationNotAllowed($order->payment_status->value);
        }

        $paymentMethod = $order->paymentMethod;
        $driver = $this->resolveDriver($paymentMethod);

        $result = $driver->initiatePayment(
            amount: $amount,
            currency: $order->currency_code,
            context: [
                'order_number' => $order->number,
                'order_id' => $order->id,
                ...$context,
            ],
        );

        $this->recordTransaction(
            order: $order,
            paymentMethod: $paymentMethod,
            driverCode: $driver->code(),
            type: TransactionType::Initiate,
            result: $result,
            amount: $amount,
            actorId: auth()->id(),
        );

        return $result;
    }

    /**
     * Authorize a previously initiated payment.
     *
     * @param  array<string, mixed>  $data
     */
    public function authorize(Order $order, string $reference, array $data = []): PaymentResult
    {
        $paymentMethod = $order->paymentMethod;
        $driver = $this->resolveDriver($paymentMethod);

        $result = $driver->authorizePayment($reference, $data);

        DB::transaction(function () use ($order, $paymentMethod, $driver, $result, $reference): void {
            resolve(Order::class)::query()->lockForUpdate()->findOrFail($order->getKey());
            $order->refresh();

            if ($result->success && $result->status === 'captured') {
                if ($result->amount === null) {
                    throw PaymentException::invalidResponse($driver->code());
                }

                $this->recordCaptureOutcome($order, $driver->code(), $result->reference ?? $reference, $result, $result->amount, auth()->id());

                return;
            }

            $this->recordTransaction(
                order: $order,
                paymentMethod: $paymentMethod,
                driverCode: $driver->code(),
                type: TransactionType::Authorize,
                result: $result,
                amount: $result->amount ?? $order->price_amount,
                actorId: auth()->id(),
            );

            $this->syncPaymentStatus($order, TransactionType::Authorize, $result);
        });

        return $result;
    }

    /**
     * Capture an authorized payment.
     */
    public function capture(Order $order, string $reference, ?int $amount = null): PaymentResult
    {
        if ($amount !== null && $amount <= 0) {
            throw PaymentException::invalidCaptureAmount($amount);
        }

        $reservation = DB::transaction(function () use ($order, $reference, $amount): PaymentTransaction|PaymentResult {
            resolve(Order::class)::query()->lockForUpdate()->findOrFail($order->getKey());
            $order->refresh();

            $paymentMethod = $order->paymentMethod;
            $driver = $this->resolveDriver($paymentMethod);
            $capture = $this->findCapture($order, $driver->code(), $reference);

            if ($capture !== null) {
                return $this->captureResult($capture);
            }

            if ($order->payment_status === PaymentStatus::Paid) {
                return new PaymentResult(success: true, status: 'captured', reference: $reference, amount: $this->capturedTotal($order));
            }

            if (! $order->isAwaitingPayment()) {
                throw PaymentException::captureNotAllowed($order->status->value);
            }

            $due = $this->amountDue($order);
            $requested = $amount ?? $due;

            if ($requested <= 0) {
                throw PaymentException::invalidCaptureAmount($requested);
            }

            $pending = $this->pendingCaptureTotal($order);

            if ($requested > $due - $pending) {
                throw PaymentException::captureExceedsDue($requested, $due - $pending);
            }

            return $this->recordTransaction(
                order: $order,
                paymentMethod: $paymentMethod,
                driverCode: $driver->code(),
                type: TransactionType::Capture,
                result: new PaymentResult(success: true, status: 'processing', reference: $reference),
                amount: $requested,
                actorId: auth()->id(),
                status: TransactionStatus::Pending,
            );
        });

        if ($reservation instanceof PaymentResult) {
            return $reservation;
        }

        $result = Payment::driver($reservation->driver)->capturePayment($reference, $reservation->amount);

        return DB::transaction(function () use ($order, $reservation, $result): PaymentResult {
            resolve(Order::class)::query()->lockForUpdate()->findOrFail($order->getKey());
            $order->refresh();
            $capture = $this->recordCaptureOutcome(
                $order,
                $reservation->driver,
                (string) $reservation->reference,
                $result,
                $result->amount ?? $reservation->amount,
                $reservation->user_id,
            );

            return $capture->isSuccessful()
                ? $this->captureResult($capture)
                : $result;
        });
    }

    /**
     * Refund a captured payment.
     */
    public function refund(Order $order, string $reference, int $amount, ?RefundReason $reason = null, ?string $idempotencyKey = null): PaymentResult
    {
        if ($amount <= 0) {
            throw PaymentException::invalidRefundAmount($amount);
        }

        $idempotencyKey ??= Str::uuid()->toString();

        return DB::transaction(function () use ($order, $reference, $amount, $reason, $idempotencyKey): PaymentResult {
            resolve(Order::class)::query()->lockForUpdate()->findOrFail($order->getKey());
            $order->refresh();

            SyncOrderPromotionsJob::dispatch($order->getKey());

            $retried = $this->findRefundByKey($order, $idempotencyKey);

            if ($retried instanceof PaymentTransaction) {
                $paymentReference = $retried->data['payment_reference'] ?? $retried->data['payment_intent'] ?? null;

                if ($retried->amount !== $amount || ($paymentReference !== null && $paymentReference !== $reference)) {
                    throw PaymentException::idempotencyKeyReused($idempotencyKey);
                }

                return $this->refundResult($retried);
            }

            $this->assertRefundable($order, $reference, $amount);

            $paymentMethod = $order->paymentMethod;
            $driver = $this->resolveDriver($paymentMethod);

            $result = $driver->refundPayment($reference, $amount, $reason?->value, [
                'idempotency_key' => $idempotencyKey,
            ]);

            $refundId = $result->reference === $reference ? null : $result->reference;
            $refund = $refundId === null ? null : $this->findRefund($order, $refundId);

            if ($refund instanceof PaymentTransaction) {
                $refund->update([
                    'user_id' => $refund->user_id ?? auth()->id(),
                    'idempotency_key' => $refund->idempotency_key ?? $idempotencyKey,
                    'metadata' => $refund->metadata ?? $this->refundMetadata($reason),
                ]);

                $this->syncOrderRefund($order, $refund);

                return $this->refundResult($refund);
            }

            $pending = $result->isPending() && $refundId !== null;

            $this->recordTransaction(
                order: $order,
                paymentMethod: $paymentMethod,
                driverCode: $driver->code(),
                type: TransactionType::Refund,
                result: $result,
                amount: $amount,
                actorId: auth()->id(),
                status: $pending ? TransactionStatus::Pending : null,
                idempotencyKey: $idempotencyKey,
                metadata: $this->refundMetadata($reason),
                paymentReference: $reference,
            );

            if ($pending) {
                return $result;
            }

            $this->syncPaymentStatus($order, TransactionType::Refund, $result);

            return $result;
        });
    }

    /**
     * Cancel a non-captured payment.
     */
    public function cancel(Order $order, string $reference): PaymentResult
    {
        $paymentMethod = $order->paymentMethod;
        $driver = $this->resolveDriver($paymentMethod);

        $result = $driver->cancelPayment($reference);

        $this->recordTransaction(
            order: $order,
            paymentMethod: $paymentMethod,
            driverCode: $driver->code(),
            type: TransactionType::Cancel,
            result: $result,
            amount: $order->price_amount,
            actorId: auth()->id(),
        );

        $this->syncPaymentStatus($order, TransactionType::Cancel, $result);

        return $result;
    }

    /**
     * Apply what the provider said about a payment to the order it settles.
     * Runs under the order row lock so the outcome row, the status transition
     * and the redelivery guard commit together: a duplicate can never slip
     * between the guard and the insert, and a failure never leaves a capture
     * journalized on an order that is still unpaid.
     */
    public function apply(Order $order, string $driver, WebhookResult $result): void
    {
        DB::transaction(function () use ($order, $driver, $result): void {
            /** @var Order $order */
            $order = resolve(Order::class)::query()->lockForUpdate()->findOrFail($order->getKey());

            match ($result->action) {
                WebhookAction::Authorized => $this->recordWebhookOutcome($order, $driver, TransactionType::Authorize, $result),
                WebhookAction::Captured => $this->recordWebhookOutcome($order, $driver, TransactionType::Capture, $result),
                WebhookAction::Refunded => $this->processWebhookRefund($order, $driver, $result),
                WebhookAction::Canceled => $this->processWebhookCancellation($order, $driver, $result),
                WebhookAction::Failed => $this->processWebhookFailure($order, $driver, $result),
                WebhookAction::RefundFailed => $this->processWebhookRefundFailure($order, $driver, $result),
                WebhookAction::Ignored => null,
            };
        });
    }

    public function findOrderByReference(string $reference): ?Order
    {
        return PaymentTransaction::query()
            ->where('reference', $reference)
            ->latest()
            ->first()?->order;
    }

    /**
     * Get all transactions for an order.
     *
     * @return Collection<int, PaymentTransaction>
     */
    public function getTransactions(Order $order): Collection
    {
        return PaymentTransaction::query()
            ->where('order_id', $order->id)
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Get the reference of the latest successful payment operation on an order.
     * Refunds carry the provider's refund id, never the payment's.
     */
    public function getLatestReference(Order $order): ?string
    {
        return PaymentTransaction::query()
            ->where('order_id', $order->id)
            ->whereNot('type', TransactionType::Refund)
            ->successful()
            ->latest()
            ->latest('id')
            ->value('reference');
    }

    public function refundableAmount(Order $order, ?string $reference = null): int
    {
        if ($reference !== null) {
            $captures = PaymentTransaction::query()
                ->where('order_id', $order->getKey())
                ->where('type', TransactionType::Capture)
                ->where('status', TransactionStatus::Success);

            if ($captures->clone()->exists()) {
                $captured = (int) $captures->where('reference', $reference)->sum('amount');
                $refunds = PaymentTransaction::query()
                    ->where('order_id', $order->getKey())
                    ->where('type', TransactionType::Refund)
                    ->whereIn('status', [TransactionStatus::Success, TransactionStatus::Pending])
                    ->get()
                    ->filter(fn (PaymentTransaction $refund): bool => in_array($refund->data['payment_reference'] ?? $refund->data['payment_intent'] ?? null, [null, $reference], true));

                return $captured - (int) $refunds->sum('amount');
            }
        }

        return $this->capturedTotal($order) - $this->refundedTotal($order) - $this->pendingRefundTotal($order);
    }

    public function getRefundableReference(Order $order): ?string
    {
        $captures = PaymentTransaction::query()
            ->where('order_id', $order->getKey())
            ->where('type', TransactionType::Capture)
            ->where('status', TransactionStatus::Success)
            ->whereNotNull('reference')
            ->latest('id')
            ->get();

        foreach ($captures as $capture) {
            if ($this->refundableAmount($order, $capture->reference) > 0) {
                return $capture->reference;
            }
        }

        return $captures->isEmpty() ? $this->getLatestReference($order) : null;
    }

    public function capturedTotal(Order $order): int
    {
        $captured = array_key_exists('payment_captured_amount', $order->getAttributes())
            ? $order->getAttribute('payment_captured_amount')
            : PaymentTransaction::query()
                ->where('order_id', $order->getKey())
                ->where('type', TransactionType::Capture)
                ->where('status', TransactionStatus::Success)
                ->selectRaw('SUM(amount) as captured_amount')
                ->value('captured_amount');

        if ($captured !== null) {
            return (int) $captured;
        }

        return in_array($order->payment_status, PaymentStatus::revenueBearing(), true) ? $order->price_amount : 0;
    }

    public function amountDue(Order $order): int
    {
        if (in_array($order->payment_status, PaymentStatus::revenueBearing(), true)) {
            return 0;
        }

        return max(0, $order->price_amount - $this->capturedTotal($order) + $this->refundedTotal($order));
    }

    private function resolveDriver(PaymentMethod $method): PaymentDriver
    {
        return Payment::driver($method->driver ?? 'manual');
    }

    private function findCapture(Order $order, string $driver, string $reference): ?PaymentTransaction
    {
        return PaymentTransaction::query()
            ->where('order_id', $order->getKey())
            ->where('driver', $driver)
            ->where('type', TransactionType::Capture)
            ->whereIn('status', [TransactionStatus::Success, TransactionStatus::Pending])
            ->where('reference', $reference)
            ->latest('id')
            ->first();
    }

    private function captureResult(PaymentTransaction $capture): PaymentResult
    {
        return new PaymentResult(
            success: true,
            status: $capture->isSuccessful() ? 'captured' : 'processing',
            reference: $capture->reference,
            amount: $capture->amount,
            data: $capture->data ?? [],
        );
    }

    private function recordCaptureOutcome(Order $order, string $driver, string $reference, PaymentResult $result, int $amount, ?int $actorId = null): PaymentTransaction
    {
        if ($amount < 0 || ($result->success && ! $result->isPending() && $result->status !== 'captured')) {
            throw PaymentException::invalidResponse($driver);
        }

        $capture = $this->findCapture($order, $driver, $reference);

        if ($capture?->isSuccessful()) {
            if ($result->success && $result->status === 'captured' && $amount > $capture->amount) {
                $capture->update(['amount' => $amount, 'data' => $result->data ?: $capture->data]);
            }

            if ($actorId !== null && $capture->user_id === null) {
                $capture->update(['user_id' => $actorId]);
            }

            $this->syncPaymentStatus($order, TransactionType::Capture, $this->captureResult($capture));

            return $capture;
        }

        $status = match (true) {
            ! $result->success => TransactionStatus::Failed,
            $result->isPending() => TransactionStatus::Pending,
            default => TransactionStatus::Success,
        };

        if ($capture !== null) {
            $capture->update([
                'status' => $status,
                'amount' => $status === TransactionStatus::Pending ? $capture->amount : $amount,
                'data' => $result->data ?: null,
                'notes' => $result->message,
                'user_id' => $capture->user_id ?? $actorId,
            ]);
        } else {
            $capture = $this->recordTransaction(
                order: $order,
                paymentMethod: $order->paymentMethod,
                driverCode: $driver,
                type: TransactionType::Capture,
                result: new PaymentResult(success: $result->success, status: $result->status, reference: $reference, data: $result->data, message: $result->message),
                amount: $amount,
                actorId: $actorId,
                status: $status,
            );
        }

        $this->syncPaymentStatus($order, TransactionType::Capture, $result);

        return $capture;
    }

    private function syncPaymentStatus(Order $order, TransactionType $type, PaymentResult $result): void
    {
        $releasedPromotions = $order->releasesPromotions();

        if (! $result->success) {
            if ($type === TransactionType::Capture
                && $order->payment_status === PaymentStatus::PartiallyPaid
                && $this->determineCaptureStatus($order) === PaymentStatus::Refunded
            ) {
                $order->transitionPaymentTo(PaymentStatus::Refunded);
            }

            if ($releasedPromotions !== $order->releasesPromotions()) {
                SyncOrderPromotionsJob::dispatch($order->getKey());
            }

            if (in_array($type, [TransactionType::Authorize, TransactionType::Capture, TransactionType::Refund], strict: true)) {
                event(new PaymentFailed($order, $type, $result->message));
            }

            return;
        }

        if ($type !== TransactionType::Refund && $result->isPending()) {
            return;
        }

        $newPaymentStatus = match ($type) {
            TransactionType::Authorize => $result->status === 'authorized' ? PaymentStatus::Authorized : null,
            TransactionType::Capture => $result->status === 'captured' ? $this->determineCaptureStatus($order) : null,
            TransactionType::Refund => $this->determineRefundStatus($order),
            TransactionType::Cancel => PaymentStatus::Voided,
            default => null,
        };

        if ($type === TransactionType::Capture
            && $order->payment_status === PaymentStatus::Refunded
            && in_array($newPaymentStatus, [PaymentStatus::PartiallyPaid, PaymentStatus::Paid], true)
        ) {
            $order->update(['payment_status' => PaymentStatus::PartiallyPaid]);
        }

        if ($type === TransactionType::Capture
            && $newPaymentStatus === PaymentStatus::Refunded
            && $order->canTransitionPaymentTo(PaymentStatus::PartiallyPaid)
        ) {
            $order->transitionPaymentTo(PaymentStatus::PartiallyPaid);
        }

        // Provider events can arrive out of order. An older state does not
        // undo a confirmed collection or refund.
        if ($newPaymentStatus !== null && $order->canTransitionPaymentTo($newPaymentStatus)) {
            $order->transitionPaymentTo($newPaymentStatus);
        }

        if ($type === TransactionType::Refund && $newPaymentStatus === PaymentStatus::PartiallyPaid) {
            event(new OrderRefunded($order));
        }

        if ($type !== TransactionType::Refund && $releasedPromotions !== $order->releasesPromotions()) {
            SyncOrderPromotionsJob::dispatch($order->getKey());
        }
    }

    private function determineCaptureStatus(Order $order): ?PaymentStatus
    {
        $captured = $this->capturedTotal($order);

        if ($captured === 0) {
            return null;
        }

        $refunded = $this->refundedTotal($order);

        if ($refunded >= $captured) {
            return $this->pendingCaptureTotal($order) === 0 ? PaymentStatus::Refunded : PaymentStatus::PartiallyPaid;
        }

        return $captured - $refunded >= $order->price_amount ? PaymentStatus::Paid : PaymentStatus::PartiallyPaid;
    }

    private function determineRefundStatus(Order $order): PaymentStatus
    {
        return match (true) {
            $this->refundedTotal($order) >= $this->capturedTotal($order) && $this->pendingCaptureTotal($order) === 0 => PaymentStatus::Refunded,
            $order->payment_status === PaymentStatus::PartiallyPaid => PaymentStatus::PartiallyPaid,
            default => PaymentStatus::PartiallyRefunded,
        };
    }

    /**
     * The domain guard on outgoing refunds, independent of any gateway-side
     * backstop: the payment must be in a refundable state, and the cumulative
     * refunds can never exceed what was captured. Orders marked paid manually
     * carry no capture transaction, so the order total is the ceiling there.
     */
    private function assertRefundable(Order $order, string $reference, int $amount): void
    {
        if (! in_array($order->payment_status, [PaymentStatus::Paid, PaymentStatus::PartiallyPaid, PaymentStatus::PartiallyRefunded], strict: true)) {
            throw PaymentException::refundNotAllowed($order->payment_status->value);
        }

        $refundable = min($this->refundableAmount($order), $this->refundableAmount($order, $reference));

        if ($amount > $refundable) {
            throw PaymentException::refundExceedsRefundable($amount, $refundable);
        }
    }

    private function refundedTotal(Order $order): int
    {
        if (array_key_exists('payment_refunded_amount', $order->getAttributes())) {
            return (int) $order->getAttribute('payment_refunded_amount');
        }

        return (int) PaymentTransaction::query()
            ->where('order_id', $order->getKey())
            ->where('type', TransactionType::Refund)
            ->where('status', TransactionStatus::Success)
            ->sum('amount');
    }

    private function pendingRefundTotal(Order $order): int
    {
        return (int) PaymentTransaction::query()
            ->where('order_id', $order->getKey())
            ->where('type', TransactionType::Refund)
            ->where('status', TransactionStatus::Pending)
            ->sum('amount');
    }

    private function pendingCaptureTotal(Order $order): int
    {
        return (int) PaymentTransaction::query()
            ->where('order_id', $order->getKey())
            ->where('type', TransactionType::Capture)
            ->where('status', TransactionStatus::Pending)
            ->sum('amount');
    }

    /**
     * @return array{reason: string}|null
     */
    private function refundMetadata(?RefundReason $reason): ?array
    {
        return $reason instanceof RefundReason ? ['reason' => $reason->value] : null;
    }

    private function findRefund(Order $order, string $refundId): ?PaymentTransaction
    {
        return PaymentTransaction::query()
            ->where('order_id', $order->getKey())
            ->where('type', TransactionType::Refund)
            ->where('reference', $refundId)
            ->first();
    }

    private function findRefundByKey(Order $order, string $idempotencyKey): ?PaymentTransaction
    {
        return PaymentTransaction::query()
            ->where('order_id', $order->getKey())
            ->where('type', TransactionType::Refund)
            ->where('idempotency_key', $idempotencyKey)
            ->first();
    }

    private function findWebhookRefund(Order $order, WebhookResult $result): ?PaymentTransaction
    {
        $refundId = $result->refundId();
        $idempotencyKey = $result->idempotencyKey();

        $refund = $refundId === null ? null : $this->findRefund($order, $refundId);

        if ($refund instanceof PaymentTransaction || $idempotencyKey === null) {
            return $refund;
        }

        $keyed = $this->findRefundByKey($order, $idempotencyKey);

        return $refundId === null || in_array($keyed?->reference, [null, $result->reference], strict: true)
            ? $keyed
            : null;
    }

    private function webhookIdempotencyKey(Order $order, string $driver, WebhookResult $result): ?string
    {
        $idempotencyKey = $result->idempotencyKey();

        if ($idempotencyKey === null || ! $this->findRefundByKey($order, $idempotencyKey) instanceof PaymentTransaction) {
            return $idempotencyKey;
        }

        report(PaymentException::duplicateRefund($driver, $idempotencyKey));

        return null;
    }

    private function refundResult(PaymentTransaction $refund): PaymentResult
    {
        return match ($refund->status) {
            TransactionStatus::Failed => PaymentResult::failed($refund->notes ?? 'Refund failed.', $refund->reference),
            TransactionStatus::Pending, TransactionStatus::Success => new PaymentResult(
                success: true,
                status: $refund->status === TransactionStatus::Pending ? 'pending' : 'refunded',
                reference: $refund->reference,
                amount: $refund->amount,
                data: $refund->data ?? [],
            ),
        };
    }

    private function recordTransaction(
        Order $order,
        PaymentMethod $paymentMethod,
        string $driverCode,
        TransactionType $type,
        PaymentResult $result,
        int $amount,
        ?int $actorId = null,
        ?TransactionStatus $status = null,
        ?string $idempotencyKey = null,
        ?array $metadata = null,
        ?string $paymentReference = null,
    ): PaymentTransaction {
        $transactionData = $paymentReference === null ? $result->data : [...$result->data, 'payment_reference' => $paymentReference];

        if ($type === TransactionType::Refund) {
            $transactionData['payment_was_paid'] = $order->isPaid();
        }

        $transaction = PaymentTransaction::query()->create([
            'order_id' => $order->id,
            'payment_method_id' => $paymentMethod->id,
            'user_id' => $actorId,
            'driver' => $driverCode,
            'type' => $type,
            'status' => $status ?? match (true) {
                ! $result->success => TransactionStatus::Failed,
                in_array($type, [TransactionType::Authorize, TransactionType::Capture], true) && $result->isPending() => TransactionStatus::Pending,
                default => TransactionStatus::Success,
            },
            'amount' => $amount,
            'currency_code' => $order->currency_code,
            'reference' => $result->reference,
            'idempotency_key' => $idempotencyKey,
            'data' => $transactionData ?: null,
            'notes' => $result->message,
            'metadata' => $metadata,
        ]);

        if ($type === TransactionType::Refund) {
            $this->syncOrderRefund($order, $transaction);
        }

        return $transaction;
    }

    private function syncOrderRefund(Order $order, PaymentTransaction $refund): void
    {
        $attributes = [
            'status' => match ($refund->status) {
                TransactionStatus::Pending => OrderRefundStatus::Pending,
                TransactionStatus::Success => OrderRefundStatus::Refunded,
                TransactionStatus::Failed => OrderRefundStatus::Rejected,
            },
            'reason' => $refund->metadata['reason'] ?? null,
        ];

        if ($refund->orderRefund !== null) {
            $refund->orderRefund->update($attributes);

            return;
        }

        $orderRefund = $order->refunds()->create([
            ...$attributes,
            'amount' => $refund->amount,
            'currency' => $refund->currency_code,
        ]);

        $refund->update(['order_refund_id' => $orderRefund->getKey()]);
    }

    /**
     * A refund's identifier keeps its webhook confirmation from being counted
     * again after the refund was already issued through the service.
     */
    private function alreadyRecorded(Order $order, TransactionType $type, ?string $reference): bool
    {
        if ($reference === null) {
            return false;
        }

        return PaymentTransaction::query()
            ->where('order_id', $order->getKey())
            ->where('type', $type)
            ->where('status', TransactionStatus::Success)
            ->where('reference', $reference)
            ->exists();
    }

    private function recordWebhookOutcome(Order $order, string $driver, TransactionType $type, WebhookResult $result): void
    {
        if ($type === TransactionType::Capture) {
            if ($result->reference === null || $result->amount === null) {
                throw PaymentException::invalidResponse($driver);
            }

            $this->recordCaptureOutcome($order, $driver, $result->reference, $result->toPaymentResult(), $result->amount);

            return;
        }

        $reference = $type === TransactionType::Refund ? $result->refundId() : $result->reference;

        if ($this->alreadyRecorded($order, $type, $reference)) {
            return;
        }

        $paymentResult = $result->toPaymentResult();

        $this->recordTransaction(
            order: $order,
            paymentMethod: $order->paymentMethod,
            driverCode: $driver,
            type: $type,
            result: $paymentResult,
            amount: $result->amount ?? $order->price_amount,
            idempotencyKey: $type === TransactionType::Refund ? $this->webhookIdempotencyKey($order, $driver, $result) : null,
            paymentReference: $type === TransactionType::Refund ? $result->reference : null,
        );

        $this->syncPaymentStatus($order, $type, $paymentResult);
    }

    private function processWebhookRefund(Order $order, string $driver, WebhookResult $result): void
    {
        SyncOrderPromotionsJob::dispatch($order->getKey());

        $refund = $this->findWebhookRefund($order, $result);

        if (! $refund instanceof PaymentTransaction) {
            $this->recordWebhookOutcome($order, $driver, TransactionType::Refund, $result);
        } elseif ($refund->status === TransactionStatus::Pending) {
            $refund->update(['status' => TransactionStatus::Success]);

            $this->syncOrderRefund($order, $refund);

            $this->syncPaymentStatus($order, TransactionType::Refund, $result->toPaymentResult());
        }
    }

    private function processWebhookRefundFailure(Order $order, string $driver, WebhookResult $result): void
    {
        SyncOrderPromotionsJob::dispatch($order->getKey());

        $refund = $this->findWebhookRefund($order, $result);
        $refundId = $result->refundId() ?? $refund?->reference;

        if (! $refund instanceof PaymentTransaction && $refundId === null) {
            report(PaymentException::unidentifiedRefund($driver));

            return;
        }

        if ($refund?->status === TransactionStatus::Failed) {
            return;
        }

        $wasConfirmed = $refund?->status === TransactionStatus::Success;
        $message = $result->data['failure_message'] ?? null;
        $paymentResult = PaymentResult::failed(is_string($message) ? $message : 'Refund failed.', $refundId);

        if ($refund instanceof PaymentTransaction) {
            $refund->update(['status' => TransactionStatus::Failed, 'notes' => $paymentResult->message]);

            $this->syncOrderRefund($order, $refund);
        } else {
            $this->recordTransaction(
                order: $order,
                paymentMethod: $order->paymentMethod,
                driverCode: $driver,
                type: TransactionType::Refund,
                result: $paymentResult,
                amount: $result->amount ?? 0,
                idempotencyKey: $this->webhookIdempotencyKey($order, $driver, $result),
                paymentReference: $result->reference,
            );
        }

        $this->syncPaymentStatus($order, TransactionType::Refund, $paymentResult);

        $this->restorePaymentStatus($order);

        if ($wasConfirmed) {
            event(new OrderRefundFailed($order));
        }
    }

    private function restorePaymentStatus(Order $order): void
    {
        if (! in_array($order->payment_status, [PaymentStatus::PartiallyRefunded, PaymentStatus::Refunded], strict: true)) {
            return;
        }

        $captured = $this->capturedTotal($order);
        $refunds = PaymentTransaction::query()
            ->where('order_id', $order->getKey())
            ->where('type', TransactionType::Refund)
            ->get();
        $refunded = (int) $refunds->filter->isSuccessful()->sum('amount');
        $knownPaymentState = $refunds->contains(fn (PaymentTransaction $refund): bool => array_key_exists('payment_was_paid', $refund->data ?? []));
        $wasPaid = $order->isPaid()
            || $refunds->contains(fn (PaymentTransaction $refund): bool => ($refund->data['payment_was_paid'] ?? false) === true)
            || (! $knownPaymentState && $captured >= $order->price_amount);

        $status = match (true) {
            $refunded >= $captured => $this->pendingCaptureTotal($order) === 0 ? PaymentStatus::Refunded : PaymentStatus::PartiallyPaid,
            $captured - $refunded >= $order->price_amount => PaymentStatus::Paid,
            ! $wasPaid => PaymentStatus::PartiallyPaid,
            default => PaymentStatus::PartiallyRefunded,
        };

        if ($order->payment_status === $status) {
            return;
        }

        $order->update(['payment_status' => $status]);

        resolve(CompleteOrderIfFulfilledAction::class)->execute($order);
    }

    private function processWebhookCancellation(Order $order, string $driver, WebhookResult $result): void
    {
        $capture = $result->reference === null ? null : $this->findCapture($order, $driver, $result->reference);

        if ($capture?->status === TransactionStatus::Pending) {
            $this->recordCaptureOutcome(
                $order,
                $driver,
                (string) $capture->reference,
                PaymentResult::failed('Payment canceled.', $capture->reference),
                $capture->amount,
            );
        }

        $this->recordWebhookOutcome($order, $driver, TransactionType::Cancel, $result);

        if ($order->isShippingPending()) {
            $this->cancelOrder($order);

            return;
        }

        if ($order->wasChanged('payment_status')
            && $order->isNotCancelled()
            && ! $order->isArchived()
            && $order->shipping_status !== ShippingStatus::Returned
        ) {
            event(new PaymentFailed($order, TransactionType::Cancel));
        }
    }

    /**
     * A failed attempt is not the provider's last word: the intent stays
     * open for the customer to retry, so the order stays pending with its
     * stock reserved, and shopper:orders:reclaim cancels it if no payment
     * ever lands. A failure reported after the payment settled is noise.
     */
    private function processWebhookFailure(Order $order, string $driver, WebhookResult $result): void
    {
        if (! in_array($order->payment_status, [PaymentStatus::Pending, PaymentStatus::Authorized, PaymentStatus::PartiallyPaid], true)
            && ($result->reference === null || $this->findCapture($order, $driver, $result->reference)?->status !== TransactionStatus::Pending)
        ) {
            return;
        }

        $message = $result->data['failure_message'] ?? null;

        $paymentResult = PaymentResult::failed(
            is_string($message) ? $message : 'Payment failed.',
            $result->reference,
        );

        if ($result->reference !== null) {
            $this->recordCaptureOutcome($order, $driver, $result->reference, $paymentResult, $result->amount ?? $order->price_amount);

            return;
        }

        $this->recordTransaction(
            order: $order,
            paymentMethod: $order->paymentMethod,
            driverCode: $driver,
            type: TransactionType::Capture,
            result: $paymentResult,
            amount: $result->amount ?? $order->price_amount,
        );

        $this->syncPaymentStatus($order, TransactionType::Capture, $paymentResult);
    }

    private function cancelOrder(Order $order): void
    {
        if ($order->isPaid()
            || $order->payment_status === PaymentStatus::PartiallyPaid
            || ! $order->canBeCancelled()
            || ! $order->canTransitionTo(OrderStatus::Cancelled)
        ) {
            return;
        }

        $order->transitionTo(OrderStatus::Cancelled);
    }
}
