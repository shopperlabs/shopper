<?php

declare(strict_types=1);

namespace Shopper\Payment;

use Shopper\Core\Contracts\PaymentSessionGateway;
use Shopper\Core\Enum\PaymentStatus;
use Shopper\Core\Exceptions\PaymentProviderUnavailableException;
use Shopper\Core\Models\Contracts\Order;
use Shopper\Payment\Contracts\PaymentDriver;
use Shopper\Payment\DataTransferObjects\PaymentResult;
use Shopper\Payment\Enum\TransactionType;
use Shopper\Payment\Models\PaymentTransaction;
use Throwable;

final readonly class ProviderPaymentSessionGateway implements PaymentSessionGateway
{
    public function __construct(
        private PaymentManager $paymentManager,
    ) {}

    public function collected(array $session): ?bool
    {
        if ($this->unmanaged($session)) {
            return false;
        }

        $driver = $this->driver($session);

        if (! $driver->supportsRetrieval()) {
            return null;
        }

        return $this->retrieve($driver, $session['reference'])->isCollected();
    }

    public function release(array $session): bool
    {
        if ($this->unmanaged($session)) {
            return true;
        }

        $driver = $this->driver($session);

        return $driver->supportsRetrieval()
            && $this->cancelUncollected($driver, $session['reference'], voidAuthorization: false);
    }

    public function refund(array $session): bool
    {
        if ($this->unmanaged($session)) {
            return true;
        }

        $driver = $this->driver($session);

        if (! $driver->supportsRetrieval()) {
            return false;
        }

        try {
            $payment = $driver->retrievePayment($session['reference']);

            $result = match ($payment->status) {
                'captured' => $driver->refundPayment(
                    $session['reference'],
                    $payment->amount ?? (int) $session['amount'],
                    context: ['idempotency_key' => 'refund-'.$session['reference']],
                ),
                'authorized' => $driver->cancelPayment($session['reference']),
                default => null,
            };
        } catch (Throwable $exception) {
            throw new PaymentProviderUnavailableException($exception);
        }

        if ($result instanceof PaymentResult) {
            return $result->success && $result->status !== 'requires_action';
        }

        return in_array($payment->status, ['pending', 'requires_action', 'canceled', 'failed', 'refunded'], true);
    }

    public function releaseOrder(Order $order): bool
    {
        $transaction = PaymentTransaction::query()
            ->where('order_id', $order->getKey())
            ->where('type', TransactionType::Initiate)
            ->latest('id')
            ->first();

        if ($transaction?->reference === null) {
            return true;
        }

        $session = ['driver' => $transaction->driver, 'reference' => $transaction->reference];

        if ($this->unmanaged($session)) {
            return true;
        }

        $driver = $this->driver($session);

        if ($driver->supportsRetrieval()) {
            return $this->cancelUncollected(
                $driver,
                $transaction->reference,
                voidAuthorization: $order->payment_status === PaymentStatus::Authorized,
            );
        }

        try {
            return $driver->cancelPayment($transaction->reference)->success;
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }

    /**
     * @param  array<string, mixed>  $session
     */
    private function unmanaged(array $session): bool
    {
        return ! isset($session['reference']) || ($session['driver'] ?? 'manual') === 'manual';
    }

    /**
     * @param  array<string, mixed>  $session
     */
    private function driver(array $session): PaymentDriver
    {
        try {
            return $this->paymentManager->driver($session['driver']);
        } catch (Throwable $exception) {
            throw new PaymentProviderUnavailableException($exception);
        }
    }

    private function cancelUncollected(PaymentDriver $driver, string $reference, bool $voidAuthorization): bool
    {
        $payment = $this->retrieve($driver, $reference);

        if ($payment->status === 'canceled') {
            return true;
        }

        if ($this->mustKeep($payment, $voidAuthorization)) {
            return false;
        }

        try {
            if ($driver->cancelPayment($reference)->success) {
                return true;
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        $payment = $this->retrieve($driver, $reference);

        return match (true) {
            $this->mustKeep($payment, $voidAuthorization) => false,
            in_array($payment->status, ['canceled', 'failed', 'refunded'], true) => true,
            default => throw new PaymentProviderUnavailableException,
        };
    }

    private function mustKeep(PaymentResult $payment, bool $voidAuthorization): bool
    {
        return $payment->isCollected() && ! ($voidAuthorization && $payment->status === 'authorized');
    }

    private function retrieve(PaymentDriver $driver, string $reference): PaymentResult
    {
        try {
            return $driver->retrievePayment($reference);
        } catch (Throwable $exception) {
            throw new PaymentProviderUnavailableException($exception);
        }
    }
}
