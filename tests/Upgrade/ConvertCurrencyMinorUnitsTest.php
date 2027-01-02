<?php

declare(strict_types=1);

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Shopper\Cart\Models\Cart;
use Shopper\Cart\Models\CartLine;
use Shopper\Cart\Models\CartLineAdjustment;
use Shopper\Cart\Models\CartPromotion;
use Shopper\Core\Enum\Rule;
use Shopper\Core\Models\Campaign;
use Shopper\Core\Models\CarrierOption;
use Shopper\Core\Models\Collection;
use Shopper\Core\Models\CollectionRule;
use Shopper\Core\Models\Currency;
use Shopper\Core\Models\Discount;
use Shopper\Core\Models\Order;
use Shopper\Core\Models\OrderItem;
use Shopper\Core\Models\OrderRefund;
use Shopper\Core\Models\OrderTaxLine;
use Shopper\Core\Models\Price;
use Shopper\Core\Models\Product;
use Shopper\Core\Models\Zone;
use Shopper\Payment\Models\PaymentTransaction;
use Shopper\Upgrade\Console\ConvertCurrencyMinorUnits;
use Shopper\Upgrade\Console\FixZeroDecimalCurrency;

pest()->extend(Tests\Upgrade\TestCase::class);

function convertibleOrder(string $currency, array $attributes = []): Order
{
    $order = Order::factory()->create([
        'currency_code' => $currency,
        'price_amount' => 1000,
        'tax_amount' => 100,
        'shipping_amount' => 50,
        ...$attributes,
    ]);
    $item = OrderItem::factory()->create(['order_id' => $order->id, 'unit_price_amount' => 400, 'tax_amount' => 40]);

    foreach ([$item, $order] as $taxable) {
        OrderTaxLine::query()->create([
            'taxable_type' => $taxable->getMorphClass(),
            'taxable_id' => $taxable->id,
            'code' => 'VAT',
            'name' => 'VAT 10%',
            'rate' => 10,
            'amount' => 40,
        ]);
    }

    return $order;
}

beforeEach(function (): void {
    $this->htg = Currency::query()->where('code', 'HTG')->firstOrFail();
    $this->kwd = Currency::query()->where('code', 'KWD')->firstOrFail();
    $this->usd = Currency::query()->where('code', 'USD')->firstOrFail();
});

afterEach(function (): void {
    (fn (): array => self::$tables = [])->call(app(ConvertCurrencyMinorUnits::class));
});

