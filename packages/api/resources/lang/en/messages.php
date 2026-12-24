<?php

declare(strict_types=1);

return [

    'cart' => [
        'empty' => 'The cart is empty.',
        'nothing_to_collect' => 'The cart has no amount to collect.',
        'no_zone' => 'The cart has no shipping zone, so no shipping option applies to it.',
        'email_required' => 'Provide an email address before completing the cart.',
        'billing_address_required' => 'Set a billing address on the cart before checking out: it sets the taxes of a cart that does not ship.',
        'metadata_invalid' => 'The metadata must be JSON without NUL characters.',
        'metadata_too_large' => 'The metadata payload is too large.',
    ],

    'purchasable' => [
        'not_available' => 'This product is not available for purchase.',
        'sold_through_variants' => 'This product is sold through its variants, add one of them instead.',
        'missing_price' => 'This product has no price for the :currency currency.',
    ],

    'shipping' => [
        'method_required' => 'Set a shipping method on the cart before checking out.',
        'address_required' => 'Set a shipping address on the cart before checking out.',
        'option_not_available' => 'This shipping option is not available for the cart.',
        'option_gone' => 'The selected shipping option is no longer available.',
        'price_changed' => 'The shipping price changed since it was selected. Set the shipping method again to confirm the new price.',
        'origin_missing' => 'Live carrier rates are unavailable: no inventory location can act as the shipment origin.',
        'carrier_unavailable' => 'Rates from ":carrier" are temporarily unavailable.',
        'currency_mismatch' => 'Options priced in :currency were removed: the cart is priced in :cart_currency.',
        'outside_zone' => 'The shipping address is outside the cart zone. Choose the zone of its country.',
        'provider_unavailable' => 'Rates from the selected carrier are temporarily unavailable. Try again in a moment.',
    ],

    'payment' => [
        'method_required' => 'Set a payment method on the cart before completing it.',
        'method_required_for_session' => 'Set a payment method on the cart before opening a payment session.',
        'method_not_available' => 'This payment method is not available for the cart.',
        'method_not_configured' => 'The ":method" payment method is not configured. Choose another payment method.',
        'provider_unavailable' => 'The payment provider could not open the payment session. Try again in a moment.',
        'session_mismatch' => 'The payment session no longer matches the cart total. Create a new payment session and try again.',
        'session_in_progress' => 'Another request is opening the payment session for this cart. Try again in a moment.',
        'session_required' => 'Open a payment session before completing the cart.',
        'released' => 'Part of the cart went out of stock before the order could be placed. The payment was given back: update the cart and pay again.',
    ],

    'order' => [
        'restricted_includes' => 'Only `items` can be included on the order confirmation lookup. Use the account order endpoint for the full order.',
        'files_unavailable' => 'The files of this order are available once it is paid.',
    ],

    'catalog' => [
        'unknown_currency' => 'The ":code" currency is unknown or not enabled on this shop.',
        'no_currency' => 'Price sorting and filtering need a configured currency on the shop.',
        'filter_too_wide' => 'A filter accepts at most :max values.',
    ],

    'promotion' => [
        'not_found' => 'This promotion code is invalid.',
        'not_applicable' => 'This promotion code does not apply to your cart.',
    ],

];
