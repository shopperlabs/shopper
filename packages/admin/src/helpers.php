<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use Shopper\ShopperPanel;

if (! function_exists('get_asset_id')) {
    function get_asset_id(string $file): ?string
    {
        $path = __DIR__.'/../dist/'.$file;

        return file_exists($path) ? (string) hash_file('xxh128', $path) : null;
    }
}

if (! function_exists('shopper')) {
    function shopper(): ShopperPanel
    {
        /** @var ShopperPanel $shopper */
        $shopper = app('shopper');

        return $shopper;
    }
}

if (! function_exists('shopper_fallback_url')) {
    function shopper_fallback_url(): string
    {
        return shopper_panel_assets('/images/placeholder.jpg');
    }
}

if (! function_exists('shopper_panel_asset')) {
    function shopper_panel_assets(string $asset): string
    {
        return url(shopper()->prefix().$asset);
    }
}

if (! function_exists('shopper_asset')) {
    function shopper_asset(string $file): string
    {
        // @phpstan-ignore-next-line
        return Storage::disk(config('shopper.media.storage.disk_name'))->url($file);
    }
}
