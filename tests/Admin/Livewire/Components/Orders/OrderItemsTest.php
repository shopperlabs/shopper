<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Core\Models\Order;
use Shopper\Core\Models\OrderItem;
use Shopper\Core\Models\Product;
use Shopper\Livewire\Components\Orders\OrderItems;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

beforeEach(function (): void {
    $user = User::factory()->create();
    $user->givePermissionTo('orders.read');
    $this->actingAs($user, config('shopper.auth.guard'));
});

it('still lists the items of an order after their product is deleted', function (): void {
    $order = Order::factory()->create();
    $product = Product::factory()->create();
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_type' => $product->getMorphClass(),
        'name' => 'Deleted board',
    ]);

    $product->delete();
    Livewire::test(OrderItems::class, ['order' => $order])->assertOk()->assertSee('Deleted board');

    $product->forceDelete();
    Livewire::test(OrderItems::class, ['order' => $order->refresh()])->assertOk()->assertSee('Deleted board');
});
