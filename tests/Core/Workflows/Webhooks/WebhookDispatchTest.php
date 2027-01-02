<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Shopper\Core\Enum\PaymentStatus;
use Shopper\Core\Events\Orders\OrderPaid;
use Shopper\Core\Events\Orders\OrderRefunded;
use Shopper\Core\Events\Orders\OrderRefundFailed;
use Shopper\Core\Events\Orders\OrderShipmentDelivered;
use Shopper\Core\Events\Products\ProductDeleted;
use Shopper\Core\Jobs\DeliverWebhookJob;
use Shopper\Core\Models\Carrier;
use Shopper\Core\Models\Order;
use Shopper\Core\Models\OrderItem;
use Shopper\Core\Models\OrderShipping;
use Shopper\Core\Models\OrderTaxLine;
use Shopper\Core\Models\Product;
use Shopper\Core\Models\WebhookDelivery;
use Shopper\Core\Models\WebhookEvent;
use Shopper\Core\Models\WebhookSubscription;

pest()->extend(Tests\Core\TestCase::class);

beforeEach(function (): void {
    Bus::fake([DeliverWebhookJob::class]);
});

describe('Webhook dispatch', function (): void {
    it('snapshots the event and queues one delivery per subscribed endpoint', function (): void {
        WebhookSubscription::factory()->create(['events' => ['order.paid']]);
        WebhookSubscription::factory()->create(['events' => ['order.paid', 'order.created']]);
        WebhookSubscription::factory()->create(['events' => ['product.created']]);

        $order = Order::factory()->create(['price_amount' => 5000]);

        event(new OrderPaid($order));

        $webhookEvent = WebhookEvent::query()->where('name', 'order.paid')->sole();

        expect($webhookEvent->payload['number'])->toBe($order->number)
            ->and($webhookEvent->payload['price_amount'])->toBe(5000)
            ->and(WebhookDelivery::query()->where('webhook_event_id', $webhookEvent->id)->count())->toBe(2);
    });

    it('delivers a refund as `order.refunded` with the locale and tax mode of the order', function (): void {
        WebhookSubscription::factory()->create(['events' => ['order.refunded']]);

        $order = Order::factory()->create(['locale' => 'fr', 'tax_inclusive' => true]);

        event(new OrderRefunded($order));

        $payload = WebhookEvent::query()->where('name', 'order.refunded')->sole()->payload;

        expect($payload['number'])->toBe($order->number)
            ->and($payload['locale'])->toBe('fr')
            ->and($payload['tax_inclusive'])->toBeTrue();
    });

    it('delivers a refund the provider took back as `order.refund_failed` with the payment status it fell back to', function (): void {
        WebhookSubscription::factory()->create(['events' => ['order.refund_failed']]);

        $order = Order::factory()->create(['payment_status' => PaymentStatus::Paid]);

        event(new OrderRefundFailed($order));

        $payload = WebhookEvent::query()->where('name', 'order.refund_failed')->sole()->payload;

        expect($payload['number'])->toBe($order->number)
            ->and($payload['payment_status'])->toBe(PaymentStatus::Paid->value);
    });

    it('does nothing when no subscription listens to the event', function (): void {
        WebhookSubscription::factory()->create(['events' => ['product.created']]);

        event(new OrderPaid(Order::factory()->create()));

        expect(WebhookEvent::query()->count())->toBe(0);
        Bus::assertNothingDispatched();
    });

    it('ignores inactive subscriptions', function (): void {
        WebhookSubscription::factory()->inactive()->create(['events' => ['order.paid']]);

        event(new OrderPaid(Order::factory()->create()));

        expect(WebhookDelivery::query()->count())->toBe(0);
    });

    it('queues deliveries again on a cache that refuses to unserialize models', function (): void {
        config(['cache.default' => 'array', 'cache.stores.array.serialize' => true, 'cache.serializable_classes' => false]);
        Cache::forgetDriver('array');

        WebhookSubscription::factory()->create(['events' => ['order.paid']]);

        event(new OrderPaid(Order::factory()->create()));
        event(new OrderPaid(Order::factory()->create()));

        expect(WebhookDelivery::query()->count())->toBe(2);
    });

    it('snapshots a deleted product so the delete webhook can still be delivered', function (): void {
        WebhookSubscription::factory()->create(['events' => ['product.deleted']]);

        $product = Product::factory()->standard()->create(['name' => 'Gone Soon']);
        $productId = $product->public_id;

        event(new ProductDeleted($product));

        $product->forceDelete();

        $webhookEvent = WebhookEvent::query()->sole();

        expect($webhookEvent->payload['name'])->toBe('Gone Soon')
            ->and($webhookEvent->payload['id'])->toBe($productId)
            ->and($webhookEvent->resource_id)->toBe($productId);
    });

    it('marks a delivery dispatch_failed when the queue rejects the push, without blocking the others', function (): void {
        WebhookSubscription::factory()->create(['events' => ['order.paid']]);
        WebhookSubscription::factory()->create(['events' => ['order.paid']]);

        $order = Order::factory()->create();

        $calls = 0;
        Bus::shouldReceive('dispatch')->andReturnUsing(function () use (&$calls): void {
            if (++$calls === 1) {
                throw new RuntimeException('queue unavailable');
            }
        });

        event(new OrderPaid($order));

        $statuses = WebhookDelivery::query()
            ->whereHas('event', fn ($query) => $query->where('name', 'order.paid'))
            ->orderBy('id')
            ->pluck('status');

        expect($statuses->count())->toBe(2)
            ->and($statuses[0])->toBe(Shopper\Core\Enum\WebhookDeliveryStatus::DispatchFailed)
            ->and($statuses[1])->toBe(Shopper\Core\Enum\WebhookDeliveryStatus::Pending);
    });

    it('stores the event payload encrypted at rest', function (): void {
        WebhookSubscription::factory()->create(['events' => ['order.paid']]);

        $order = Order::factory()->create();

        event(new OrderPaid($order));

        $webhookEvent = WebhookEvent::query()->where('name', 'order.paid')->sole();

        $raw = Illuminate\Support\Facades\DB::table(shopper_table('webhook_events'))
            ->where('id', $webhookEvent->id)
            ->value('payload');

        expect($raw)->not->toContain($order->number)
            ->and($webhookEvent->payload['number'])->toBe($order->number);
    });

    it('never ships auth material in a customer payload', function (): void {
        WebhookSubscription::factory()->create(['events' => ['customer.registered']]);

        $customer = Tests\Core\Stubs\User::factory()->create();

        event(new Shopper\Core\Events\Customers\CustomerRegistered($customer));

        $payload = WebhookEvent::query()->sole()->payload;

        expect($payload)->not->toHaveKey('password')
            ->not->toHaveKey('remember_token')
            ->not->toHaveKey('store_two_factor_secret');
    });

    it('carries the shipping tax and the carrier service of an order', function (): void {
        WebhookSubscription::factory()->create(['events' => ['order.paid']]);

        $order = Order::factory()->create([
            'shipping_carrier_id' => Carrier::factory()->create(['name' => 'Colissimo'])->id,
            'shipping_service_name' => 'Express 24h',
        ]);
        $item = OrderItem::factory()->create(['order_id' => $order->id]);

        foreach ([[$order, 167], [$item, 900]] as [$taxable, $amount]) {
            OrderTaxLine::query()->create([
                'taxable_type' => $taxable->getMorphClass(),
                'taxable_id' => $taxable->id,
                'code' => 'VAT',
                'name' => 'VAT 20%',
                'rate' => 20,
                'amount' => $amount,
            ]);
        }

        event(new OrderPaid($order));

        $payload = WebhookEvent::query()->where('name', 'order.paid')->sole()->payload;

        expect($payload['shipping_tax_total'])->toBe(167)
            ->and($payload['shipping_carrier_name'])->toBe('Colissimo')
            ->and($payload['shipping_service_name'])->toBe('Express 24h');
    });

    it('serializes an order and a shipment loaded in a batch under strict lazy loading', function (): void {
        WebhookSubscription::factory()->create(['events' => ['order.paid', 'shipment.delivered']]);

        $carrier = Carrier::factory()->create(['name' => 'Colissimo']);
        OrderShipping::factory()->count(2)->create(['carrier_id' => $carrier->id]);
        Order::query()->update(['shipping_carrier_id' => $carrier->id]);

        Model::preventLazyLoading();

        try {
            $shipment = OrderShipping::query()->with('order')->get()->first();

            event(new OrderPaid(Order::query()->get()->first()));
            event(new OrderShipmentDelivered($shipment->order, $shipment));
        } finally {
            Model::preventLazyLoading(false);
        }

        expect(WebhookEvent::query()->where('name', 'order.paid')->sole()->payload['shipping_carrier_name'])->toBe('Colissimo')
            ->and(WebhookEvent::query()->where('name', 'shipment.delivered')->sole()->payload['carrier'])->toBe('Colissimo');
    });

    it('serializes a shipment event from the shipment rather than its order', function (): void {
        WebhookSubscription::factory()->create(['events' => ['shipment.delivered']]);

        $shipment = OrderShipping::factory()->create(['tracking_number' => 'TRK-1']);

        event(new OrderShipmentDelivered($shipment->order, $shipment));

        $webhookEvent = WebhookEvent::query()->where('name', 'shipment.delivered')->sole();

        expect($webhookEvent->resource_type)->toBe($shipment->getMorphClass())
            ->and($webhookEvent->resource_id)->toBe($shipment->public_id)
            ->and($webhookEvent->payload['tracking_number'])->toBe('TRK-1')
            ->and($webhookEvent->payload['order_number'])->toBe($shipment->order->number)
            ->and($webhookEvent->payload)->not->toHaveKey('price_amount');
    });
})->group('core', 'webhooks');
