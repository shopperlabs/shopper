<?php

declare(strict_types=1);

use Shopper\Core\Actions\ReserveCampaignBudget;
use Shopper\Core\Enum\CampaignBudgetDirection;
use Shopper\Core\Events\Orders\OrderArchived;
use Shopper\Core\Events\Orders\OrderCancelled;
use Shopper\Core\Listeners\Orders\ReleaseCampaignBudgetListener;
use Shopper\Core\Models\Campaign;
use Shopper\Core\Models\CampaignBudgetMovement;
use Shopper\Core\Models\Discount;
use Shopper\Core\Models\Order;

pest()->extend(Tests\Core\TestCase::class);

describe(ReleaseCampaignBudgetListener::class, function (): void {
    it('releases the campaign budget when a campaign-backed order is cancelled', function (): void {
        $campaign = Campaign::factory()->withSpendBudget(amount: 100_000)->create();
        $discount = Discount::factory()->create(['campaign_id' => $campaign->id]);
        $order = Order::factory()->create(['discount_id' => $discount->id]);

        resolve(ReserveCampaignBudget::class)->execute($campaign, spend: 25_000, orderId: $order->id);

        resolve(ReleaseCampaignBudgetListener::class)->handle(new OrderCancelled($order));

        expect($campaign->fresh()->spent_amount)->toBe(0)
            ->and($campaign->fresh()->used_count)->toBe(0);
    });

    it('releases every campaign the order reserved, not only its primary discount campaign', function (): void {
        $first = Campaign::factory()->withSpendBudget(amount: 100_000)->create();
        $second = Campaign::factory()->withSpendBudget(amount: 100_000)->create();
        $order = Order::factory()->create(['discount_id' => null]);

        resolve(ReserveCampaignBudget::class)->execute($first, spend: 25_000, orderId: $order->id);
        resolve(ReserveCampaignBudget::class)->execute($second, spend: 10_000, orderId: $order->id);

        resolve(ReleaseCampaignBudgetListener::class)->handle(new OrderCancelled($order));

        expect($first->fresh()->spent_amount)->toBe(0)
            ->and($second->fresh()->spent_amount)->toBe(0);
    });

    it('does nothing for an order without a campaign-backed discount', function (): void {
        $order = Order::factory()->create(['discount_id' => null]);

        resolve(ReleaseCampaignBudgetListener::class)->handle(new OrderCancelled($order));
    })->throwsNoExceptions();

    it('releases the budget when its order is cancelled or archived', function (string $event, string $actor): void {
        $campaign = Campaign::factory()->withSpendBudget(amount: 100_000)->create();
        $discount = Discount::factory()->create(['campaign_id' => $campaign->id]);
        $order = Order::factory()->create(['discount_id' => $discount->id]);

        resolve(ReserveCampaignBudget::class)->execute($campaign, spend: 25_000, orderId: $order->id);

        event(new $event($order));

        // Proves the listener is wired to the event, not just correct in isolation.
        expect($campaign->fresh()->spent_amount)->toBe(0)
            ->and(CampaignBudgetMovement::query()->where('order_id', $order->id)->where('direction', CampaignBudgetDirection::Release->value)->value('actor'))->toBe($actor);
    })->with([
        'cancelled' => [OrderCancelled::class, 'order-cancelled'],
        'archived' => [OrderArchived::class, 'order-archived'],
    ]);
})->group('listeners', 'campaigns');
