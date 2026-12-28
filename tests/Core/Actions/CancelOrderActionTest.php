<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Shopper\Core\Actions\CancelOrderAction;
use Shopper\Core\Contracts\PaymentSessionGateway;
use Shopper\Core\Enum\OrderStatus;
use Shopper\Core\Enum\PaymentStatus;
use Shopper\Core\Enum\ShippingStatus;
use Shopper\Core\Events\Orders\OrderCancelled;
use Shopper\Core\Models\Order;
use Tests\Cart\Stubs\FakePaymentSessionGateway;
use Tests\Core\Stubs\User;

uses(Tests\Core\TestCase::class);

describe(CancelOrderAction::class, function (): void {
    it('cancels an open order and refreshes the given instance', function (): void {
        Event::fake();

        $order = Order::factory()->create([
            'status' => OrderStatus::Processing,
            'payment_status' => PaymentStatus::Pending,
            'shipping_status' => ShippingStatus::Unfulfilled,
        ]);

        expect(resolve(CancelOrderAction::class)->execute($order))->toBeTrue()
            ->and($order->status)->toBe(OrderStatus::Cancelled)
            ->and($order->cancelled_at)->not->toBeNull();

        Event::assertDispatchedTimes(OrderCancelled::class, 1);
        Event::assertDispatched(OrderCancelled::class, fn (OrderCancelled $event): bool => $event->order->is($order));
    });

    it('records who cancelled the order and why', function (): void {
        $user = User::factory()->create();
        $this->actingAs($user);

        $order = Order::factory()->create([
            'status' => OrderStatus::Processing,
            'payment_status' => PaymentStatus::Pending,
            'shipping_status' => ShippingStatus::Unfulfilled,
        ]);

        resolve(CancelOrderAction::class)->execute($order, 'Out of stock');

        expect($order->cancelledBy->is($user))->toBeTrue()
            ->and($order->cancellation_note)->toBe('Out of stock');
    });

    it('records no author when nobody is signed in', function (): void {
        $order = Order::factory()->create([
            'status' => OrderStatus::Processing,
            'payment_status' => PaymentStatus::Pending,
            'shipping_status' => ShippingStatus::Unfulfilled,
        ]);

        resolve(CancelOrderAction::class)->execute($order);

        expect($order->cancelled_at)->not->toBeNull()
            ->and($order->cancelled_by)->toBeNull();
    });

    it('rechecks the stored order, so an order archived meanwhile is never cancelled again', function (): void {
        Event::fake();

        $order = Order::factory()->create([
            'status' => OrderStatus::Processing,
            'payment_status' => PaymentStatus::Pending,
            'shipping_status' => ShippingStatus::Unfulfilled,
        ]);

        Order::query()->whereKey($order->id)->update(['status' => OrderStatus::Archived, 'archived_at' => now()]);

        expect(resolve(CancelOrderAction::class)->execute($order))->toBeFalse()
            ->and($order->refresh()->status)->toBe(OrderStatus::Archived)
            ->and($order->cancelled_at)->toBeNull();

        Event::assertNotDispatched(OrderCancelled::class);
    });

    it('keeps an order paid while its payment was being released', function (PaymentStatus $paymentStatus): void {
        Event::fake();

        $order = Order::factory()->create([
            'status' => OrderStatus::New,
            'payment_status' => PaymentStatus::Pending,
            'shipping_status' => ShippingStatus::Unfulfilled,
        ]);

        Order::query()->whereKey($order->id)->update([
            'status' => OrderStatus::Processing,
            'payment_status' => $paymentStatus,
        ]);

        expect(resolve(CancelOrderAction::class)->execute($order))->toBeFalse()
            ->and($order->refresh()->status)->toBe(OrderStatus::Processing);

        Event::assertNotDispatched(OrderCancelled::class);
    })->with([PaymentStatus::Paid, PaymentStatus::PartiallyPaid]);

    it('never asks the provider to release the payment of an order it cannot cancel', function (): void {
        $order = Order::factory()->create([
            'status' => OrderStatus::Processing,
            'payment_status' => PaymentStatus::Authorized,
            'shipping_status' => ShippingStatus::Delivered,
        ]);

        $gateway = new FakePaymentSessionGateway;
        $gateway->unavailableOrders = [$order->id];
        $this->app->instance(PaymentSessionGateway::class, $gateway);

        expect(resolve(CancelOrderAction::class)->execute($order))->toBeFalse()
            ->and($order->refresh()->status)->toBe(OrderStatus::Processing);
    });
})->group('orders');
