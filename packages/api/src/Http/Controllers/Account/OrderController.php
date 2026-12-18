<?php

declare(strict_types=1);

namespace Shopper\Api\Http\Controllers\Account;

use Illuminate\Http\Request;
use Shopper\Api\Concerns\BuildsApiQueries;
use Shopper\Api\Concerns\RespondsWithOrder;
use Shopper\Api\Http\Resources\JsonApiResource;
use Shopper\Api\Http\Resources\JsonApiResourceCollection;
use Shopper\Api\Http\Resources\OrderResource;
use Shopper\Api\Http\Resources\ProductResource;
use Shopper\Core\Models\Contracts\Product as ProductContract;
use Shopper\Core\Models\Order;

final class OrderController
{
    use BuildsApiQueries;
    use RespondsWithOrder;

    /**
     * List the customer's orders.
     *
     * A summary per order: number, statuses, totals. The detail endpoint is
     * where the addresses, payment method and shipments live.
     */
    public function index(Request $request): JsonApiResourceCollection
    {
        $query = $this->orderQuery()
            ->where('customer_id', $request->user()?->getAuthIdentifier());

        return OrderResource::collection(
            $this->paginated(OrderResource::class, $query, defaultSort: '-created_at')
        );
    }

    /**
     * Retrieve one of the customer's orders.
     *
     * The full order view: expand what the account page needs through
     * `include=items,shippingAddress,billingAddress,paymentMethod,shippings,shippings.events,refunds`.
     * Orders of other customers answer 404, indistinguishable from an order
     * that does not exist.
     */
    public function show(Request $request, string $orderId): JsonApiResource
    {
        $query = $this->orderQuery()
            ->where('customer_id', $request->user()?->getAuthIdentifier())
            ->where('public_id', $orderId);

        $this->applyPublicIncludes(OrderResource::class, $query);

        /** @var Order $order */
        $order = $query->firstOrFail();

        if ($order->allowsDownloads() && $order->relationLoaded('items')) {
            $product = resolve(ProductContract::class);

            $order->items->loadMorph('product', [
                $product::class => ProductResource::mediaEagerLoads($product),
            ]);
        }

        return OrderResource::make($order);
    }
}
