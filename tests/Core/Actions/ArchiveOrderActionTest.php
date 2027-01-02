<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Shopper\Core\Actions\ArchiveOrderAction;
use Shopper\Core\Contracts\PaymentSessionGateway;
use Shopper\Core\Enum\OrderStatus;
use Shopper\Core\Enum\PaymentStatus;
use Shopper\Core\Enum\ShippingStatus;
use Shopper\Core\Events\Orders\OrderArchived;
use Shopper\Core\Events\Orders\OrderCancelled;
use Shopper\Core\Models\Order;
use Tests\Cart\Stubs\FakePaymentSessionGateway;

pest()->extend(Tests\Core\TestCase::class);

describe(ArchiveOrderAction::class, function (): void {
    beforeEach(function (): void {
        Event::fake();

        $this->gateway = new FakePaymentSessionGateway;
        $this->releasedOrders = 0;
        $this->gateway->onReleaseOrder = function (): void {
            $this->releasedOrders++;
        };
        $this->app->instance(PaymentSessionGateway::class, $this->gateway);
    });

    it('releases the payment of an order it cannot cancel before archiving it', function (PaymentStatus $paymentStatus): void {
        $order = Order::factory()->create([
            'status' => OrderStatus::Processing,
            'payment_status' => $paymentStatus,
            'shipping_status' => ShippingStatus::PartiallyDelivered,
        ]);

        expect(resolve(ArchiveOrderAction::class)->execute($order))->toBeTrue()
            ->and($this->releasedOrders)->toBe(1)
            ->and($order->status)->toBe(OrderStatus::Archived)
            ->and($order->cancelled_at)->toBeNull();

        Event::assertDispatchedTimes(OrderArchived::class, 1);
        Event::assertDispatched(OrderArchived::class, fn (OrderArchived $event): bool => $event->order->is($order));
        Event::assertNotDispatched(OrderCancelled::class);
    })->with([PaymentStatus::Pending, PaymentStatus::Authorized]);

    it('keeps an order it cannot cancel when its payment provider kept the payment', function (): void {
        $this->gateway->paid = true;

        $order = Order::factory()->create([
            'status' => OrderStatus::Processing,
            'payment_status' => PaymentStatus::Authorized,
            'shipping_status' => ShippingStatus::PartiallyDelivered,
        ]);

        expect(resolve(ArchiveOrderAction::class)->execute($order))->toBeFalse()
            ->and($order->refresh()->status)->toBe(OrderStatus::Processing);

        Event::assertNotDispatched(OrderArchived::class);
    });

    it('never asks the provider about a payment it already gave back', function (OrderStatus $status, PaymentStatus $paymentStatus, ShippingStatus $shippingStatus): void {
        $order = Order::factory()->create([
            'status' => $status,
            'payment_status' => $paymentStatus,
            'shipping_status' => $shippingStatus,
        ]);
        $this->gateway->unavailableOrders = [$order->id];

        expect(resolve(ArchiveOrderAction::class)->execute($order))->toBeTrue()
            ->and($this->releasedOrders)->toBe(0)
            ->and($order->status)->toBe(OrderStatus::Archived);
    })->with([
        'voided' => [OrderStatus::Processing, PaymentStatus::Voided, ShippingStatus::Returned],
        'cancelled' => [OrderStatus::Cancelled, PaymentStatus::Pending, ShippingStatus::Unfulfilled],
    ]);

    it('leaves a paid or archived order and its payment alone', function (OrderStatus $status, PaymentStatus $paymentStatus): void {
        $order = Order::factory()->create([
            'status' => $status,
            'payment_status' => $paymentStatus,
            'shipping_status' => ShippingStatus::Unfulfilled,
        ]);

        expect(resolve(ArchiveOrderAction::class)->execute($order))->toBeFalse()
            ->and($this->releasedOrders)->toBe(0)
            ->and($order->refresh()->status)->toBe($status);

        Event::assertNotDispatched(OrderCancelled::class);
        Event::assertNotDispatched(OrderArchived::class);
    })->with([
        'paid' => [OrderStatus::Processing, PaymentStatus::Paid],
        'partially paid' => [OrderStatus::Processing, PaymentStatus::PartiallyPaid],
        'completed' => [OrderStatus::Completed, PaymentStatus::Pending],
        'archived' => [OrderStatus::Archived, PaymentStatus::Pending],
    ]);

    it('rechecks the stored order, so an order paid meanwhile is never archived', function (): void {
        $order = Order::factory()->create([
            'status' => OrderStatus::Processing,
            'payment_status' => PaymentStatus::Pending,
            'shipping_status' => ShippingStatus::Delivered,
        ]);

        Order::query()->whereKey($order->id)->update(['payment_status' => PaymentStatus::Paid]);

        expect(resolve(ArchiveOrderAction::class)->execute($order))->toBeFalse()
            ->and($order->refresh()->status)->toBe(OrderStatus::Processing);

        Event::assertNotDispatched(OrderArchived::class);
    });
})->group('orders');
