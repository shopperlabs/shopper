<?php

declare(strict_types=1);

use Shopper\Core\Models\Channel;
use Shopper\Core\Models\Product;

pest()->extend(Tests\Upgrade\TestCase::class);

describe('shopper:upgrade:assign-default-channel', function (): void {
    it('attaches the products of no channel, deleted ones included, to the default channel', function (): void {
        $kiosk = Channel::factory()->create(['slug' => 'kiosk', 'is_default' => false]);

        $sold = Product::factory()->create();
        $sold->channels()->attach($kiosk->id);
        $orphan = Product::factory()->create();
        $deleted = Product::factory()->create();
        $deleted->delete();

        $this->artisan('shopper:upgrade:assign-default-channel', ['--force' => true])->assertSuccessful();

        expect($sold->channels()->pluck('slug')->all())->toBe(['kiosk'])
            ->and($orphan->channels()->pluck('slug')->all())->toBe(['web-store'])
            ->and($deleted->channels()->pluck('slug')->all())->toBe(['web-store']);
    });

    it('attaches them to the channel the Store API falls back on', function (): void {
        Channel::factory()->create(['slug' => 'kiosk', 'is_default' => false, 'is_enabled' => true]);
        config(['shopper.http.channel.default_slug' => 'kiosk']);

        $product = Product::factory()->create();

        $this->artisan('shopper:upgrade:assign-default-channel', ['--force' => true])->assertSuccessful();

        expect($product->channels()->pluck('slug')->all())->toBe(['kiosk']);
    });

    it('fails when no channel is flagged as default', function (): void {
        Channel::query()->update(['is_default' => false]);
        $product = Product::factory()->create();

        $this->artisan('shopper:upgrade:assign-default-channel', ['--force' => true])->assertFailed();

        expect($product->channels()->count())->toBe(0);
    });

    it('names the configured channel when it does not exist or is disabled', function (): void {
        config(['shopper.http.channel.default_slug' => 'kiosk']);
        Product::factory()->create();

        $this->artisan('shopper:upgrade:assign-default-channel', ['--force' => true])
            ->expectsOutputToContain('[kiosk]')
            ->assertFailed();
    });
});
