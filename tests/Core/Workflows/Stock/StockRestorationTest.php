<?php

declare(strict_types=1);

use Shopper\Core\Actions\RecordShipmentEventAction;
use Shopper\Core\Contracts\StockReserver;
use Shopper\Core\Enum\FulfillmentStatus;
use Shopper\Core\Enum\OrderStatus;
use Shopper\Core\Enum\PaymentStatus;
use Shopper\Core\Enum\ShipmentStatus;
use Shopper\Core\Enum\ShippingStatus;
use Shopper\Core\Events\Orders\OrderArchived;
use Shopper\Core\Events\Orders\OrderCancelled;
use Shopper\Core\Listeners\Orders\RestoreOrderStockListener;
use Shopper\Core\Models\Inventory;
use Shopper\Core\Models\Order;
use Shopper\Core\Models\OrderItem;
use Shopper\Core\Models\OrderShipping;
use Shopper\Core\Models\Product;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Core\TestCase::class);

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    $this->inventory = Inventory::factory()->create([
        'is_default' => true,
        'priority' => 0,
    ]);

    $this->product = Product::factory()->standard()->create();
    $this->product->mutateStock($this->inventory->id, 50, event: 'Initial');

    $this->order = Order::factory()->create([
        'customer_id' => $this->user->id,
        'status' => OrderStatus::New,
        'payment_status' => PaymentStatus::Pending,
        'shipping_status' => ShippingStatus::Unfulfilled,
    ]);

    $this->reserver = resolve(StockReserver::class);
});

