<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Core\Enum\OrderStatus;
use Shopper\Core\Models\Order;
use Shopper\Core\Models\OrderItem;
use Shopper\Livewire\Pages\Product\Orders;
use Tests\Core\Stubs\Product;
use Tests\Core\Stubs\ProductVariant;
use Tests\Core\Stubs\User;

uses(Tests\Admin\TestCase::class);

function orderOf(Product|ProductVariant $bought, int $quantity = 1, array $attributes = []): Order
{
    $order = Order::factory()->create(['currency_code' => 'USD', ...$attributes]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_type' => $bought->getMorphClass(),
        'product_id' => $bought->id,
        'quantity' => $quantity,
        'unit_price_amount' => 1000,
        'discount_amount' => 0,
    ]);

    return $order;
}

beforeEach(function (): void {
    setupCurrencies();
    Livewire::withoutLazyLoading();

    $this->user = User::factory()->create();
    $this->user->givePermissionTo('products.edit', 'orders.browse', 'orders.read');
    $this->actingAs($this->user);

    $this->product = Product::factory()->create();
});

describe(Orders::class, function (): void {
    it('lists only the orders of the product, with its own quantity and total', function (): void {
        $order = orderOf($this->product, 3);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_type' => $this->product->getMorphClass(),
            'product_id' => Product::factory()->create()->id,
            'quantity' => 5,
        ]);
        $other = orderOf(Product::factory()->create());

        Livewire::test(Orders::class, ['product' => $this->product])
            ->assertCanSeeTableRecords([$order])
            ->assertCanNotSeeTableRecords([$other])
            ->assertTableColumnStateSet('quantity', 3, $order)
            ->assertTableColumnStateSet('total', shopper_money_format(3000, 'USD'), $order);
    });

    it('includes the orders of its variants', function (): void {
        $order = orderOf(ProductVariant::factory()->create(['product_id' => $this->product->id]));

        Livewire::test(Orders::class, ['product' => $this->product])->assertCanSeeTableRecords([$order]);
    });

    it('ignores the orders of a variant of another product that has the same id', function (): void {
        $order = orderOf(ProductVariant::factory()->create([
            'id' => $this->product->id,
            'product_id' => Product::factory()->create()->id,
        ]));

        Livewire::test(Orders::class, ['product' => $this->product])->assertCanNotSeeTableRecords([$order]);
    });

    it('leaves cancelled orders out of the units sold, archived afterwards or not', function (): void {
        orderOf($this->product, 2);
        orderOf($this->product, 4, ['status' => OrderStatus::Cancelled, 'cancelled_at' => now()]);
        orderOf($this->product, 8, ['status' => OrderStatus::Archived, 'cancelled_at' => now(), 'archived_at' => now()]);

        Livewire::test(Orders::class, ['product' => $this->product])
            ->assertCountTableRecords(3)
            ->assertSee(__('shopper::pages/products.orders.description', ['number' => 2]));
    });

    it('requires `orders.browse`', function (): void {
        $this->user->syncPermissions('products.edit');

        Livewire::test(Orders::class, ['product' => $this->product])->assertForbidden();
    });
})->group('livewire', 'products');
