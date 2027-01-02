<?php

declare(strict_types=1);

namespace Shopper\Core\Listeners\Orders;

use Illuminate\Contracts\Queue\ShouldQueue;
use Shopper\Core\Actions\ReleaseCampaignBudget;
use Shopper\Core\Events\Orders\OrderArchived;
use Shopper\Core\Events\Orders\OrderCancelled;

final readonly class ReleaseCampaignBudgetListener implements ShouldQueue
{
    public function __construct(
        private ReleaseCampaignBudget $releaseCampaignBudget,
    ) {}

    public function handle(OrderArchived|OrderCancelled $event): void
    {
        $this->releaseCampaignBudget->releaseOrder(
            $event->order->getKey(),
            actor: $event instanceof OrderArchived ? 'order-archived' : 'order-cancelled',
        );
    }
}
