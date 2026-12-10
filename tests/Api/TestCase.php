<?php

declare(strict_types=1);

namespace Tests\Api;

use Laravel\Sanctum\SanctumServiceProvider;
use Livewire\LivewireServiceProvider;
use Shopper\Api\ApiServiceProvider;
use Shopper\Cart\CartServiceProvider;
use Shopper\Core\CoreServiceProvider;
use Shopper\Core\Models\Channel;
use Shopper\Core\Models\Product;
use Shopper\FedEx\FedExServiceProvider;
use Shopper\Http\HttpServiceProvider;
use Shopper\Payment\PaymentServiceProvider;
use Shopper\Shipping\ShippingServiceProvider;
use Shopper\ShopperServiceProvider;
use Shopper\Sidebar\SidebarServiceProvider;
use Shopper\Ups\UpsServiceProvider;
use Shopper\Usps\UspsServiceProvider;
use Spatie\MediaLibrary\MediaLibraryServiceProvider;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\PermissionServiceProvider;
use Tests\Database\Seeders\TestSeeder;

abstract class TestCase extends \Tests\TestCase
{
    protected bool $seed = true;

    protected string $seeder = TestSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->sellNewProductsOnTheDefaultChannel();
    }

    protected function getPackageProviders($app): array
    {
        return [
            LivewireServiceProvider::class,
            CoreServiceProvider::class,
            ShopperServiceProvider::class,
            SidebarServiceProvider::class,
            CartServiceProvider::class,
            PaymentServiceProvider::class,
            ShippingServiceProvider::class,
            UpsServiceProvider::class,
            FedExServiceProvider::class,
            UspsServiceProvider::class,
            MediaLibraryServiceProvider::class,
            PermissionServiceProvider::class,
            SanctumServiceProvider::class,
            HttpServiceProvider::class,
            ApiServiceProvider::class,
        ];
    }

    private function sellNewProductsOnTheDefaultChannel(): void
    {
        $channelId = Channel::query()->where('is_default', true)->value('id');

        Product::created(fn (Product $product) => $product->channels()->attach($channelId));
    }
}
