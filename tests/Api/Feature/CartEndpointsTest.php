<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Shopper\Cart\CartManager;
use Shopper\Cart\Models\Cart;
use Shopper\Core\Enum\AddressType;
use Shopper\Core\Enum\DiscountApplyTo;
use Shopper\Core\Enum\DiscountEligibility;
use Shopper\Core\Enum\DiscountRequirement;
use Shopper\Core\Enum\DiscountType;
use Shopper\Core\Enum\ProductType;
use Shopper\Core\Models\Attribute;
use Shopper\Core\Models\AttributeValue;
use Shopper\Core\Models\Category;
use Shopper\Core\Models\Channel;
use Shopper\Core\Models\Country;
use Shopper\Core\Models\Currency;
use Shopper\Core\Models\Discount;
use Shopper\Core\Models\Inventory;
use Shopper\Core\Models\PaymentMethod;
use Shopper\Core\Models\Product;
use Shopper\Core\Models\ProductVariant;
use Shopper\Core\Models\TaxRate;
use Shopper\Core\Models\TaxZone;
use Symfony\Component\HttpFoundation\Response;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Api\TestCase::class);

function includedCartLines(TestResponse $response): Collection
{
    return collect($response->json('included'))->where('type', 'cart-lines')->values();
}

beforeEach(function (): void {
    setupCurrencies();

    $this->currency = Currency::query()->where('code', 'USD')->first();
    $this->inventory = Inventory::factory()->create();

    $this->product = Product::factory()->standard()->publish()->create();
    $this->product->prices()->create([
        'amount' => 2500,
        'currency_id' => $this->currency->id,
    ]);
    $this->product->mutateStock($this->inventory->id, 50);
    $this->product->refresh();
});

it('creates a guest cart with the default currency', function (): void {
    $response = $this->postJson('/store/carts')
        ->assertCreated()
        ->assertJsonPath('data.type', 'carts')
        ->assertJsonPath('data.attributes.currency_code', 'USD')
        ->assertJsonPath('data.attributes.total', 0)
        ->assertJsonPath('data.attributes.lines_count', 0);

    $cart = Cart::query()->where('public_id', $response->json('data.id'))->first();

    expect($cart)->not->toBeNull()
        ->and($cart->customer_id)->toBeNull();
});

it('attaches the cart to the authenticated customer', function (): void {
    $customer = User::factory()->create();
    Sanctum::actingAs($customer, ['store']);

    $cartId = $this->postJson('/store/carts', ['metadata' => ['source' => 'mobile']])
        ->assertCreated()
        ->assertJsonPath('data.attributes.metadata.source', 'mobile')
        ->json('data.id');

    expect(Cart::query()->where('public_id', $cartId)->value('customer_id'))->toBe($customer->id);
});

it('rejects cart metadata the database cannot store on creation', function (): void {
    $this->postJson('/store/carts', ['metadata' => ['note' => "a\u{0}b"]])
        ->assertUnprocessable()
        ->assertJsonPath('errors.0.code', 'closure_validation_rule')
        ->assertJsonPath('errors.0.source.pointer', '/data/attributes/metadata');
});

it('rejects a currency the shop does not sell in', function (): void {
    $this->postJson('/store/carts', ['currency_code' => 'XXX'])->assertUnprocessable();
});

it('stores the contact email given at creation', function (): void {
    $cartId = $this->postJson('/store/carts', ['email' => 'Guest@Example.com'])
        ->assertCreated()
        ->assertJsonPath('data.attributes.email', 'guest@example.com')
        ->json('data.id');

    expect(Cart::query()->where('public_id', $cartId)->value('email'))->toBe('guest@example.com');
});

it('rejects a malformed email at creation', function (): void {
    $this->postJson('/store/carts', ['email' => 'not-an-email'])->assertUnprocessable();
});

it('retrieves a cart by its public id', function (): void {
    $cart = Cart::factory()->create(['currency_code' => 'USD']);

    $this->getJson('/store/carts/'.$cart->public_id)
        ->assertOk()
        ->assertJsonPath('data.id', $cart->public_id)
        ->assertJsonPath('data.attributes.currency_code', 'USD');

    $this->getJson('/store/carts/01JUNKNOWNCARTIDENTIFIER00')->assertNotFound();
});

it('hides a customer cart from guests and other customers', function (): void {
    $owner = User::factory()->create();
    $cart = Cart::factory()->create(['currency_code' => 'USD', 'customer_id' => $owner->id]);

    $this->getJson('/store/carts/'.$cart->public_id)->assertNotFound();

    Sanctum::actingAs(User::factory()->create(), ['store']);
    $this->getJson('/store/carts/'.$cart->public_id)->assertNotFound();

    Sanctum::actingAs($owner, ['store']);
    $this->getJson('/store/carts/'.$cart->public_id)->assertOk();
});

it('keeps lines out of the payload until the client includes them', function (): void {
    $cartId = $this->postJson('/store/carts')->json('data.id');

    $this->postJson("/store/carts/{$cartId}/lines", [
        'purchasable_type' => 'product',
        'purchasable_id' => $this->product->public_id,
    ])->assertOk();

    $summary = $this->getJson("/store/carts/{$cartId}")
        ->assertOk()
        ->assertJsonPath('data.attributes.lines_count', 1)
        ->assertJsonPath('data.attributes.subtotal', 2500);

    expect($summary->json('included'))->toBeNull()
        ->and($summary->json('data.relationships'))->toBeNull();
});

