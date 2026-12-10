<?php

declare(strict_types=1);

namespace Shopper\Core\Actions;

use Illuminate\Support\Facades\DB;
use Shopper\Core\Models\Contracts\Order;
use Shopper\Core\Models\Discount;
use Shopper\Core\Models\OrderPromotion;

final class SyncDiscountUsage
{
    public function execute(int $orderId): void
    {
        OrderPromotion::query()
            ->where('order_id', $orderId)
            ->whereNotNull('discount_id')
            ->orderBy('discount_id')
            ->pluck('discount_id', 'id')
            ->each(function (int $discountId, int $promotionId) use ($orderId): void {
                DB::transaction(function () use ($discountId, $promotionId, $orderId): void {
                    $released = resolve(Order::class)::query()->withTrashed()->lockForUpdate()->findOrFail($orderId)->releasesPromotions();
                    $promotion = OrderPromotion::query()->whereKey($promotionId);

                    $changed = $released
                        ? $promotion->whereNull('released_at')->update(['released_at' => now()])
                        : $promotion->whereNotNull('released_at')->update(['released_at' => null]);

                    if ($changed === 0) {
                        return;
                    }

                    $discount = Discount::query()->whereKey($discountId);

                    $released
                        ? $discount->where('total_use', '>', 0)->decrement('total_use')
                        : $discount->increment('total_use');
                });
            });
    }
}
