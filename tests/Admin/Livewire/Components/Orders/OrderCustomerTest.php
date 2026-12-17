<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Core\Models\Order;
use Shopper\Livewire\Components\Orders\OrderCustomer;
use Tests\Core\Stubs\User;

uses(Tests\Admin\TestCase::class);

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
});
