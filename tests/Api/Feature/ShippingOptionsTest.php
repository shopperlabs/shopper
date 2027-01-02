<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Shopper\Cart\CartManager;
use Shopper\Cart\Models\Cart;
use Shopper\Core\Enum\AddressType;
use Shopper\Core\Models\Carrier;
use Shopper\Core\Models\CarrierOption;
use Shopper\Core\Models\Country;
use Shopper\Core\Models\Inventory;
use Shopper\Core\Models\Order;
use Shopper\Core\Models\PaymentMethod;
use Shopper\Core\Models\Product;
use Shopper\Core\Models\Zone;
use Shopper\Payment\Facades\Payment;
use Shopper\Shipping\DataTransferObjects\ShippingRate;
use Shopper\Shipping\Facades\Shipping;
use Tests\Api\Stubs\FakePaymentDriver;
use Tests\Api\Stubs\FakeShippingDriver;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Api\TestCase::class);

function createCartWithLine(Zone $zone, Product $product, int $quantity = 1): Cart
{
    $cart = Cart::factory()->create([
        'currency_code' => 'USD',
        'zone_id' => $zone->id,
    ]);

    $cart->lines()->create([
        'purchasable_type' => $product->getMorphClass(),
        'purchasable_id' => $product->id,
        'quantity' => $quantity,
        'unit_price_amount' => 2500,
    ]);

    return $cart;
}

function addShippingAddress(Cart $cart, Country $country): void
{
    $cart->addresses()->create([
        'type' => AddressType::Shipping,
        'first_name' => 'John',
        'last_name' => 'Doe',
        'address_1' => '1 Main Street',
        'city' => 'New York',
        'postal_code' => '10001',
        'country_id' => $country->id,
    ]);
}

function registerFakeCarrier(Zone $zone, FakeShippingDriver $driver): Carrier
{
    Shipping::extend('fake', fn (): FakeShippingDriver => $driver);

    $carrier = Carrier::factory()->create([
        'name' => 'Fake Carrier',
        'slug' => 'fake-carrier',
        'driver' => 'fake',
        'is_enabled' => true,
    ]);

    $zone->carriers()->attach($carrier);

    return $carrier;
}

beforeEach(function (): void {
    setupCurrencies();

    $this->country = Country::factory()->create(['cca2' => 'US']);

    $this->zone = Zone::factory()->create(['is_enabled' => true]);
    $this->zone->countries()->attach($this->country);

    $this->carrier = Carrier::factory()->create([
        'name' => 'Main Carrier',
        'slug' => 'main-carrier',
        'is_enabled' => true,
    ]);
    $this->zone->carriers()->attach($this->carrier);

    $this->option = CarrierOption::factory()->create([
        'name' => 'Standard',
        'price' => 700,
        'is_enabled' => true,
        'carrier_id' => $this->carrier->id,
        'zone_id' => $this->zone->id,
    ]);

    $this->product = Product::factory()->standard()->publish()->create([
        'weight_value' => 1.5,
        'weight_unit' => 'kg',
    ]);

    $this->cart = createCartWithLine($this->zone, $this->product);
});

it('lists manual zone options before any shipping address exists', function (): void {
    $this->getJson("/store/carts/{$this->cart->public_id}/shipping-options")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.type', 'shipping-options')
        ->assertJsonPath('data.0.id', "main-carrier:{$this->option->public_id}")
        ->assertJsonPath('data.0.attributes.name', 'Standard')
        ->assertJsonPath('data.0.attributes.carrier_name', 'Main Carrier')
        ->assertJsonPath('data.0.attributes.carrier_code', 'main-carrier')
        ->assertJsonPath('data.0.attributes.amount', 700)
        ->assertJsonPath('data.0.attributes.currency', 'USD')
        ->assertJsonPath('data.0.attributes.price_type', 'flat')
        ->assertJsonPath('meta.warnings', []);
});

