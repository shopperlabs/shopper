<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Shopper\Core\Events\Products\ProductStockLow;
use Shopper\Core\Models\Inventory;
use Shopper\Core\Models\Product;
use Shopper\Core\Models\ProductVariant;
use Shopper\Core\Models\StockLevel;

pest()->extend(Tests\Core\TestCase::class);

beforeEach(function (): void {
    Event::fake([ProductStockLow::class]);

    $this->inventory = Inventory::factory()->create(['is_default' => true]);
});

describe('Low stock alert', function (): void {
    it('fires once when the stock drops to the safety stock, and again after a restock', function (): void {
        $product = Product::factory()->standard()->create(['security_stock' => 5]);
        $product->mutateStock($this->inventory->id, 10);

        $product->decreaseStock($this->inventory->id, 4);
        Event::assertNotDispatched(ProductStockLow::class);

        $product->decreaseStock($this->inventory->id, -1);
        $product->decreaseStock($this->inventory->id, 2);

        Event::assertDispatchedTimes(ProductStockLow::class, 1);
        Event::assertDispatched(
            ProductStockLow::class,
            fn (ProductStockLow $event): bool => $event->product->is($product) && $event->stock === 5
        );

        $product->mutateStock($this->inventory->id, 10);
        $product->decreaseStock($this->inventory->id, 9);

        Event::assertDispatchedTimes(ProductStockLow::class, 2);
    });

    it('stays silent when the product has no safety stock', function (?int $securityStock): void {
        $product = Product::factory()->standard()->create(['security_stock' => $securityStock]);
        $product->mutateStock($this->inventory->id, 1);

        $product->decreaseStock($this->inventory->id);

        Event::assertNotDispatched(ProductStockLow::class);
    })->with(['zero' => 0, 'null' => null]);

    it('compares the stock of all the variants with the safety stock of their product', function (): void {
        $product = Product::factory()->variant()->create(['security_stock' => 5]);
        $warehouse = Inventory::factory()->create();
        [$small, $large] = ProductVariant::factory()->count(2)->create(['product_id' => $product->id]);
        $small->mutateStock($this->inventory->id, 3);
        $large->mutateStock($warehouse->id, 4);
        ProductVariant::factory()
            ->create(['product_id' => Product::factory()->variant()])
            ->mutateStock($this->inventory->id, 100);
        StockLevel::query()->create([
            'stockable_type' => $product->getMorphClass(),
            'stockable_id' => $small->id,
            'inventory_id' => $this->inventory->id,
            'quantity' => 100,
        ]);

        $small->decreaseStock($this->inventory->id);
        Event::assertNotDispatched(ProductStockLow::class);

        $large->decreaseStock($warehouse->id);

        Event::assertDispatched(
            ProductStockLow::class,
            fn (ProductStockLow $event): bool => $event->product->is($product) && $event->stock === 5
        );
    });

    it('does not fire for a sale that is rolled back or for a stock set by an import', function (): void {
        $product = Product::factory()->standard()->create(['security_stock' => 5]);
        $product->mutateStock($this->inventory->id, 10);

        rescue(fn () => DB::transaction(function () use ($product): void {
            $product->decreaseStock($this->inventory->id, 8);

            throw new RuntimeException;
        }), report: false);

        $product->setStock(2, $this->inventory->id);

        Event::assertNotDispatched(ProductStockLow::class);
    });
});
