<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Shopper\Core\Models\Setting;

pest()->extend(Tests\Core\TestCase::class);

it('reads a setting that holds no value from the database once', function (): void {
    DB::enableQueryLog();

    expect(shopper_setting('never_filled'))->toBeNull()
        ->and(shopper_setting('never_filled'))->toBeNull()
        ->and(collect(DB::getQueryLog())->filter(fn (array $query): bool => str_contains($query['query'], shopper_table('settings'))))->toHaveCount(1);
});

it('reads a setting written outside the admin after its missing value was cached', function (): void {
    expect(shopper_setting('never_filled'))->toBeNull();

    Setting::query()->create(['key' => 'never_filled', 'value' => ['filled']]);

    expect(shopper_setting('never_filled'))->toBe(['filled']);
});