it('adds a product to the cart and computes totals', function (): void {
    $cartId = $this->postJson('/store/carts')->json('data.id');

    $response = $this->postJson("/store/carts/{$cartId}/lines?include=lines", [
        'purchasable_type' => 'product',
        'purchasable_id' => $this->product->public_id,
        'quantity' => 2,
    ])->assertOk()
        ->assertJsonPath('data.attributes.subtotal', 5000)
        ->assertJsonPath('data.attributes.total', 5000)
        ->assertJsonPath('data.attributes.lines_count', 1)
        ->assertJsonPath('data.attributes.lines_quantity', 2);

    $line = includedCartLines($response)->sole();

    expect($line['attributes']['quantity'])->toBe(2)
        ->and($line['attributes']['unit_price_amount'])->toBe(2500)
        ->and($line['attributes']['subtotal'])->toBe(5000)
        ->and($line['attributes']['purchasable_type'])->toBe('product');
});

it('expands the purchasable of each line on demand', function (): void {
    $cartId = $this->postJson('/store/carts')->json('data.id');

    $response = $this->postJson("/store/carts/{$cartId}/lines?include=lines.purchasable", [
        'purchasable_type' => 'product',
        'purchasable_id' => $this->product->public_id,
    ])->assertOk();

    $products = collect($response->json('included'))->where('type', 'products')->values();

    expect($products->sole()['id'])->toBe($this->product->public_id);
});

it('merges duplicate purchasables into a single line', function (): void {
    $cartId = $this->postJson('/store/carts')->json('data.id');
    $payload = ['purchasable_type' => 'product', 'purchasable_id' => $this->product->public_id];

    $this->postJson("/store/carts/{$cartId}/lines", [...$payload, 'quantity' => 1])->assertOk();

    $response = $this->postJson("/store/carts/{$cartId}/lines?include=lines", [...$payload, 'quantity' => 2])
        ->assertOk()
        ->assertJsonPath('data.attributes.lines_count', 1)
        ->assertJsonPath('data.attributes.lines_quantity', 3);

    expect(includedCartLines($response)->sole()['attributes']['quantity'])->toBe(3);
});

it('rejects adding a purchasable again with different line metadata', function (): void {
    $cartId = $this->postJson('/store/carts')->json('data.id');
    $payload = ['purchasable_type' => 'product', 'purchasable_id' => $this->product->public_id];

    $this->postJson("/store/carts/{$cartId}/lines", [...$payload, 'metadata' => ['engraving' => 'Alice']])->assertOk();

    $this->postJson("/store/carts/{$cartId}/lines", [...$payload, 'metadata' => ['engraving' => 'Bob']])
        ->assertUnprocessable()
        ->assertJsonPath('errors.0.code', 'cart_line_metadata_conflict')
        ->assertJsonPath('errors.0.source.pointer', '/data/attributes/metadata');
});

it('adds a variant to the cart', function (): void {
    $variant = ProductVariant::factory()->create(['product_id' => $this->product->id]);
    $variant->prices()->create([
        'amount' => 3000,
        'currency_id' => $this->currency->id,
    ]);
    $variant->mutateStock($this->inventory->id, 20);

    $cartId = $this->postJson('/store/carts')->json('data.id');

    $response = $this->postJson("/store/carts/{$cartId}/lines?include=lines.purchasable", [
        'purchasable_type' => 'variant',
        'purchasable_id' => $variant->public_id,
    ])->assertOk();

    $line = includedCartLines($response)->sole();
    $variants = collect($response->json('included'))->where('type', 'variants')->values();

    expect($line['attributes']['unit_price_amount'])->toBe(3000)
        ->and($line['attributes']['purchasable_type'])->toBe('variant')
        ->and($variants->sole()['id'])->toBe($variant->public_id);
});

it('carries the option values of a variant line, in a constant number of queries', function (): void {
    $variant = ProductVariant::factory()->create(['product_id' => $this->product->id, 'name' => 'Tee 1234']);
    $variant->prices()->create(['amount' => 3000, 'currency_id' => $this->currency->id]);
    $variant->mutateStock($this->inventory->id, 20);

    $color = Attribute::factory()->create(['name' => 'Color']);
    $size = Attribute::factory()->create(['name' => 'Size']);
    $black = AttributeValue::factory()->create(['attribute_id' => $color->id, 'value' => 'Black', 'key' => 'black']);
    $medium = AttributeValue::factory()->create(['attribute_id' => $size->id, 'value' => 'M', 'key' => 'm']);
    $variant->values()->attach([$black->id, $medium->id]);

    $cartId = $this->postJson('/store/carts')->json('data.id');

    DB::enableQueryLog();
    DB::flushQueryLog();

    $response = $this->postJson("/store/carts/{$cartId}/lines?include=lines.purchasable", [
        'purchasable_type' => 'variant',
        'purchasable_id' => $variant->public_id,
    ])->assertOk();

    $attributeReads = collect(DB::getQueryLog())
        ->filter(fn (array $query): bool => str_contains((string) $query['query'], shopper_table('attributes')))
        ->count();

    $values = collect(collect($response->json('included'))->where('type', 'variants')->sole()['attributes']['values']);

    expect($values->pluck('value')->all())->toEqualCanonicalizing(['Black', 'M'])
        ->and($values->pluck('attribute')->all())->toEqualCanonicalizing(['Color', 'Size'])
        ->and($values->firstWhere('value', 'Black')['attribute_slug'])->toBe($color->slug)
        ->and($attributeReads)->toBe(1);
});

