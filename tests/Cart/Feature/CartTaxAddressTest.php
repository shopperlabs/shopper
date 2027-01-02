<?php

declare(strict_types=1);

use Shopper\Cart\CartManager;
use Shopper\Cart\Models\Cart;
use Shopper\Core\Enum\AddressType;
use Shopper\Core\Enum\ProductType;
use Shopper\Core\Models\Country;
use Shopper\Core\Models\Currency;
use Shopper\Core\Models\Inventory;
use Shopper\Core\Models\Product;
use Shopper\Core\Models\TaxRate;
use Shopper\Core\Models\TaxZone;

pest()->extend(Tests\Cart\TestCase::class);

function taxedCountry(string $code, float $rate, bool $inclusive): Country
{
    $country = Country::query()->where('cca2', $code)->first() ?? Country::factory()->create(['cca2' => $code]);
    $zone = TaxZone::factory()->create(['country_id' => $country->id, 'is_tax_inclusive' => $inclusive]);

    TaxRate::factory()->create(['tax_zone_id' => $zone->id, 'rate' => $rate, 'is_default' => true]);

    return $country;
}

function taxAddressIn(Country $country): array
{
    return [
        'first_name' => 'Jane',
        'last_name' => 'Doe',
        'address_1' => '1 Main Street',
        'city' => 'Springfield',
        'postal_code' => '10001',
        'country_id' => $country->id,
    ];
}

beforeEach(function (): void {
    setupCurrencies();

    $currency = Currency::query()->where('code', 'USD')->first();

    $this->cartManager = resolve(CartManager::class);
    $this->cart = Cart::factory()->create(['currency_code' => 'USD']);
    $this->us = taxedCountry('US', 10.0, inclusive: false);
    $this->fr = taxedCountry('FR', 20.0, inclusive: true);

    $this->physical = Product::factory()->standard()->create();
    $this->physical->mutateStock(Inventory::factory()->create()->id, 10);
    $this->digital = Product::factory()->virtual()->create();

    foreach ([$this->physical, $this->digital] as $product) {
        $product->prices()->create(['amount' => 2500, 'currency_id' => $currency->id]);
        $product->load('prices');
    }
});

it('taxes a cart that does not ship in the zone of its billing address', function (): void {
    $this->cartManager->add($this->cart, $this->digital);
    $this->cartManager->addAddress($this->cart, AddressType::Shipping, taxAddressIn($this->us));
    $this->cartManager->addAddress($this->cart, AddressType::Billing, taxAddressIn($this->fr));

    $context = $this->cartManager->calculate($this->cart->refresh());

    expect($context->taxInclusive)->toBeTrue()
        ->and($context->taxTotal)->toBe(417)
        ->and($context->total)->toBe(2500);
});

it('leaves a cart that does not ship untaxed until it has a billing address', function (): void {
    $this->cartManager->add($this->cart, $this->digital);
    $this->cartManager->addAddress($this->cart, AddressType::Shipping, taxAddressIn($this->us));

    $context = $this->cartManager->calculate($this->cart->refresh());

    expect($context->taxTotal)->toBe(0)
        ->and($context->total)->toBe(2500);
});

it('taxes every line of a cart that ships in the zone of its shipping address', function (): void {
    $this->cartManager->add($this->cart, $this->physical);
    $this->cartManager->add($this->cart, $this->digital);
    $this->cartManager->addAddress($this->cart, AddressType::Shipping, taxAddressIn($this->us));
    $this->cartManager->addAddress($this->cart, AddressType::Billing, taxAddressIn($this->fr));

    $context = $this->cartManager->calculate($this->cart->refresh());

    expect($context->taxInclusive)->toBeFalse()
        ->and($context->taxTotal)->toBe(500)
        ->and($context->total)->toBe(5500);
});

it('leaves a cart that ships untaxed until it has a shipping address', function (): void {
    $this->cartManager->add($this->cart, $this->physical);
    $this->cartManager->addAddress($this->cart, AddressType::Billing, taxAddressIn($this->us));

    $context = $this->cartManager->calculate($this->cart->refresh());

    expect($context->taxTotal)->toBe(0)
        ->and($context->total)->toBe(2500);
});

it('reads the tax mode of the billing zone from the cached totals of a cart that does not ship', function (): void {
    $this->cartManager->add($this->cart, $this->digital);
    $this->cartManager->addAddress($this->cart, AddressType::Shipping, taxAddressIn($this->us));
    $this->cartManager->addAddress($this->cart, AddressType::Billing, taxAddressIn($this->fr));
    $this->cartManager->calculate($this->cart->refresh());

    $context = $this->cartManager->totals(Cart::query()->findOrFail($this->cart->id));

    expect($context->taxInclusive)->toBeTrue()
        ->and($context->taxTotal)->toBe(417)
        ->and($context->total)->toBe(2500);
});

it('taxes the cart at its current address again once its payment session is forgotten', function (): void {
    $this->cartManager->add($this->cart, $this->physical);
    $this->cartManager->addAddress($this->cart, AddressType::Shipping, taxAddressIn($this->us));
    $this->cartManager->addAddress($this->cart, AddressType::Billing, taxAddressIn($this->fr));
    $this->cartManager->calculate($this->cart->refresh());
    $this->cartManager->setPaymentSession($this->cart, [
        'driver' => 'stripe', 'reference' => 'pi_1', 'amount' => 2750, 'currency' => 'USD', 'tax_inclusive' => false, 'tax_address' => 'shipping',
    ]);
    $this->physical->update(['type' => ProductType::Virtual]);

    $this->cartManager->setPaymentSession($this->cart, null);
    $context = $this->cartManager->totals(Cart::query()->findOrFail($this->cart->id));

    expect($context->taxInclusive)->toBeTrue()
        ->and($context->taxTotal)->toBe(417)
        ->and($context->total)->toBe(2500);
});
