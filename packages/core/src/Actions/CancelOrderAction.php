<?php

declare(strict_types=1);

namespace Shopper\Core\Actions;

use Illuminate\Support\Facades\DB;
use Shopper\Core\Contracts\PaymentSessionGateway;
use Shopper\Core\Enum\OrderStatus;
use Shopper\Core\Enum\PaymentStatus;
use Shopper\Core\Exceptions\PaymentProviderUnavailableException;
use Shopper\Core\Models\Contracts\Order;

final readonly class CancelOrderAction
{
    public function __construct(private PaymentSessionGateway $payments) {}

    /**
     * The author is the signed-in user, or nobody when the order is cancelled by a scheduled command.
     *
     * @throws PaymentProviderUnavailableException
     */
    public function execute(Order $order, ?string $note = null): bool
    {
        if (! $order->canBeCancelled()) {
            return false;
        }

        if (
            in_array($order->payment_status, PaymentStatus::uncollected(), true)
            && ! $this->payments->releaseOrder($order)
        ) {
            return false;
        }

        $cancelled = DB::transaction(function () use ($order, $note): bool {
            /** @var Order|null $locked */
            $locked = resolve(Order::class)::query()->lockForUpdate()->find($order->getKey());

            if (! $locked?->canBeCancelled()
                || ($locked->isPaid() && ! $order->isPaid())
                || ($locked->payment_status === PaymentStatus::PartiallyPaid && $order->payment_status !== PaymentStatus::PartiallyPaid)
            ) {
                return false;
            }

            $locked->fill([
                'cancelled_by' => auth()->id(),
                'cancellation_note' => $note,
            ]);

            $locked->transitionTo(OrderStatus::Cancelled);

            return true;
        });

        if (! $cancelled) {
            return false;
        }

        $order->refresh();

        return true;
    }
}
