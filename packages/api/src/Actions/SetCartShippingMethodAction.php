<?php

declare(strict_types=1);

namespace Shopper\Api\Actions;

use Shopper\Api\Support\ShippingOption;
use Shopper\Cart\CartManager;
use Shopper\Cart\Models\Cart;
use Shopper\Http\Enum\ErrorCode;
use Shopper\Http\Exceptions\ApiValidationException;

final readonly class SetCartShippingMethodAction
{
    public function __construct(
        private GetCartShippingOptionsAction $shippingOptions,
        private CartManager $cartManager,
    ) {}

    /**
     * Bind a delivery choice to the cart from its composite option id. The
     * option is re-quoted server-side so the stored amount is always a price
     * the carrier actually offered, never a value the client sent.
     */
    public function execute(Cart $cart, string $optionId): void
    {
        $this->cartManager->withPaymentSessionLock($cart, function () use ($cart, $optionId): void {
            $cart->unsetRelations()->refresh()->load(['zone.currency', 'zone.carriers', 'lines.purchasable', 'addresses.country']);

            ['options' => $options, 'unavailable_carriers' => $unavailableCarriers] = $this->shippingOptions->execute($cart);

            /** @var ShippingOption|null $option */
            $option = $options->first(
                fn (ShippingOption $option): bool => $option->id() === $optionId,
            );

            if (! $option) {
                $this->shippingOptions->guardCarrierOutage($optionId, $unavailableCarriers);

                throw ApiValidationException::withCode(ErrorCode::ShippingOptionUnavailable, [
                    'option_id' => __('shopper-api::messages.shipping.option_not_available'),
                ]);
            }

            $this->cartManager->setShippingMethod($cart, $option->id(), $option->rate->amount, $option->rate->serviceName);
        });
    }
}
