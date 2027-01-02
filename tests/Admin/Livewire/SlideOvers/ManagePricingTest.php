<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Core\Models\Currency;
use Shopper\Livewire\SlideOvers\ManagePricing;
use Tests\Core\Stubs\Product;
use Tests\Core\Stubs\ProductVariant;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

beforeEach(function (): void {

    setupCurrencies(['USD', 'EUR']);

    $this->user = User::factory()->create();
    $this->user->givePermissionTo('products.edit');
    $this->actingAs($this->user);
});

describe(ManagePricing::class, function (): void {
    it('requires products.variants.edit to price a variant', function (): void {
        $variant = ProductVariant::factory()->create(['product_id' => Product::factory()->create()->id]);

        Livewire::test(ManagePricing::class, [
            'modelId' => $variant->id,
            'modelType' => ProductVariant::class,
        ])->assertForbidden();
    });

    it('loads model with prices on mount', function (): void {
        $product = Product::factory()->create();

        $component = Livewire::test(ManagePricing::class, [
            'modelId' => $product->id,
            'modelType' => Product::class,
        ]);

        expect($component->get('model'))->not->toBeNull()
            ->and($component->get('model')->id)->toBe($product->id);
    });

    it('loads currencies from settings', function (): void {
        $product = Product::factory()->create();

        $component = Livewire::test(ManagePricing::class, [
            'modelId' => $product->id,
            'modelType' => Product::class,
        ]);

        $currencies = $component->get('currencies');

        expect($currencies)->toHaveCount(2)
            ->and($currencies->pluck('code')->toArray())->toContain('USD', 'EUR');
    });

    it('loads single currency when currencyId is provided', function (): void {
        $product = Product::factory()->create();
        $usdCurrency = Currency::query()->where('code', 'USD')->first();

        $component = Livewire::test(ManagePricing::class, [
            'modelId' => $product->id,
            'modelType' => Product::class,
            'currencyId' => $usdCurrency->id,
        ]);

        $currencies = $component->get('currencies');

        expect($currencies)->toHaveCount(1)
            ->and($currencies->first()->code)->toBe('USD');
    });

    it('can save pricing for product', function (): void {
        $product = Product::factory()->create();
        $usdCurrency = Currency::query()->where('code', 'USD')->first();

        Livewire::test(ManagePricing::class, [
            'modelId' => $product->id,
            'modelType' => Product::class,
        ])
            ->fillForm([
                $usdCurrency->id => [
                    'amount' => 100,
                    'compare_amount' => 150,
                ],
            ])
            ->call('save')
            ->assertDispatched('product.pricing.manage');

        $product->refresh();

        expect($product->prices)->toHaveCount(1)
            ->and($product->prices->first()->amount)->toBe(10000);
    });

    it('keeps the cost of a price when only its amount is edited', function (): void {
        $product = Product::factory()->create();
        $usd = Currency::query()->where('code', 'USD')->first();
        $product->prices()->create(['currency_id' => $usd->id, 'amount' => 5000, 'cost_amount' => 3000]);

        Livewire::test(ManagePricing::class, [
            'modelId' => $product->id,
            'modelType' => Product::class,
        ])
            ->fillForm([$usd->id => ['amount' => 60]])
            ->call('save')
            ->assertHasNoErrors();

        $price = $product->prices()->sole();

        expect($price->amount)->toBe(6000)
            ->and($price->cost_amount)->toBe(3000);
    });

    it('stores a price beyond a million in a currency without minor unit and rejects a fraction of it', function (): void {
        setupCurrencies(['XAF'], 'XAF');
        $product = Product::factory()->create();
        $xaf = Currency::query()->where('code', 'XAF')->first();

        Livewire::test(ManagePricing::class, [
            'modelId' => $product->id,
            'modelType' => Product::class,
        ])
            ->fillForm([$xaf->id => ['amount' => 0.5]])
            ->call('save')
            ->assertHasErrors(["data.{$xaf->id}.amount"])
            ->fillForm([$xaf->id => ['amount' => 1_500_000]])
            ->call('save')
            ->assertHasNoErrors();

        expect($product->prices()->value('amount'))->toBe(1_500_000);
    });

    it('stores a price with three decimals in thousandths', function (): void {
        setupCurrencies(['KWD'], 'KWD');
        $product = Product::factory()->create();
        $kwd = Currency::query()->where('code', 'KWD')->first();

        Livewire::test(ManagePricing::class, [
            'modelId' => $product->id,
            'modelType' => Product::class,
        ])
            ->fillForm([$kwd->id => ['amount' => 5.125]])
            ->call('save')
            ->assertHasNoErrors();

        expect($product->prices()->value('amount'))->toBe(5125);
    });

    it('masks an empty three-decimal price with three decimals', function (): void {
        setupCurrencies(['KWD'], 'KWD');
        $product = Product::factory()->create();

        $html = html_entity_decode(Livewire::test(ManagePricing::class, [
            'modelId' => $product->id,
            'modelType' => Product::class,
        ])->html());

        expect($html)->toContain("\$money(\$input, '.', ',', 3)")
            ->not->toContain("\$money(\$input, '.', ',', 2)");
    });

    it('stores an HTG price in cents', function (): void {
        setupCurrencies(['HTG'], 'HTG');
        $product = Product::factory()->create();
        $htg = Currency::query()->where('code', 'HTG')->first();

        Livewire::test(ManagePricing::class, [
            'modelId' => $product->id,
            'modelType' => Product::class,
        ])
            ->fillForm([$htg->id => ['amount' => 10_000_000]])
            ->call('save')
            ->assertHasErrors(["data.{$htg->id}.amount"])
            ->fillForm([$htg->id => ['amount' => 1_500_000]])
            ->call('save')
            ->assertHasNoErrors();

        expect($product->prices()->value('amount'))->toBe(150_000_000);
    });

    it('makes a product free with a price of zero and gives no price to a currency left blank', function (): void {
        $product = Product::factory()->create();
        $usd = Currency::query()->where('code', 'USD')->first();
        $eur = Currency::query()->where('code', 'EUR')->first();
        $product->prices()->create(['currency_id' => $usd->id, 'amount' => 1000]);

        Livewire::test(ManagePricing::class, [
            'modelId' => $product->id,
            'modelType' => Product::class,
        ])
            ->fillForm([
                $usd->id => ['amount' => 0],
                $eur->id => ['amount' => ''],
            ])
            ->call('save')
            ->assertHasNoErrors();

        expect($product->prices()->pluck('amount', 'currency_id')->all())->toBe([$usd->id => 0]);
    });

    it('dispatches event after saving pricing', function (): void {
        $product = Product::factory()->create();

        Livewire::test(ManagePricing::class, [
            'modelId' => $product->id,
            'modelType' => Product::class,
        ])
            ->call('save')
            ->assertDispatched('product.pricing.manage');
    });
})->group('livewire', 'slideovers', 'products');