describe('StockRestorationTest', function (): void {
    it('restores stock when an order is cancelled', function (): void {
        OrderItem::factory()->create([
            'order_id' => $this->order->id,
            'product_type' => $this->product->getMorphClass(),
            'product_id' => $this->product->id,
            'quantity' => 8,
        ]);

        $this->reserver->reserve($this->product, 8, $this->order, $this->user->id);

        expect($this->product->getStock())->toBe(42);

        $this->order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now()]);

        $restoreListener = resolve(RestoreOrderStockListener::class);
        $restoreListener->handle(new OrderCancelled($this->order));

        expect($this->product->getStock())->toBe(50);
    });

    it('restores stock when the OrderCancelled event is dispatched', function (): void {
        OrderItem::factory()->create([
            'order_id' => $this->order->id,
            'product_type' => $this->product->getMorphClass(),
            'product_id' => $this->product->id,
            'quantity' => 8,
        ]);

        $this->reserver->reserve($this->product, 8, $this->order, $this->user->id);
        expect($this->product->getStock())->toBe(42);

        $this->order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now()]);

        // Proves the listener is wired to the event, not just correct in isolation.
        event(new OrderCancelled($this->order));

        expect($this->product->getStock())->toBe(50);
    });

    it('keeps the stock of items that left the warehouse when the order is cancelled', function (FulfillmentStatus $status): void {
        $shipped = Product::factory()->standard()->create();
        $shipped->mutateStock($this->inventory->id, 20, event: 'Initial');

        OrderItem::factory()->create([
            'order_id' => $this->order->id,
            'product_type' => $this->product->getMorphClass(),
            'product_id' => $this->product->id,
            'quantity' => 8,
        ]);

        OrderItem::factory()->create([
            'order_id' => $this->order->id,
            'product_type' => $shipped->getMorphClass(),
            'product_id' => $shipped->id,
            'quantity' => 5,
            'fulfillment_status' => $status,
        ]);

        $this->reserver->reserve($this->product, 8, $this->order, $this->user->id);
        $this->reserver->reserve($shipped, 5, $this->order, $this->user->id);

        $this->order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now()]);

        event(new OrderCancelled($this->order));

        expect($this->product->getStock())->toBe(50)
            ->and($shipped->getStock())->toBe(15);
    })->with([FulfillmentStatus::Shipped, FulfillmentStatus::Delivered]);

    it('restores the stock of a cancelled order once its shipped parcel is returned', function (): void {
        $shipment = OrderShipping::query()->create(['order_id' => $this->order->id, 'status' => ShipmentStatus::Pending]);

        OrderItem::factory()->create([
            'order_id' => $this->order->id,
            'order_shipping_id' => $shipment->id,
            'product_type' => $this->product->getMorphClass(),
            'product_id' => $this->product->id,
            'quantity' => 8,
        ]);

        $this->reserver->reserve($this->product, 8, $this->order, $this->user->id);

        $shipments = new RecordShipmentEventAction;
        $shipments->execute($shipment, ShipmentStatus::PickedUp);

        $this->order->refresh()->transitionTo(OrderStatus::Cancelled);
        event(new OrderCancelled($this->order));

        expect($this->product->getStock())->toBe(42);

        $shipments->execute($shipment->refresh(), ShipmentStatus::Returned);

        expect($this->product->getStock())->toBe(50);
    });

    it('takes the stock back when the carrier picks up a cancelled order', function (): void {
        $shipment = OrderShipping::query()->create(['order_id' => $this->order->id, 'status' => ShipmentStatus::Pending]);

        OrderItem::factory()->create([
            'order_id' => $this->order->id,
            'order_shipping_id' => $shipment->id,
            'product_type' => $this->product->getMorphClass(),
            'product_id' => $this->product->id,
            'quantity' => 8,
        ]);

        $this->reserver->reserve($this->product, 8, $this->order, $this->user->id);

        $this->order->transitionTo(OrderStatus::Cancelled);
        event(new OrderCancelled($this->order));

        expect($this->product->getStock())->toBe(50);

        $shipments = new RecordShipmentEventAction;
        $shipments->execute($shipment, ShipmentStatus::PickedUp, fromCarrier: true);
        $shipments->execute($shipment->refresh(), ShipmentStatus::InTransit, fromCarrier: true);

        expect($this->product->getStock())->toBe(42);

        $shipments->execute($shipment->refresh(), ShipmentStatus::Returned, fromCarrier: true);

        expect($this->product->getStock())->toBe(50);
    });

    it('restores the stock of the items an archived order has not shipped or got back', function (FulfillmentStatus $status, ShippingStatus $shippingStatus, int $stock): void {
        $handled = Product::factory()->standard()->create();
        $handled->mutateStock($this->inventory->id, 20, event: 'Initial');

        OrderItem::factory()->create([
            'order_id' => $this->order->id,
            'product_type' => $handled->getMorphClass(),
            'product_id' => $handled->id,
            'quantity' => 5,
            'fulfillment_status' => $status,
        ]);

        OrderItem::factory()->create([
            'order_id' => $this->order->id,
            'product_type' => $this->product->getMorphClass(),
            'product_id' => $this->product->id,
            'quantity' => 8,
        ]);

        $this->reserver->reserve($handled, 5, $this->order, $this->user->id);
        $this->reserver->reserve($this->product, 8, $this->order, $this->user->id);

        $this->order->update(['shipping_status' => $shippingStatus]);
        $this->order->transitionTo(OrderStatus::Archived);
        event(new OrderArchived($this->order));

        expect($this->product->getStock())->toBe(50)
            ->and($handled->getStock())->toBe($stock)
            ->and($this->order->cancelled_at)->toBeNull();
    })->with([
        'an item delivered' => [FulfillmentStatus::Delivered, ShippingStatus::PartiallyDelivered, 15],
        'an item returned' => [FulfillmentStatus::Cancelled, ShippingStatus::PartiallyReturned, 20],
    ]);

    it('takes the stock back when the carrier picks up an archived order', function (): void {
        $shipment = OrderShipping::query()->create(['order_id' => $this->order->id, 'status' => ShipmentStatus::Pending]);

        OrderItem::factory()->create([
            'order_id' => $this->order->id,
            'order_shipping_id' => $shipment->id,
            'product_type' => $this->product->getMorphClass(),
            'product_id' => $this->product->id,
            'quantity' => 8,
        ]);

        $this->reserver->reserve($this->product, 8, $this->order, $this->user->id);

        $this->order->update(['shipping_status' => ShippingStatus::PartiallyDelivered]);
        $this->order->transitionTo(OrderStatus::Archived);
        event(new OrderArchived($this->order));

        expect($this->product->getStock())->toBe(50)
            ->and($this->order->cancelled_at)->toBeNull();

        $shipments = new RecordShipmentEventAction;
        $shipments->execute($shipment, ShipmentStatus::PickedUp, fromCarrier: true);
        $shipments->execute($shipment->refresh(), ShipmentStatus::InTransit, fromCarrier: true);

        expect($this->product->getStock())->toBe(42);
    });

    it('leaves the stock of an order that is not cancelled to its shipments', function (): void {
        $shipped = Product::factory()->standard()->create();
        $shipped->mutateStock($this->inventory->id, 20, event: 'Initial');

        $shipment = OrderShipping::query()->create(['order_id' => $this->order->id, 'status' => ShipmentStatus::Pending]);

        OrderItem::factory()->create([
            'order_id' => $this->order->id,
            'order_shipping_id' => $shipment->id,
            'product_type' => $shipped->getMorphClass(),
            'product_id' => $shipped->id,
            'quantity' => 5,
        ]);

        OrderItem::factory()->create([
            'order_id' => $this->order->id,
            'product_type' => $this->product->getMorphClass(),
            'product_id' => $this->product->id,
            'quantity' => 8,
        ]);

        $this->reserver->reserve($shipped, 5, $this->order, $this->user->id);
        $this->reserver->reserve($this->product, 8, $this->order, $this->user->id);

        (new RecordShipmentEventAction)->execute($shipment, ShipmentStatus::PickedUp, fromCarrier: true);

        expect($shipped->getStock())->toBe(15)
            ->and($this->product->getStock())->toBe(42);
    });

    it('restores stock for all items in a cancelled order', function (): void {
        $productA = Product::factory()->standard()->create();
        $productA->mutateStock($this->inventory->id, 30, event: 'Initial');

        $productB = Product::factory()->standard()->create();
        $productB->mutateStock($this->inventory->id, 15, event: 'Initial');

        OrderItem::factory()->create([
            'order_id' => $this->order->id,
            'product_type' => $productA->getMorphClass(),
            'product_id' => $productA->id,
            'quantity' => 5,
        ]);

        OrderItem::factory()->create([
            'order_id' => $this->order->id,
            'product_type' => $productB->getMorphClass(),
            'product_id' => $productB->id,
            'quantity' => 10,
        ]);

        $this->reserver->reserve($productA, 5, $this->order, $this->user->id);
        $this->reserver->reserve($productB, 10, $this->order, $this->user->id);

        expect($productA->getStock())->toBe(25)
            ->and($productB->getStock())->toBe(5);

        $this->order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now()]);

        $restoreListener = resolve(RestoreOrderStockListener::class);
        $restoreListener->handle(new OrderCancelled($this->order));

        expect($productA->getStock())->toBe(30)
            ->and($productB->getStock())->toBe(15);
    });

    it('creates restoration `InventoryHistory` records with order reference', function (): void {
        OrderItem::factory()->create([
            'order_id' => $this->order->id,
            'product_type' => $this->product->getMorphClass(),
            'product_id' => $this->product->id,
            'quantity' => 6,
        ]);

        $this->reserver->reserve($this->product, 6, $this->order, $this->user->id);

        $this->order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now()]);

        $restoreListener = resolve(RestoreOrderStockListener::class);
        $restoreListener->handle(new OrderCancelled($this->order));

        $histories = $this->product->inventoryHistories()
            ->where('reference_type', $this->order->getMorphClass())
            ->where('reference_id', $this->order->id)
            ->orderBy('id')
            ->get();

        // One reservation (-6) by the customer + one system restoration (+6)
        expect($histories)->toHaveCount(2)
            ->and($histories[0]->quantity)->toBe(-6)
            ->and($histories[0]->user_id)->toBe($this->user->id)
            ->and($histories[1]->quantity)->toBe(6)
            ->and($histories[1]->user_id)->toBeNull();
    });

    it('restores stock to the correct inventories after a split reservation is cancelled', function (): void {
        $lyon = Inventory::factory()->create(['priority' => 0, 'is_default' => true]);
        $paris = Inventory::factory()->create(['priority' => 1, 'is_default' => false]);

        $product = Product::factory()->standard()->create();
        $product->mutateStock($lyon->id, 2, event: 'Initial');
        $product->mutateStock($paris->id, 3, event: 'Initial');

        $order = Order::factory()->create([
            'customer_id' => $this->user->id,
            'status' => OrderStatus::New,
            'payment_status' => PaymentStatus::Pending,
            'shipping_status' => ShippingStatus::Unfulfilled,
        ]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_type' => $product->getMorphClass(),
            'product_id' => $product->id,
            'quantity' => 4,
        ]);

        // Reserve — should split: Lyon=2, Paris=2
        $this->reserver->reserve($product, 4, $order, $this->user->id);

        expect($product->stockInventory($lyon->id))->toBe(0)
            ->and($product->stockInventory($paris->id))->toBe(1);

        // Cancel — should restore to the same inventories
        $order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now()]);

        $restoreListener = resolve(RestoreOrderStockListener::class);
        $restoreListener->handle(new OrderCancelled($order));

        expect($product->stockInventory($lyon->id))->toBe(2)
            ->and($product->stockInventory($paris->id))->toBe(3);
    });
})->group('workflows', 'stock-allocation');
