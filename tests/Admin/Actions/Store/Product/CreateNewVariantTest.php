<?php

declare(strict_types=1);

use Shopper\Actions\Store\Product\CreateNewVariant;
use Shopper\Core\Enum\ProductType;
use Shopper\Core\Models\Contracts\Product as ProductContract;
use Shopper\Core\Models\Contracts\ProductVariant as ProductVariantContract;
use Shopper\Core\Models\Currency;
use Shopper\Core\Models\Inventory;
use Tests\Core\Stubs\Product;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

beforeEach(function (): void {

    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

describe(CreateNewVariant::class, function (): void {
    it('creates new variant with all data', function (): void {
        Inventory::factory()->create(['is_default' => true]);
        /** @var ProductContract $product */
        $product = Product::factory()->create(['type' => ProductType::Variant]);
        $currency = Currency::query()->first();

        /** @var ProductVariantContract $variant */
        $variant = app()->call(CreateNewVariant::class, ['data' => [
            'product_id' => $product->id,
            'name' => 'Test Variant',
            'sku' => 'VAR-001',
            'quantity' => 10,
            'prices' => [
                $currency->id => ['amount' => 1000, 'compare_amount' => 1200],
            ],
        ]]);

        expect($variant->sku)->toBe('VAR-001')
            ->and($variant->stock)->toBe(10)
            ->and($variant->inventoryHistories()->sole()->stock_after)->toBe(10)
            ->and($variant->prices()->count())->toBe(1);
    });

    it('assigns incremental positions per product', function (): void {
        /** @var ProductContract $product */
        $product = Product::factory()->create(['type' => ProductType::Variant]);

        /** @var ProductVariantContract $first */
        $first = app()->call(CreateNewVariant::class, ['data' => [
            'product_id' => $product->id,
            'name' => 'First Variant',
            'sku' => 'VAR-POS-1',
        ]]);

        /** @var ProductVariantContract $second */
        $second = app()->call(CreateNewVariant::class, ['data' => [
            'product_id' => $product->id,
            'name' => 'Second Variant',
            'sku' => 'VAR-POS-2',
        ]]);

        expect($first->position)->toBe(1)
            ->and($second->position)->toBe(2);
    });
})->group('actions', 'product');
