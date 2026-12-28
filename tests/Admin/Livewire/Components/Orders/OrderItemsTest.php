<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Core\Models\Order;
use Shopper\Core\Models\OrderItem;
use Shopper\Livewire\Components\Orders\OrderItems;
use Tests\Core\Stubs\Product;
use Tests\Core\Stubs\User;

uses(Tests\Admin\TestCase::class);

it('lists the items of an order after their product is deleted', function (): void {
    $user = User::factory()->create();
    $user->givePermissionTo('read_orders');
    $this->actingAs($user);

    $product = Product::factory()->create();
    $item = OrderItem::factory()->for(Order::factory())->create([
        'product_id' => $product->id,
        'product_type' => $product->getMorphClass(),
        'name' => 'Walnut chair',
    ]);

    $product->delete();

    Livewire::test(OrderItems::class, ['order' => $item->order])
        ->assertOk()
        ->assertSee('Walnut chair')
        ->assertSeeHtml('src="'.shopper_fallback_url().'"');
})->group('livewire', 'orders');
