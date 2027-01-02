<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Core\Contracts\PaymentSessionGateway;
use Shopper\Core\Contracts\StockReserver;
use Shopper\Core\Enum\OrderStatus;
use Shopper\Core\Enum\PaymentStatus;
use Shopper\Core\Enum\ShippingStatus;
use Shopper\Core\Events\Orders;
use Shopper\Core\Models\Inventory;
use Shopper\Core\Models\Order;
use Shopper\Core\Models\OrderItem;
use Shopper\Core\Models\PaymentMethod;
use Shopper\Core\Models\Product;
use Shopper\Livewire\Pages\Order\Detail;
use Shopper\Payment\Enum\TransactionType;
use Shopper\Payment\Facades\Payment;
use Shopper\Payment\Models\PaymentTransaction;
use Tests\Api\Stubs\FakePaymentDriver;
use Tests\Cart\Stubs\FakePaymentSessionGateway;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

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

    it('links the buyer to the customer page only when the buyer is a customer', function (): void {
        $customer = User::factory()->create();
        $customer->assignRole(config('shopper.admin.roles.user'));

        $admin = User::factory()->create();
        $admin->assignRole(config('shopper.admin.roles.admin'));

        Livewire::test(Detail::class, ['order' => Order::factory()->hasItems(1)->create(['customer_id' => $customer->id])])
            ->assertSee(route('shopper.customers.show', $customer));

        Livewire::test(Detail::class, ['order' => Order::factory()->hasItems(1)->create(['customer_id' => $admin->id])])
            ->assertSee($admin->full_name)
            ->assertDontSee(route('shopper.customers.show', $admin));
    });

    it('shows the more actions menu only when it has actions', function (): void {
        $label = __('shopper::forms.actions.more_actions');
        $open = Order::factory()->create([
            'status' => OrderStatus::New,
            'payment_status' => PaymentStatus::Pending,
            'shipping_status' => ShippingStatus::Unfulfilled,
        ]);
        $cancelled = Order::factory()->create([
            'status' => OrderStatus::Cancelled,
            'payment_status' => PaymentStatus::Voided,
            'shipping_status' => ShippingStatus::Unfulfilled,
        ]);

        Livewire::test(Detail::class, ['order' => $open])->assertSee($label);
        Livewire::test(Detail::class, ['order' => $cancelled])->assertDontSee($label);
    });

    it('removes an action from the header once it is done', function (string $action, OrderStatus $status, PaymentStatus $paymentStatus): void {
        Payment::extend('fake', fn (): FakePaymentDriver => new FakePaymentDriver);
        $order = Order::factory()->hasItems(1)->create([
            'status' => $status,
            'payment_status' => $paymentStatus,
            'shipping_status' => ShippingStatus::Unfulfilled,
            'price_amount' => 5000,
            'payment_method_id' => PaymentMethod::factory()->create(['driver' => 'fake'])->id,
        ]);
        PaymentTransaction::factory()->create([
            'order_id' => $order->id,
            'driver' => 'fake',
            'reference' => 'pi_done',
            'type' => TransactionType::Authorize,
        ]);
        $trigger = "mountAction('{$action}'";

        Livewire::test(Detail::class, ['order' => $order])
            ->assertSeeHtml($trigger)
            ->callAction($action)
            ->assertDontSeeHtml($trigger);
    })->with([
        'cancel' => ['cancelOrder', OrderStatus::New, PaymentStatus::Pending],
        'start processing' => ['startProcessing', OrderStatus::New, PaymentStatus::Pending],
        'mark paid' => ['markPaid', OrderStatus::Processing, PaymentStatus::Pending],
        'capture' => ['capturePayment', OrderStatus::New, PaymentStatus::Authorized],
    ]);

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
            'payment_status' => PaymentStatus::Pending,
            'shipping_status' => ShippingStatus::Unfulfilled,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->callAction('cancelOrder');

        Event::assertDispatchedTimes(Orders\OrderCancelled::class, 1);
        Event::assertDispatched(Orders\OrderCancelled::class, fn ($event): bool => $event->order->id === $order->id);
    });

    it('update order status to cancelled', function (): void {
        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::New,
            'payment_status' => PaymentStatus::Pending,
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

        Event::assertDispatchedTimes(Orders\OrderCompleted::class, 1);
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
            'shipping_status' => ShippingStatus::Unfulfilled,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->callAction('archive');

        Event::assertDispatchedTimes(Orders\OrderArchived::class, 1);
        Event::assertDispatched(Orders\OrderArchived::class, fn ($event): bool => $event->order->id === $order->id);
    });

    it('update order status to archived after archiving', function (): void {
        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::New,
            'payment_status' => PaymentStatus::Pending,
            'shipping_status' => ShippingStatus::Unfulfilled,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->callAction('archive');

        $order->refresh();

        expect($order->status)->toBe(OrderStatus::Archived);
    });

    it('cancels an open order before archiving it, so its stock goes back to the warehouse', function (): void {
        $inventory = Inventory::factory()->create(['is_default' => true, 'priority' => 0]);
        $product = Product::factory()->standard()->create();
        $product->mutateStock($inventory->id, 50, event: 'Initial');

        $order = Order::factory()->create([
            'status' => OrderStatus::Processing,
            'payment_status' => PaymentStatus::Pending,
            'shipping_status' => ShippingStatus::Unfulfilled,
        ]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_type' => $product->getMorphClass(),
            'product_id' => $product->id,
            'quantity' => 8,
        ]);

        resolve(StockReserver::class)->reserve($product, 8, $order, $this->user->id);

        expect($product->getStock())->toBe(42);

        Livewire::test(Detail::class, ['order' => $order])
            ->callAction('archive');

        $order->refresh();

        expect($product->getStock())->toBe(50)
            ->and($order->status)->toBe(OrderStatus::Archived)
            ->and($order->cancelled_at)->not->toBeNull();
    });

    it('archives a cancelled order without cancelling it again', function (): void {
        Event::fake();

        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::Cancelled,
            'payment_status' => PaymentStatus::Voided,
            'cancelled_at' => now(),
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->callAction('archive');

        expect($order->refresh()->status)->toBe(OrderStatus::Archived);

        Event::assertNotDispatched(Orders\OrderCancelled::class);
    });

    it('archives an unpaid order with an item delivered or returned without cancelling it', function (ShippingStatus $shippingStatus): void {
        Event::fake();

        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::Processing,
            'payment_status' => PaymentStatus::Pending,
            'shipping_status' => $shippingStatus,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->callAction('archive');

        expect($order->refresh()->status)->toBe(OrderStatus::Archived)
            ->and($order->cancelled_at)->toBeNull();

        Event::assertDispatched(Orders\OrderArchived::class);
        Event::assertNotDispatched(Orders\OrderCancelled::class);
    })->with([ShippingStatus::Delivered, ShippingStatus::Returned]);

    it('keeps an order open when its payment provider did not release the payment', function (string $action, ShippingStatus $shippingStatus, string $refusal): void {
        Event::fake();

        $gateway = new FakePaymentSessionGateway;
        $gateway->paid = true;
        $this->app->instance(PaymentSessionGateway::class, $gateway);

        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::Processing,
            'payment_status' => PaymentStatus::Authorized,
            'shipping_status' => $shippingStatus,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->callAction($action)
            ->assertNotified(__('shopper::pages/orders.notifications.'.$refusal));

        expect($order->refresh()->status)->toBe(OrderStatus::Processing)
            ->and($order->cancelled_at)->toBeNull();

        Event::assertNotDispatched(Orders\OrderCancelled::class);
        Event::assertNotDispatched(Orders\OrderArchived::class);
    })->with([
        'cancel' => ['cancelOrder', ShippingStatus::Unfulfilled, 'cancel_refused'],
        'archive' => ['archive', ShippingStatus::Unfulfilled, 'archive_refused'],
        'archive with an item delivered' => ['archive', ShippingStatus::PartiallyDelivered, 'archive_refused'],
    ]);

    it('carries on when the order was cancelled while its payment was being released', function (string $action, OrderStatus $status, string $refusal): void {
        $gateway = new FakePaymentSessionGateway;
        $gateway->onReleaseOrder = fn (Order $order): int => Order::query()
            ->whereKey($order->id)
            ->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now()]);
        $this->app->instance(PaymentSessionGateway::class, $gateway);

        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::Processing,
            'payment_status' => PaymentStatus::Authorized,
            'shipping_status' => ShippingStatus::Unfulfilled,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->callAction($action)
            ->assertNotNotified(__('shopper::pages/orders.notifications.'.$refusal));

        expect($order->refresh()->status)->toBe($status);
    })->with([
        'cancel' => ['cancelOrder', OrderStatus::Cancelled, 'cancel_refused'],
        'archive' => ['archive', OrderStatus::Archived, 'archive_refused'],
    ]);

    it('keeps an order open when its payment provider cannot be reached', function (string $action, OrderStatus $status, ShippingStatus $shippingStatus, string $refusal): void {
        $gateway = new FakePaymentSessionGateway;
        $this->app->instance(PaymentSessionGateway::class, $gateway);

        $order = Order::factory()->hasItems(1)->create([
            'status' => $status,
            'payment_status' => PaymentStatus::Pending,
            'shipping_status' => $shippingStatus,
        ]);
        $gateway->unavailableOrders = [$order->id];

        Livewire::test(Detail::class, ['order' => $order])
            ->callAction($action)
            ->assertNotified(__('shopper::pages/orders.notifications.'.$refusal));

        expect($order->refresh()->status)->toBe($status);
    })->with([
        'cancel' => ['cancelOrder', OrderStatus::New, ShippingStatus::Unfulfilled, 'cancel_unavailable'],
        'archive' => ['archive', OrderStatus::New, ShippingStatus::Unfulfilled, 'archive_unavailable'],
        'archive with an item delivered' => ['archive', OrderStatus::Processing, ShippingStatus::PartiallyDelivered, 'archive_unavailable'],
    ]);

    it('cancels a paid order without asking its payment provider to release it', function (): void {
        $gateway = new FakePaymentSessionGateway;
        $gateway->paid = true;
        $this->app->instance(PaymentSessionGateway::class, $gateway);

        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::Processing,
            'payment_status' => PaymentStatus::Paid,
            'shipping_status' => ShippingStatus::Unfulfilled,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->callAction('cancelOrder');

        expect($order->refresh()->status)->toBe(OrderStatus::Cancelled);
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

    it('shows a pending capture without announcing a confirmed collection', function (): void {
        $driver = new FakePaymentDriver;
        $driver->captureStatus = 'processing';
        Payment::extend('fake', fn (): FakePaymentDriver => $driver);
        $order = Order::factory()->hasItems(1)->create([
            'status' => OrderStatus::New,
            'payment_status' => PaymentStatus::Authorized,
            'price_amount' => 5000,
            'payment_method_id' => PaymentMethod::factory()->create(['driver' => 'fake'])->id,
        ]);
        PaymentTransaction::factory()->create([
            'order_id' => $order->id,
            'driver' => 'fake',
            'reference' => 'pi_pending',
            'type' => TransactionType::Authorize,
        ]);

        Livewire::test(Detail::class, ['order' => $order])
            ->callAction('capturePayment')
            ->assertNotified(__('shopper::pages/orders.notifications.capture_pending'));

        expect($order->refresh()->payment_status)->toBe(PaymentStatus::Authorized);
    });

    it('mounts the action given in the `action` query parameter on load', function (): void {
        $order = Order::factory()->hasItems(1)->create(['status' => OrderStatus::New]);

        Livewire::withQueryParams(['action' => 'cancelOrder'])
            ->test(Detail::class, ['order' => $order])
            ->assertSeeHtml("mountAction('cancelOrder'");

        expect($order->fresh()->status)->toBe(OrderStatus::New);
    });
})->group('livewire', 'orders');
