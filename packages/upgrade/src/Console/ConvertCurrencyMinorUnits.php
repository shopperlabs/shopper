<?php

declare(strict_types=1);

namespace Shopper\Upgrade\Console;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Shopper\Core\Enum\DiscountRequirement;
use Shopper\Core\Enum\DiscountType;
use Shopper\Core\Enum\Rule;
use Shopper\Core\Models\Discount;
use Shopper\Core\Models\Order;
use Shopper\Core\Models\OrderItem;
use Symfony\Component\Console\Attribute\AsCommand;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\error;
use function Laravel\Prompts\info;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\table;
use function Laravel\Prompts\warning;

#[AsCommand('shopper:upgrade:convert-currency-minor-units')]
final class ConvertCurrencyMinorUnits extends Command
{
    public const string APPLIED = 'currency_minor_units_converted';

    protected $signature = 'shopper:upgrade:convert-currency-minor-units
        {--dry-run : Show what would be changed without modifying data}
        {--force : Skip confirmation prompt}';

    protected $description = 'Store HTG amounts in cents (x100) and BHD, JOD, KWD, LYD, OMR, TND amounts in thousandths (x10)';

    /**
     * @var array<string, array{string, array<int, string>, Closure(Builder, array<int, string>): Builder, (Closure(mixed, int, array<int, string>): mixed)|null}>
     */
    private static array $tables = [];

    /**
     * @param  array<int, string>  $columns
     * @param  Closure(Builder, array<int, string>): Builder  $scope
     * @param  (Closure(mixed, int, array<int, string>): mixed)|null  $using
     */
    public static function add(string $table, array $columns, Closure $scope, ?Closure $using = null): void
    {
        foreach ($columns as $column) {
            self::$tables[$table.' ('.$column.')'] = [$table, [$column], $scope, $using];
        }
    }

