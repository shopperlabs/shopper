<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Core\Models\Carrier;
use Shopper\Core\Models\CarrierOption;
use Shopper\Core\Models\Order;
use Shopper\Livewire\SlideOvers\CreateShippingLabel;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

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

    it('never prices shipping from the current price of the order shipping option', function (): void {
        $user = User::factory()->create();
        $user->givePermissionTo('orders.edit');
        $this->actingAs($user);

        $order = Order::factory()->create([
            'currency_code' => 'USD',
            'shipping_option_id' => CarrierOption::factory()->create(['price' => 4200])->id,
        ]);

        Livewire::test(CreateShippingLabel::class, ['order' => $order])
            ->assertDontSeeText(shopper_money_format(4200, 'USD'));
    });
})->group('livewire', 'orders');
