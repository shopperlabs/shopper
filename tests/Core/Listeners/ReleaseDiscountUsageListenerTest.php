<?php

declare(strict_types=1);

use Shopper\Core\Enum\OrderStatus;
use Shopper\Core\Events\Orders\OrderArchived;
use Shopper\Core\Events\Orders\OrderCancelled;
use Shopper\Core\Listeners\Orders\ReleaseDiscountUsageListener;
use Shopper\Core\Models\Discount;
use Shopper\Core\Models\Order;

pest()->extend(Tests\Core\TestCase::class);

describe(ReleaseDiscountUsageListener::class, function (): void {
    it('gives each discount use back when its order is cancelled or archived', function (string $event, OrderStatus $status): void {
        $first = Discount::factory()->create(['total_use' => 3]);
        $second = Discount::factory()->create(['total_use' => 1]);
        $order = Order::factory()->create(['discount_id' => $first->id, 'status' => $status]);

        redeemDiscountOn($order, $first);
        redeemDiscountOn($order, $second);
        redeemDiscountOn($order, null);

        event(new $event($order));

        expect($first->fresh()->total_use)->toBe(2)
            ->and($second->fresh()->total_use)->toBe(0)
            ->and($order->promotions()->whereNotNull('discount_id')->whereNull('released_at')->exists())->toBeFalse();
    })->with([
        'cancelled' => [OrderCancelled::class, OrderStatus::Cancelled],
        'archived' => [OrderArchived::class, OrderStatus::Archived],
    ]);

    it('gives the use back when the cancelled order was deleted before the listener ran', function (): void {
        $discount = Discount::factory()->create(['total_use' => 1]);
        $order = Order::factory()->create(['discount_id' => $discount->id, 'status' => OrderStatus::Cancelled]);

        redeemDiscountOn($order, $discount);

        $order->delete();

        event(new OrderCancelled($order));

        expect($discount->fresh()->total_use)->toBe(0);
    });

    it('gives a use back only once when the order is cancelled then archived', function (): void {
        $discount = Discount::factory()->create(['total_use' => 3]);
        $order = Order::factory()->create(['discount_id' => $discount->id, 'status' => OrderStatus::Cancelled]);

        redeemDiscountOn($order, $discount);

        event(new OrderCancelled($order));

        $order->update(['status' => OrderStatus::Archived]);

        event(new OrderArchived($order));

        expect($discount->fresh()->total_use)->toBe(2);
    });
})->group('listeners', 'discounts');
