<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Cart\Actions\CreateOrderFromCartAction;
use Shopper\Cart\CartManager;
use Shopper\Cart\Models\Cart;
use Shopper\Core\Enum\DiscountApplyTo;
use Shopper\Core\Enum\DiscountEligibility;
use Shopper\Core\Enum\DiscountRequirement;
use Shopper\Core\Enum\DiscountStatus;
use Shopper\Core\Enum\DiscountType;
use Shopper\Core\Enum\PromotionSource;
use Shopper\Core\Models\Campaign;
use Shopper\Core\Models\Currency;
use Shopper\Core\Models\Discount;
use Shopper\Core\Models\Inventory;
use Shopper\Core\Models\Product;
use Shopper\Enum\FeatureState;
use Shopper\Livewire\Pages\Discount\Index;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->user->givePermissionTo('discounts.browse');
    $this->actingAs($this->user);
});

describe(Index::class, function (): void {
    it('can render discounts index component', function (): void {
        Livewire::test(Index::class)
            ->assertOk()
            ->assertViewIs('shopper::livewire.pages.discounts.index')
            ->assertSee(__('shopper::pages/discounts.menu'));
    });

    it('hides the campaign column and filter while the campaign feature is disabled', function (): void {
        config(['shopper.features.campaign' => FeatureState::Disabled]);

        Discount::factory()->create(['campaign_id' => Campaign::factory()->create()->id]);

        Livewire::test(Index::class)
            ->assertOk()
            ->assertTableColumnHidden('campaign.name')
            ->assertTableFilterHidden('campaign_id');
    });

    it('can list discounts in table', function (): void {
        Discount::factory()->count(3)->create();

        Livewire::test(Index::class)
            ->loadTable()
            ->assertCanSeeTableRecords(Discount::limit(3)->get());
    });

    it('can filter discounts by status', function (): void {
        Discount::factory()->count(2)->create(['is_active' => true]);
        Discount::factory()->create(['is_active' => false]);

        Livewire::test(Index::class)
            ->filterTable('is_active', true)
            ->assertCountTableRecords(2);
    });

    it('filters discounts by the promotion method', function (): void {
        Discount::factory()->count(2)->create(['trigger' => PromotionSource::Automatic->value]);
        Discount::factory()->create(['trigger' => PromotionSource::Code->value]);

        Livewire::test(Index::class)
            ->filterTable('trigger', PromotionSource::Automatic->value)
            ->assertCountTableRecords(2);
    });

    it('exposes the campaign column', function (): void {
        Discount::factory()->create();

        Livewire::test(Index::class)
            ->loadTable()
            ->assertTableColumnExists('campaign.name');
    });

    it('exposes the method column', function (): void {
        Discount::factory()->create();

        Livewire::test(Index::class)
            ->loadTable()
            ->assertTableColumnExists('trigger');
    });

    it('filters discounts by campaign', function (): void {
        $campaign = Campaign::factory()->create(['currency_code' => 'USD']);

        Discount::factory()->count(2)->create(['campaign_id' => $campaign->id]);
        Discount::factory()->create();

        Livewire::test(Index::class)
            ->filterTable('campaign_id', $campaign->id)
            ->assertCountTableRecords(2);
    });

    it('shows the derived `Expired` status for an enabled discount past its end date', function (): void {
        $discount = Discount::factory()->create([
            'is_active' => true,
            'apply_to' => DiscountApplyTo::Order(),
            'start_at' => now()->subMonth(),
            'end_at' => now()->subDay(),
        ]);

        Livewire::test(Index::class)
            ->loadTable()
            ->assertTableColumnStateSet('status', DiscountStatus::Expired, $discount);
    });

    it('shows the derived `LimitReached` status when usage has hit its limit', function (): void {
        $discount = Discount::factory()->create([
            'is_active' => true,
            'apply_to' => DiscountApplyTo::Order(),
            'start_at' => now()->subDay(),
            'end_at' => now()->addMonth(),
            'usage_limit' => 100,
            'total_use' => 100,
        ]);

        Livewire::test(Index::class)
            ->loadTable()
            ->assertTableColumnStateSet('status', DiscountStatus::LimitReached, $discount);
    });

    it('lists under `LimitReached` the code a customer used up at checkout', function (): void {
        setupCurrencies();

        $product = Product::factory()->standard()->create();
        $product->prices()->create(['amount' => 2500, 'currency_id' => Currency::query()->where('code', 'USD')->value('id')]);
        $product->mutateStock(Inventory::factory()->create()->id, 10);

        $usedUp = Discount::factory()->create([
            'code' => 'ONCE',
            'is_active' => true,
            'type' => DiscountType::Percentage,
            'value' => 10,
            'usage_limit' => 1,
            'total_use' => 0,
            'apply_to' => DiscountApplyTo::Order,
            'eligibility' => DiscountEligibility::Everyone,
            'min_required' => DiscountRequirement::None,
            'start_at' => now()->subDay(),
        ]);
        $running = Discount::factory()->create([
            'is_active' => true,
            'usage_limit' => 1,
            'total_use' => 0,
            'apply_to' => DiscountApplyTo::Order,
            'start_at' => now()->subDay(),
        ]);
        $disabled = Discount::factory()->create(['is_active' => false]);

        $cart = Cart::factory()->create(['currency_code' => 'USD', 'customer_id' => $this->user->id]);
        $cartManager = resolve(CartManager::class);
        $cartManager->add($cart, $product->load('prices'));
        $cartManager->applyCoupon($cart, 'ONCE');
        resolve(CreateOrderFromCartAction::class)->execute($cart->refresh());

        Livewire::test(Index::class)
            ->filterTable('status', DiscountStatus::LimitReached->value)
            ->assertCanSeeTableRecords([$usedUp])
            ->assertCanNotSeeTableRecords([$running, $disabled])
            ->filterTable('status', DiscountStatus::Active->value)
            ->assertCanSeeTableRecords([$running])
            ->assertCanNotSeeTableRecords([$usedUp, $disabled]);
    });

    it('shows the type, target and eligibility labels instead of raw values', function (): void {
        $discount = Discount::factory()->create([
            'type' => DiscountType::FixedAmount,
            'apply_to' => DiscountApplyTo::Products,
            'eligibility' => DiscountEligibility::Customers,
        ]);

        Livewire::test(Index::class)
            ->loadTable()
            ->assertTableColumnFormattedStateSet('type', DiscountType::FixedAmount->getLabel(), $discount)
            ->assertTableColumnFormattedStateSet('apply_to', DiscountApplyTo::Products->getLabel(), $discount)
            ->assertTableColumnFormattedStateSet('eligibility', DiscountEligibility::Customers->getLabel(), $discount);
    });
})->group('livewire', 'discounts');
