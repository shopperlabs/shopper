<?php

declare(strict_types=1);

use Carbon\Carbon;
use Livewire\Livewire;
use Shopper\Core\Enum\OrderStatus;
use Shopper\Core\Enum\PaymentStatus;
use Shopper\Core\Enum\ShippingStatus;
use Shopper\Core\Models\Order;
use Shopper\Livewire\Components\Dashboard\RevenueChart;
use Shopper\Payment\Models\PaymentTransaction;
use Tests\Core\Stubs\User;

uses(Tests\Admin\TestCase::class);

beforeEach(function (): void {
    Carbon::setTestNow('2026-07-15 12:00:00');

    $user = User::factory()->create();
    $user->givePermissionTo('orders.browse');
    $this->actingAs($user, config('shopper.auth.guard'));
});

afterEach(fn () => Carbon::setTestNow());

describe(RevenueChart::class, function (): void {
    it('counts only the collected funds on a partially paid order', function (): void {
        $order = Order::factory()->create([
            'payment_status' => PaymentStatus::PartiallyPaid,
            'created_at' => Carbon::now(),
            'price_amount' => 5000,
            'currency_code' => shopper_currency(),
        ]);
        PaymentTransaction::factory()->create([
            'order_id' => $order->id,
            'amount' => 2000,
            'currency_code' => shopper_currency(),
        ]);

        $options = Livewire::test(RevenueChart::class)->get('options');

        expect($options['series'][0]['data'][11])->toBe(20.0);
    });

    it('nets successful refunds against the month the refund was issued', function (): void {
        $currency = shopper_currency();

        $order = Order::factory()->create([
            'status' => OrderStatus::Completed,
            'payment_status' => PaymentStatus::PartiallyRefunded,
            'shipping_status' => ShippingStatus::Delivered,
            'currency_code' => $currency,
            'price_amount' => 10000,
            'created_at' => Carbon::parse('2026-05-10'),
        ]);

        PaymentTransaction::factory()->refund()->create([
            'order_id' => $order->id,
            'amount' => 3000,
            'currency_code' => $currency,
            'created_at' => Carbon::parse('2026-07-05'),
        ]);

        $options = Livewire::test(RevenueChart::class)->get('options');

        $data = $options['series'][0]['data'];

        expect($data)->toHaveCount(12)
            ->and($data[9])->toBe(100.0)
            ->and($data[11])->toBe(-30.0);
    });
})->group('dashboard', 'revenue-chart');
