<?php

declare(strict_types=1);

use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Shopper\Core\Models\Currency;
use Shopper\Core\Models\Price;
use Shopper\Core\Models\Product;
use Shopper\Livewire\Components\Products\Pricing;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

beforeEach(function (): void {
    setupCurrencies(['USD', 'EUR']);

    $this->user = User::factory()->create();
    $this->user->givePermissionTo('products.edit');
    $this->actingAs($this->user);
});

describe(Pricing::class, function (): void {
    it('offers to add a price again once one is deleted', function (): void {
        $product = Product::factory()->create();

        $prices = Currency::query()->whereIn('code', ['USD', 'EUR'])->get()
            ->map(fn (Currency $currency): Price => Price::factory()->create([
                'priceable_type' => $product->getMorphClass(),
                'priceable_id' => $product->id,
                'currency_id' => $currency->id,
            ]));

        Livewire::test(Pricing::class, ['model' => $product->fresh()])
            ->assertDontSee(__('shopper::pages/products.pricing.add'))
            ->callAction(TestAction::make(DeleteAction::class)->table($prices->first()))
            ->assertSee(__('shopper::pages/products.pricing.add'));

        expect($product->prices()->count())->toBe(1);
    });
});