    public function handle(): int
    {
        if (DB::table(shopper_table('settings'))->where('key', self::APPLIED)->exists()) {
            warning('This conversion has already been applied. Running it again would multiply the amounts again.');

            return self::SUCCESS;
        }

        $rows = collect(self::factors())
            ->flatMap(fn (array $codes, int $factor): array => collect($this->targets($codes))
                ->map(fn (array $target): int => $target[0]->count())
                ->filter()
                ->map(fn (int $count, string $name): array => [$name, implode(', ', $codes), 'x'.$factor, number_format($count)])
                ->values()
                ->all());

        if ($rows->isEmpty()) {
            info('No amount in HTG or in a three-decimal currency. Nothing to convert.');

            if (! $this->option('dry-run')) {
                $this->markAsRun();
            }

            return self::SUCCESS;
        }

        table(headers: ['Table', 'Currencies', 'Factor', 'Rows'], rows: $rows->all());

        $overflows = collect(self::factors())
            ->flatMap(fn (array $codes, int $factor): array => collect($this->targets($codes))
                ->map(fn (array $target): int => $this->overflowingRows($target[0], $target[1], $factor))
                ->filter()
                ->map(fn (int $count, string $name): array => [$name, implode(', ', $codes), number_format($count)])
                ->values()
                ->all());

        if ($overflows->isNotEmpty()) {
            error('These amounts would exceed the integer limit of their column once multiplied. Nothing was converted: lower them or widen the columns first.');
            table(headers: ['Table', 'Currencies', 'Rows'], rows: $overflows->all());

            return self::FAILURE;
        }

        if ($this->option('dry-run')) {
            warning('Dry run: no data was modified. Run without --dry-run to apply.');

            return self::SUCCESS;
        }

        if (! app()->isDownForMaintenance()) {
            error('Run `php artisan down` first: amounts written while the conversion runs would be multiplied or left in the old unit.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! confirm('Multiply these amounts?', default: false)) {
            warning('Conversion cancelled.');

            return self::SUCCESS;
        }

        $converted = spin(
            callback: fn (): bool => DB::transaction(function (): bool {
                if (! $this->markAsRun()) {
                    return false;
                }

                foreach (self::factors() as $factor => $codes) {
                    foreach ($this->targets($codes) as $target) {
                        [$query, $columns] = $target;

                        if (isset($target[2])) {
                            $this->convertEachRow($query, $columns[0], $target[2], $factor, $codes);

                            continue;
                        }

                        $query->update(collect($columns)
                            ->mapWithKeys(fn (string $column): array => [$column => DB::raw($query->getGrammar()->wrap($column).' * '.$factor)])
                            ->all());
                    }
                }

                return true;
            }),
            message: 'Converting amounts...',
        );

        if (! $converted) {
            warning('Another run applied this conversion in the meantime. Nothing was multiplied.');

            return self::SUCCESS;
        }

        info('Amounts converted.');

        return self::SUCCESS;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private static function factors(): array
    {
        return [
            100 => ['HTG'],
            10 => three_decimal_currencies(),
        ];
    }

    /**
     * @param  array<int, string>  $codes
     * @return array<string, array{0: Builder, 1: array<int, string>, 2?: (Closure(mixed, int, array<int, string>): mixed)|null}>
     */
    private function targets(array $codes): array
    {
        $currencyIds = DB::table(shopper_table('currencies'))->whereIn('code', $codes)->select('id');
        $zoneIds = DB::table(shopper_table('zones'))->whereIn('currency_id', $currencyIds)->select('id');
        $orderIds = DB::table(shopper_table('orders'))->whereIn('currency_code', $codes)->select('id');
        $orderItemIds = DB::table(shopper_table('order_items'))->whereIn('order_id', $orderIds)->select('id');
        $skippedBefore = in_array('HTG', $codes, true) ? $this->zeroDecimalFixSkippedRowsBefore() : null;
        $writtenBefore = fn (Builder $query): Builder => $query->where('created_at', '<', $skippedBefore)->orWhereNull('created_at');
        $cartIds = DB::table(shopper_table('carts'))->whereIn('currency_code', $codes)->select('id');
        $cartLineIds = DB::table(shopper_table('cart_lines'))->whereIn('cart_id', $cartIds)->select('id');
        $campaignIds = DB::table(shopper_table('campaigns'))->whereIn('currency_code', $codes)->select('id');
        $inStoreCurrency = in_array(shopper_currency(), $codes, true);
        $fixedAmount = DiscountType::FixedAmount->value;
        $multiplyText = fn (mixed $value, int $factor): string => (string) ((int) $value * $factor);

        $discounts = fn (): Builder => Discount::query()->whereCurrencyIn($codes)->toBase();

        $targets = [
            'prices' => [DB::table(shopper_table('prices'))->whereIn('currency_id', $currencyIds), ['amount', 'compare_amount', 'cost_amount']],
            'carrier_options' => [DB::table(shopper_table('carrier_options'))->whereIn('zone_id', $zoneIds), ['price']],
            'discounts.value' => [
                $discounts()
                    ->where('type', $fixedAmount)
                    ->when($inStoreCurrency && $skippedBefore, fn (Builder $query): Builder => $query
                        ->whereNot(fn (Builder $query): Builder => $query->whereNull('zone_id')->whereNull('campaign_id')->where($writtenBefore))),
                ['value'],
            ],
            'discounts.min_required_value' => [$discounts()->where('min_required', DiscountRequirement::Price->value)->whereNotNull('min_required_value')->where('min_required_value', '<>', ''), ['min_required_value'], $multiplyText],
            'campaigns' => [DB::table(shopper_table('campaigns'))->whereIn('currency_code', $codes), ['budget_amount', 'spent_amount']],
            'campaign_budget_movements' => [DB::table(shopper_table('campaign_budget_movements'))->whereIn('campaign_id', $campaignIds), ['amount', 'balance_after']],
            'orders' => [DB::table(shopper_table('orders'))->whereIn('currency_code', $codes), ['price_amount', 'tax_amount', 'shipping_amount']],
            'orders.discount_value_at_apply' => [DB::table(shopper_table('orders'))->whereIn('currency_code', $codes)->where('discount_type', $fixedAmount), ['discount_value_at_apply']],
            'order_items' => [DB::table(shopper_table('order_items'))->whereIn('order_id', $orderIds), ['unit_price_amount', 'tax_amount', 'discount_amount']],
            'order_tax_lines.items' => [
                DB::table(shopper_table('order_tax_lines'))
                    ->where('taxable_type', (new OrderItem)->getMorphClass())
                    ->whereIn('taxable_id', $skippedBefore
                        ? DB::table(shopper_table('order_items'))->whereIn('order_id', $orderIds->clone()->where('created_at', '>=', $skippedBefore))->select('id')
                        : $orderItemIds),
                ['amount'],
            ],
            'order_tax_lines.orders' => [
                DB::table(shopper_table('order_tax_lines'))->where('taxable_type', (new Order)->getMorphClass())->whereIn('taxable_id', $orderIds),
                ['amount'],
            ],
            'order_promotions' => [DB::table(shopper_table('order_promotions'))->whereIn('currency_code', $codes), ['amount']],
            'order_promotions.value_at_apply' => [DB::table(shopper_table('order_promotions'))->whereIn('currency_code', $codes)->where('type', $fixedAmount), ['value_at_apply']],
            'order_refunds' => [DB::table(shopper_table('order_refunds'))->whereIn('currency', $codes), ['amount']],
            'payment_transactions' => [DB::table(shopper_table('payment_transactions'))->whereIn('currency_code', $codes), ['amount']],
            'carts' => [DB::table(shopper_table('carts'))->whereIn('currency_code', $codes), ['shipping_amount']],
            'cart_lines' => [DB::table(shopper_table('cart_lines'))->whereIn('cart_id', $cartIds), ['unit_price_amount']],
            'cart_line_tax_lines' => [DB::table(shopper_table('cart_line_tax_lines'))->whereIn('cart_line_id', $cartLineIds), ['amount']],
            'cart_line_adjustments' => [DB::table(shopper_table('cart_line_adjustments'))->whereIn('cart_line_id', $cartLineIds), ['amount']],
            'cart_promotions' => [DB::table(shopper_table('cart_promotions'))->whereIn('cart_id', $cartIds), ['computed_amount']],
            'cart_promotions.value' => [DB::table(shopper_table('cart_promotions'))->whereIn('cart_id', $cartIds)->where('type', $fixedAmount), ['value']],
            'cart_shipping_tax_lines' => [DB::table(shopper_table('cart_shipping_tax_lines'))->whereIn('cart_id', $cartIds), ['amount']],
        ];

        foreach (self::$tables as $name => [$table, $columns, $scope, $using]) {
            $targets[$name] = [$scope(DB::table($table), $codes), $columns, $using];
        }

        if ($inStoreCurrency) {
            $targets['collection_rules'] = [
                DB::table(shopper_table('collection_rules'))
                    ->whereIn('rule', [Rule::ProductPrice->value, Rule::CompareAtPrice->value])
                    ->when($skippedBefore, fn (Builder $query): Builder => $query
                        ->whereNot(fn (Builder $query): Builder => $query
                            ->where($writtenBefore)
                            ->where(fn (Builder $query): Builder => $query->where('updated_at', '<', $skippedBefore)->orWhereNull('updated_at')))),
                ['value'],
                $multiplyText,
            ];
        }

        return $targets;
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function overflowingRows(Builder $query, array $columns, int $factor): int
    {
        $columns = array_filter($columns, fn (string $column): bool => in_array(Schema::getColumnType((string) $query->from, $column), ['int', 'int4'], true));
        $limit = intdiv(2147483647, $factor);

        return $columns === [] ? 0 : $query
            ->where(function (Builder $query) use ($columns, $limit): void {
                foreach ($columns as $column) {
                    $query->orWhereNotBetween($column, [-$limit, $limit]);
                }
            })
            ->count();
    }

    private function zeroDecimalFixSkippedRowsBefore(): ?CarbonImmutable
    {
        $markers = DB::table(shopper_table('settings'))
            ->whereIn('key', [FixZeroDecimalCurrency::APPLIED, FixZeroDecimalCurrency::COMPLEMENT_APPLIED, FixZeroDecimalCurrency::COMPLEMENT_SKIPPED_HTG])
            ->pluck('value', 'key');

        $appliedAt = $markers->get(FixZeroDecimalCurrency::APPLIED);

        if ($appliedAt === null || ($markers->has(FixZeroDecimalCurrency::COMPLEMENT_APPLIED) && ! $markers->has(FixZeroDecimalCurrency::COMPLEMENT_SKIPPED_HTG))) {
            return null;
        }

        return CarbonImmutable::parse(json_decode((string) $appliedAt))->setTimezone(config('app.timezone'));
    }

    /**
     * @param  Closure(mixed, int, array<int, string>): mixed  $using
     * @param  array<int, string>  $codes
     */
    private function convertEachRow(Builder $query, string $column, Closure $using, int $factor, array $codes): void
    {
        $query->get(['id', $column])->each(fn (object $row): int => DB::table((string) $query->from)
            ->where('id', $row->id)
            ->update([$column => $using($row->{$column}, $factor, $codes)]));
    }

    private function markAsRun(): bool
    {
        return DB::table(shopper_table('settings'))->insertOrIgnore([
            'key' => self::APPLIED,
            'value' => json_encode(now()->toIso8601String()),
        ]) === 1;
    }
}
