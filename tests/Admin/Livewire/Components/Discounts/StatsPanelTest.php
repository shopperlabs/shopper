<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Core\Enum\DiscountType;
use Shopper\Core\Enum\OrderStatus;
use Shopper\Core\Enum\PaymentStatus;
use Shopper\Core\Models\Campaign;
use Shopper\Core\Models\Discount;
use Shopper\Core\Models\Order;
use Shopper\Core\Models\OrderPromotion;
use Shopper\Livewire\Components\Discounts\StatsPanel;

pest()->extend(Tests\Admin\TestCase::class);

function orderWithDiscount(Discount $discount, string $currency, int $total, int $amount): void
{
    $order = Order::factory()->create([
        'status' => OrderStatus::Completed,
        'payment_status' => PaymentStatus::Paid,
        'currency_code' => $currency,
        'price_amount' => $total,
    ]);

    OrderPromotion::query()->create([
        'order_id' => $order->id,
        'discount_id' => $discount->id,
        'code' => $discount->code,
        'type' => $discount->type->value,
        'value_at_apply' => $discount->value,
        'amount' => $amount,
        'currency_code' => $currency,
    ]);
}

describe(StatsPanel::class, function (): void {
    it('keeps a partially refunded order in the orders that used the discount', function (): void {
        $discount = Discount::factory()->create();

        foreach ([PaymentStatus::Paid, PaymentStatus::PartiallyRefunded, PaymentStatus::Pending] as $paymentStatus) {
            $order = Order::factory()->create([
                'status' => OrderStatus::Processing,
                'payment_status' => $paymentStatus,
                'price_amount' => 100_00,
            ]);

            OrderPromotion::query()->create([
                'order_id' => $order->id,
                'discount_id' => $discount->id,
                'code' => $discount->code,
                'type' => $discount->type->value,
                'value_at_apply' => $discount->value,
                'amount' => 10_00,
                'currency_code' => $order->currency_code,
            ]);
        }

        $stats = Livewire::test(StatsPanel::class, ['discount' => $discount])->instance()->stats;

        expect($stats['orders_count'])->toBe(2)
            ->and($stats['discount_cost'])->toBe(20_00);
    });

    it('adds up only the orders in the currency it shows', function (): void {
        setupCurrencies(['USD', 'EUR', 'JPY']);
        $discount = Discount::factory()->create(['type' => DiscountType::Percentage, 'value' => 10]);

        orderWithDiscount($discount, 'USD', 100_00, 10_00);
        orderWithDiscount($discount, 'USD', 50_00, 5_00);
        orderWithDiscount($discount, 'EUR', 300_00, 30_00);
        orderWithDiscount($discount, 'JPY', 10_000, 1_000);

        $panel = Livewire::test(StatsPanel::class, ['discount' => $discount]);

        expect($panel->instance()->stats)
            ->gross_revenue->toBe(150_00)
            ->discount_cost->toBe(15_00)
            ->aov_with->toBe(75_00)
            ->orders_count->toBe(4);
    });

    it('uses the currency of the campaign, not of the store', function (): void {
        setupCurrencies(['USD', 'EUR']);
        $campaign = Campaign::factory()->create(['currency_code' => 'EUR']);
        $discount = Discount::factory()->create(['campaign_id' => $campaign->id]);

        orderWithDiscount($discount, 'EUR', 300_00, 30_00);
        orderWithDiscount($discount, 'USD', 100_00, 10_00);

        expect(Livewire::test(StatsPanel::class, ['discount' => $discount])->instance()->stats)
            ->gross_revenue->toBe(300_00)
            ->discount_cost->toBe(30_00)
            ->aov_with->toBe(300_00);
    });

    it('shows no average when every order is in another currency', function (): void {
        setupCurrencies(['USD', 'EUR']);
        $discount = Discount::factory()->create(['total_use' => 1]);

        orderWithDiscount($discount, 'EUR', 300_00, 30_00);

        $panel = Livewire::test(StatsPanel::class, ['discount' => $discount])
            ->assertSee('—')
            ->assertDontSee('300.00')
            ->assertSee('Amounts only cover orders in USD.');

        expect($panel->instance()->stats)
            ->orders_count->toBe(1)
            ->gross_revenue->toBe(0)
            ->aov_with->toBeNull();
    });
})->group('livewire', 'discounts');