describe('shopper:upgrade:convert-currency-minor-units', function (): void {
    it('multiplies HTG amounts by 100, KWD amounts by 10 and leaves other currencies untouched', function (): void {
        setupCurrencies(['USD', 'HTG', 'KWD']);

        $product = Product::factory()->create();
        $prices = collect([$this->htg, $this->kwd, $this->usd])->mapWithKeys(fn (Currency $currency): array => [
            $currency->code => Price::factory()->create([
                'priceable_id' => $product->id,
                'priceable_type' => $product->getMorphClass(),
                'currency_id' => $currency->id,
                'amount' => 500,
                'compare_amount' => null,
            ]),
        ]);
        $htgZone = Zone::factory()->create(['currency_id' => $this->htg->id]);
        $option = CarrierOption::factory()->create(['zone_id' => $htgZone->id, 'price' => 250]);
        $discount = Discount::factory()->create([
            'type' => 'fixed_amount',
            'value' => 300,
            'zone_id' => Zone::factory()->create(['currency_id' => $this->kwd->id])->id,
            'min_required' => 'price',
            'min_required_value' => '1525',
        ]);
        $htgOrder = convertibleOrder('HTG');
        $usdOrder = convertibleOrder('USD');
        $cart = Cart::factory()->create(['currency_code' => 'KWD', 'shipping_amount' => 75]);
        $line = CartLine::factory()->create(['cart_id' => $cart->id, 'unit_price_amount' => 1200]);

        $this->artisan('shopper:upgrade:convert-currency-minor-units', ['--force' => true])->assertSuccessful();

        expect($prices['HTG']->refresh())->amount->toBe(50000)->compare_amount->toBeNull()
            ->and($prices['KWD']->refresh()->amount)->toBe(5000)
            ->and($prices['USD']->refresh()->amount)->toBe(500)
            ->and($option->refresh()->price)->toBe(25000)
            ->and($discount->refresh()->value)->toBe(3000)
            ->and($discount->min_required_value)->toBe('15250')
            ->and($htgOrder->refresh())->price_amount->toBe(100000)->tax_amount->toBe(10000)->shipping_amount->toBe(5000)
            ->and(DB::table(shopper_table('order_items'))->where('order_id', $htgOrder->id)->value('unit_price_amount'))->toEqual(40000)
            ->and(DB::table(shopper_table('order_tax_lines'))->pluck('amount')->map(fn (mixed $amount): int => (int) $amount)->sort()->values()->all())
            ->toBe([40, 40, 4000, 4000])
            ->and(DB::table(shopper_table('orders'))->where('id', $usdOrder->id)->value('price_amount'))->toEqual(1000)
            ->and(DB::table(shopper_table('carts'))->where('id', $cart->id)->value('shipping_amount'))->toEqual(750)
            ->and(DB::table(shopper_table('cart_lines'))->where('id', $line->id)->value('unit_price_amount'))->toEqual(12000);
    });

    it('converts payments, refunds, promotions, campaigns and cart adjustments, keeping percentages', function (): void {
        setupCurrencies(['USD', 'HTG', 'KWD']);

        $factors = ['HTG' => 100, 'KWD' => 10, 'USD' => 1];
        $orders = collect($factors)->map(fn (int $factor, string $code): Order => convertibleOrder($code, ['discount_type' => 'fixed_amount', 'discount_value_at_apply' => 200]));
        $percentageOrder = convertibleOrder('HTG', ['discount_type' => 'percentage', 'discount_value_at_apply' => 20]);

        foreach ($orders as $code => $order) {
            PaymentTransaction::factory()->create(['order_id' => $order->id, 'currency_code' => $code, 'amount' => 1000]);
            OrderRefund::factory()->create(['order_id' => $order->id, 'currency' => $code, 'amount' => 300]);
            DB::table(shopper_table('order_promotions'))->insert([
                ['order_id' => $order->id, 'type' => 'fixed_amount', 'value_at_apply' => 200, 'amount' => 200, 'currency_code' => $code],
                ['order_id' => $order->id, 'type' => 'percentage', 'value_at_apply' => 20, 'amount' => 150, 'currency_code' => $code],
            ]);
        }

        $campaign = Campaign::factory()->withSpendBudget(5000)->create(['currency_code' => 'KWD', 'spent_amount' => 1200]);
        DB::table(shopper_table('campaign_budget_movements'))->insert(['campaign_id' => $campaign->id, 'order_id' => $orders['KWD']->id, 'amount' => 1200, 'balance_after' => 3800]);
        $line = CartLine::factory()->create(['cart_id' => Cart::factory()->create(['currency_code' => 'HTG'])->id]);
        $adjustment = CartLineAdjustment::factory()->create(['cart_line_id' => $line->id, 'amount' => 300]);
        $fixedPromotion = CartPromotion::factory()->create(['cart_id' => $line->cart_id, 'type' => 'fixed_amount', 'value' => 300, 'computed_amount' => 300]);
        $percentagePromotion = CartPromotion::factory()->create(['cart_id' => $line->cart_id, 'type' => 'percentage', 'value' => 15, 'computed_amount' => 90]);

        $this->artisan('shopper:upgrade:convert-currency-minor-units', ['--force' => true])->assertSuccessful();

        foreach ($factors as $code => $factor) {
            $order = $orders[$code];
            $promotion = fn (string $type): array => (array) DB::table(shopper_table('order_promotions'))->where('order_id', $order->id)->where('type', $type)->first();

            expect(DB::table(shopper_table('payment_transactions'))->where('order_id', $order->id)->value('amount'))->toEqual(1000 * $factor)
                ->and(DB::table(shopper_table('order_refunds'))->where('order_id', $order->id)->value('amount'))->toEqual(300 * $factor)
                ->and(DB::table(shopper_table('orders'))->where('id', $order->id)->value('discount_value_at_apply'))->toEqual(200 * $factor)
                ->and($promotion('fixed_amount'))->toMatchArray(['value_at_apply' => 200 * $factor, 'amount' => 200 * $factor])
                ->and($promotion('percentage'))->toMatchArray(['value_at_apply' => 20, 'amount' => 150 * $factor]);
        }

        expect(DB::table(shopper_table('orders'))->where('id', $percentageOrder->id)->value('discount_value_at_apply'))->toEqual(20)
            ->and((array) DB::table(shopper_table('campaigns'))->where('id', $campaign->id)->first())->toMatchArray(['budget_amount' => 50000, 'spent_amount' => 12000])
            ->and((array) DB::table(shopper_table('campaign_budget_movements'))->where('campaign_id', $campaign->id)->first())->toMatchArray(['amount' => 12000, 'balance_after' => 38000])
            ->and(DB::table(shopper_table('cart_line_adjustments'))->where('id', $adjustment->id)->value('amount'))->toEqual(30000)
            ->and((array) DB::table(shopper_table('cart_promotions'))->where('id', $fixedPromotion->id)->first())->toMatchArray(['value' => 30000, 'computed_amount' => 30000])
            ->and((array) DB::table(shopper_table('cart_promotions'))->where('id', $percentagePromotion->id)->first())->toMatchArray(['value' => 15, 'computed_amount' => 9000]);
    });

    it('converts zone-less fixed `discounts` and price `collection_rules` when the store currency has three decimals', function (): void {
        setupCurrencies(['USD', 'KWD'], 'KWD');

        $discount = Discount::factory()->create(['type' => 'fixed_amount', 'value' => 500, 'zone_id' => null]);
        $percentage = Discount::factory()->create(['type' => 'percentage', 'value' => 20, 'zone_id' => null]);
        $collection = Collection::factory()->create();
        $priceRule = CollectionRule::factory()->create(['collection_id' => $collection->id, 'rule' => Rule::ProductPrice, 'value' => '1525']);
        $stockRule = CollectionRule::factory()->create(['collection_id' => $collection->id, 'rule' => Rule::InventoryStock, 'value' => '500']);

        $this->artisan('shopper:upgrade:convert-currency-minor-units', ['--force' => true])->assertSuccessful();

        expect(DB::table(shopper_table('discounts'))->where('id', $discount->id)->value('value'))->toEqual(5000)
            ->and(DB::table(shopper_table('discounts'))->where('id', $percentage->id)->value('value'))->toEqual(20)
            ->and($priceRule->refresh()->value)->toBe('15250')
            ->and($stockRule->refresh()->value)->toBe('500');
    });

    it('converts a zone-less `discount` in the currency of its campaign', function (string $storeCurrency, string $campaignCurrency, int $factor): void {
        setupCurrencies(['USD', 'KWD'], $storeCurrency);

        $discount = Discount::factory()->create([
            'type' => 'fixed_amount',
            'value' => 500,
            'zone_id' => null,
            'campaign_id' => Campaign::factory()->create(['currency_code' => $campaignCurrency])->id,
            'min_required' => 'price',
            'min_required_value' => '1500',
        ]);

        $this->artisan('shopper:upgrade:convert-currency-minor-units', ['--force' => true])->assertSuccessful();

        expect((array) DB::table(shopper_table('discounts'))->where('id', $discount->id)->first(['value', 'min_required_value']))
            ->toEqual(['value' => 500 * $factor, 'min_required_value' => (string) (1500 * $factor)]);
    })->with([
        'KWD campaign in a USD store' => ['USD', 'KWD', 10],
        'USD campaign in a KWD store' => ['KWD', 'USD', 1],
    ]);

    it('converts every amount column of the schema', function (): void {
        setupCurrencies(['USD', 'KWD'], 'KWD');

        $converted = collect((fn (array $codes): array => $this->targets($codes))->call(app(ConvertCurrencyMinorUnits::class), ['KWD']))
            ->flatMap(fn (array $target): array => array_map(fn (string $column): string => $target[0]->from.'.'.$column, $target[1]));

        $amounts = collect(Schema::getTables(Schema::getCurrentSchemaName()))
            ->pluck('name')
            ->filter(fn (string $table): bool => str_starts_with($table, shopper_table('')))
            ->flatMap(fn (string $table): array => collect(Schema::getColumns($table))
                ->filter(fn (array $column): bool => str_contains($column['type_name'], 'int')
                    && $column['type_name'] !== 'tinyint'
                    && preg_match('/(amount|price|balance|value)(_after|_at_apply)?$/', $column['name']) === 1)
                ->map(fn (array $column): string => $table.'.'.$column['name'])
                ->all())
            // 2.x column that 3.x no longer reads.
            ->reject(fn (string $column): bool => $column === shopper_table('carriers').'.shipping_amount');

        expect($amounts)->not->toBeEmpty()
            ->and($amounts->diff($converted)->values()->all())->toBe([]);
    });

    it('converts the amounts of the tables registered with `add()`', function (): void {
        setupCurrencies(['USD', 'KWD']);

        DB::table('gift_cards')->insert([
            ['currency_code' => 'KWD', 'balance' => 500, 'limit' => 800],
            ['currency_code' => 'USD', 'balance' => 500, 'limit' => 800],
        ]);

        $inCurrencies = fn (Builder $query, array $codes): Builder => $query->whereIn('currency_code', $codes);
        ConvertCurrencyMinorUnits::add('gift_cards', ['balance', 'limit'], $inCurrencies);
        ConvertCurrencyMinorUnits::add('gift_cards', ['balance'], $inCurrencies);

        $this->artisan('shopper:upgrade:convert-currency-minor-units', ['--force' => true])->assertSuccessful();

        expect(DB::table('gift_cards')->orderBy('id')->get(['balance', 'limit'])->map(fn (object $row): array => (array) $row)->all())
            ->toEqual([['balance' => 5000, 'limit' => 8000], ['balance' => 500, 'limit' => 800]]);
    });

    it('converts a registered column with its own converter', function (): void {
        setupCurrencies(['USD', 'KWD']);

        DB::table('gift_cards')->insert([
            ['currency_code' => 'KWD', 'balance' => 500, 'limit' => 800],
            ['currency_code' => 'USD', 'balance' => 500, 'limit' => 800],
        ]);

        ConvertCurrencyMinorUnits::add(
            'gift_cards',
            ['limit'],
            fn (Builder $query, array $codes): Builder => $query->whereIn('currency_code', $codes),
            fn (int $limit, int $factor, array $codes): int => $limit * $factor + count($codes),
        );

        $this->artisan('shopper:upgrade:convert-currency-minor-units', ['--force' => true])->assertSuccessful();

        expect(DB::table('gift_cards')->orderBy('id')->pluck('limit')->all())->toEqual([8006, 800]);
    });

    it('converts nothing when a registered amount would exceed its integer column', function (): void {
        setupCurrencies(['USD', 'KWD']);

        DB::table('gift_cards')->insert(['currency_code' => 'KWD', 'balance' => 300_000_000, 'limit' => 0]);
        ConvertCurrencyMinorUnits::add('gift_cards', ['balance'], fn (Builder $query, array $codes): Builder => $query->whereIn('currency_code', $codes));

        $this->artisan('shopper:upgrade:convert-currency-minor-units', ['--force' => true])->assertFailed();

        expect(DB::table('gift_cards')->value('balance'))->toEqual(300_000_000);
    })->skip(fn (): bool => DB::getDriverName() === 'sqlite', 'SQLite stores every integer on 64 bits.');

    it('does not modify data with `--dry-run`', function (): void {
        setupCurrencies(['USD', 'HTG']);

        $order = convertibleOrder('HTG');

        $this->artisan('shopper:upgrade:convert-currency-minor-units', ['--dry-run' => true])->assertSuccessful();

        expect(DB::table(shopper_table('orders'))->where('id', $order->id)->value('price_amount'))->toEqual(1000)
            ->and(DB::table(shopper_table('settings'))->where('key', ConvertCurrencyMinorUnits::APPLIED)->exists())->toBeFalse();
    });

    it('refuses to convert the amounts a second time', function (): void {
        setupCurrencies(['USD', 'HTG']);

        $order = convertibleOrder('HTG');

        $this->artisan('shopper:upgrade:convert-currency-minor-units', ['--force' => true])->assertSuccessful();
        $this->artisan('shopper:upgrade:convert-currency-minor-units', ['--force' => true])->assertSuccessful();

        expect(DB::table(shopper_table('orders'))->where('id', $order->id)->value('price_amount'))->toEqual(100000);
    });

    it('refuses to convert while the application is up', function (): void {
        setupCurrencies(['USD', 'HTG']);

        $order = convertibleOrder('HTG');
        $this->app->maintenanceMode()->deactivate();

        $this->artisan('shopper:upgrade:convert-currency-minor-units', ['--force' => true])->assertFailed();

        expect(DB::table(shopper_table('orders'))->where('id', $order->id)->value('price_amount'))->toEqual(1000)
            ->and(DB::table(shopper_table('settings'))->where('key', ConvertCurrencyMinorUnits::APPLIED)->exists())->toBeFalse();
    });

    it('multiplies nothing when another run claimed the conversion first', function (): void {
        setupCurrencies(['USD', 'HTG']);

        $order = convertibleOrder('HTG');

        DB::listen(function (QueryExecuted $query): void {
            if (str_contains($query->sql, 'exists') && in_array(ConvertCurrencyMinorUnits::APPLIED, $query->bindings, true)) {
                DB::table(shopper_table('settings'))->insert(['key' => ConvertCurrencyMinorUnits::APPLIED, 'value' => json_encode(now()->toIso8601String())]);
            }
        });

        $this->artisan('shopper:upgrade:convert-currency-minor-units', ['--force' => true])->assertSuccessful();

        expect(DB::table(shopper_table('orders'))->where('id', $order->id)->value('price_amount'))->toEqual(1000);
    });

    it('marks the conversion as run when there is nothing to convert', function (): void {
        setupCurrencies();

        $this->artisan('shopper:upgrade:convert-currency-minor-units', ['--force' => true])->assertSuccessful();

        expect(DB::table(shopper_table('settings'))->where('key', ConvertCurrencyMinorUnits::APPLIED)->exists())->toBeTrue();
    });

    it('converts nothing when a multiplied amount would exceed the integer column', function (): void {
        setupCurrencies(['USD', 'HTG']);

        $order = convertibleOrder('HTG');
        DB::table(shopper_table('orders'))->where('id', $order->id)->update(['price_amount' => 30_000_000]);

        $this->artisan('shopper:upgrade:convert-currency-minor-units', ['--force' => true])->assertFailed();

        expect(DB::table(shopper_table('orders'))->where('id', $order->id)->value('price_amount'))->toEqual(30_000_000)
            ->and(DB::table(shopper_table('order_items'))->where('order_id', $order->id)->value('unit_price_amount'))->toEqual(400)
            ->and(DB::table(shopper_table('settings'))->where('key', ConvertCurrencyMinorUnits::APPLIED)->exists())->toBeFalse();
    })->skip(fn (): bool => DB::getDriverName() === 'sqlite', 'SQLite stores every integer on 64 bits.');

    it('converts a bigint amount beyond the integer limit', function (): void {
        setupCurrencies(['USD', 'KWD']);

        $campaign = Campaign::factory()->withSpendBudget(300_000_000)->create(['currency_code' => 'KWD']);

        $this->artisan('shopper:upgrade:convert-currency-minor-units', ['--force' => true])->assertSuccessful();

        expect(DB::table(shopper_table('campaigns'))->where('id', $campaign->id)->value('budget_amount'))->toEqual(3_000_000_000);
    });

    it('leaves out the HTG rows the zero-decimal fix skipped unless the rc.10 complement divided them', function (?string $complement, bool $leftOut): void {
        setupCurrencies(['USD', 'HTG'], 'HTG');

        $this->travelTo(now()->subDays(10));
        $oldOrder = convertibleOrder('HTG', ['created_at' => now()]);
        $oldDiscount = Discount::factory()->create(['type' => 'fixed_amount', 'value' => 500, 'zone_id' => null]);
        $oldCampaignDiscount = Discount::factory()->create(['type' => 'fixed_amount', 'value' => 500, 'zone_id' => null, 'campaign_id' => Campaign::factory()->create(['currency_code' => 'HTG'])->id]);
        $oldRule = CollectionRule::factory()->create(['collection_id' => Collection::factory()->create()->id, 'rule' => Rule::ProductPrice, 'value' => '1500']);
        $this->travelBack();

        DB::table(shopper_table('settings'))->insert(['key' => FixZeroDecimalCurrency::APPLIED, 'value' => json_encode(now()->subDays(5)->toIso8601String())]);

        if ($complement === 'rc.10') {
            DB::table(shopper_table('settings'))->insert(['key' => FixZeroDecimalCurrency::COMPLEMENT_APPLIED, 'value' => json_encode(now()->subDays(2)->toIso8601String())]);
        }

        if ($complement === 'current') {
            $this->artisan('shopper:upgrade:fix-zero-decimal-currencies', ['--force' => true])->assertSuccessful();
        }

        $newOrder = convertibleOrder('HTG', ['created_at' => now()]);
        $newDiscount = Discount::factory()->create(['type' => 'fixed_amount', 'value' => 500, 'zone_id' => null]);
        $newRule = CollectionRule::factory()->create(['collection_id' => Collection::factory()->create()->id, 'rule' => Rule::ProductPrice, 'value' => '1500']);

        $this->artisan('shopper:upgrade:convert-currency-minor-units', ['--force' => true])->assertSuccessful();

        $itemTaxLine = fn (Order $order): int => (int) DB::table(shopper_table('order_tax_lines'))
            ->where('taxable_type', (new OrderItem)->getMorphClass())
            ->whereIn('taxable_id', DB::table(shopper_table('order_items'))->where('order_id', $order->id)->select('id'))
            ->value('amount');
        $orderTaxLine = fn (Order $order): int => (int) DB::table(shopper_table('order_tax_lines'))
            ->where('taxable_type', $order->getMorphClass())
            ->where('taxable_id', $order->id)
            ->value('amount');
        $skipped = fn (int $amount): int => $leftOut ? $amount : $amount * 100;

        expect($itemTaxLine($oldOrder))->toBe($skipped(40))
            ->and($orderTaxLine($oldOrder))->toBe(4000)
            ->and($itemTaxLine($newOrder))->toBe(4000)
            ->and((int) DB::table(shopper_table('discounts'))->where('id', $oldDiscount->id)->value('value'))->toBe($skipped(500))
            ->and((int) DB::table(shopper_table('discounts'))->where('id', $oldCampaignDiscount->id)->value('value'))->toBe(50000)
            ->and((int) DB::table(shopper_table('discounts'))->where('id', $newDiscount->id)->value('value'))->toBe(50000)
            ->and($oldRule->refresh()->value)->toBe((string) $skipped(1500))
            ->and($newRule->refresh()->value)->toBe('150000');
    })->with([
        'without the complement' => [null, true],
        'after the rc.10 complement' => ['rc.10', false],
        'after the current complement' => ['current', true],
    ]);
});
