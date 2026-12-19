<?php

declare(strict_types=1);

namespace Shopper\Payment\Console;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Shopper\Core\Contracts\PaymentSessionGateway;
use Shopper\Core\Events\Payments\OrphanedPaymentRefunded;
use Shopper\Core\Events\Payments\PaymentOrphaned;
use Shopper\Core\Models\Contracts\Order as OrderContract;
use Shopper\Core\Models\Order;
use Shopper\Payment\Actions\SettlePayment;
use Shopper\Payment\Contracts\RetrievesRefunds;
use Shopper\Payment\DataTransferObjects\WebhookResult;
use Shopper\Payment\Enum\TransactionStatus;
use Shopper\Payment\Enum\TransactionType;
use Shopper\Payment\Enum\WebhookAction;
use Shopper\Payment\Exceptions\PaymentException;
use Shopper\Payment\Jobs\SyncPendingPaymentJob;
use Shopper\Payment\Models\PaymentTransaction;
use Shopper\Payment\Models\PaymentWebhookEvent;
use Shopper\Payment\PaymentManager;
use Shopper\Payment\Services\PaymentProcessingService;
use Symfony\Component\Console\Attribute\AsCommand;
use Throwable;

#[AsCommand(name: 'shopper:payments:reconcile')]
final class ReconcilePaymentsCommand extends Command
{
    protected $signature = 'shopper:payments:reconcile
                            {--pull : Check pending payments and pending refunds against the provider, for the drivers that support retrieval}
                            {--minutes=15 : Only pull payments and refunds that have been pending for at least this many minutes}';

    protected $description = 'Apply the provider events that arrived before their order existed, and optionally check pending payments and refunds against the provider';

    public function handle(PaymentProcessingService $payments, SettlePayment $settle, PaymentSessionGateway $gateway, PaymentManager $paymentManager): int
    {
        ['settled' => $settled, 'unmatched' => $unmatched] = $this->replayEarlyEvents($settle);

        $this->components->info("{$settled} ".Str::plural('payment', $settled).' settled from early provider events.');
        $this->components->info("{$unmatched} ".Str::plural('event', $unmatched).' still without an order.');

        $orphaned = $this->resolveOrphans($payments, $gateway, $paymentManager);

        $this->components->info("{$orphaned} orphaned ".Str::plural('payment', $orphaned).' reported.');

        if ($this->option('pull')) {
            $queued = $this->queuePendingPayments((int) $this->option('minutes'));

            $this->components->info("{$queued} pending ".Str::plural('payment', $queued).' queued for a provider check.');

            $refunds = $this->settlePendingRefunds($payments, $paymentManager, (int) $this->option('minutes'));

            $this->components->info("{$refunds} pending ".Str::plural('refund', $refunds).' settled from the provider.');
        }

        return self::SUCCESS;
    }

    /**
     * Events are settled per reference so the ordering rules of the
     * settlement apply to the whole history of a payment.
     *
     * @return array{settled: int, unmatched: int}
     */
    private function replayEarlyEvents(SettlePayment $settle): array
    {
        $pending = PaymentWebhookEvent::query()
            ->unprocessed()
            ->whereNotNull('reference');

        $references = $pending->clone()
            ->whereIn('reference', PaymentTransaction::query()->whereHas('order')->select('reference'))
            ->distinct()
            ->pluck('reference');

        $unmatched = $pending->distinct()->count('reference') - $references->count();

        foreach ($references as $reference) {
            $settle->execute($reference);
        }

        return ['settled' => $references->count(), 'unmatched' => $unmatched];
    }

