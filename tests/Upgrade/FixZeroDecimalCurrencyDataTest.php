<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Shopper\Cart\Models\Cart;
use Shopper\Cart\Models\CartLineAdjustment;
use Shopper\Cart\Models\CartLineTaxLine;
use Shopper\Core\Enum\Rule;
use Shopper\Core\Models\Carrier;
use Shopper\Core\Models\CarrierOption;
use Shopper\Core\Models\Collection;
use Shopper\Core\Models\CollectionRule;
use Shopper\Core\Models\Currency;
use Shopper\Core\Models\Discount;
use Shopper\Core\Models\Order;
use Shopper\Core\Models\OrderItem;
use Shopper\Core\Models\OrderTaxLine;
use Shopper\Core\Models\Price;
use Shopper\Core\Models\Product;
use Shopper\Core\Models\Zone;

uses(Tests\Upgrade\TestCase::class);

beforeEach(function (): void {
    setupCurrencies(['USD', 'XAF']);

    $this->xaf = Currency::query()->where('code', 'XAF')->first()
        ?? Currency::query()->create(['name' => 'Central African CFA Franc', 'code' => 'XAF', 'symbol' => 'FCFA', 'format' => '1,0 FCFA']);

    $this->usd = Currency::query()->where('code', 'USD')->first();
});

