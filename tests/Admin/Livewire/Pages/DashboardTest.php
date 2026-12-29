<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Core\Enum\PaymentStatus;
use Shopper\Core\Models\Order;
use Shopper\Core\Models\OrderItem;
use Shopper\Core\Models\Product;
use Shopper\Core\Models\ProductVariant;
use Shopper\Core\Models\Setting;
use Shopper\Livewire\Components\Dashboard\RecentOrders;
use Shopper\Livewire\Components\Dashboard\RevenueChart;
use Shopper\Livewire\Components\Dashboard\StatCards;
use Shopper\Livewire\Components\Dashboard\TopSellingProducts;
use Shopper\Livewire\Pages\Dashboard;
use Tests\Core\Stubs\User;

uses(Tests\Admin\TestCase::class);

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->user->givePermissionTo('browse_orders');
    $this->actingAs($this->user);
});

describe(Dashboard::class, function (): void {
    it('can render dashboard component', function (): void {
        Livewire::test(Dashboard::class)
            ->assertOk()
            ->assertViewIs('shopper::livewire.pages.dashboard');
    });

    it('has correct page title', function (): void {
        Livewire::test(Dashboard::class)
            ->assertOk()
            ->assertSet('showSetupGuide', true);
    });

    it('requires browse_orders to render the order widgets', function (string $component): void {
        $this->user->revokePermissionTo('browse_orders');

        Livewire::test($component)->assertForbidden();
    })->with([
        RevenueChart::class,
        TopSellingProducts::class,
        RecentOrders::class,
    ]);

    it('renders the dashboard without the order widgets for users who cannot browse orders', function (): void {
        $this->user->revokePermissionTo('browse_orders');

        Setting::query()->create([
            'key' => 'setup_guide_done',
            'value' => true,
            'display_name' => 'Setup guide done',
            'locked' => true,
        ]);

        Livewire::test(Dashboard::class)->assertOk();
    });

    it('only shows the stat cards of the resources the user can browse', function (): void {
        $this->user->syncPermissions('browse_products');

        $cards = Livewire::test(StatCards::class)->instance()->cards;

        expect($cards)->toHaveCount(1)
            ->and($cards[0]['label'])->toBe(__('shopper::pages/dashboard.stats.products'));
    });

    it('adds the sales of a variant to its product, never to the product sharing its id', function (): void {
        $order = Order::factory()->create(['payment_status' => PaymentStatus::Paid]);
        $shirt = Product::factory()->create(['name' => 'Shirt']);
        $shirtVariant = ProductVariant::factory()->create(['id' => 9001, 'product_id' => $shirt->id]);
        $mug = Product::factory()->create(['id' => 9001, 'name' => 'Mug']);

        foreach ([[$shirtVariant, $shirtVariant->getMorphClass(), 5], [$shirtVariant, config('shopper.models.variant'), 2], [$mug, $mug->getMorphClass(), 1]] as [$sold, $type, $quantity]) {
            OrderItem::factory()->create([
                'product_id' => $sold->id,
                'product_type' => $type,
                'quantity' => $quantity,
                'order_id' => $order->id,
            ]);
        }

        $topProducts = Livewire::test(TopSellingProducts::class)->assertOk()->instance()->products;

        expect($topProducts->pluck('sales', 'name')->all())->toBe(['Shirt' => 7, 'Mug' => 1]);
    });

    it('lists a deleted variant under its sold name, never as the product sharing its id', function (): void {
        $order = Order::factory()->create(['payment_status' => PaymentStatus::Paid]);
        $shirtVariant = ProductVariant::factory()->create(['id' => 9001, 'product_id' => Product::factory()->create()->id]);
        $hoodieVariant = ProductVariant::factory()->create(['id' => 9002, 'product_id' => Product::factory()->create()->id]);
        $mug = Product::factory()->create(['id' => 9001, 'name' => 'Mug']);

        foreach ([['Medium', $shirtVariant, 5], ['Medium', $hoodieVariant, 3], ['Mug', $mug, 1]] as [$name, $sold, $quantity]) {
            OrderItem::factory()->create([
                'name' => $name,
                'product_id' => $sold->id,
                'product_type' => $sold->getMorphClass(),
                'quantity' => $quantity,
                'order_id' => $order->id,
            ]);
        }

        $shirtVariant->delete();
        $hoodieVariant->delete();

        $topProducts = Livewire::test(TopSellingProducts::class)->assertSee('Medium')->instance()->products;

        expect($topProducts->map(fn (array $row): array => [$row['name'], $row['sales']])->all())
            ->toBe([['Medium', 5], ['Medium', 3], ['Mug', 1]]);
    });

    it('keeps the name and the total of a deleted product', function (): void {
        $order = Order::factory()->create(['payment_status' => PaymentStatus::Paid]);
        $product = Product::factory()->create(['name' => 'Retired']);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);

        foreach (['Retired' => $product, 'Retired / Blue' => $variant] as $name => $sold) {
            OrderItem::factory()->create([
                'name' => $name,
                'product_id' => $sold->id,
                'product_type' => $sold->getMorphClass(),
                'quantity' => 2,
                'order_id' => $order->id,
            ]);
        }

        $product->delete();

        $topProducts = Livewire::test(TopSellingProducts::class)->assertOk()->instance()->products;

        expect($topProducts->pluck('sales', 'name')->all())->toBe(['Retired' => 4]);
    });
});
