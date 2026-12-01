<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Core\Enum\OrderStatus;
use Shopper\Core\Enum\PaymentStatus;
use Shopper\Core\Enum\ShippingStatus;
use Shopper\Core\Events\Orders;
use Shopper\Core\Models\Order;
use Shopper\Core\Models\PaymentMethod;
use Shopper\Livewire\Pages\Order\Detail;
use Tests\Core\Stubs\User;

uses(Tests\Admin\TestCase::class);

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->user->givePermissionTo(['orders.read', 'orders.edit']);
    $this->actingAs($this->user);
});

describe(Detail::class, function (): void {
    it('can render order detail component', function (): void {
        $order = Order::factory()->hasItems(1)->create();

        Livewire::test(Detail::class, ['order' => $order])
            ->assertOk()
            ->assertViewIs('shopper::livewire.pages.orders.detail');
    });

    it('loads order with relationships on mount', function (): void {
        $order = Order::factory()->hasItems(1)->create();

        $component = Livewire::test(Detail::class, ['order' => $order]);

        expect($component->get('order')->id)->toBe($order->id)
            ->and($component->get('order')->relationLoaded('items'))->toBeTrue();
    });

    it('dispatches Cancel event when cancelling order', function (): void {
        Event::fake();

        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::New,
            'shipping_status' => ShippingStatus::Unfulfilled,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->callAction('cancelOrder');

        Event::assertDispatched(Orders\OrderCancelled::class, fn ($event): bool => $event->order->id === $order->id);
    });

    it('update order status to cancelled', function (): void {
        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::New,
            'shipping_status' => ShippingStatus::Unfulfilled,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->callAction('cancelOrder');

        $order->refresh();

        expect($order->status)->toBe(OrderStatus::Cancelled);
    });

    it('starts processing when calling `startProcessing` action', function (): void {
        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::New,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->callAction('startProcessing');

        $order->refresh();

        expect($order->status)->toBe(OrderStatus::Processing);
    });

    it('dispatches Paid event when marking order as paid', function (): void {
        Event::fake();

        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::New,
            'payment_status' => PaymentStatus::Pending,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->callAction('markPaid');

        Event::assertDispatched(Orders\OrderPaid::class, fn ($event): bool => $event->order->id === $order->id);
    });

    it('updates `payment_status` to paid and advances lifecycle to processing', function (): void {
        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::New,
            'payment_status' => PaymentStatus::Pending,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->callAction('markPaid');

        $order->refresh();

        expect($order->payment_status)->toBe(PaymentStatus::Paid)
            ->and($order->status)->toBe(OrderStatus::Processing);
    });

    it('keeps processing status when marking as paid on a processing order', function (): void {
        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::Processing,
            'payment_status' => PaymentStatus::Pending,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->callAction('markPaid');

        $order->refresh();

        expect($order->payment_status)->toBe(PaymentStatus::Paid)
            ->and($order->status)->toBe(OrderStatus::Processing);
    });

    it('dispatches Completed event when marking order as complete', function (): void {
        Event::fake();

        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::Processing,
            'payment_status' => PaymentStatus::Paid,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->callAction('markComplete');

        Event::assertDispatched(Orders\OrderCompleted::class, fn ($event): bool => $event->order->id === $order->id);
    });

    it('update order status to completed', function (): void {
        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::Processing,
            'payment_status' => PaymentStatus::Paid,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->callAction('markComplete');

        $order->refresh();

        expect($order->status)->toBe(OrderStatus::Completed);
    });

    it('can archive order via action', function (): void {
        Event::fake();

        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::New,
            'payment_status' => PaymentStatus::Pending,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->callAction('archive');

        Event::assertDispatched(Orders\OrderArchived::class, fn ($event): bool => $event->order->id === $order->id);
    });

    it('update order status to archived after archiving', function (): void {
        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::New,
            'payment_status' => PaymentStatus::Pending,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->callAction('archive');

        $order->refresh();

        expect($order->status)->toBe(OrderStatus::Archived);
    });

    it('archive action is hidden for completed orders', function (): void {
        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::Completed,
            'payment_status' => PaymentStatus::Paid,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->assertActionHidden('archive');
    });

    it('archive action is hidden for paid orders', function (): void {
        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::Processing,
            'payment_status' => PaymentStatus::Paid,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->assertActionHidden('archive');
    });

    it('archive action is hidden for archived orders', function (): void {
        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::Archived,
            'payment_status' => PaymentStatus::Pending,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->assertActionHidden('archive');
    });

    it('`cancelOrder` action is hidden for completed orders', function (): void {
        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::Completed,
            'payment_status' => PaymentStatus::Paid,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->assertActionHidden('cancelOrder');
    });

    it('archive action is visible for new unpaid orders', function (): void {
        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::New,
            'payment_status' => PaymentStatus::Pending,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->assertActionVisible('archive');
    });

    it('swaps the archive button for the refund button once the order is paid', function (): void {
        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::New,
            'payment_status' => PaymentStatus::Pending,
            'payment_method_id' => PaymentMethod::factory()->create(['driver' => 'manual'])->id,
            'price_amount' => 5000,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->assertSeeHtml("mountAction('archive'")
            ->assertDontSeeHtml("mountAction('refundPayment'")
            ->callAction('markPaid')
            ->assertDontSeeHtml("mountAction('archive'")
            ->assertSeeHtml("mountAction('refundPayment'");
    });

    it('`startProcessing` action is hidden for non-new orders', function (): void {
        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::Processing,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->assertActionHidden('startProcessing');
    });

    it('`markComplete` action is hidden when not processing or not paid', function (): void {
        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::New,
            'payment_status' => PaymentStatus::Pending,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->assertActionHidden('markComplete');
    });

    it('marks a voided order paid once the money is collected another way', function (): void {
        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::Processing,
            'payment_status' => PaymentStatus::Voided,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->callAction('markPaid');

        expect($order->refresh()->payment_status)->toBe(PaymentStatus::Paid);
    });

    it('`markPaid` action is hidden on a cancelled or archived order', function (OrderStatus $status, PaymentStatus $paymentStatus): void {
        $order = Order::factory()->hasItems(1)->create([
            'status' => $status,
            'payment_status' => $paymentStatus,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->assertActionHidden('markPaid');
    })->with([
        'voided and cancelled' => [OrderStatus::Cancelled, PaymentStatus::Voided],
        'voided and archived' => [OrderStatus::Archived, PaymentStatus::Voided],
        'pending and cancelled' => [OrderStatus::Cancelled, PaymentStatus::Pending],
        'pending and archived' => [OrderStatus::Archived, PaymentStatus::Pending],
    ]);

    it('`markPaid` action is hidden for an authorized payment', function (): void {
        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::New,
            'payment_status' => PaymentStatus::Authorized,
            'payment_method_id' => PaymentMethod::factory()->create()->id,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->assertActionHidden('markPaid')
            ->assertActionVisible('capturePayment');
    });

    it('`capturePayment` action is hidden when the order has no payment method', function (): void {
        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::New,
            'payment_status' => PaymentStatus::Authorized,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->assertActionHidden('capturePayment');
    });

    it('`capturePayment` action is hidden for a cancelled order', function (): void {
        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::Cancelled,
            'payment_status' => PaymentStatus::Authorized,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->assertActionHidden('capturePayment');
    });

    it('mounts the action given in the `action` query parameter on load', function (): void {
        $order = Order::factory()->hasItems(1)->create(['status' => OrderStatus::New]);

        Livewire::withQueryParams(['action' => 'cancelOrder'])
            ->test(Detail::class, ['order' => $order])
            ->assertSeeHtml("mountAction('cancelOrder'");

        expect($order->fresh()->status)->toBe(OrderStatus::New);
    });
})->group('livewire', 'orders');
