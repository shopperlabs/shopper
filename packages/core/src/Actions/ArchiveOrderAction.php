<?php

declare(strict_types=1);

namespace Shopper\Core\Actions;

use Illuminate\Support\Facades\DB;
use Shopper\Core\Contracts\PaymentSessionGateway;
use Shopper\Core\Enum\OrderStatus;
use Shopper\Core\Enum\PaymentStatus;
use Shopper\Core\Events\Orders\OrderArchived;
use Shopper\Core\Exceptions\PaymentProviderUnavailableException;
use Shopper\Core\Models\Contracts\Order;

final readonly class ArchiveOrderAction
{
    public function __construct(
        private CancelOrderAction $cancelOrder,
        private PaymentSessionGateway $payments,
    ) {}

    /**
     * @throws PaymentProviderUnavailableException
     */
    public function execute(Order $order): bool
    {
        if (! $this->canArchive($order)) {
            return false;
        }

        if ($order->canBeCancelled()) {
            if (! $this->cancelOrder->execute($order) && $order->refresh()->status !== OrderStatus::Cancelled) {
                return false;
            }
        } elseif (
            $order->isNotCancelled()
            && in_array($order->payment_status, PaymentStatus::uncollected(), true)
            && ! $this->payments->releaseOrder($order)
        ) {
            return false;
        }

        $archived = DB::transaction(function () use ($order): bool {
            /** @var Order|null $locked */
            $locked = resolve(Order::class)::query()->lockForUpdate()->find($order->getKey());

            if ($locked === null || ! $this->canArchive($locked)) {
                return false;
            }

            $locked->transitionTo(OrderStatus::Archived);

            return true;
        });

        if (! $archived) {
            return false;
        }

        $order->refresh();

        event(new OrderArchived($order));

        return true;
    }

    public function canArchive(Order $order): bool
    {
        return ! $order->isArchived() && ! $order->isCompleted() && ! $order->isPaid();
    }
}