it('rejects purchasables a storefront cannot sell', function (): void {
    $cartId = $this->postJson('/store/carts')->json('data.id');

    $draft = Product::factory()->standard()->create(['is_visible' => false]);
    $external = Product::factory()->external()->publish()->create();
    $parent = Product::factory()->publish()->create(['type' => ProductType::Variant]);
    $unpriced = Product::factory()->standard()->publish()->create();
    $unpriced->mutateStock($this->inventory->id, 5);

    foreach ([
        '01JUNKNOWNPURCHASABLEID000' => 'purchasable_unavailable',
        $draft->public_id => 'purchasable_unavailable',
        $external->public_id => 'purchasable_unavailable',
        $parent->public_id => 'variant_required',
        $unpriced->public_id => 'price_missing',
    ] as $publicId => $code) {
        $this->postJson("/store/carts/{$cartId}/lines", [
            'purchasable_type' => 'product',
            'purchasable_id' => $publicId,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.0.code', $code)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/purchasable_id');
    }
});

it('only adds a product or a variant sold on the channel of the cart', function (): void {
    Channel::factory()->create(['slug' => 'mobile-app', 'is_enabled' => true, 'is_default' => false]);

    $variant = ProductVariant::factory()->create(['product_id' => $this->product->id]);
    $variant->prices()->create([
        'amount' => 3000,
        'currency_id' => $this->currency->id,
    ]);
    $variant->mutateStock($this->inventory->id, 20);

    $webCartId = $this->postJson('/store/carts')->json('data.id');
    $mobileCartId = $this->postJson('/store/carts', [], ['X-Shopper-Channel' => 'mobile-app'])->json('data.id');

    foreach (['product' => $this->product->public_id, 'variant' => $variant->public_id] as $type => $publicId) {
        $this->postJson("/store/carts/{$mobileCartId}/lines", [
            'purchasable_type' => $type,
            'purchasable_id' => $publicId,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.0.code', 'purchasable_unavailable');

        $this->postJson("/store/carts/{$webCartId}/lines", [
            'purchasable_type' => $type,
            'purchasable_id' => $publicId,
        ], ['X-Shopper-Channel' => 'mobile-app'])->assertOk();
    }
});

it('checks the channel of the request when the cart has none', function (): void {
    Channel::factory()->create(['slug' => 'mobile-app', 'is_enabled' => true, 'is_default' => false]);

    $cartId = $this->postJson('/store/carts')->json('data.id');
    Cart::query()->where('public_id', $cartId)->update(['channel_id' => null]);

    $line = ['purchasable_type' => 'product', 'purchasable_id' => $this->product->public_id];

    $this->postJson("/store/carts/{$cartId}/lines", $line, ['X-Shopper-Channel' => 'mobile-app'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.0.code', 'purchasable_unavailable');

    $this->postJson("/store/carts/{$cartId}/lines", $line)->assertOk();
});

it('rejects a line quantity or metadata beyond what a cart stores', function (array $payload, string $code, string $pointer): void {
    $cartId = $this->postJson('/store/carts')->json('data.id');

    $this->postJson("/store/carts/{$cartId}/lines", [
        'purchasable_type' => 'product',
        'purchasable_id' => $this->product->public_id,
        ...$payload,
    ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.0.code', $code)
        ->assertJsonPath('errors.0.source.pointer', $pointer);
})->with([
    'quantity' => [['quantity' => 1_000_001], 'max', '/data/attributes/quantity'],
    'metadata' => [['metadata' => ['note' => str_repeat('a', 5000)]], 'closure_validation_rule', '/data/attributes/metadata'],
]);

it('rejects a line update whose quantity or metadata goes beyond what a cart stores', function (array $payload, string $code, string $pointer): void {
    $cartId = $this->postJson('/store/carts')->json('data.id');
    $response = $this->postJson("/store/carts/{$cartId}/lines?include=lines", [
        'purchasable_type' => 'product',
        'purchasable_id' => $this->product->public_id,
    ]);
    $lineId = includedCartLines($response)->sole()['id'];

    $this->patchJson("/store/carts/{$cartId}/lines/{$lineId}", $payload)
        ->assertUnprocessable()
        ->assertJsonPath('errors.0.code', $code)
        ->assertJsonPath('errors.0.source.pointer', $pointer);
})->with([
    'quantity' => [['quantity' => 1_000_001], 'max', '/data/attributes/quantity'],
    'metadata' => [['metadata' => ['note' => str_repeat('a', 5000)]], 'closure_validation_rule', '/data/attributes/metadata'],
]);

it('rejects line metadata the database cannot store', function (array $metadata): void {
    $cartId = $this->postJson('/store/carts')->json('data.id');

    $this->post("/store/carts/{$cartId}/lines", [
        'purchasable_type' => 'product',
        'purchasable_id' => $this->product->public_id,
        'metadata' => $metadata,
    ], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.0.code', 'closure_validation_rule')
        ->assertJsonPath('errors.0.source.pointer', '/data/attributes/metadata');
})->with([
    'invalid UTF-8' => [['note' => "\xff"]],
    'NUL character' => [['note' => "a\u{0}b"]],
    'NUL character in a key' => [["a\u{0}b" => 'gift']],
    'file' => [['note' => new UploadedFile(__FILE__, 'note.txt', test: true)]],
]);

it('refuses to add a purchasable again beyond the largest quantity a line holds', function (): void {
    $this->product->update(['allow_backorder' => true]);
    $cartId = $this->postJson('/store/carts')->json('data.id');
    $line = ['purchasable_type' => 'product', 'purchasable_id' => $this->product->public_id];

    $this->postJson("/store/carts/{$cartId}/lines", [...$line, 'quantity' => 1_000_000])->assertSuccessful();

    $this->postJson("/store/carts/{$cartId}/lines", $line)
        ->assertUnprocessable()
        ->assertJsonPath('errors.0.code', 'quantity_rule_violated')
        ->assertJsonPath('errors.0.meta.maximum', 1_000_000);

    expect(Cart::query()->where('public_id', $cartId)->sole()->lines()->sole()->quantity)->toBe(1_000_000);
});

it('returns a validation error when stock is insufficient', function (): void {
    $cartId = $this->postJson('/store/carts')->json('data.id');

    $this->postJson("/store/carts/{$cartId}/lines", [
        'purchasable_type' => 'product',
        'purchasable_id' => $this->product->public_id,
        'quantity' => 100,
    ])->assertUnprocessable()->assertJsonPath('errors.0.code', 'stock_insufficient');
});

it('updates the quantity of a line and removes it', function (): void {
    $cartId = $this->postJson('/store/carts')->json('data.id');

    $response = $this->postJson("/store/carts/{$cartId}/lines?include=lines", [
        'purchasable_type' => 'product',
        'purchasable_id' => $this->product->public_id,
    ]);

    $lineId = includedCartLines($response)->sole()['id'];

    $updated = $this->patchJson("/store/carts/{$cartId}/lines/{$lineId}?include=lines", ['quantity' => 3])
        ->assertOk()
        ->assertJsonPath('data.attributes.subtotal', 7500);

    expect(includedCartLines($updated)->sole()['attributes']['quantity'])->toBe(3);

    $this->deleteJson("/store/carts/{$cartId}/lines/{$lineId}")
        ->assertOk()
        ->assertJsonPath('data.attributes.lines_count', 0)
        ->assertJsonPath('data.attributes.subtotal', 0);

    $this->patchJson("/store/carts/{$cartId}/lines/{$lineId}", ['quantity' => 1])->assertNotFound();
});

it('returns a conflict when mutating a completed cart', function (): void {
    $cart = Cart::factory()->create(['currency_code' => 'USD', 'completed_at' => now()]);

    $this->postJson("/store/carts/{$cart->public_id}/lines", [
        'purchasable_type' => 'product',
        'purchasable_id' => $this->product->public_id,
    ])->assertConflict()->assertJsonPath('errors.0.code', 'cart_completed');
});

it('exposes the cart addresses as an include', function (): void {
    $country = Country::query()->where('cca2', 'US')->first()
        ?? Country::factory()->create(['cca2' => 'US', 'name' => 'United States']);

    $cart = Cart::factory()->create(['currency_code' => 'USD']);
    $cart->addresses()->create([
        'type' => AddressType::Shipping,
        'first_name' => 'John',
        'last_name' => 'Doe',
        'address_1' => '123 Main St',
        'city' => 'New York',
        'postal_code' => '10001',
        'country_id' => $country->id,
    ]);

    $response = $this->getJson("/store/carts/{$cart->public_id}?include=addresses")->assertOk();

    $address = collect($response->json('included'))->where('type', 'cart-addresses')->sole();

    expect($address['attributes']['type'])->toBe('shipping')
        ->and($address['attributes']['country_code'])->toBe('US')
        ->and($address['attributes']['full_name'])->toBe('John Doe');
});

it('exposes discounts and taxes computed by the cart pipelines', function (): void {
    $discount = Discount::factory()->create([
        'code' => 'SAVE20',
        'is_active' => true,
        'type' => DiscountType::Percentage,
        'value' => 20,
        'apply_to' => DiscountApplyTo::Order,
        'eligibility' => DiscountEligibility::Everyone,
        'min_required' => DiscountRequirement::None,
        'start_at' => now()->subDay(),
        'end_at' => now()->addMonth(),
    ]);

    $country = Country::query()->where('cca2', 'US')->first()
        ?? Country::factory()->create(['cca2' => 'US', 'name' => 'United States']);

    $taxZone = TaxZone::factory()->create([
        'country_id' => $country->id,
        'is_tax_inclusive' => false,
    ]);

    TaxRate::factory()->create([
        'tax_zone_id' => $taxZone->id,
        'rate' => 10.00,
        'is_default' => true,
    ]);

    $cart = Cart::factory()->create(['currency_code' => 'USD']);
    $cart->promotions()->create([
        'discount_id' => $discount->id,
        'source' => 'code',
        'code' => 'SAVE20',
    ]);
    $cart->addresses()->create([
        'type' => AddressType::Shipping,
        'first_name' => 'John',
        'last_name' => 'Doe',
        'address_1' => '123 Main St',
        'city' => 'New York',
        'postal_code' => '10001',
        'country_id' => $country->id,
    ]);

    $response = $this->postJson("/store/carts/{$cart->public_id}/lines?include=lines", [
        'purchasable_type' => 'product',
        'purchasable_id' => $this->product->public_id,
        'quantity' => 2,
    ])->assertOk()
        ->assertJsonPath('data.attributes.subtotal', 5000)
        ->assertJsonPath('data.attributes.discount_total', 1000)
        ->assertJsonPath('data.attributes.tax_total', 400)
        ->assertJsonPath('data.attributes.total', 4400);

    $line = includedCartLines($response)->sole();

    expect($line['attributes']['discount_total'])->toBe(1000)
        ->and($line['attributes']['tax_total'])->toBe(400)
        ->and($line['attributes']['adjustments'])->toBe([['amount' => 1000, 'code' => 'SAVE20']])
        ->and($line['attributes']['tax_lines'][0]['rate'])->toEqual(10)
        ->and($line['attributes']['tax_lines'][0]['amount'])->toBe(400);
});

it('updates the cart metadata', function (): void {
    $cart = Cart::factory()->create(['currency_code' => 'USD']);

    $this->patchJson("/store/carts/{$cart->public_id}", ['metadata' => ['note' => 'gift']])
        ->assertOk()
        ->assertJsonPath('data.attributes.metadata.note', 'gift');

    expect($cart->refresh()->metadata)->toBe(['note' => 'gift']);
});

it('accepts cart metadata holding a whole number written as a float', function (): void {
    $cart = Cart::factory()->create(['currency_code' => 'USD']);

    $this->call('PATCH', "/store/carts/{$cart->public_id}", server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], content: '{"metadata":{"weight":1.0}}')
        ->assertOk();

    expect($cart->refresh()->metadata)->toEqual(['weight' => 1]);
});

it('updates the cart contact email', function (): void {
    $cart = Cart::factory()->create(['currency_code' => 'USD']);

    $this->patchJson("/store/carts/{$cart->public_id}", ['email' => 'Buyer@Example.com'])
        ->assertOk()
        ->assertJsonPath('data.attributes.email', 'buyer@example.com');

    expect($cart->refresh()->email)->toBe('buyer@example.com');
});

it('changes the cart currency and re-prices the lines', function (): void {
    setupCurrencies(['USD', 'EUR']);
    Currency::query()->where('code', 'EUR')->update(['is_enabled' => true]);

    $eur = Currency::query()->where('code', 'EUR')->first();
    $this->product->prices()->create(['amount' => 3000, 'currency_id' => $eur->id]);

    $cart = Cart::factory()->create([
        'currency_code' => 'USD',
        'shipping_option_id' => 'main-carrier:standard',
        'shipping_amount' => 700,
    ]);
    $cart->lines()->create([
        'purchasable_type' => $this->product->getMorphClass(),
        'purchasable_id' => $this->product->id,
        'quantity' => 2,
        'unit_price_amount' => 2500,
    ]);

    $this->patchJson("/store/carts/{$cart->public_id}", ['currency_code' => 'eur'])
        ->assertOk()
        ->assertJsonPath('data.attributes.currency_code', 'EUR')
        ->assertJsonPath('data.attributes.subtotal', 6000);

    $cart->refresh();

    expect($cart->lines()->first()->unit_price_amount)->toBe(3000)
        ->and($cart->shipping_option_id)->toBeNull()
        ->and($cart->shipping_amount)->toBeNull();
});

it('rejects a currency the shop does not sell in on update', function (): void {
    $cart = Cart::factory()->create(['currency_code' => 'USD']);

    $this->patchJson("/store/carts/{$cart->public_id}", ['currency_code' => 'XXX'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.0.source.pointer', '/data/attributes/currency_code');
});

it('rejects a currency that is enabled but not configured for the shop', function (): void {
    // The shop sells in USD only (beforeEach). EUR exists and is enabled, but it
    // is not among the configured currencies, so it must not be accepted.
    $cart = Cart::factory()->create(['currency_code' => 'USD']);

    $this->patchJson("/store/carts/{$cart->public_id}", ['currency_code' => 'EUR'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.0.code', 'exists')
        ->assertJsonPath('errors.0.source.pointer', '/data/attributes/currency_code');

    expect($cart->refresh()->currency_code)->toBe('USD');
});

it('rejects a currency change when a line has no price in it, without repricing the other lines', function (): void {
    setupCurrencies(['USD', 'EUR']);
    Currency::query()->where('code', 'EUR')->update(['is_enabled' => true]);
    $this->product->prices()->create(['amount' => 3000, 'currency_id' => Currency::query()->where('code', 'EUR')->value('id')]);

    $cart = Cart::factory()->create(['currency_code' => 'USD']);

    foreach ([$this->product, Product::factory()->standard()->publish()->create()] as $product) {
        $cart->lines()->create([
            'purchasable_type' => $product->getMorphClass(),
            'purchasable_id' => $product->id,
            'quantity' => 1,
            'unit_price_amount' => 2500,
        ]);
    }

    $this->patchJson("/store/carts/{$cart->public_id}", ['currency_code' => 'EUR'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.0.code', 'price_missing')
        ->assertJsonPath('errors.0.source.pointer', '/data/attributes/currency_code');

    expect($cart->refresh()->currency_code)->toBe('USD')
        ->and($cart->lines()->pluck('unit_price_amount')->all())->toBe([2500, 2500]);
});

it('rejects an update on a completed cart', function (): void {
    $cart = Cart::factory()->create(['currency_code' => 'USD', 'completed_at' => now()]);

    $this->patchJson("/store/carts/{$cart->public_id}", ['metadata' => ['note' => 'late']])
        ->assertConflict();
});

it('clears the payment session when the currency changes', function (): void {
    setupCurrencies(['USD', 'EUR']);

    $eur = Currency::query()->where('code', 'EUR')->first();
    $this->product->prices()->create(['amount' => 3000, 'currency_id' => $eur->id]);

    $cart = Cart::factory()->create(['currency_code' => 'USD']);
    resolve(CartManager::class)->setPaymentSession($cart, ['driver' => 'manual', 'reference' => 'ref_1', 'amount' => 2500, 'currency' => 'USD']);

    $cart->lines()->create([
        'purchasable_type' => $this->product->getMorphClass(),
        'purchasable_id' => $this->product->id,
        'quantity' => 1,
        'unit_price_amount' => 2500,
    ]);

    $this->patchJson("/store/carts/{$cart->public_id}", ['currency_code' => 'EUR'])->assertOk();

    expect($cart->refresh()->payment_session)->toBeNull();
});

it('drops a coupon that no longer applies after a currency change', function (): void {
    setupCurrencies(['USD', 'EUR']);

    $eur = Currency::query()->where('code', 'EUR')->first();
    $this->product->prices()->create(['amount' => 3000, 'currency_id' => $eur->id]);

    $discount = Discount::factory()->create([
        'code' => 'FLAT5',
        'is_active' => true,
        'type' => DiscountType::FixedAmount,
        'value' => 500,
        'apply_to' => DiscountApplyTo::Order,
        'eligibility' => DiscountEligibility::Everyone,
        'min_required' => DiscountRequirement::None,
        'start_at' => now()->subDay(),
        'end_at' => now()->addMonth(),
    ]);

    $cart = Cart::factory()->create(['currency_code' => 'USD']);
    $cart->promotions()->create([
        'discount_id' => $discount->id,
        'source' => 'code',
        'code' => 'FLAT5',
    ]);
    $cart->lines()->create([
        'purchasable_type' => $this->product->getMorphClass(),
        'purchasable_id' => $this->product->id,
        'quantity' => 1,
        'unit_price_amount' => 2500,
    ]);

    $this->patchJson("/store/carts/{$cart->public_id}", ['currency_code' => 'EUR'])
        ->assertOk()
        ->assertJsonPath('data.attributes.promotions', []);

    expect($cart->promotions()->count())->toBe(0);
});

it('rejects metadata that exceeds the size limit', function (): void {
    $cart = Cart::factory()->create(['currency_code' => 'USD']);

    $this->patchJson("/store/carts/{$cart->public_id}", ['metadata' => ['blob' => str_repeat('x', 5000)]])
        ->assertUnprocessable()
        ->assertJsonPath('errors.0.source.pointer', '/data/attributes/metadata');
});

it('clears the metadata when null is sent', function (): void {
    $cart = Cart::factory()->create(['currency_code' => 'USD', 'metadata' => ['note' => 'gift']]);

    $this->patchJson("/store/carts/{$cart->public_id}", ['metadata' => null])
        ->assertOk()
        ->assertJsonPath('data.attributes.metadata', null);

    expect($cart->refresh()->metadata)->toBeNull();
});

it('keeps the existing email when null is sent', function (): void {
    $cart = Cart::factory()->create(['currency_code' => 'USD', 'email' => 'keep@example.com']);

    $this->patchJson("/store/carts/{$cart->public_id}", ['email' => null])->assertOk();

    expect($cart->refresh()->email)->toBe('keep@example.com');
});

it('transfers a guest cart to the authenticated customer', function (): void {
    $cart = Cart::factory()->create(['currency_code' => 'USD']);
    $customer = User::factory()->create();

    Sanctum::actingAs($customer, ['store']);

    $this->postJson("/store/carts/{$cart->public_id}/transfer")
        ->assertOk()
        ->assertJsonPath('data.id', (string) $cart->public_id);

    expect($cart->refresh()->customer_id)->toBe($customer->id);
});

it('folds the guest cart into the cart the customer already owns on transfer', function (): void {
    $customer = User::factory()->create();

    $guestCart = Cart::factory()->create(['currency_code' => 'USD']);
    $ownedCart = Cart::factory()->create(['currency_code' => 'USD', 'customer_id' => $customer->id]);

    $cartManager = resolve(CartManager::class);
    $cartManager->add($guestCart, $this->product, quantity: 2);
    $cartManager->add($ownedCart, $this->product, quantity: 1);

    Sanctum::actingAs($customer, ['store']);

    $this->postJson("/store/carts/{$guestCart->public_id}/transfer")
        ->assertOk()
        ->assertJsonPath('data.id', (string) $ownedCart->public_id);

    expect($ownedCart->lines()->first()->quantity)->toBe(3)
        ->and(Cart::query()->find($guestCart->id))->toBeNull();

    $this->getJson("/store/carts/{$guestCart->public_id}")->assertNotFound();
});

it('is idempotent when transferring an already owned cart', function (): void {
    $customer = User::factory()->create();
    $cart = Cart::factory()->create(['currency_code' => 'USD', 'customer_id' => $customer->id]);

    Sanctum::actingAs($customer, ['store']);

    $this->postJson("/store/carts/{$cart->public_id}/transfer")->assertOk();

    expect($cart->refresh()->customer_id)->toBe($customer->id);
});

it('refuses to transfer a cart owned by another customer', function (): void {
    $owner = User::factory()->create();
    $cart = Cart::factory()->create(['currency_code' => 'USD', 'customer_id' => $owner->id]);

    Sanctum::actingAs(User::factory()->create(), ['store']);

    $this->postJson("/store/carts/{$cart->public_id}/transfer")->assertForbidden();

    expect($cart->refresh()->customer_id)->toBe($owner->id);
});

it('refuses to transfer a completed guest cart', function (): void {
    $cart = Cart::factory()->create(['currency_code' => 'USD', 'completed_at' => now()]);

    Sanctum::actingAs(User::factory()->create(), ['store']);

    $this->postJson("/store/carts/{$cart->public_id}/transfer")
        ->assertConflict()
        ->assertJsonPath('errors.0.code', 'cart_completed');
});

it('attaches the guest cart to the new account at registration', function (): void {
    $cart = Cart::factory()->create(['currency_code' => 'USD']);

    $response = $this->postJson('/store/auth/register', [
        'last_name' => 'Doe',
        'email' => 'jane@example.com',
        'password' => 'super-secret-password',
        'cart_id' => $cart->public_id,
    ])->assertCreated()->assertJsonPath('meta.cart_id', $cart->public_id);

    expect($cart->refresh()->customer_id)->toBe(User::query()->where('email', 'jane@example.com')->firstOrFail()->id);

    $this->getJson("/store/carts/{$cart->public_id}", ['Authorization' => 'Bearer '.$response->json('meta.token')])->assertOk();
});

it('folds the guest cart into the cart the customer already owns at login', function (): void {
    $customer = User::factory()->create(['email' => 'john@example.com', 'password' => Hash::make('correct-password')]);
    $webStore = Channel::query()->where('slug', 'web-store')->value('id');

    $guestCart = Cart::factory()->create(['currency_code' => 'USD', 'channel_id' => $webStore]);
    $ownedCart = Cart::factory()->create(['currency_code' => 'USD', 'customer_id' => $customer->id, 'channel_id' => $webStore]);

    $cartManager = resolve(CartManager::class);
    $cartManager->add($guestCart, $this->product, quantity: 2);
    $cartManager->add($ownedCart, $this->product, quantity: 1);

    $login = ['email' => 'john@example.com', 'password' => 'correct-password', 'cart_id' => $guestCart->public_id];

    $this->postJson('/store/auth/login', $login)->assertOk()->assertJsonPath('meta.cart_id', $ownedCart->public_id);

    expect($ownedCart->lines()->first()->quantity)->toBe(3)
        ->and(Cart::query()->find($guestCart->id))->toBeNull();

    $this->postJson('/store/auth/login', $login)->assertOk()->assertJsonPath('meta.cart_id', $ownedCart->public_id);

    expect($ownedCart->lines()->first()->quantity)->toBe(3);
});

it('keeps the carts of other channels apart on transfer and at login', function (): void {
    $customer = User::factory()->create(['email' => 'john@example.com', 'password' => Hash::make('correct-password')]);
    $mobileApp = Channel::factory()->create(['slug' => 'mobile-app', 'is_enabled' => true, 'is_default' => false]);
    $this->product->channels()->attach($mobileApp->id);

    $webCart = Cart::factory()->create([
        'currency_code' => 'USD',
        'customer_id' => $customer->id,
        'channel_id' => Channel::query()->where('slug', 'web-store')->value('id'),
    ]);
    $mobileCart = Cart::factory()->create(['currency_code' => 'USD', 'channel_id' => $mobileApp->id]);

    $cartManager = resolve(CartManager::class);
    $cartManager->add($webCart, $this->product, quantity: 1);
    $cartManager->add($mobileCart, $this->product, quantity: 2);

    $login = ['email' => 'john@example.com', 'password' => 'correct-password'];

    $this->postJson('/store/auth/login', [...$login, 'cart_id' => $mobileCart->public_id], ['X-Shopper-Channel' => 'mobile-app'])
        ->assertOk()
        ->assertJsonPath('meta.cart_id', $mobileCart->public_id);

    expect($mobileCart->refresh()->customer_id)->toBe($customer->id)
        ->and($webCart->lines()->first()->quantity)->toBe(1);

    $mobileCart->update(['completed_at' => now()]);

    $this->postJson('/store/auth/login', $login, ['X-Shopper-Channel' => 'mobile-app'])
        ->assertOk()
        ->assertJsonPath('meta.cart_id', null);

    $this->postJson('/store/auth/login', $login)->assertOk()->assertJsonPath('meta.cart_id', $webCart->public_id);
});

it('claims a guest cart whole when a line has no price in the customer currency', function (): void {
    $customer = User::factory()->create(['email' => 'john@example.com', 'password' => Hash::make('correct-password')]);

    $guestCart = Cart::factory()->create(['currency_code' => 'USD']);
    $ownedCart = Cart::factory()->create(['currency_code' => 'EUR', 'customer_id' => $customer->id]);

    resolve(CartManager::class)->add($guestCart, $this->product, quantity: 2);

    $this->postJson('/store/auth/login', [
        'email' => 'john@example.com',
        'password' => 'correct-password',
        'cart_id' => $guestCart->public_id,
    ])->assertOk()->assertJsonPath('meta.cart_id', $guestCart->public_id);

    expect($guestCart->refresh()->customer_id)->toBe($customer->id)
        ->and($guestCart->currency_code)->toBe('USD')
        ->and($guestCart->lines()->first()->unit_price_amount)->toBe(2500)
        ->and($ownedCart->lines()->count())->toBe(0);

    $otherGuestCart = Cart::factory()->create(['currency_code' => 'USD']);
    resolve(CartManager::class)->add($otherGuestCart, $this->product, quantity: 1);

    Sanctum::actingAs($customer, ['store']);

    $this->postJson("/store/carts/{$otherGuestCart->public_id}/transfer")
        ->assertOk()
        ->assertJsonPath('data.id', $otherGuestCart->public_id);

    expect($otherGuestCart->refresh()->customer_id)->toBe($customer->id);
});

it('ignores an unknown, completed or foreign cart at login', function (): void {
    $owner = User::factory()->create();
    User::factory()->create(['email' => 'john@example.com', 'password' => Hash::make('correct-password')]);

    $completed = Cart::factory()->create(['currency_code' => 'USD', 'completed_at' => now()]);
    $foreign = Cart::factory()->create(['currency_code' => 'USD', 'customer_id' => $owner->id]);

    foreach (['01JUNKNOWNCARTIDENTIFIER00', $completed->public_id, $foreign->public_id] as $cartId) {
        $this->postJson('/store/auth/login', [
            'email' => 'john@example.com',
            'password' => 'correct-password',
            'cart_id' => $cartId,
        ])->assertOk()->assertJsonPath('meta.cart_id', null);
    }

    expect($foreign->refresh()->customer_id)->toBe($owner->id)
        ->and($completed->refresh()->customer_id)->toBeNull();
});

it('requires authentication to transfer a cart', function (): void {
    $cart = Cart::factory()->create(['currency_code' => 'USD']);

    $this->postJson("/store/carts/{$cart->public_id}/transfer")->assertUnauthorized();
});

it('returns 404 when transferring an unknown cart', function (): void {
    Sanctum::actingAs(User::factory()->create(), ['store']);

    $this->postJson('/store/carts/01JUNKNOWNCARTIDENTIFIER00/transfer')->assertNotFound();
});

it('expands the payment method of the cart on demand', function (): void {
    $method = PaymentMethod::factory()->create(['title' => 'Card', 'is_enabled' => true, 'driver' => 'manual']);
    $cartId = $this->postJson('/store/carts')->json('data.id');
    Cart::query()->where('public_id', $cartId)->update(['payment_method_id' => $method->id]);

    $this->getJson("/store/carts/{$cartId}?include=paymentMethod")
        ->assertOk()
        ->assertJsonPath('data.relationships.paymentMethod.data.id', $method->public_id)
        ->assertJsonPath('included.0.type', 'payment-methods');
});

it('answers a null payment method relationship on a fresh cart', function (): void {
    $cartId = $this->postJson('/store/carts')->json('data.id');

    $this->getJson("/store/carts/{$cartId}?include=paymentMethod")
        ->assertOk()
        ->assertJsonPath('data.relationships.paymentMethod.data', null);
});

it('serializes a product line and a variant line of the same cart', function (): void {
    $variant = ProductVariant::factory()->create(['product_id' => $this->product->id]);
    $variant->prices()->create(['amount' => 3000, 'currency_id' => $this->currency->id]);
    $variant->mutateStock($this->inventory->id, 20);

    $cartId = $this->postJson('/store/carts')->json('data.id');
    $this->postJson("/store/carts/{$cartId}/lines", ['purchasable_type' => 'product', 'purchasable_id' => $this->product->public_id])->assertOk();
    $this->postJson("/store/carts/{$cartId}/lines", ['purchasable_type' => 'variant', 'purchasable_id' => $variant->public_id])->assertOk();

    $types = collect($this->getJson("/store/carts/{$cartId}?include=lines.purchasable")->assertOk()->json('included'))
        ->pluck('type')->unique()->sort()->values()->all();

    expect($types)->toBe(['cart-lines', 'products', 'variants']);
});

it('rejects an include outside the cart allowlist', function (): void {
    $hidden = Category::factory()->create(['name' => 'Hidden', 'slug' => 'hidden', 'is_enabled' => false]);
    $this->product->categories()->attach($hidden);

    $cartId = $this->postJson('/store/carts')->json('data.id');
    $this->postJson("/store/carts/{$cartId}/lines", ['purchasable_type' => 'product', 'purchasable_id' => $this->product->public_id])->assertOk();

    $this->getJson("/store/carts/{$cartId}?include=lines.purchasable.categories")
        ->assertStatus(Response::HTTP_BAD_REQUEST)
        ->assertJsonPath('errors.0.code', 'bad_request');
});

it('includes the product of a variant line through a three level include', function (): void {
    $parent = Product::factory()->publish()->create();
    $variant = ProductVariant::factory()->create(['product_id' => $parent->id]);
    $variant->prices()->create(['amount' => 3000, 'currency_id' => $this->currency->id]);
    $variant->mutateStock($this->inventory->id, 20);

    $cartId = $this->postJson('/store/carts')->json('data.id');
    $this->postJson("/store/carts/{$cartId}/lines", ['purchasable_type' => 'product', 'purchasable_id' => $this->product->public_id])->assertOk();
    $this->postJson("/store/carts/{$cartId}/lines", ['purchasable_type' => 'variant', 'purchasable_id' => $variant->public_id])->assertOk();

    $included = collect($this->getJson("/store/carts/{$cartId}?include=lines.purchasable.product")->assertOk()->json('included'));

    expect($included->pluck('type')->unique()->sort()->values()->all())->toBe(['cart-lines', 'products', 'variants'])
        ->and($included->where('type', 'products')->pluck('id')->sort()->values()->all())->toBe(collect([$this->product->public_id, $parent->public_id])->sort()->values()->all())
        ->and($included->firstWhere('type', 'variants')['relationships']['product']['data']['id'])->toBe($parent->public_id);
});
