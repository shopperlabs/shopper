<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Core\Models\Order;
use Shopper\Core\Models\OrderItem;
use Shopper\Livewire\Pages\Order\Index;
use Tests\Core\Stubs\Product;
use Tests\Core\Stubs\User;

uses(Tests\Admin\TestCase::class);

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->user->givePermissionTo('browse_orders');
    $this->actingAs($this->user);
});

describe(Index::class, function (): void {
    it('can render orders index component', function (): void {
        Livewire::test(Index::class)
            ->assertOk()
            ->assertViewIs('shopper::livewire.pages.orders.index');
    });

    it('can list orders in table', function (): void {
        $orders = Order::factory()
            ->count(3)
            ->hasItems(1)
            ->create();

        Livewire::test(Index::class)
            ->loadTable()
            ->assertCanSeeTableRecords($orders);
    });

    it('lists an order after its product is deleted', function (): void {
        $product = Product::factory()->create();
        $item = OrderItem::factory()->for(Order::factory())->create([
            'product_id' => $product->id,
            'product_type' => $product->getMorphClass(),
            'name' => 'Walnut chair',
        ]);

        $product->delete();

        Livewire::test(Index::class)
            ->loadTable()
            ->assertCanSeeTableRecords([$item->order])
            ->assertSee('Walnut chair')
            ->assertSeeHtml('src="'.shopper_fallback_url().'"');
    });
})->group('livewire', 'orders');
