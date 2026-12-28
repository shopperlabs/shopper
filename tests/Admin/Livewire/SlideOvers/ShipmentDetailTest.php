<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Core\Models\OrderItem;
use Shopper\Core\Models\OrderShipping;
use Shopper\Livewire\SlideOvers\ShipmentDetail;
use Tests\Core\Stubs\Product;
use Tests\Core\Stubs\User;

uses(Tests\Admin\TestCase::class);

it('shows a shipment after the product of its item is deleted', function (): void {
    $user = User::factory()->create();
    $user->givePermissionTo('read_orders');
    $this->actingAs($user);

    $shipment = OrderShipping::factory()->create();
    $product = Product::factory()->create();
    OrderItem::factory()->create([
        'order_id' => $shipment->order_id,
        'order_shipping_id' => $shipment->id,
        'product_id' => $product->id,
        'product_type' => $product->getMorphClass(),
        'name' => 'Walnut chair',
    ]);

    $product->delete();

    Livewire::test(ShipmentDetail::class, ['shipment' => $shipment])
        ->assertOk()
        ->assertSee('Walnut chair')
        ->assertSeeHtml('src="'.shopper_fallback_url().'"');
})->group('livewire', 'slideovers', 'orders');
