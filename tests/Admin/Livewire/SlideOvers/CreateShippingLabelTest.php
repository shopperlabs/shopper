<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Core\Models\Carrier;
use Shopper\Core\Models\Order;
use Shopper\Livewire\SlideOvers\CreateShippingLabel;
use Tests\Core\Stubs\User;

uses(Tests\Admin\TestCase::class);

describe(CreateShippingLabel::class, function (): void {
    it('starts from the carrier and the amounts of a live-carrier rate', function (): void {
        $user = User::factory()->create();
        $user->givePermissionTo('orders.edit');
        $this->actingAs($user);

        $carrier = Carrier::factory()->create(['is_enabled' => true]);
        $order = Order::factory()->hasItems(1)->create([
            'currency_code' => 'USD',
            'shipping_carrier_id' => $carrier->id,
            'shipping_service_code' => '03',
            'shipping_amount' => 1295,
            'price_amount' => 98765,
        ]);

        Livewire::test(CreateShippingLabel::class, ['order' => $order])
            ->assertSet('data.carrier_id', $carrier->id)
            ->assertSeeText(shopper_money_format(1295, 'USD'))
            ->assertSeeText(shopper_money_format(98765, 'USD'));
    });
})->group('livewire', 'orders');
