<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Shopper\Core\Models\Country;
use Shopper\Core\Models\TaxZone;
use Shopper\Core\Taxes\TaxCalculationContext;
use Shopper\Core\Taxes\TaxCalculator;

pest()->extend(Tests\Core\TestCase::class);

it('serves the resolved tax zone from the cache and invalidates it when a zone changes', function (): void {
    $country = Country::query()->where('cca2', 'US')->first()
        ?? Country::factory()->create(['cca2' => 'US', 'name' => 'United States']);

    $zone = TaxZone::factory()->create([
        'country_id' => $country->id,
        'is_tax_inclusive' => false,
    ]);

    $context = new TaxCalculationContext(countryCode: 'US');

    $resolved = resolve(TaxCalculator::class)->resolveZone($context);
    expect($resolved->is_tax_inclusive)->toBeFalse();

    $zone->update(['is_tax_inclusive' => true]);

    app()->forgetInstance(TaxCalculator::class);

    $fresh = resolve(TaxCalculator::class)->resolveZone($context);
    expect($fresh->is_tax_inclusive)->toBeTrue();
})->group('core', 'taxes');

it('resolves the tax zone again on a cache that refuses to unserialize models', function (): void {
    config(['cache.default' => 'array', 'cache.stores.array.serialize' => true, 'cache.serializable_classes' => false]);
    Cache::forgetDriver('array');

    $country = Country::query()->where('cca2', 'US')->first()
        ?? Country::factory()->create(['cca2' => 'US', 'name' => 'United States']);

    $zone = TaxZone::factory()->create(['country_id' => $country->id, 'is_tax_inclusive' => true]);

    foreach ([1, 2] as $request) {
        app()->forgetInstance(TaxCalculator::class);

        $resolved = resolve(TaxCalculator::class)->resolveZone(new TaxCalculationContext(countryCode: 'US'));

        expect($resolved->id)->toBe($zone->id)
            ->and($resolved->is_tax_inclusive)->toBeTrue();
    }
})->group('core', 'taxes');
