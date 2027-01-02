<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Core\Models\Order;
use Shopper\Core\Models\OrderItem;
use Shopper\Core\Models\Product;
use Shopper\Core\Models\ProductVariant;
use Shopper\Livewire\Pages\Order\Index;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->user->givePermissionTo('orders.browse');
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

    it('defaults the active tab to `all`', function (): void {
        Livewire::test(Index::class)
            ->assertSet('activeTab', 'all');
    });

    it('renders the tabs in the table toolbar after switching tabs', function (): void {
        Livewire::test(Index::class)
            ->loadTable()
            ->assertSeeHtml('sh-table-tabs')
            ->set('activeTab', 'paid')
            ->assertSeeHtml('sh-table-tabs');
    });

    it('hydrates the active tab from the URL query string', function (): void {
        Livewire::withQueryParams(['tab' => 'paid'])
            ->test(Index::class)
            ->assertSet('activeTab', 'paid');
    });

    it('filters the orders that contain a product or one of its variants', function (): void {
        $product = Product::factory()->create(['name' => 'Zebra Mug']);
        $other = Product::factory()->create();
        $otherVariant = ProductVariant::factory()->create(['id' => $product->id, 'product_id' => $other->id]);
        $variant = ProductVariant::factory()->create(['id' => $other->id, 'product_id' => $product->id]);

        [$withProduct, $withVariant, $withOther, $withOtherVariant] = collect([$product, $variant, $other, $otherVariant])
            ->map(fn (Product|ProductVariant $purchasable): Order => Order::factory()
                ->has(OrderItem::factory()->state([
                    'product_type' => $purchasable->getMorphClass(),
                    'product_id' => $purchasable->id,
                ]), 'items')
                ->create());

        Livewire::test(Index::class)
            ->loadTable()
            ->filterTable('product', [$product->id])
            ->assertCanSeeTableRecords([$withProduct, $withVariant])
            ->assertCanNotSeeTableRecords([$withOther, $withOtherVariant])
            ->assertSeeText(__('shopper::words.product').': Zebra Mug');
    });

    it('opens the product filter on the ten latest products that were sold', function (): void {
        $sold = Product::factory()->count(10)->create();
        $sold->each(fn (Product $product) => OrderItem::factory()->create([
            'product_type' => $product->getMorphClass(),
            'product_id' => $product->id,
        ]));
        $variant = ProductVariant::factory()->create(['product_id' => Product::factory()]);
        OrderItem::factory()->create(['product_type' => $variant->getMorphClass(), 'product_id' => $variant->id]);
        Product::factory()->count(10)->create();

        $component = Livewire::test(Index::class)
            ->loadTable()
            ->filterTable('product', [$sold->first()->id])
            ->assertSeeText(__('shopper::words.product').': '.$sold->first()->name);

        expect(array_keys($component->instance()->getTable()->getFilter('product')->getOptions()))
            ->toBe([$variant->product_id, ...$sold->pluck('id')->reverse()->take(9)->values()->all()]);
    });

    it('opens the customer filter on the ten latest customers who ordered', function (): void {
        $customers = User::factory()->count(11)->create();
        $customers->each(fn (User $customer) => Order::factory()->create(['customer_id' => $customer->id]));
        User::factory()->count(10)->create();

        $component = Livewire::test(Index::class)
            ->loadTable()
            ->filterTable('customer_id', $customers->first()->id)
            ->assertSeeText(__('shopper::words.customer').': '.$customers->first()->full_name);

        expect(array_keys($component->instance()->getTable()->getFilter('customer_id')->getOptions()))
            ->toBe($customers->pluck('id')->reverse()->take(10)->values()->all());
    });

    it('finds only the customers who ordered in the customer filter', function (): void {
        $customer = User::factory()->create(['first_name' => 'Ada', 'last_name' => 'Zebra']);
        User::factory()->create(['first_name' => 'Grace', 'last_name' => 'Zebra']);
        $order = Order::factory()->create(['customer_id' => $customer->id]);
        $other = Order::factory()->create([
            'customer_id' => User::factory()->state(['first_name' => 'Ada', 'last_name' => 'Lovelace']),
        ]);

        $component = Livewire::test(Index::class)
            ->loadTable()
            ->filterTable('customer_id', $customer->id)
            ->assertCanSeeTableRecords([$order])
            ->assertCanNotSeeTableRecords([$other])
            ->assertSeeText(__('shopper::words.customer').': Ada Zebra');
        $filter = $component->instance()->getTable()->getFilter('customer_id');

        expect($filter->evaluate($filter->getSearchResultsUsingCallback(), ['search' => 'zebra']))
            ->toBe([$customer->id => 'Ada Zebra'])
            ->and($filter->evaluate($filter->getSearchResultsUsingCallback(), ['search' => 'ada zebra']))
            ->toBe([$customer->id => 'Ada Zebra']);
    });

    it('finds a sold product by its name or its sku in the product filter, even deleted', function (): void {
        $product = Product::factory()->create(['name' => 'Zebra Mug', 'sku' => 'ZM-001']);
        $unsold = Product::factory()->create(['name' => 'Zebra Lamp', 'sku' => 'ZM-002']);
        ProductVariant::factory()->create(['id' => $product->id, 'product_id' => $unsold->id]);
        $other = Product::factory()->create(['name' => 'Oak Table', 'sku' => 'OT-001']);
        [$order] = collect([$product, $other])
            ->map(fn (Product $sold): Order => Order::factory()
                ->has(OrderItem::factory()->state([
                    'product_type' => $sold->getMorphClass(),
                    'product_id' => $sold->id,
                ]), 'items')
                ->create());
        $product->delete();

        $component = Livewire::test(Index::class)
            ->loadTable()
            ->filterTable('product', [$product->id])
            ->assertCanSeeTableRecords([$order])
            ->assertSeeText(__('shopper::words.product').': Zebra Mug');
        $filter = $component->instance()->getTable()->getFilter('product');
        $search = fn (string $term): array => $filter->evaluate($filter->getSearchResultsUsingCallback(), ['search' => $term]);

        expect($search('zebra'))->toBe([$product->id => 'Zebra Mug'])
            ->and($search('ZM-0'))->toBe([$product->id => 'Zebra Mug']);
    });

    it('finds a sold product by the sku of one of its variants in the product filter', function (): void {
        [$sold] = ProductVariant::factory()
            ->count(2)
            ->sequence(['sku' => 'VAR-001'], ['sku' => 'VAR-002'])
            ->create(['product_id' => Product::factory()]);
        Order::factory()
            ->has(OrderItem::factory()->state([
                'product_type' => $sold->getMorphClass(),
                'product_id' => $sold->id,
            ]), 'items')
            ->create();

        $filter = Livewire::test(Index::class)->instance()->getTable()->getFilter('product');

        expect($filter->evaluate($filter->getSearchResultsUsingCallback(), ['search' => 'var-0']))
            ->toBe([$sold->product_id => $sold->product->name]);
    });
})->group('livewire', 'orders');
