<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Core\Models\Order;
use Shopper\Livewire\Components\Orders\OrderCustomer;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->user->givePermissionTo('orders.read');
    $this->actingAs($this->user);
});

describe(OrderCustomer::class, function (): void {
    it('links the buyer to the customer page only when the buyer is a customer', function (): void {
        $customer = User::factory()->create();
        $customer->assignRole(config('shopper.admin.roles.user'));

        $admin = User::factory()->create();
        $admin->assignRole(config('shopper.admin.roles.admin'));

        Livewire::test(OrderCustomer::class, ['order' => Order::factory()->create(['customer_id' => $customer->id])])
            ->assertSee(route('shopper.customers.show', $customer));

        Livewire::test(OrderCustomer::class, ['order' => Order::factory()->create(['customer_id' => $admin->id])])
            ->assertSee($admin->full_name)
            ->assertDontSee(route('shopper.customers.show', $admin));
    });

    it('shows the email of a guest order', function (): void {
        $order = Order::factory()->create(['customer_id' => null, 'email' => 'guest@example.com']);

        Livewire::test(OrderCustomer::class, ['order' => $order])
            ->assertSeeHtml('href="mailto:guest@example.com"')
            ->assertDontSee(__('shopper::pages/orders.customer_infos_empty'));

        $order->update(['email' => null]);

        Livewire::test(OrderCustomer::class, ['order' => $order])
            ->assertDontSeeHtml('mailto:')
            ->assertSee(__('shopper::pages/orders.customer_infos_empty'));
    });
});
