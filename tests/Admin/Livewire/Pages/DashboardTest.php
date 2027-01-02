<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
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

pest()->extend(Tests\Admin\TestCase::class);

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->user->givePermissionTo('orders.browse');
    $this->actingAs($this->user);
});

describe(Dashboard::class, function (): void {
    it('can render dashboard component', function (): void {
        Livewire::test(Dashboard::class)
            ->assertOk()
            ->assertViewIs('shopper::livewire.pages.dashboard');
    });

    it('shows the setup guide only to users who can manage settings', function (): void {
        Livewire::test(Dashboard::class)
            ->assertOk()
            ->assertSet('showSetupGuide', false);

        $this->user->givePermissionTo('system.settings');

        Livewire::test(Dashboard::class)
            ->assertOk()
            ->assertSet('showSetupGuide', true);
    });

    it('renders skeleton placeholders for the lazy widgets', function (string $view): void {
        expect(view($view)->render())->toBeString();
    })->with([
        'shopper::livewire.components.dashboard.placeholders.stat-cards',
        'shopper::livewire.components.dashboard.placeholders.recent-orders',
        'shopper::livewire.components.dashboard.placeholders.top-selling-products',
    ]);

    it('renders the read-only dashboard widgets', function (string $component): void {
        Livewire::test($component)->assertOk();
    })->with([
        StatCards::class,
        TopSellingProducts::class,
        RecentOrders::class,
    ]);

    it('requires orders.browse to render the order widgets', function (string $component): void {
        $this->user->revokePermissionTo('orders.browse');

        Livewire::test($component)->assertForbidden();
    })->with([
        RevenueChart::class,
        TopSellingProducts::class,
        RecentOrders::class,
    ]);

    it('renders the dashboard without the order widgets for users who cannot browse orders', function (): void {
        $this->user->revokePermissionTo('orders.browse');

        Setting::query()->create([
            'key' => 'setup_guide_done',
            'value' => true,
            'display_name' => 'Setup guide done',
            'locked' => true,
        ]);

        Livewire::test(Dashboard::class)->assertOk();
    });

    it('renders the top selling products again on a cache that refuses to unserialize models', function (): void {
        config(['cache.default' => 'array', 'cache.stores.array.serialize' => true, 'cache.serializable_classes' => false]);
        Cache::forgetDriver('array');

        $product = Product::factory()->create(['name' => 'Best Seller']);

        OrderItem::factory()->create([
            'product_id' => $product->id,
            'order_id' => Order::factory()->create(['payment_status' => PaymentStatus::Paid, 'created_at' => now()])->id,
        ]);

        foreach ([1, 2] as $render) {
            Livewire::test(TopSellingProducts::class)->assertOk()->assertSee('Best Seller');
        }
    });

    it('counts the sale of a variant for its parent product', function (): void {
        Product::factory()->count(3)->create();
        $product = Product::factory()->create(['name' => 'Parent Product']);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);

        OrderItem::factory()->create([
            'product_id' => $variant->id,
            'product_type' => $variant->getMorphClass(),
            'quantity' => 4,
            'order_id' => Order::factory()->create(['payment_status' => PaymentStatus::Paid, 'created_at' => now()])->id,
        ]);

        $topProducts = Livewire::test(TopSellingProducts::class)->assertOk()->instance()->products;

        expect(collect($topProducts)->pluck('sales', 'name')->all())->toBe(['Parent Product' => 4]);
    });

    it('lists a deleted variant under its sold name, never as the product sharing its id', function (): void {
        $order = Order::factory()->create(['payment_status' => PaymentStatus::Paid, 'created_at' => now()]);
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

        $topProducts = Livewire::test(TopSellingProducts::class)->assertOk()->instance()->products;

        expect(collect($topProducts)->map(fn (array $product): array => [$product['name'], $product['sales']])->all())
            ->toBe([['Medium', 5], ['Medium', 3], ['Mug', 1]]);
    });

    it('keeps the name and the total of a deleted product', function (): void {
        $order = Order::factory()->create(['payment_status' => PaymentStatus::Paid, 'created_at' => now()]);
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

        expect(collect($topProducts)->pluck('sales', 'name')->all())->toBe(['Retired' => 4]);
    });
});
