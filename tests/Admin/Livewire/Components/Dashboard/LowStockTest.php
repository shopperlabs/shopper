<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Core\Enum\ProductType;
use Shopper\Core\Models\Inventory;
use Shopper\Livewire\Components\Dashboard\LowStock;
use Tests\Core\Stubs\Product;
use Tests\Core\Stubs\ProductVariant;
use Tests\Core\Stubs\User;

uses(Tests\Admin\TestCase::class);

function stocked(string $name, int $stock, int $securityStock, array $attributes = []): Product
{
    $product = Product::factory()->create([
        'name' => $name,
        'type' => ProductType::Standard,
        'is_visible' => true,
        'security_stock' => $securityStock,
        ...$attributes,
    ]);

    if ($stock > 0) {
        $product->mutateStock(test()->inventory->id, $stock);
    }

    return $product;
}

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->user->givePermissionTo('products.browse');
    $this->actingAs($this->user, config('shopper.auth.guard'));

    $this->inventory = Inventory::factory()->create();
});

describe(LowStock::class, function (): void {
    it('lists the products that reached their safety stock, the emptiest first', function (): void {
        stocked('At the limit', 3, 3);
        stocked('Sold out', 0, 2);
        stocked('Above the limit', 4, 3);

        $products = Livewire::test(LowStock::class)->instance()->products;

        expect($products->pluck('stock', 'name')->all())->toBe(['Sold out' => 0, 'At the limit' => 3]);
    });

    it('leaves out products without a safety stock, hidden ones, and those with no stock to track', function (): void {
        stocked('No safety stock', 0, 0);
        stocked('Hidden', 0, 5, ['is_visible' => false]);
        stocked('Virtual', 0, 5, ['type' => ProductType::Virtual]);
        stocked('External', 0, 5, ['type' => ProductType::External]);

        Livewire::test(LowStock::class)
            ->assertDontSee(__('shopper::pages/dashboard.low_stock.heading'));
    });

    it('adds up the stock of the variants', function (): void {
        $enough = stocked('Enough', 0, 5, ['type' => ProductType::Variant]);
        $low = stocked('Low', 0, 5, ['type' => ProductType::Variant]);

        ProductVariant::factory()->count(2)->create(['product_id' => $enough->id])
            ->each(fn (ProductVariant $variant) => $variant->mutateStock($this->inventory->id, 3));
        ProductVariant::factory()->count(2)->create(['product_id' => $low->id])
            ->each(fn (ProductVariant $variant) => $variant->mutateStock($this->inventory->id, 2));

        $products = Livewire::test(LowStock::class)->instance()->products;

        expect($products->pluck('stock', 'name')->all())->toBe(['Low' => 4]);
    });

    it('requires `products.browse`', function (): void {
        $this->user->syncPermissions('orders.browse');

        Livewire::test(LowStock::class)->assertForbidden();
    });
})->group('dashboard');