it('excludes disabled options and options from another zone', function (): void {
    CarrierOption::factory()->create([
        'name' => 'Disabled',
        'is_enabled' => false,
        'carrier_id' => $this->carrier->id,
        'zone_id' => $this->zone->id,
    ]);

    $otherZone = Zone::factory()->create(['is_enabled' => true]);
    CarrierOption::factory()->create([
        'name' => 'Elsewhere',
        'is_enabled' => true,
        'carrier_id' => $this->carrier->id,
        'zone_id' => $otherZone->id,
    ]);

    $this->getJson("/store/carts/{$this->cart->public_id}/shipping-options")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.attributes.name', 'Standard');
});

it('excludes disabled carriers', function (): void {
    $disabledCarrier = Carrier::factory()->create([
        'name' => 'Disabled Carrier',
        'is_enabled' => false,
    ]);
    $this->zone->carriers()->attach($disabledCarrier);

    CarrierOption::factory()->create([
        'name' => 'Hidden',
        'is_enabled' => true,
        'carrier_id' => $disabledCarrier->id,
        'zone_id' => $this->zone->id,
    ]);

    $this->getJson("/store/carts/{$this->cart->public_id}/shipping-options")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.attributes.name', 'Standard');
});

it('returns an empty list when the cart holds nothing shippable', function (): void {
    $virtualProduct = Product::factory()->virtual()->publish()->create();
    $cart = createCartWithLine($this->zone, $virtualProduct);

    $this->getJson("/store/carts/{$cart->public_id}/shipping-options")
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('quotes live carrier rates once the cart has a shipping address', function (): void {
    Inventory::factory()->create(['is_default' => true, 'country_id' => $this->country->id]);

    $driver = new FakeShippingDriver([
        new ShippingRate(
            serviceCode: 'express',
            serviceName: 'Fake Express',
            amount: 1295,
            currency: 'USD',
            carrierCode: 'fake-carrier',
            estimatedDays: '2',
        ),
    ]);
    registerFakeCarrier($this->zone, $driver);
    addShippingAddress($this->cart, $this->country);

    $this->getJson("/store/carts/{$this->cart->public_id}/shipping-options")
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.1.id', 'fake-carrier:express')
        ->assertJsonPath('data.1.attributes.name', 'Fake Express')
        ->assertJsonPath('data.1.attributes.carrier_name', 'Fake Carrier')
        ->assertJsonPath('data.1.attributes.amount', 1295)
        ->assertJsonPath('data.1.attributes.price_type', 'calculated')
        ->assertJsonPath('data.1.attributes.estimated_days', '2');

    expect($driver->calls)->toBe(1);
});

it('keys a live rate by the carrier slug and keeps its carrier and service on the order', function (): void {
    $inventory = Inventory::factory()->create(['is_default' => true, 'country_id' => $this->country->id]);
    $this->product->mutateStock($inventory->id, 10);
    $carrier = registerFakeCarrier($this->zone, new FakeShippingDriver([
        new ShippingRate(
            serviceCode: 'express',
            serviceName: 'Fake Express',
            amount: 1295,
            currency: 'USD',
            carrierCode: 'fake',
        ),
    ]));
    addShippingAddress($this->cart, $this->country);
    $payment = new FakePaymentDriver;
    $payment->retrievedStatus = 'captured';
    Payment::extend('fake', fn (): FakePaymentDriver => $payment);
    $method = PaymentMethod::factory()->create(['is_enabled' => true, 'driver' => 'fake']);
    $method->zones()->attach($this->zone);
    $this->cart->update(['email' => 'john@example.com', 'payment_method_id' => $method->id]);

    $this->getJson("/store/carts/{$this->cart->public_id}/shipping-options")
        ->assertOk()
        ->assertJsonPath('data.1.id', 'fake-carrier:express')
        ->assertJsonPath('data.1.attributes.carrier_name', 'Fake Carrier');

    $this->postJson("/store/carts/{$this->cart->public_id}/shipping-method", ['option_id' => 'fake-carrier:express'])
        ->assertOk();

    resolve(CartManager::class)->setPaymentSession($this->cart->refresh(), [
        'driver' => 'fake',
        'reference' => 'fake_intent_1',
        'amount' => 3795,
        'currency' => 'USD',
    ]);

    $this->postJson("/store/carts/{$this->cart->public_id}/complete")
        ->assertCreated()
        ->assertJsonPath('data.attributes.shipping_amount', 1295);

    $order = Order::query()->sole();

    expect($order->shipping_carrier_id)->toBe($carrier->id)
        ->and($order->shipping_service_code)->toBe('express')
        ->and($order->shipping_service_name)->toBe('Fake Express');
});

it('records the service name of a live rate picked before the cart kept it, at the price paid', function (): void {
    $inventory = Inventory::factory()->create(['is_default' => true, 'country_id' => $this->country->id]);
    $this->product->mutateStock($inventory->id, 10);
    registerFakeCarrier($this->zone, new FakeShippingDriver([
        new ShippingRate(
            serviceCode: 'express',
            serviceName: 'Fake Express',
            amount: 1350,
            currency: 'USD',
            carrierCode: 'fake',
        ),
    ]));
    addShippingAddress($this->cart, $this->country);
    $payment = new FakePaymentDriver;
    $payment->retrievedStatus = 'captured';
    Payment::extend('fake', fn (): FakePaymentDriver => $payment);
    $method = PaymentMethod::factory()->create(['is_enabled' => true, 'driver' => 'fake']);
    $method->zones()->attach($this->zone);
    $this->cart->update([
        'email' => 'john@example.com',
        'shipping_option_id' => 'fake-carrier:express',
        'shipping_amount' => 1295,
        'payment_method_id' => $method->id,
    ]);
    resolve(CartManager::class)->setPaymentSession($this->cart, [
        'driver' => 'fake',
        'reference' => 'fake_intent_1',
        'amount' => 3795,
        'currency' => 'USD',
    ]);

    $this->postJson("/store/carts/{$this->cart->public_id}/complete")
        ->assertCreated()
        ->assertJsonPath('data.attributes.shipping_amount', 1295)
        ->assertJsonPath('data.attributes.price_amount', 3795);

    expect(Order::query()->sole()->shipping_service_name)->toBe('Fake Express')
        ->and($payment->cancellations)->toBe(0);
});

it('gives each carrier on the same driver its own live option id', function (): void {
    Inventory::factory()->create(['is_default' => true, 'country_id' => $this->country->id]);
    registerFakeCarrier($this->zone, new FakeShippingDriver([
        new ShippingRate(
            serviceCode: 'express',
            serviceName: 'Fake Express',
            amount: 1295,
            currency: 'USD',
            carrierCode: 'fake',
        ),
    ]));
    $this->zone->carriers()->attach(Carrier::factory()->create([
        'name' => 'Fake Second Account',
        'slug' => 'fake-second-account',
        'driver' => 'fake',
        'is_enabled' => true,
    ]));
    addShippingAddress($this->cart, $this->country);

    $carrierNames = collect($this->getJson("/store/carts/{$this->cart->public_id}/shipping-options")
        ->assertOk()
        ->json('data'))
        ->pluck('attributes.carrier_name', 'id');

    expect($carrierNames->get('fake-carrier:express'))->toBe('Fake Carrier')
        ->and($carrierNames->get('fake-second-account:express'))->toBe('Fake Second Account');
});

it('never calls carrier APIs while the cart has no shipping address', function (): void {
    Inventory::factory()->create(['is_default' => true, 'country_id' => $this->country->id]);

    $driver = new FakeShippingDriver;
    registerFakeCarrier($this->zone, $driver);

    $this->getJson("/store/carts/{$this->cart->public_id}/shipping-options")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.attributes.price_type', 'flat');

    expect($driver->calls)->toBe(0);
});

it('keeps manual rates and warns when the default inventory has no country', function (): void {
    Inventory::factory()->create(['is_default' => true, 'country_id' => null]);

    $driver = new FakeShippingDriver;
    registerFakeCarrier($this->zone, $driver);
    addShippingAddress($this->cart, $this->country);

    $this->getJson("/store/carts/{$this->cart->public_id}/shipping-options")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.attributes.name', 'Standard')
        ->assertJsonPath('meta.warnings', [__('shopper-api::messages.shipping.origin_missing')]);

    expect($driver->calls)->toBe(0);
});

it('keeps manual rates and warns when a carrier API is down', function (): void {
    Inventory::factory()->create(['is_default' => true, 'country_id' => $this->country->id]);

    $driver = new FakeShippingDriver(fails: true);
    registerFakeCarrier($this->zone, $driver);
    addShippingAddress($this->cart, $this->country);

    $response = $this->getJson("/store/carts/{$this->cart->public_id}/shipping-options")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.attributes.name', 'Standard');

    expect($response->json('meta.warnings'))->toHaveCount(1)
        ->and($response->json('meta.warnings.0'))->toContain('Fake Carrier');
});

it('answers 503 while the carrier of the selected option cannot quote', function (string $endpoint, array $payload): void {
    Inventory::factory()->create(['is_default' => true, 'country_id' => $this->country->id]);
    registerFakeCarrier($this->zone, new FakeShippingDriver(fails: true));
    addShippingAddress($this->cart, $this->country);
    $method = PaymentMethod::factory()->create(['is_enabled' => true, 'driver' => 'manual']);
    $method->zones()->attach($this->zone);
    $this->cart->update([
        'email' => 'john@example.com',
        'shipping_option_id' => 'fake-carrier:express',
        'shipping_amount' => 1295,
        'payment_method_id' => $method->id,
    ]);

    $this->postJson("/store/carts/{$this->cart->public_id}/{$endpoint}", $payload)
        ->assertStatus(503)
        ->assertHeader('Retry-After', '5')
        ->assertJsonPath('errors.0.code', 'shipping_provider_unavailable');

    expect(Order::query()->count())->toBe(0);
})->with([
    'shipping method' => ['shipping-method', ['option_id' => 'fake-carrier:express']],
    'completion' => ['complete', []],
]);

it('answers 422 for a gone option of a carrier that still quotes while another carrier is down', function (string $endpoint, array $payload): void {
    Inventory::factory()->create(['is_default' => true, 'country_id' => $this->country->id]);
    registerFakeCarrier($this->zone, new FakeShippingDriver(fails: true));
    addShippingAddress($this->cart, $this->country);
    $method = PaymentMethod::factory()->create(['is_enabled' => true, 'driver' => 'manual']);
    $method->zones()->attach($this->zone);
    $this->cart->update([
        'email' => 'john@example.com',
        'shipping_option_id' => 'main-carrier:gone',
        'shipping_amount' => 700,
        'payment_method_id' => $method->id,
    ]);

    $this->postJson("/store/carts/{$this->cart->public_id}/{$endpoint}", $payload)
        ->assertUnprocessable()
        ->assertJsonPath('errors.0.code', 'shipping_option_unavailable');

    expect(Order::query()->count())->toBe(0);
})->with([
    'shipping method' => ['shipping-method', ['option_id' => 'main-carrier:gone']],
    'completion' => ['complete', []],
]);

it('completes a paid cart while the carrier of its delivery cannot quote', function (): void {
    $inventory = Inventory::factory()->create(['is_default' => true, 'country_id' => $this->country->id]);
    $this->product->mutateStock($inventory->id, 10);
    registerFakeCarrier($this->zone, new FakeShippingDriver(fails: true));
    addShippingAddress($this->cart, $this->country);
    $payment = new FakePaymentDriver;
    $payment->retrievedStatus = 'captured';
    Payment::extend('fake', fn (): FakePaymentDriver => $payment);
    $method = PaymentMethod::factory()->create(['is_enabled' => true, 'driver' => 'fake']);
    $method->zones()->attach($this->zone);
    $this->cart->update([
        'email' => 'john@example.com',
        'shipping_option_id' => 'fake-carrier:express',
        'shipping_amount' => 1295,
        'payment_method_id' => $method->id,
    ]);
    resolve(CartManager::class)->setPaymentSession($this->cart, [
        'driver' => 'fake',
        'reference' => 'fake_intent_1',
        'amount' => 3795,
        'currency' => 'USD',
    ]);

    $this->postJson("/store/carts/{$this->cart->public_id}/complete")
        ->assertCreated()
        ->assertJsonPath('data.attributes.shipping_amount', 1295)
        ->assertJsonPath('data.attributes.price_amount', 3795);

    expect($payment->cancellations)->toBe(0);
});

it('drops options priced in another currency than the cart and warns', function (): void {
    Inventory::factory()->create(['is_default' => true, 'country_id' => $this->country->id]);

    $driver = new FakeShippingDriver([
        new ShippingRate(
            serviceCode: 'eu-express',
            serviceName: 'Euro Express',
            amount: 1100,
            currency: 'EUR',
            carrierCode: 'fake-carrier',
        ),
    ]);
    registerFakeCarrier($this->zone, $driver);
    addShippingAddress($this->cart, $this->country);

    $response = $this->getJson("/store/carts/{$this->cart->public_id}/shipping-options")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.attributes.currency', 'USD');

    expect($response->json('meta.warnings.0'))->toContain('EUR');
});

it('caches live carrier quotes until the cart content changes', function (): void {
    Inventory::factory()->create(['is_default' => true, 'country_id' => $this->country->id]);

    $driver = new FakeShippingDriver([
        new ShippingRate(
            serviceCode: 'express',
            serviceName: 'Fake Express',
            amount: 1295,
            currency: 'USD',
            carrierCode: 'fake-carrier',
        ),
    ]);
    registerFakeCarrier($this->zone, $driver);
    addShippingAddress($this->cart, $this->country);

    $url = "/store/carts/{$this->cart->public_id}/shipping-options";

    $this->getJson($url)->assertOk();
    $this->getJson($url)->assertOk();

    expect($driver->calls)->toBe(1);

    $this->cart->lines()->first()->update(['quantity' => 3]);

    $this->getJson($url)->assertOk();

    expect($driver->calls)->toBe(2);
});

it('serves cached carrier quotes on a cache that refuses to unserialize objects', function (): void {
    config(['cache.default' => 'array', 'cache.stores.array.serialize' => true, 'cache.serializable_classes' => false]);
    Cache::forgetDriver('array');

    Inventory::factory()->create(['is_default' => true, 'country_id' => $this->country->id]);

    $driver = new FakeShippingDriver([
        new ShippingRate(
            serviceCode: 'express',
            serviceName: 'Fake Express',
            amount: 1295,
            currency: 'USD',
            carrierCode: 'fake-carrier',
        ),
    ]);
    registerFakeCarrier($this->zone, $driver);
    addShippingAddress($this->cart, $this->country);

    foreach ([1, 2] as $request) {
        $this->getJson("/store/carts/{$this->cart->public_id}/shipping-options")
            ->assertOk()
            ->assertJsonFragment(['id' => 'fake-carrier:express']);
    }

    expect($driver->calls)->toBe(1);
});

it('rejects a cart that has no zone', function (): void {
    $cart = Cart::factory()->create(['currency_code' => 'USD']);

    $cart->lines()->create([
        'purchasable_type' => $this->product->getMorphClass(),
        'purchasable_id' => $this->product->id,
        'quantity' => 1,
        'unit_price_amount' => 2500,
    ]);

    $this->getJson("/store/carts/{$cart->public_id}/shipping-options")
        ->assertUnprocessable();
});

it('returns 404 for an unknown cart', function (): void {
    $this->getJson('/store/carts/01JUNKNOWNCARTID0000000000/shipping-options')
        ->assertNotFound();
});

it('hides a customer cart from guests', function (): void {
    $customer = User::factory()->create();
    $cart = Cart::factory()->create([
        'currency_code' => 'USD',
        'zone_id' => $this->zone->id,
        'customer_id' => $customer->id,
    ]);

    $this->getJson("/store/carts/{$cart->public_id}/shipping-options")
        ->assertNotFound();

    Sanctum::actingAs($customer, ['store']);

    $this->getJson("/store/carts/{$cart->public_id}/shipping-options")
        ->assertOk();
});
