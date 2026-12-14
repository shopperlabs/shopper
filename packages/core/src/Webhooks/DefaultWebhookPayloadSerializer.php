<?php

declare(strict_types=1);

namespace Shopper\Core\Webhooks;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Shopper\Core\Contracts\WebhookPayloadSerializer;
use Shopper\Core\Models\Contracts\Order;
use Shopper\Core\Models\Contracts\OrderShipping;
use Shopper\Core\Models\Contracts\Product;

final class DefaultWebhookPayloadSerializer implements WebhookPayloadSerializer
{
    /**
     * Attribute-safelist serializer: every emitted field is listed
     * explicitly per resource type. Never spread `toArray()` here — model
     * attributes added later would silently leak to third-party endpoints.
     */
    public function serialize(object $event): array
    {
        $resource = $this->resourceOf($event);

        if (! $resource instanceof Model) {
            Log::warning('Webhook payload is empty: the event exposes no known resource. Register a serializer for it.', [
                'event' => $event::class,
            ]);

            return ['resource_type' => null, 'resource_id' => null, 'data' => []];
        }

        return [
            'resource_type' => $resource->getMorphClass(),
            'resource_id' => (string) ($resource->getAttribute('public_id') ?? $resource->getKey()),
            'data' => $this->dataFor($resource),
        ];
    }

    private function resourceOf(object $event): ?object
    {
        foreach (['shipment', 'order', 'product', 'customer', 'cart'] as $property) {
            if (property_exists($event, $property)) {
                return $event->{$property};
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function dataFor(Model $resource): array
    {
        return match (true) {
            $resource instanceof OrderShipping => $this->shipmentData($resource),
            $resource instanceof Order => $this->orderData($resource),
            $resource instanceof Product => $this->productData($resource),
            default => $this->genericData($resource),
        };
    }

    /**
     * @param  Model&OrderShipping  $shipment
     * @return array<string, mixed>
     */
    private function shipmentData(OrderShipping $shipment): array
    {
        $shipment->loadMissing(['order', 'carrier']);

        $order = $shipment->getAttribute('order');
        $carrier = $shipment->getAttribute('carrier');

        return [
            'id' => $shipment->getAttribute('public_id'),
            'order_id' => $order?->getAttribute('public_id'),
            'order_number' => $order?->getAttribute('number'),
            'status' => $shipment->getAttribute('status')?->value,
            'carrier' => $carrier?->getAttribute('name'),
            'carrier_driver' => $carrier?->getAttribute('driver'),
            'tracking_number' => $shipment->getAttribute('tracking_number'),
            'tracking_url' => $shipment->getAttribute('tracking_url'),
            'shipped_at' => $shipment->getAttribute('shipped_at')?->toIso8601String(),
            'received_at' => $shipment->getAttribute('received_at')?->toIso8601String(),
            'returned_at' => $shipment->getAttribute('returned_at')?->toIso8601String(),
        ];
    }

    /**
     * @param  Model&Order  $order
     * @return array<string, mixed>
     */
    private function orderData(Order $order): array
    {
        $order->loadMissing('shippingCarrier');

        return [
            'id' => $order->getAttribute('public_id'),
            'number' => $order->getAttribute('number'),
            'status' => $order->getAttribute('status')?->value,
            'payment_status' => $order->getAttribute('payment_status')?->value,
            'shipping_status' => $order->getAttribute('shipping_status')?->value,
            'price_amount' => $order->getAttribute('price_amount'),
            'tax_amount' => $order->getAttribute('tax_amount'),
            'tax_inclusive' => $order->getAttribute('tax_inclusive'),
            'shipping_amount' => $order->getAttribute('shipping_amount'),
            'shipping_tax_total' => (int) $order->taxLines()->sum('amount'),
            'shipping_carrier_name' => $order->getAttribute('shippingCarrier')?->getAttribute('name'),
            'shipping_service_name' => $order->getAttribute('shipping_service_name'),
            'currency_code' => $order->getAttribute('currency_code'),
            'locale' => $order->getAttribute('locale'),
            'email' => $order->getAttribute('email'),
            'created_at' => $order->getAttribute('created_at')?->toIso8601String(),
        ];
    }

    /**
     * @param  Model&Product  $product
     * @return array<string, mixed>
     */
    private function productData(Product $product): array
    {
        return [
            'id' => $product->getAttribute('public_id'),
            'name' => $product->getAttribute('name'),
            'slug' => $product->getAttribute('slug'),
            'sku' => $product->getAttribute('sku'),
            'type' => $product->getAttribute('type')?->value,
            'is_visible' => $product->getAttribute('is_visible'),
            'published_at' => $product->getAttribute('published_at')?->toIso8601String(),
            'updated_at' => $product->getAttribute('updated_at')?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function genericData(Model $resource): array
    {
        return array_filter([
            'id' => $resource->getAttribute('public_id') ?? $resource->getKey(),
            'email' => $resource->getAttribute('email'),
            'first_name' => $resource->getAttribute('first_name'),
            'last_name' => $resource->getAttribute('last_name'),
            'created_at' => $resource->getAttribute('created_at')?->toIso8601String(),
        ], fn (mixed $value): bool => $value !== null);
    }
}