    private function resolveOrphans(PaymentProcessingService $payments, PaymentSessionGateway $gateway, PaymentManager $paymentManager): int
    {
        $orphaned = 0;

        $candidates = PaymentWebhookEvent::query()
            ->unprocessed()
            ->whereNull('orphaned_at')
            ->whereNotNull('reference')
            ->whereIn('type', [WebhookAction::Authorized->value, WebhookAction::Captured->value])
            ->where('created_at', '<', now()->subMinutes((int) config('shopper.payment.reconciliation.orphan_after_minutes', 30)));

        $returns = PaymentWebhookEvent::query()
            ->whereIn('type', [WebhookAction::Refunded->value, WebhookAction::RefundFailed->value, WebhookAction::Canceled->value])
            ->whereIn('reference', $candidates->clone()->select('reference'))
            ->get()
            ->groupBy('reference');

        $seen = [];

        foreach ($candidates->lazyByIdDesc() as $event) {
            /** @var string $reference */
            $reference = $event->reference;

            if (isset($seen[$reference])) {
                continue;
            }

            $seen[$reference] = true;
            $result = $event->toWebhookResult();
            $cartId = is_string($result->data['cart_id'] ?? null) ? $result->data['cart_id'] : null;
            $returned = $returns->get($reference);

            if ($returned !== null && PaymentWebhookEvent::returnsPayment($returned)) {
                if ($cartId !== null && $returned->doesntContain('type', WebhookAction::Canceled) && PaymentWebhookEvent::refundedAmount($returned) < (int) $result->amount) {
                    report(PaymentException::orphaned($event->driver, $reference));
                    $orphaned++;
                }

                PaymentWebhookEvent::query()->forReference($reference)->update(['orphaned_at' => now()]);

                continue;
            }

            $orphan = new PaymentOrphaned($event->driver, $reference, $result->amount, $cartId);

            try {
                event($orphan);

                if ($orphan->deferred || $payments->findOrderByReference($reference) !== null) {
                    continue;
                }

                if ($orphan->recognized && ! $orphan->resolved) {
                    report(PaymentException::orphaned($event->driver, $reference));

                    if (config('shopper.payment.reconciliation.orphans') === 'refund') {
                        $refunded = $gateway->refund(['driver' => $event->driver, 'reference' => $reference, 'amount' => $result->amount]);

                        if (! $refunded && $paymentManager->driver($event->driver)->supportsRetrieval()) {
                            continue;
                        }

                        if ($refunded) {
                            event(new OrphanedPaymentRefunded($event->driver, $reference));
                        }
                    }

                    $orphaned++;
                }
            } catch (Throwable $exception) {
                report($exception);

                continue;
            }

            PaymentWebhookEvent::query()->forReference($reference)->update(['orphaned_at' => now()]);
        }

        return $orphaned;
    }

    private function settlePendingRefunds(PaymentProcessingService $payments, PaymentManager $paymentManager, int $minutes): int
    {
        $settled = 0;

        $pending = PaymentTransaction::query()
            ->with('order')
            ->where('type', TransactionType::Refund)
            ->where('status', TransactionStatus::Pending)
            ->whereNotNull('reference')
            ->where('created_at', '<', now()->subMinutes($minutes));

        foreach ($pending->lazyById(100) as $refund) {
            try {
                $driver = $paymentManager->driver($refund->driver);

                if (! $driver instanceof RetrievesRefunds || $refund->order === null || $refund->reference === null) {
                    continue;
                }

                $state = $driver->retrieveRefund($refund->reference);

                if ($state->isPending()) {
                    continue;
                }

                $payments->apply($refund->order, $refund->driver, new WebhookResult(
                    action: $state->success ? WebhookAction::Refunded : WebhookAction::RefundFailed,
                    amount: $refund->amount,
                    data: ['refund_id' => $refund->reference, 'failure_message' => $state->message],
                ));

                $settled++;
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $settled;
    }

    private function queuePendingPayments(int $minutes): int
    {
        $queued = 0;
        $queue = config('shopper.payment.reconciliation.queue');

        resolve(OrderContract::class)::query()
            ->where($this->awaitingPaymentOrCapture(...))
            ->where('created_at', '<', now()->subMinutes($minutes))
            ->whereHas('paymentMethod', function (Builder $query): void {
                $query->whereNotNull('driver')->where('driver', '<>', 'manual');
            })
            ->chunkById(100, function (Collection $orders) use (&$queued, $queue): void {
                /** @var Order $order */
                foreach ($orders as $order) {
                    $references = PaymentTransaction::query()
                        ->where('order_id', $order->getKey())
                        ->whereIn('type', [TransactionType::Initiate, TransactionType::Authorize, TransactionType::Capture])
                        ->whereIn('status', [TransactionStatus::Pending, TransactionStatus::Success])
                        ->whereNotNull('reference')
                        ->distinct()
                        ->pluck('reference');

                    foreach ($references as $reference) {
                        SyncPendingPaymentJob::dispatch($order->getKey(), $reference)->onQueue($queue);
                        $queued++;
                    }
                }
            });

        return $queued;
    }

    /**
     * @param  Builder<Order>  $query
     */
    private function awaitingPaymentOrCapture(Builder $query): void
    {
        $query->awaitingPayment()
            ->orWhereIn(shopper_table('orders').'.id', PaymentTransaction::query()
                ->select('order_id')
                ->where('type', TransactionType::Capture)
                ->where('status', TransactionStatus::Pending));
    }
}
