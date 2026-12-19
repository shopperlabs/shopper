<?php

declare(strict_types=1);

namespace Shopper\Api\Http\Resources;

use Illuminate\Http\Request;
use Shopper\Core\Models\Order;
use Shopper\Payment\Services\PaymentProcessingService;
use Spatie\QueryBuilder\AllowedFilter;

/**
 * @mixin Order
 */
class OrderResource extends JsonApiResource
{
    public static function filters(): array
    {
        return [
            AllowedFilter::exact('status'),
        ];
    }

    public static function sorts(): array
    {
        return [
            'created_at',
        ];
    }

    public static function includes(): array
    {
        return [
            'items',
            'shippingAddress',
            'billingAddress',
            'paymentMethod',
            'shippings',
            'shippings.events',
            'refunds',
        ];
    }

    public static function includeLoads(): array
    {
        return [
            'shippings' => ['shippings.carrier'],
        ];
    }

    final public function toType(Request $request): string
    {
        return 'orders';
    }

    public function toAttributes(Request $request): array
    {
        return [
            'number' => $this->number,
            'status' => $this->status->value,
            'payment_status' => $this->payment_status->value,
            'amount_due' => resolve(PaymentProcessingService::class)->amountDue($this->resource),
            'shipping_status' => $this->shipping_status->value,
            'total' => (int) $this->resource->getAttribute('items_total'),
            'tax_amount' => $this->tax_amount,
            'tax_inclusive' => $this->tax_inclusive,
            'shipping_amount' => $this->shipping_amount,
            'shipping_tax_total' => (int) $this->resource->getAttribute('shipping_tax_total'),
            'shipping_carrier_name' => $this->resource->getAttribute('shipping_carrier_name'),
            'shipping_service_name' => $this->shipping_service_name,
            'price_amount' => $this->price_amount,
            'currency_code' => $this->currency_code,
            // the buyer email is only exposed to the authenticated owner.
            'email' => $this->customer_id !== null && $this->customer_id === $request->user('sanctum')?->getAuthIdentifier()
                ? $this->email
                : null,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }

    public function toRelationships(Request $request): array
    {
        return [
            'items' => OrderItemResource::class,
            'shippingAddress' => OrderAddressResource::class,
            'billingAddress' => OrderAddressResource::class,
            'paymentMethod' => PaymentMethodResource::class,
            'shippings' => OrderShippingResource::class,
            'refunds' => OrderRefundResource::class,
        ];
    }
}
