<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Core\Enum\OrderRefundStatus;
use Shopper\Core\Models\Order;
use Shopper\Core\Models\OrderRefund;
use Shopper\Livewire\Pages\Order\Refunds;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->user->givePermissionTo('orders.browse');
    $this->actingAs($this->user);
});

describe(Refunds::class, function (): void {
    it('lists every refund of an order, whatever its status', function (): void {
        $customer = User::factory()->create();
        $order = Order::factory()->create(['customer_id' => $customer->id]);
        $refunds = collect([OrderRefundStatus::Refunded, OrderRefundStatus::Pending, OrderRefundStatus::Rejected])
            ->map(fn (OrderRefundStatus $status): OrderRefund => OrderRefund::factory()->create([
                'order_id' => $order->id,
                'status' => $status,
                'amount' => 2550,
                'currency' => 'EUR',
                'reason' => 'duplicate',
            ]));

        Livewire::test(Refunds::class)
            ->assertCanSeeTableRecords($refunds)
            ->assertTableColumnFormattedStateSet('order.customer.full_name', $customer->full_name, $refunds->first())
            ->assertTableColumnFormattedStateSet('amount', shopper_money_format(2550, 'EUR'), $refunds->first())
            ->assertTableColumnFormattedStateSet('reason', __('shopper::pages/orders.refund.reasons.duplicate'), $refunds->first())
            ->assertSeeHtml(route('shopper.orders.detail', $order));
    });

    it('shows a guest order and a reason written by the payment provider', function (): void {
        $refund = OrderRefund::factory()->create([
            'order_id' => Order::factory()->create(['customer_id' => null])->id,
            'reason' => 'Card reported stolen',
        ]);

        Livewire::test(Refunds::class)
            ->assertTableColumnFormattedStateSet('order.customer.full_name', __('shopper::pages/orders.abandoned_carts.guest'), $refund)
            ->assertTableColumnFormattedStateSet('reason', 'Card reported stolen', $refund);
    });

    it('filters refunds by status', function (): void {
        $pending = OrderRefund::factory()->create(['status' => OrderRefundStatus::Pending]);
        $refunded = OrderRefund::factory()->create(['status' => OrderRefundStatus::Refunded]);

        Livewire::test(Refunds::class)
            ->filterTable('status', [OrderRefundStatus::Pending->value])
            ->assertCanSeeTableRecords([$pending])
            ->assertCanNotSeeTableRecords([$refunded]);
    });

    it('includes the whole last day in the date filter', function (): void {
        $before = OrderRefund::factory()->create(['created_at' => '2026-03-01 10:00:00']);
        $lastDay = OrderRefund::factory()->create(['created_at' => '2026-03-10 18:00:00']);
        $after = OrderRefund::factory()->create(['created_at' => '2026-03-11 00:00:00']);

        Livewire::test(Refunds::class)
            ->filterTable('created_at', ['from' => '2026-03-02', 'to' => '2026-03-10'])
            ->assertCanSeeTableRecords([$lastDay])
            ->assertCanNotSeeTableRecords([$before, $after]);
    });

    it('requires `orders.browse`', function (): void {
        $this->actingAs(User::factory()->create());

        Livewire::test(Refunds::class)->assertForbidden();
    });
})->group('livewire', 'orders');
