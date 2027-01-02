<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Core\Enum\OrderStatus;
use Shopper\Core\Enum\PaymentStatus;
use Shopper\Core\Enum\ShippingStatus;
use Shopper\Core\Models\Order;
use Shopper\Core\Models\PaymentMethod;
use Shopper\Events\SalesSidebar;
use Shopper\Livewire\Pages\Order\Index;
use Shopper\Sidebar\Contracts\Builder\Badge;
use Shopper\Sidebar\Contracts\Builder\Group;
use Shopper\Sidebar\Contracts\Builder\Item;
use Shopper\Sidebar\SidebarBuilder;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->user->assignRole(config('shopper.admin.roles.admin'));
    $this->actingAs($this->user);
});

it('aggregates every tab badge from a single cached query', function (): void {
    Order::factory()->create([
        'status' => OrderStatus::New,
        'payment_status' => PaymentStatus::Pending,
        'shipping_status' => ShippingStatus::Unfulfilled,
    ]);
    Order::factory()->create([
        'status' => OrderStatus::Processing,
        'payment_status' => PaymentStatus::Paid,
        'shipping_status' => ShippingStatus::Unfulfilled,
    ]);
    Order::factory()->create([
        'status' => OrderStatus::Completed,
        'payment_status' => PaymentStatus::Paid,
        'shipping_status' => ShippingStatus::Shipped,
    ]);
    Order::factory()->create([
        'status' => OrderStatus::Cancelled,
        'payment_status' => PaymentStatus::Voided,
        'shipping_status' => ShippingStatus::Unfulfilled,
    ]);

    $counts = Livewire::test(Index::class)->instance()->tabCounts();

    expect($counts['all'])->toBe(4)
        ->and($counts['open'])->toBe(2)
        ->and($counts['pending_payment'])->toBe(0)
        ->and($counts['paid'])->toBe(2)
        ->and($counts['fulfilled'])->toBe(1)
        ->and($counts['cancelled'])->toBe(1)
        ->and($counts['archived'])->toBe(0);
})->group('livewire', 'orders');

it('moves unpaid online orders out of `open`, with counts that match the lists', function (): void {
    $online = PaymentMethod::factory()->create(['driver' => 'stripe'])->id;
    $manual = PaymentMethod::factory()->create(['driver' => 'manual'])->id;
    $withoutDriver = PaymentMethod::factory()->create(['driver' => null])->id;

    $place = fn (?int $method, PaymentStatus $payment, OrderStatus $status = OrderStatus::New, ShippingStatus $shipping = ShippingStatus::Unfulfilled): Order => Order::factory()->create([
        'status' => $status,
        'payment_status' => $payment,
        'shipping_status' => $shipping,
        'payment_method_id' => $method,
    ]);

    $pending = [
        $place($online, PaymentStatus::Pending),
        $place($online, PaymentStatus::Pending, OrderStatus::Processing),
    ];
    $open = [
        $place($online, PaymentStatus::Paid),
        $place($online, PaymentStatus::Authorized),
        $place($online, PaymentStatus::PartiallyPaid),
        $place($manual, PaymentStatus::Pending),
        $place($withoutDriver, PaymentStatus::Pending),
        $place(null, PaymentStatus::Pending),
    ];
    $elsewhere = [
        $place($online, PaymentStatus::Pending, OrderStatus::Cancelled),
        $place($online, PaymentStatus::Pending, OrderStatus::Processing, ShippingStatus::Shipped),
    ];
    $place($online, PaymentStatus::Pending)->delete();

    $page = Livewire::test(Index::class)->loadTable();

    expect($page->instance()->tabCounts())
        ->toMatchArray(['all' => 10, 'open' => 6, 'pending_payment' => 2]);

    $page->set('activeTab', 'open')
        ->assertCanSeeTableRecords($open)
        ->assertCanNotSeeTableRecords([...$pending, ...$elsewhere])
        ->set('activeTab', 'pending_payment')
        ->assertCanSeeTableRecords($pending)
        ->assertCanNotSeeTableRecords([...$open, ...$elsewhere]);
})->group('livewire', 'orders');

it('leaves fully refunded orders out of `open`, with a count that matches the list', function (): void {
    $place = fn (PaymentStatus $payment, OrderStatus $status = OrderStatus::New): Order => Order::factory()->create([
        'status' => $status,
        'payment_status' => $payment,
        'shipping_status' => ShippingStatus::Unfulfilled,
    ]);

    $open = [
        $place(PaymentStatus::Paid),
        $place(PaymentStatus::PartiallyRefunded),
    ];
    $refunded = [
        $place(PaymentStatus::Refunded),
        $place(PaymentStatus::Refunded, OrderStatus::Processing),
    ];

    $page = Livewire::test(Index::class)->loadTable();

    expect($page->instance()->tabCounts())->toMatchArray(['all' => 4, 'open' => 2]);

    $page->set('activeTab', 'open')
        ->assertCanSeeTableRecords($open)
        ->assertCanNotSeeTableRecords($refunded)
        ->set('activeTab', 'all')
        ->assertCanSeeTableRecords([...$open, ...$refunded]);
})->group('livewire', 'orders');

it('counts only the orders to work on in the sidebar badge', function (): void {
    $order = fn (?string $driver, PaymentStatus $payment): Order => Order::factory()->create([
        'status' => OrderStatus::New,
        'payment_status' => $payment,
        'payment_method_id' => PaymentMethod::factory()->create(['driver' => $driver])->id,
    ]);
    $badges = fn (): array => (new SalesSidebar)
        ->extendWith(resolve(SidebarBuilder::class)->getMenu())
        ->getGroups()
        ->flatMap(fn (Group $group): Illuminate\Support\Collection => $group->getItems())
        ->first(fn (Item $item): bool => $item->getName() === __('shopper::pages/orders.menu'))
        ->getBadges()
        ->map(fn (Badge $badge): mixed => $badge->getValue())
        ->all();

    $order('stripe', PaymentStatus::Pending);
    $order('stripe', PaymentStatus::Refunded);

    expect($badges())->toBe([]);

    $order('stripe', PaymentStatus::Paid);
    $order('manual', PaymentStatus::Pending);

    expect($badges())->toBe([2]);
})->group('orders');
