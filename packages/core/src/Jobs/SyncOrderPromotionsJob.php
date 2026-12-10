<?php

declare(strict_types=1);

namespace Shopper\Core\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Shopper\Core\Actions\ReleaseCampaignBudget;
use Shopper\Core\Actions\SyncDiscountUsage;

final class SyncOrderPromotionsJob implements ShouldQueueAfterCommit
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public function __construct(
        public int $orderId,
    ) {}

    public function handle(SyncDiscountUsage $discountUsage, ReleaseCampaignBudget $campaignBudget): void
    {
        $discountUsage->execute($this->orderId);
        $campaignBudget->syncOrder($this->orderId);
    }
}