describe('shopper:upgrade:fix-zero-decimal-currencies', function (): void {
    it('skips when no zero-decimal currencies exist in database', function (): void {
        DB::table(shopper_table('currencies'))->whereIn('code', zero_decimal_currencies())->delete();

        $this->artisan('shopper:upgrade:fix-zero-decimal-currencies', ['--force' => true])
            ->assertSuccessful();
    });

    it('does not modify data with `--dry-run`', function (): void {
        $product = Product::factory()->create();
        Price::factory()->create([
            'priceable_id' => $product->id,
            'priceable_type' => $product->getMorphClass(),
            'currency_id' => $this->xaf->id,
            'amount' => 60000,
        ]);

        $this->artisan('shopper:upgrade:fix-zero-decimal-currencies', ['--dry-run' => true])
            ->assertSuccessful();

        expect(DB::table(shopper_table('prices'))->where('currency_id', $this->xaf->id)->value('amount'))
            ->toBe(60000);
    });

    it('divides `prices` amounts by 100 for zero-decimal currencies', function (): void {
        $product = Product::factory()->create();
        Price::factory()->create([
            'priceable_id' => $product->id,
            'priceable_type' => $product->getMorphClass(),
            'currency_id' => $this->xaf->id,
            'amount' => 60000,
            'compare_amount' => 80000,
            'cost_amount' => 30000,
        ]);

        $this->artisan('shopper:upgrade:fix-zero-decimal-currencies', ['--force' => true])
            ->assertSuccessful();

        $price = DB::table(shopper_table('prices'))->where('currency_id', $this->xaf->id)->first();

        expect($price->amount)->toBe(600)
            ->and($price->compare_amount)->toBe(800)
            ->and($price->cost_amount)->toBe(300);
    });

    it('divides `orders`, `order_items` and their `order_tax_lines` amounts by 100 for zero-decimal currencies', function (): void {
        $order = Order::factory()->create([
            'currency_code' => 'XAF',
            'price_amount' => 60000,
            'tax_amount' => 5000,
        ]);

        $item = OrderItem::factory()->create([
            'order_id' => $order->id,
            'unit_price_amount' => 60000,
            'tax_amount' => 5000,
            'discount_amount' => 1000,
        ]);

        $itemTaxLine = OrderTaxLine::query()->create([
            'taxable_type' => $item->getMorphClass(),
            'taxable_id' => $item->id,
            'code' => 'VAT',
            'name' => 'VAT 19.25%',
            'rate' => 19.25,
            'amount' => 11550,
        ]);

        $shippingTaxLine = OrderTaxLine::query()->create([
            'taxable_type' => $order->getMorphClass(),
            'taxable_id' => $order->id,
            'code' => 'VAT',
            'name' => 'VAT 19.25%',
            'rate' => 19.25,
            'amount' => 385,
        ]);

        $usdTaxLine = OrderTaxLine::query()->create([
            'taxable_type' => (new OrderItem)->getMorphClass(),
            'taxable_id' => OrderItem::factory()->create([
                'order_id' => Order::factory()->create(['currency_code' => 'USD'])->id,
            ])->id,
            'code' => 'VAT',
            'name' => 'VAT 19.25%',
            'rate' => 19.25,
            'amount' => 1925,
        ]);

        $this->artisan('shopper:upgrade:fix-zero-decimal-currencies', ['--force' => true])
            ->assertSuccessful();

        $fixedOrder = DB::table(shopper_table('orders'))->find($order->id);

        expect($fixedOrder->price_amount)->toBe(600)
            ->and($fixedOrder->tax_amount)->toBe(50);

        $fixedItem = DB::table(shopper_table('order_items'))->where('order_id', $order->id)->first();

        expect($fixedItem->unit_price_amount)->toBe(600)
            ->and($fixedItem->tax_amount)->toBe(50)
            ->and($fixedItem->discount_amount)->toBe(10)
            ->and(DB::table(shopper_table('order_tax_lines'))->find($itemTaxLine->id)->amount)->toBe(116)
            ->and(DB::table(shopper_table('order_tax_lines'))->find($shippingTaxLine->id)->amount)->toBe(385)
            ->and(DB::table(shopper_table('order_tax_lines'))->find($usdTaxLine->id)->amount)->toBe(1925);
    });

    it('divides item `order_tax_lines` stored under a morph alias of the app', function (): void {
        $morphMap = Relation::morphMap();
        Relation::morphMap(['order_item' => OrderItem::class]);

        $item = OrderItem::factory()->create([
            'order_id' => Order::factory()->create(['currency_code' => 'XAF'])->id,
        ]);

        $taxLine = OrderTaxLine::query()->create([
            'taxable_type' => $item->getMorphClass(),
            'taxable_id' => $item->id,
            'code' => 'VAT',
            'name' => 'VAT 19.25%',
            'rate' => 19.25,
            'amount' => 11550,
        ]);

        $this->artisan('shopper:upgrade:fix-zero-decimal-currencies', ['--force' => true])
            ->assertSuccessful();

        Relation::morphMap($morphMap, merge: false);

        expect($taxLine->taxable_type)->toBe('order_item')
            ->and(DB::table(shopper_table('order_tax_lines'))->find($taxLine->id)->amount)->toBe(116);
    });

    it('divides `carrier_options` price by 100 for zones with zero-decimal currency', function (): void {
        $zone = Zone::factory()->create(['currency_id' => $this->xaf->id]);
        $carrier = Carrier::factory()->create();

        CarrierOption::factory()->create([
            'zone_id' => $zone->id,
            'carrier_id' => $carrier->id,
            'price' => 60000,
        ]);

        $this->artisan('shopper:upgrade:fix-zero-decimal-currencies', ['--force' => true])
            ->assertSuccessful();

        expect(DB::table(shopper_table('carrier_options'))->where('zone_id', $zone->id)->value('price'))
            ->toBe(600);
    });

    it('divides cart line amounts by 100 for carts with zero-decimal currency', function (): void {
        $product = Product::factory()->create();

        $cart = Cart::query()->create(['currency_code' => 'XAF']);

        $line = $cart->lines()->create([
            'purchasable_type' => $product->getMorphClass(),
            'purchasable_id' => $product->id,
            'quantity' => 1,
            'unit_price_amount' => 60000,
        ]);

        CartLineTaxLine::query()->create([
            'cart_line_id' => $line->id,
            'code' => 'VAT',
            'name' => 'VAT 19.25%',
            'rate' => 19.25,
            'amount' => 11550,
        ]);

        CartLineAdjustment::query()->create([
            'cart_line_id' => $line->id,
            'amount' => 5000,
            'code' => 'PROMO',
        ]);

        $this->artisan('shopper:upgrade:fix-zero-decimal-currencies', ['--force' => true])
            ->assertSuccessful();

        expect(DB::table(shopper_table('cart_lines'))->find($line->id)->unit_price_amount)->toBe(600)
            ->and(DB::table(shopper_table('cart_line_tax_lines'))->where('cart_line_id', $line->id)->value('amount'))->toBe(116)
            ->and(DB::table(shopper_table('cart_line_adjustments'))->where('cart_line_id', $line->id)->value('amount'))->toBe(50);
    });

    it('divides fixed amount `discounts` value by 100 for zones with zero-decimal currency', function (): void {
        $zone = Zone::factory()->create(['currency_id' => $this->xaf->id]);

        Discount::factory()->create([
            'type' => 'fixed_amount',
            'value' => 500000,
            'zone_id' => $zone->id,
        ]);

        $this->artisan('shopper:upgrade:fix-zero-decimal-currencies', ['--force' => true])
            ->assertSuccessful();

        expect(DB::table(shopper_table('discounts'))->where('zone_id', $zone->id)->value('value'))
            ->toBe(5000);
    });

    it('divides zone-less fixed `discounts` and price `collection_rules` by 100 when the store currency is zero-decimal', function (): void {
        setupCurrencies(['USD', 'XAF'], 'XAF');

        $discount = Discount::factory()->create(['type' => 'fixed_amount', 'value' => 500000, 'zone_id' => null]);
        $percentage = Discount::factory()->create(['type' => 'percentage', 'value' => 20, 'zone_id' => null]);
        $usdDiscount = Discount::factory()->create([
            'type' => 'fixed_amount',
            'value' => 500000,
            'zone_id' => Zone::factory()->create(['currency_id' => $this->usd->id])->id,
        ]);
        $collection = Collection::factory()->create();
        $priceRule = CollectionRule::factory()->create(['collection_id' => $collection->id, 'rule' => Rule::ProductPrice, 'value' => '1500000']);
        $compareRule = CollectionRule::factory()->create(['collection_id' => $collection->id, 'rule' => Rule::CompareAtPrice, 'value' => '2000050']);
        $stockRule = CollectionRule::factory()->create(['collection_id' => $collection->id, 'rule' => Rule::InventoryStock, 'value' => '500']);

        $this->artisan('shopper:upgrade:fix-zero-decimal-currencies', ['--force' => true])
            ->assertSuccessful();

        expect(DB::table(shopper_table('discounts'))->find($discount->id)->value)->toBe(5000)
            ->and(DB::table(shopper_table('discounts'))->find($percentage->id)->value)->toBe(20)
            ->and(DB::table(shopper_table('discounts'))->find($usdDiscount->id)->value)->toBe(500000)
            ->and(DB::table(shopper_table('collection_rules'))->find($priceRule->id)->value)->toBe('15000')
            ->and(DB::table(shopper_table('collection_rules'))->find($compareRule->id)->value)->toBe('20001')
            ->and(DB::table(shopper_table('collection_rules'))->find($stockRule->id)->value)->toBe('500');
    });

    it('keeps zone-less `discounts` and `collection_rules` when the store currency has decimals', function (): void {
        $xafDiscount = Discount::factory()->create([
            'type' => 'fixed_amount',
            'value' => 500000,
            'zone_id' => Zone::factory()->create(['currency_id' => $this->xaf->id])->id,
        ]);
        $discount = Discount::factory()->create(['type' => 'fixed_amount', 'value' => 500000, 'zone_id' => null]);
        $rule = CollectionRule::factory()->create([
            'collection_id' => Collection::factory()->create()->id,
            'rule' => Rule::ProductPrice,
            'value' => '1500000',
        ]);

        $this->artisan('shopper:upgrade:fix-zero-decimal-currencies', ['--force' => true])
            ->assertSuccessful();

        expect(DB::table(shopper_table('discounts'))->find($xafDiscount->id)->value)->toBe(5000)
            ->and(DB::table(shopper_table('discounts'))->find($discount->id)->value)->toBe(500000)
            ->and(DB::table(shopper_table('collection_rules'))->find($rule->id)->value)->toBe('1500000');
    });

    it('does not touch percentage discounts', function (): void {
        $zone = Zone::factory()->create(['currency_id' => $this->xaf->id]);

        Discount::factory()->create([
            'type' => 'percentage',
            'value' => 20,
            'zone_id' => $zone->id,
        ]);

        $this->artisan('shopper:upgrade:fix-zero-decimal-currencies', ['--force' => true])
            ->assertSuccessful();

        expect(DB::table(shopper_table('discounts'))->where('zone_id', $zone->id)->value('value'))
            ->toBe(20);
    });

    it('does not modify USD prices (standard subdivision currency)', function (): void {
        $product = Product::factory()->create();

        Price::factory()->create([
            'priceable_id' => $product->id,
            'priceable_type' => $product->getMorphClass(),
            'currency_id' => $this->usd->id,
            'amount' => 16300,
        ]);

        $order = Order::factory()->create([
            'currency_code' => 'USD',
            'price_amount' => 16300,
        ]);

        $this->artisan('shopper:upgrade:fix-zero-decimal-currencies', ['--force' => true])
            ->assertSuccessful();

        expect(DB::table(shopper_table('prices'))->where('currency_id', $this->usd->id)->value('amount'))
            ->toBe(16300)
            ->and(DB::table(shopper_table('orders'))->find($order->id)->price_amount)
            ->toBe(16300);
    });

    it('never divides amounts twice, even with `--force`', function (): void {
        $product = Product::factory()->create();
        Price::factory()->create([
            'priceable_id' => $product->id,
            'priceable_type' => $product->getMorphClass(),
            'currency_id' => $this->xaf->id,
            'amount' => 60000,
        ]);

        $this->artisan('shopper:upgrade:fix-zero-decimal-currencies', ['--force' => true])->assertSuccessful();
        $this->artisan('shopper:upgrade:fix-zero-decimal-currencies', ['--force' => true])->assertSuccessful();

        expect(DB::table(shopper_table('prices'))->where('currency_id', $this->xaf->id)->value('amount'))
            ->toBe(600);
    });

    it('marks the fix as applied when there is nothing to fix, except on a dry run', function (): void {
        $applied = fn (): bool => DB::table(shopper_table('settings'))->where('key', 'zero_decimal_fix_applied')->exists();

        $this->artisan('shopper:upgrade:fix-zero-decimal-currencies', ['--dry-run' => true])->assertSuccessful();

        expect($applied())->toBeFalse();

        $this->artisan('shopper:upgrade:fix-zero-decimal-currencies', ['--force' => true])->assertSuccessful();

        expect($applied())->toBeTrue();
    });

    it('rolls back every table and the marker when a fix fails midway', function (): void {
        $product = Product::factory()->create();
        Price::factory()->create([
            'priceable_id' => $product->id,
            'priceable_type' => $product->getMorphClass(),
            'currency_id' => $this->xaf->id,
            'amount' => 60000,
        ]);

        DB::listen(function (QueryExecuted $query): void {
            if (str_starts_with($query->sql, 'update') && str_contains($query->sql, shopper_table('orders'))) {
                throw new RuntimeException('Connection lost');
            }
        });

        expect(fn () => $this->artisan('shopper:upgrade:fix-zero-decimal-currencies', ['--force' => true])->run())
            ->toThrow(RuntimeException::class, 'Connection lost');

        expect(DB::table(shopper_table('prices'))->where('currency_id', $this->xaf->id)->value('amount'))->toBe(60000)
            ->and(DB::table(shopper_table('settings'))->where('key', 'zero_decimal_fix_applied')->exists())->toBeFalse();
    });

    it('cancels when user refuses confirmation', function (): void {
        $product = Product::factory()->create();
        Price::factory()->create([
            'priceable_id' => $product->id,
            'priceable_type' => $product->getMorphClass(),
            'currency_id' => $this->xaf->id,
            'amount' => 60000,
        ]);

        $this->artisan('shopper:upgrade:fix-zero-decimal-currencies')
            ->expectsConfirmation('Apply these fixes to your database?', 'no')
            ->assertSuccessful();

        expect(DB::table(shopper_table('prices'))->where('currency_id', $this->xaf->id)->value('amount'))
            ->toBe(60000);
    });
})
    ->group('upgrade');
