<?php

declare(strict_types=1);

namespace Shopper\Upgrade\Console;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Shopper\Core\Enum\DiscountType;
use Shopper\Core\Enum\Rule;
use Shopper\Core\Models\OrderItem;
use Symfony\Component\Console\Attribute\AsCommand;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\error;
use function Laravel\Prompts\info;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\table;
use function Laravel\Prompts\warning;

#[AsCommand('shopper:upgrade:fix-zero-decimal-currencies')]
final class FixZeroDecimalCurrency extends Command
{
    public const string APPLIED = 'zero_decimal_fix_applied';

    public const string COMPLEMENT_APPLIED = 'zero_decimal_fix_complement_applied';

    public const string COMPLEMENT_SKIPPED_HTG = 'zero_decimal_fix_complement_skipped_htg';

    protected $signature = 'shopper:upgrade:fix-zero-decimal-currencies
        {--dry-run : Show what would be changed without modifying data}
        {--force : Skip confirmation prompt}';

    protected $description = 'Fix monetary values for zero-decimal currencies that were incorrectly multiplied by 100 in previous versions';

    /** @var array<string, int> */
    private array $results = [];

    public function handle(): int
    {
        $appliedAt = $this->appliedAt();

        if ($appliedAt instanceof CarbonImmutable && $this->hasAlreadyRun()) {
            warning('This fix has already been applied. Delete the `zero_decimal_fix_applied` setting to run it again (WARNING: this will divide values again).');

            return self::SUCCESS;
        }

        $markers = $appliedAt instanceof CarbonImmutable
            ? [self::COMPLEMENT_APPLIED, self::COMPLEMENT_SKIPPED_HTG]
            : [self::APPLIED, self::COMPLEMENT_APPLIED];

        $currencies = DB::table(shopper_table('currencies'))
            ->whereIn('code', zero_decimal_currencies())
            ->pluck('id', 'code');

        if ($currencies->isEmpty()) {
            info('No zero-decimal currencies found in your database. Nothing to fix.');

            $this->markAsRunUnlessDryRun($markers);

            return self::SUCCESS;
        }

        info('Zero-decimal currencies detected: '.$currencies->keys()->implode(', '));

        if ($appliedAt instanceof CarbonImmutable) {
            info('The fix already ran on '.$appliedAt->toDateTimeString().'. This run divides the rows it skipped that were written before that date.');
        }

        $counts = $appliedAt instanceof CarbonImmutable
            ? $this->analyzeComplement($currencies, $appliedAt)
            : $this->analyze($currencies);

        if (array_sum($counts) === 0) {
            info('All tables are clean — no rows need fixing.');

            $this->markAsRunUnlessDryRun($markers);

            return self::SUCCESS;
        }

        table(
            headers: ['Table', 'Rows in zero-decimal currencies'],
            rows: collect($counts)
                ->map(fn (int $count, string $name): array => [$name, (string) $count])
                ->values()
                ->all(),
        );

        if ($appliedAt instanceof CarbonImmutable && $currencies->has(shopper_currency())) {
            $this->listDiscountsAndRules($appliedAt);
        }

        if ($this->option('dry-run')) {
            warning('Dry run — no data was modified. Run without --dry-run to apply.');

            return self::SUCCESS;
        }

        if (! app()->isDownForMaintenance()) {
            error('Run `php artisan down` first: amounts written while the fix runs would be divided or left multiplied.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! confirm('Apply these fixes to your database?', default: false)) {
            warning('Upgrade cancelled.');

            return self::SUCCESS;
        }

        $fixed = spin(
            callback: fn (): bool => DB::transaction(function () use ($currencies, $appliedAt, $markers): bool {
                if (! $this->markAsRun($markers)) {
                    return false;
                }

                $appliedAt instanceof CarbonImmutable
                    ? $this->applyComplement($currencies, $appliedAt)
                    : $this->applyFixes($currencies);

                return true;
            }),
            message: 'Fixing zero-decimal currency values...',
        );

        if (! $fixed) {
            warning('Another run applied this fix in the meantime. Nothing was divided.');

            return self::SUCCESS;
        }

        table(
            headers: ['Table', 'Rows fixed', 'Status'],
            rows: collect($this->results)
                ->map(fn (int $count, string $name): array => [
                    $name,
                    (string) $count,
                    $count > 0 ? '✓ Fixed' : '— Skipped',
                ])
                ->values()
                ->all(),
        );

        info('Zero-decimal currency data fixed successfully.');

        return self::SUCCESS;
    }

    /**
     * @param  Collection<string, int>  $currencies
     * @return array<string, int>
     */
    private function analyze(Collection $currencies): array
    {
        $currencyIds = $currencies->values()->all();
        $currencyCodes = $currencies->keys()->all();
        $zoneIds = $this->zoneIdsForCurrencies($currencyIds);

        return [
            'prices' => DB::table(shopper_table('prices'))
                ->whereIn('currency_id', $currencyIds)
                ->count(),
            'orders' => DB::table(shopper_table('orders'))
                ->whereIn('currency_code', $currencyCodes)
                ->count(),
            'order_items' => DB::table(shopper_table('order_items'))
                ->whereIn('order_id', $this->orderIdsForCurrencies($currencyCodes))
                ->count(),
            'order_tax_lines' => DB::table(shopper_table('order_tax_lines'))
                ->where('taxable_type', Relation::getMorphAlias(OrderItem::class))
                ->whereIn('taxable_id', $this->orderItemIdsForCurrencies($currencyCodes))
                ->count(),
            'carrier_options' => DB::table(shopper_table('carrier_options'))
                ->whereIn('zone_id', $zoneIds)
                ->count(),
            'cart_lines' => DB::table(shopper_table('cart_lines'))
                ->whereIn('cart_id', $this->cartIdsForCurrencies($currencyCodes))
                ->count(),
            'cart_line_tax_lines' => DB::table(shopper_table('cart_line_tax_lines'))
                ->whereIn('cart_line_id', $this->cartLineIdsForCurrencies($currencyCodes))
                ->count(),
            'cart_line_adjustments' => DB::table(shopper_table('cart_line_adjustments'))
                ->whereIn('cart_line_id', $this->cartLineIdsForCurrencies($currencyCodes))
                ->count(),
            'discounts' => $this->fixedAmountDiscounts($currencies)->count(),
            'collection_rules' => $currencies->has(shopper_currency())
                ? $this->priceCollectionRules()->count()
                : 0,
        ];
    }

    /**
     * The site should be in maintenance mode during upgrade.
     *
     * @param  Collection<string, int>  $currencies
     */
    private function applyFixes(Collection $currencies): void
    {
        $currencyIds = $currencies->values()->all();
        $currencyCodes = $currencies->keys()->all();
        $zoneIds = $this->zoneIdsForCurrencies($currencyIds);

        $this->results['prices'] = DB::table(shopper_table('prices'))
            ->whereIn('currency_id', $currencyIds)
            ->update([
                'amount' => DB::raw('ROUND(amount / 100.0)'),
                'compare_amount' => DB::raw('CASE WHEN compare_amount IS NOT NULL THEN ROUND(compare_amount / 100.0) ELSE NULL END'),
                'cost_amount' => DB::raw('CASE WHEN cost_amount IS NOT NULL THEN ROUND(cost_amount / 100.0) ELSE NULL END'),
            ]);

        $this->results['orders'] = DB::table(shopper_table('orders'))
            ->whereIn('currency_code', $currencyCodes)
            ->update([
                'price_amount' => DB::raw('ROUND(price_amount / 100.0)'),
                'tax_amount' => DB::raw('CASE WHEN tax_amount IS NOT NULL THEN ROUND(tax_amount / 100.0) ELSE NULL END'),
                'shipping_amount' => DB::raw('CASE WHEN shipping_amount IS NOT NULL THEN ROUND(shipping_amount / 100.0) ELSE NULL END'),
            ]);

        $this->results['order_items'] = DB::table(shopper_table('order_items'))
            ->whereIn('order_id', $this->orderIdsForCurrencies($currencyCodes))
            ->update([
                'unit_price_amount' => DB::raw('ROUND(unit_price_amount / 100.0)'),
                'tax_amount' => DB::raw('ROUND(tax_amount / 100.0)'),
                'discount_amount' => DB::raw('ROUND(discount_amount / 100.0)'),
            ]);

        $this->results['order_tax_lines'] = DB::table(shopper_table('order_tax_lines'))
            ->where('taxable_type', Relation::getMorphAlias(OrderItem::class))
            ->whereIn('taxable_id', $this->orderItemIdsForCurrencies($currencyCodes))
            ->update([
                'amount' => DB::raw('ROUND(amount / 100.0)'),
            ]);

        $this->results['carrier_options'] = DB::table(shopper_table('carrier_options'))
            ->whereIn('zone_id', $zoneIds)
            ->update([
                'price' => DB::raw('ROUND(price / 100.0)'),
            ]);

        $this->results['cart_lines'] = DB::table(shopper_table('cart_lines'))
            ->whereIn('cart_id', $this->cartIdsForCurrencies($currencyCodes))
            ->update([
                'unit_price_amount' => DB::raw('ROUND(unit_price_amount / 100.0)'),
            ]);

        $this->results['cart_line_tax_lines'] = DB::table(shopper_table('cart_line_tax_lines'))
            ->whereIn('cart_line_id', $this->cartLineIdsForCurrencies($currencyCodes))
            ->update([
                'amount' => DB::raw('ROUND(amount / 100.0)'),
            ]);

        $this->results['cart_line_adjustments'] = DB::table(shopper_table('cart_line_adjustments'))
            ->whereIn('cart_line_id', $this->cartLineIdsForCurrencies($currencyCodes))
            ->update([
                'amount' => DB::raw('ROUND(amount / 100.0)'),
            ]);

        $this->results['discounts'] = $this->fixedAmountDiscounts($currencies)
            ->update([
                'value' => DB::raw('ROUND(value / 100.0)'),
            ]);

        $this->results['collection_rules'] = $currencies->has(shopper_currency())
            ? $this->divideCollectionRules($this->priceCollectionRules())
            : 0;
    }

    /**
     * @param  Collection<string, int>  $currencies
     * @return array<string, int>
     */
    private function analyzeComplement(Collection $currencies, CarbonImmutable $cutOff): array
    {
        return [
            'order_tax_lines' => $this->itemTaxLinesWrittenBefore($currencies->keys()->all(), $cutOff)->count(),
            'discounts' => $currencies->has(shopper_currency())
                ? $this->discountsWrittenBefore($cutOff)->count()
                : 0,
            'collection_rules' => $currencies->has(shopper_currency())
                ? $this->collectionRulesWrittenBefore($cutOff)->count()
                : 0,
        ];
    }

    /**
     * @param  Collection<string, int>  $currencies
     */
    private function applyComplement(Collection $currencies, CarbonImmutable $cutOff): void
    {
        $this->results['order_tax_lines'] = $this->itemTaxLinesWrittenBefore($currencies->keys()->all(), $cutOff)
            ->pluck('id')
            ->chunk(1000)
            ->sum(fn (Collection $ids): int => DB::table(shopper_table('order_tax_lines'))
                ->whereIn('id', $ids)
                ->update([
                    'amount' => DB::raw('ROUND(amount / 100.0)'),
                ]));

        $this->results['discounts'] = $currencies->has(shopper_currency())
            ? $this->discountsWrittenBefore($cutOff)->update([
                'value' => DB::raw('ROUND(value / 100.0)'),
            ])
            : 0;

        $this->results['collection_rules'] = $currencies->has(shopper_currency())
            ? $this->divideCollectionRules($this->collectionRulesWrittenBefore($cutOff))
            : 0;
    }

    private function listDiscountsAndRules(CarbonImmutable $cutOff): void
    {
        $discounts = $this->discountsWrittenBefore($cutOff)
            ->get(['id', 'code', 'value', 'updated_at'])
            ->map(fn (object $discount): array => [
                (string) $discount->id,
                (string) $discount->code,
                (string) $discount->value,
                $this->dividedByHundred($discount->value),
                $discount->updated_at !== null && CarbonImmutable::parse($discount->updated_at)->gte($cutOff) ? 'yes' : 'no',
            ]);

        if ($discounts->isNotEmpty()) {
            table(
                headers: ['Discount', 'Code', 'Value', 'Value after', 'Updated after'],
                rows: $discounts->all(),
            );
        }

        if ($discounts->contains(fn (array $discount): bool => $discount[4] === 'yes')) {
            warning('A discount updated after the first run was either used or edited since. If someone already corrected its value, set it again in the admin after this run.');
        }

        $rules = $this->collectionRulesWrittenBefore($cutOff)->get(['id', 'collection_id', 'value']);

        if ($rules->isNotEmpty()) {
            $collections = DB::table(shopper_table('collections'))
                ->whereIn('id', $rules->pluck('collection_id'))
                ->pluck('name', 'id');

            table(
                headers: ['Rule', 'Collection', 'Value', 'Value after'],
                rows: $rules
                    ->map(fn (object $rule): array => [
                        (string) $rule->id,
                        (string) $collections->get($rule->collection_id),
                        (string) $rule->value,
                        $this->dividedByHundred($rule->value),
                    ])
                    ->all(),
            );
        }
    }

    private function divideCollectionRules(Builder $rules): int
    {
        return $rules
            ->get(['id', 'value'])
            ->each(fn (object $rule): int => DB::table(shopper_table('collection_rules'))
                ->where('id', $rule->id)
                ->update(['value' => $this->dividedByHundred($rule->value)]))
            ->count();
    }

    private function dividedByHundred(int|string $value): string
    {
        return (string) round((int) $value / 100);
    }

    /**
     * @param  array<int, string>  $currencyCodes
     */
    private function itemTaxLinesWrittenBefore(array $currencyCodes, CarbonImmutable $cutOff): Builder
    {
        $taxLines = shopper_table('order_tax_lines');
        $items = shopper_table('order_items');
        $itemMorphAlias = Relation::getMorphAlias(OrderItem::class);

        return DB::table($taxLines)
            ->where('taxable_type', $itemMorphAlias)
            ->whereIn('taxable_id', DB::table($items)
                ->whereIn('order_id', $this->orderIdsForCurrencies($currencyCodes)->where('created_at', '<', $cutOff))
                ->where($items.'.tax_amount', '<>', fn (Builder $query): Builder => $query
                    ->from($taxLines)
                    ->selectRaw('SUM(amount)')
                    ->where('taxable_type', $itemMorphAlias)
                    ->whereColumn($taxLines.'.taxable_id', $items.'.id'))
                ->select('id'));
    }

    private function discountsWrittenBefore(CarbonImmutable $cutOff): Builder
    {
        return DB::table(shopper_table('discounts'))
            ->where('type', DiscountType::FixedAmount->value)
            ->whereNull('zone_id')
            ->where(fn (Builder $query): Builder => $query
                ->where('created_at', '<', $cutOff)
                ->orWhereNull('created_at'));
    }

    private function collectionRulesWrittenBefore(CarbonImmutable $cutOff): Builder
    {
        return $this->priceCollectionRules()
            ->where(fn (Builder $query): Builder => $query
                ->where('created_at', '<', $cutOff)
                ->orWhereNull('created_at'))
            ->where(fn (Builder $query): Builder => $query
                ->where('updated_at', '<', $cutOff)
                ->orWhereNull('updated_at'));
    }

    /**
     * @param  Collection<string, int>  $currencies
     */
    private function fixedAmountDiscounts(Collection $currencies): Builder
    {
        return DB::table(shopper_table('discounts'))
            ->where('type', DiscountType::FixedAmount->value)
            ->where(fn (Builder $query): Builder => $query
                ->whereIn('zone_id', $this->zoneIdsForCurrencies($currencies->values()->all()))
                ->when($currencies->has(shopper_currency()), fn (Builder $query): Builder => $query->orWhereNull('zone_id')));
    }

    private function priceCollectionRules(): Builder
    {
        return DB::table(shopper_table('collection_rules'))
            ->whereIn('rule', [Rule::ProductPrice->value, Rule::CompareAtPrice->value]);
    }

    /**
     * @param  array<int, string>  $currencyCodes
     */
    private function orderIdsForCurrencies(array $currencyCodes): Builder
    {
        return DB::table(shopper_table('orders'))
            ->whereIn('currency_code', $currencyCodes)
            ->select('id');
    }

    /**
     * @param  array<int, string>  $currencyCodes
     */
    private function orderItemIdsForCurrencies(array $currencyCodes): Builder
    {
        return DB::table(shopper_table('order_items'))
            ->whereIn('order_id', $this->orderIdsForCurrencies($currencyCodes))
            ->select('id');
    }

    /**
     * @param  array<int, int>  $currencyIds
     */
    private function zoneIdsForCurrencies(array $currencyIds): Builder
    {
        return DB::table(shopper_table('zones'))
            ->whereIn('currency_id', $currencyIds)
            ->select('id');
    }

    /**
     * @param  array<int, string>  $currencyCodes
     */
    private function cartIdsForCurrencies(array $currencyCodes): Builder
    {
        return DB::table(shopper_table('carts'))
            ->whereIn('currency_code', $currencyCodes)
            ->select('id');
    }

    /**
     * @param  array<int, string>  $currencyCodes
     */
    private function cartLineIdsForCurrencies(array $currencyCodes): Builder
    {
        return DB::table(shopper_table('cart_lines'))
            ->whereIn('cart_id', $this->cartIdsForCurrencies($currencyCodes))
            ->select('id');
    }

    private function appliedAt(): ?CarbonImmutable
    {
        $marker = DB::table(shopper_table('settings'))
            ->where('key', self::APPLIED)
            ->first(['value']);

        if ($marker === null) {
            return null;
        }

        $appliedAt = json_decode((string) $marker->value);

        throw_unless(
            is_string($appliedAt) && $appliedAt !== '',
            RuntimeException::class,
            'The `zero_decimal_fix_applied` setting holds no date. Set it to the date of the first run, or delete it if the fix never ran.',
        );

        return CarbonImmutable::parse($appliedAt)->setTimezone(config('app.timezone'));
    }

    private function hasAlreadyRun(): bool
    {
        return DB::table(shopper_table('settings'))
            ->where('key', self::COMPLEMENT_APPLIED)
            ->exists();
    }

    /**
     * @param  array<int, string>  $markers
     */
    private function markAsRunUnlessDryRun(array $markers): void
    {
        if (! $this->option('dry-run')) {
            $this->markAsRun($markers);
        }
    }

    /**
     * @param  array<int, string>  $markers
     */
    private function markAsRun(array $markers): bool
    {
        $appliedAt = json_encode(now()->toIso8601String());
        $rows = array_map(fn (string $marker): array => ['key' => $marker, 'value' => $appliedAt], $markers);

        if (DB::table(shopper_table('settings'))->insertOrIgnore($rows[0]) === 0) {
            return false;
        }

        DB::table(shopper_table('settings'))->upsert($rows, ['key'], ['value']);

        return true;
    }
}
