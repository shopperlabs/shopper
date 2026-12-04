<?php

declare(strict_types=1);

namespace Shopper\Core\Listeners\Orders;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Shopper\Core\Enum\FulfillmentStatus;
use Shopper\Core\Events\Orders\OrderArchived;
use Shopper\Core\Events\Orders\OrderCancelled;
use Shopper\Core\Events\Orders\OrderShipmentEventRecorded;
use Shopper\Core\Models\Contracts\Stockable;
use Shopper\Core\Models\InventoryHistory;

final class RestoreOrderStockListener implements ShouldQueue
{
    public function handle(OrderArchived|OrderCancelled|OrderShipmentEventRecorded $event): void
    {
        DB::transaction(function () use ($event): void {
            $order = $event->order->newQueryWithoutScopes()->lockForUpdate()->findOrFail($event->order->getKey());

            foreach ($order->items()->with('product')->orderBy('product_type')->orderBy('product_id')->get() as $item) {
                if (! $item->product instanceof Stockable) {
                    continue;
                }

                [$released, $held] = $item->product->inventoryHistories()
                    ->where('reference_type', $order->getMorphClass())
                    ->where('reference_id', $order->getKey())
                    ->where('quantity', '<', 0)
                    ->get()
                    ->partition(fn (InventoryHistory $reservation): bool => $reservation->released_at !== null);

                if (! in_array($item->fulfillment_status, [FulfillmentStatus::Shipped, FulfillmentStatus::Delivered], true)) {
                    foreach ($held as $reservation) {
                        $item->product->mutateStock(
                            inventoryId: $reservation->inventory_id,
                            quantity: abs($reservation->quantity),
                            event: __('shopper-core::status.stock.cancelled'),
                            reference: $order,
                        );

                        $reservation->updateQuietly(['released_at' => now()]);
                    }

                    continue;
                }

                if ($held->isNotEmpty()) {
                    continue;
                }

                foreach ($released as $reservation) {
                    $item->product->decreaseStock(
                        inventoryId: $reservation->inventory_id,
                        quantity: abs($reservation->quantity),
                        event: __('shopper-core::status.stock.reserved'),
                        reference: $order,
                    );
                }
            }
        });
    }

    public function shouldQueue(OrderArchived|OrderCancelled|OrderShipmentEventRecorded $event): bool
    {
        return ! $event instanceof OrderShipmentEventRecorded
            || ($event->statusChanged && ($event->order->cancelled_at !== null || $event->order->isArchived()));
    }
}
