<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Shopper\Core\Models\Channel;
use Shopper\Http\Contracts\ChannelResolver;

pest()->extend(Tests\Http\TestCase::class);

function resolvableChannel(string $slug, bool $enabled = true): Channel
{
    return Channel::factory()->create([
        'slug' => $slug,
        'is_enabled' => $enabled,
        'is_default' => false,
    ]);
}

it('resolves an enabled channel by its slug from the request header', function (): void {
    $channel = resolvableChannel('webstore');

    $request = Request::create('/store/anything');
    $request->headers->set('X-Shopper-Channel', 'webstore');

    expect(app(ChannelResolver::class)->resolve($request)?->getKey())->toBe($channel->getKey());
});

it('falls back to the configured default slug when no header is present', function (): void {
    config()->set('shopper.http.channel.default_slug', 'mobile-app');
    resolvableChannel('mobile-app');

    $resolved = app(ChannelResolver::class)->resolve(Request::create('/store/anything'));

    expect($resolved?->slug)->toBe('mobile-app');
});

it('falls back to the default channel when the header names no enabled channel', function (): void {
    $request = Request::create('/store/anything');
    $request->headers->set('X-Shopper-Channel', 'unknown-channel');

    expect(app(ChannelResolver::class)->resolve($request)?->slug)->toBe('web-store')
        ->and(app(ChannelResolver::class)->resolve(Request::create('/store/anything'))?->slug)->toBe('web-store');

    Channel::query()->where('is_default', true)->sole()->update(['is_default' => false]);
    resolvableChannel('mobile-app')->update(['is_default' => true]);

    expect(app(ChannelResolver::class)->resolve($request)?->slug)->toBe('mobile-app');
});

it('returns null when no channel resolves and no default is configured', function (): void {
    Channel::query()->update(['is_default' => false]);

    $request = Request::create('/store/anything');
    $request->headers->set('X-Shopper-Channel', 'unknown-channel');

    expect(app(ChannelResolver::class)->resolve($request))->toBeNull();
});

it('ignores disabled channels', function (): void {
    Channel::query()->update(['is_default' => false]);
    resolvableChannel('webstore', enabled: false);

    $request = Request::create('/store/anything');
    $request->headers->set('X-Shopper-Channel', 'webstore');

    expect(app(ChannelResolver::class)->resolve($request))->toBeNull();
});

it('resolves the channel again on a cache that refuses to unserialize models', function (): void {
    config(['cache.default' => 'array', 'cache.stores.array.serialize' => true, 'cache.serializable_classes' => false]);
    Cache::forgetDriver('array');

    $channel = resolvableChannel('webstore');

    $request = Request::create('/store/anything');
    $request->headers->set('X-Shopper-Channel', 'webstore');

    foreach ([1, 2] as $attempt) {
        expect(app(ChannelResolver::class)->resolve($request)?->getKey())->toBe($channel->getKey());
    }
});
