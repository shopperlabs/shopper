<?php

declare(strict_types=1);

use Filament\Tables\Filters\SelectFilter;
use Livewire\Livewire;
use Shopper\Core\Enum\OrderStatus;
use Shopper\Core\Enum\PaymentStatus;
use Shopper\Livewire\Components\Customers\Orders;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->user->givePermissionTo('customers.read');
    $this->actingAs($this->user);
});

describe(Orders::class, function (): void {
    it('lists the status filter options by label', function (): void {
        Livewire::test(Orders::class, ['customer' => User::factory()->create()])
            ->assertTableFilterExists('status', fn (SelectFilter $filter): bool => $filter->getOptions() === OrderStatus::options())
            ->assertTableFilterExists('payment_status', fn (SelectFilter $filter): bool => $filter->getOptions() === PaymentStatus::options());
    });
})->group('livewire', 'components', 'customers');
