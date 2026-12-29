<?php

declare(strict_types=1);

namespace Shopper\Cart\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Shopper\Cart\CartManager;
use Shopper\Cart\Events\CartCompleted;
use Shopper\Cart\Exceptions\CartCompletedException;
use Shopper\Cart\Exceptions\DiscountLimitReachedException;
use Shopper\Cart\Exceptions\InsufficientStockException;
use Shopper\Cart\Models\Cart;
use Shopper\Cart\Models\CartAddress;
use Shopper\Core\Actions\CreateOrderTaxLinesAction;
use Shopper\Core\Contracts\StockReserver;
use Shopper\Core\Models\Contracts\Order as OrderContract;
use Shopper\Core\Models\Contracts\ProductVariant;
use Shopper\Core\Models\Contracts\Stockable;
use Shopper\Core\Models\Discount;
use Shopper\Core\Models\Order;
use Shopper\Core\Models\OrderAddress;
use Shopper\Core\Models\ProductVariant as ProductVariantModel;

final readonly class CreateOrderFromCartAction
{
    public function __construct(
        private CartManager $cartManager,
        private CreateOrderTaxLinesAction $createOrderTaxLines,
        private StockReserver $stockReserver,
    ) {}

    public function execute(Cart $cart): Order
    {
        return DB::transaction(function () use ($cart): Order {
            /** @var Cart $cart */
            $cart = Cart::query()->lockForUpdate()->findOrFail($cart->id);

            if ($cart->isCompleted()) {
                throw new CartCompletedException;
            }

            $discount = $this->lockDiscount($cart);

            $context = $this->cartManager->calculate($cart);

            // After the calculation: counting the last allowed use first would make
            // the validator see the limit as reached and drop the discount.
            if ($discount !== null) {
                $this->countDiscountUse($discount);
            }

            $shippingAddress = $this->createOrderAddress($cart->shippingAddress(), $cart->customer_id);
            $billingAddress = $this->createOrderAddress($cart->billingAddress(), $cart->customer_id);

            $order = resolve(OrderContract::class)::query()->create([
                'number' => generate_number(),
                'price_amount' => $context->total,
                'tax_amount' => $context->taxTotal,
                'currency_code' => $cart->currency_code,
                'customer_id' => $cart->customer_id,
                'channel_id' => $cart->channel_id,
                'zone_id' => $cart->zone_id,
                'shipping_address_id' => $shippingAddress?->id,
                'billing_address_id' => $billingAddress?->id,
                'discount_id' => $discount?->id,
                'discount_code' => $discount?->code,
                'discount_type' => $discount?->type->value,
                'discount_value_at_apply' => $discount?->value,
                'discount_currency_code' => $discount !== null ? $cart->currency_code : null,
            ]);

            $cart->lines->loadMorph('purchasable', [
                ProductVariantModel::class => ['product'],
            ]);

            foreach ($cart->lines as $line) {
                $discountAmount = $line->adjustments->sum('amount');
                $purchasable = $line->purchasable;

                $order->items()->create([
                    'name' => $this->resolveItemName($purchasable),
                    'sku' => $purchasable->sku ?? '',
                    'quantity' => $line->quantity,
                    'unit_price_amount' => $line->unit_price_amount,
                    'discount_amount' => $discountAmount,
                    'product_type' => $line->purchasable_type,
                    'product_id' => $line->purchasable_id,
                ]);

                if ($purchasable instanceof Stockable && $purchasable->tracksInventory()) {
                    $reserved = $this->stockReserver->reserve(
                        $purchasable,
                        $line->quantity,
                        $order,
                        $cart->customer_id,
                    );

                    if ($reserved < $line->quantity) {
                        throw new InsufficientStockException($purchasable, $reserved, $line->quantity);
                    }
                }
            }

            $this->createOrderTaxLines->execute($order);

            $order->refresh();

            $cart->update(['completed_at' => now()]);

            CartCompleted::dispatch($cart, $order);

            return $order;
        });
    }

    private function lockDiscount(Cart $cart): ?Discount
    {
        if (! $cart->coupon_code) {
            return null;
        }

        $discount = Discount::query()
            ->where('code', $cart->coupon_code)
            ->lockForUpdate()
            ->first();

        if ($discount === null) {
            return null;
        }

        if ($discount->usage_limit_per_user) {
            if ($cart->customer_id === null) {
                throw DiscountLimitReachedException::perUser($discount->code);
            }

            $alreadyRedeemed = resolve(OrderContract::class)::query()
                ->where('discount_id', $discount->id)
                ->where('customer_id', $cart->customer_id)
                ->exists();

            if ($alreadyRedeemed) {
                throw DiscountLimitReachedException::perUser($discount->code);
            }
        }

        return $discount;
    }

    private function countDiscountUse(Discount $discount): void
    {
        $affected = Discount::query()
            ->whereKey($discount->id)
            ->where(function ($query): void {
                $query->whereNull('usage_limit')
                    ->orWhereColumn('total_use', '<', 'usage_limit');
            })
            ->increment('total_use');

        if ($affected === 0) {
            throw DiscountLimitReachedException::global($discount->code);
        }
    }

    private function resolveItemName(Model $purchasable): string
    {
        if ($purchasable instanceof ProductVariant) {
            $productName = $purchasable->product?->name;

            return $productName
                ? $productName.' / '.$purchasable->name
                : $purchasable->name ?? '';
        }

        return $purchasable->name ?? '';
    }

    private function createOrderAddress(?CartAddress $cartAddress, ?int $customerId): ?OrderAddress
    {
        if (! $cartAddress) {
            return null;
        }

        return OrderAddress::query()->create([
            'customer_id' => $customerId,
            'first_name' => $cartAddress->first_name,
            'last_name' => $cartAddress->last_name,
            'company' => $cartAddress->company,
            'street_address' => $cartAddress->address_1,
            'street_address_plus' => $cartAddress->address_2,
            'city' => $cartAddress->city,
            'state' => $cartAddress->state,
            'postal_code' => $cartAddress->postal_code,
            'phone' => $cartAddress->phone,
            'country_name' => $cartAddress->country?->name,
        ]);
    }
}
