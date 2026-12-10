<?php

declare(strict_types=1);

namespace Shopper\Core\Listeners\Orders;

use Illuminate\Contracts\Queue\ShouldQueue;
use Shopper\Core\Actions\SyncDiscountUsage;
use Shopper\Core\Events\Orders\OrderArchived;
use Shopper\Core\Events\Orders\OrderCancelled;

final class ReleaseDiscountUsageListener implements ShouldQueue
{
    public function __construct(
        private readonly SyncDiscountUsage $syncDiscountUsage,
    ) {}

    public function handle(OrderArchived|OrderCancelled $event): void
    {
        $this->syncDiscountUsage->execute($event->order->getKey());
    }
}
