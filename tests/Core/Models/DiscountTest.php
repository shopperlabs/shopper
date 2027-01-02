<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Shopper\Core\Models\Campaign;
use Shopper\Core\Models\Currency;
use Shopper\Core\Models\Discount;
use Shopper\Core\Models\Zone;

pest()->extend(Tests\Core\TestCase::class);

describe(Discount::class, function (): void {
    it('checks if discount has reached limit', function (): void {
        $limited = Discount::factory()->create(['usage_limit' => 10, 'total_use' => 10]);
        $notLimited = Discount::factory()->create(['usage_limit' => 10, 'total_use' => 5]);
        $noLimit = Discount::factory()->create(['usage_limit' => null, 'total_use' => 100]);

        expect($limited->hasReachedLimit())->toBeTrue()
            ->and($notLimited->hasReachedLimit())->toBeFalse()
            ->and($noLimit->hasReachedLimit())->toBeFalse();
    });

    it('has items relationship', function (): void {
        $discount = Discount::factory()->create();

        expect($discount->items())->toBeInstanceOf(HasMany::class);
    });

    it('has zone relationship', function (): void {
        $discount = Discount::factory()->create();

        expect($discount->zone())->toBeInstanceOf(BelongsTo::class);
    });

    it('finds with `whereCurrencyIn` the discounts whose `currencyCode()` is one of the codes', function (string $storeCurrency): void {
        setupCurrencies(['USD', 'KWD'], $storeCurrency);

        $zone = fn (string $code): int => Zone::factory()->create(['currency_id' => Currency::query()->where('code', $code)->value('id')])->id;
        $campaign = fn (string $code): int => Campaign::factory()->create(['currency_code' => $code])->id;
        $discounts = collect([
            Discount::factory()->create(['zone_id' => null, 'campaign_id' => null]),
            Discount::factory()->create(['zone_id' => $zone('KWD'), 'campaign_id' => null]),
            Discount::factory()->create(['zone_id' => $zone('USD'), 'campaign_id' => $campaign('KWD')]),
            Discount::factory()->create(['zone_id' => null, 'campaign_id' => $campaign('KWD')]),
            Discount::factory()->create(['zone_id' => null, 'campaign_id' => $campaign('USD')]),
        ]);

        foreach ([['KWD'], ['USD'], ['USD', 'KWD']] as $codes) {
            expect(Discount::query()->whereCurrencyIn($codes)->orderBy('id')->pluck('id')->all())
                ->toBe($discounts->filter(fn (Discount $discount): bool => in_array($discount->currencyCode(), $codes, true))->pluck('id')->values()->all());
        }
    })->with(['USD', 'KWD']);

    it('finds with `whereCurrencyIn` the discounts of a zone whose currency is disabled', function (): void {
        $currency = Currency::query()->where('code', 'BHD')->firstOrFail();
        $discount = Discount::factory()->create(['zone_id' => Zone::factory()->create(['currency_id' => $currency->id])->id]);
        Currency::query()->whereKey($currency->id)->update(['is_enabled' => false]);

        expect(Discount::query()->whereCurrencyIn(['BHD'])->pluck('id')->all())->toBe([$discount->id]);
    });
})->group('discount', 'models');
