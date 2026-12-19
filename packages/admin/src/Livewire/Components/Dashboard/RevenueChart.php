<?php

declare(strict_types=1);

namespace Shopper\Livewire\Components\Dashboard;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Filament\Support\RawJs;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Js;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
use Shopper\Core\Enum\PaymentStatus;
use Shopper\Core\Models\Contracts\Order;
use Shopper\Core\Models\Currency;
use Shopper\Payment\Enum\TransactionStatus;
use Shopper\Payment\Enum\TransactionType;
use Shopper\Payment\Models\PaymentTransaction;

final class RevenueChart extends ApexChartWidget
{
    public ?string $filter = null;

    protected static ?string $chartId = 'revenueChart';

    public function mount(): void
    {
        $this->authorize('orders.browse');

        $this->filter = shopper_currency();

        parent::mount();

        $symbol = Currency::query()->where('code', $this->filter)->value('symbol') ?? $this->filter;
        $locale = str_replace('_', '-', app()->getLocale());

        $this->js('window.__shopperRevenueChart = '.Js::from(['symbol' => $symbol, 'locale' => $locale]));
    }

    public function updatedFilter(): void
    {
        $this->options = $this->processOptions($this->getOptions());

        $currency = $this->filter ?? shopper_currency();
        $symbol = Currency::query()->where('code', $currency)->value('symbol') ?? $currency;
        $locale = str_replace('_', '-', app()->getLocale());
        $options = Js::from($this->options);

        $this->js('window.__shopperRevenueChart = '.Js::from(['symbol' => $symbol, 'locale' => $locale])."; \$wire.dispatchSelf('updateOptions', { options: {$options} });");
    }

    protected function getHeading(): string
    {
        return __('shopper::pages/dashboard.chart.heading');
    }

    protected function getContentHeight(): int
    {
        return 320;
    }

    protected function getFilters(): array
    {
        /** @var array<int> $currencyIds */
        $currencyIds = shopper_setting('currencies') ?? [];

        return Currency::query()
            ->whereIn('id', $currencyIds)
            ->pluck('code', 'code')
            ->all();
    }

    protected function extraJsOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
        {
            yaxis: {
                labels: {
                    formatter: function (val) {
                        const s = window.__shopperRevenueChart || {};
                        return new Intl.NumberFormat(s.locale || 'en', { notation: 'compact' }).format(val) + ' ' + (s.symbol || '')
                    }
                }
            },
            tooltip: {
                y: {
                    formatter: function (val) {
                        const s = window.__shopperRevenueChart || {};
                        return new Intl.NumberFormat(s.locale || 'en').format(val) + ' ' + (s.symbol || '')
                    }
                }
            }
        }
        JS);
    }

    protected function getOptions(): array
    {
        $currency = $this->filter ?? shopper_currency();
        $startDate = Carbon::now()->subMonths(11)->startOfMonth();
        $endDate = Carbon::now()->endOfMonth();

        $months = collect(CarbonPeriod::create($startDate, '1 month', $endDate));

        /** @var array<string, float> $revenueByMonth */
        $revenueByMonth = Cache::flexible(
            "dashboard:revenue:{$currency}",
            [300, 1800],
            function () use ($currency, $startDate, $endDate): array {
                $collectedExpr = $this->monthlyTotalExpressions('COALESCE(captured_amount, price_amount)');
                $refundedExpr = $this->monthlyTotalExpressions('amount');

                $orders = resolve(Order::class)::query()
                    ->select(['created_at', 'price_amount'])
                    ->selectSub(PaymentTransaction::query()
                        ->selectRaw('SUM(amount)')
                        ->where('type', TransactionType::Capture)
                        ->where('status', TransactionStatus::Success)
                        ->whereColumn('order_id', shopper_table('orders').'.id'), 'captured_amount')
                    ->whereIn('payment_status', [...PaymentStatus::revenueBearing(), PaymentStatus::PartiallyPaid])
                    ->where('currency_code', $currency)
                    ->where('created_at', '>=', $startDate)
                    ->where('created_at', '<=', $endDate);

                $collected = DB::query()->fromSub($orders, 'collected_orders')
                    ->selectRaw($collectedExpr['select'])
                    ->groupByRaw($collectedExpr['groupBy'])
                    ->get()
                    ->keyBy(fn ($row): string => $row->year.'-'.$row->month)
                    ->map(fn ($row): int => (int) $row->total);

                $refunded = PaymentTransaction::query()
                    ->selectRaw($refundedExpr['select'])
                    ->ofType(TransactionType::Refund)
                    ->successful()
                    ->where('currency_code', $currency)
                    ->where('created_at', '>=', $startDate)
                    ->where('created_at', '<=', $endDate)
                    ->groupByRaw($refundedExpr['groupBy'])
                    ->get()
                    ->keyBy(fn ($row): string => $row->getAttribute('year').'-'.$row->getAttribute('month'))
                    ->map(fn ($row): int => (int) $row->getAttribute('total'));

                return $collected->keys()
                    ->merge($refunded->keys())
                    ->unique()
                    ->mapWithKeys(function (string $month) use ($collected, $refunded, $currency): array {
                        $total = ($collected[$month] ?? 0) - ($refunded[$month] ?? 0);

                        return [$month => $total / 10 ** currency_decimals($currency)];
                    })
                    ->all();
            },
        );

        $data = $months->map(fn (Carbon $month): float => $revenueByMonth[$month->year.'-'.$month->month] ?? 0.0);

        $labels = $months->map(fn (Carbon $month): string => $month->translatedFormat('M'));

        return [
            'chart' => [
                'type' => 'bar',
                'height' => 320,
                'toolbar' => ['show' => false],
            ],
            'series' => [
                [
                    'name' => __('shopper::pages/dashboard.chart.series_label'),
                    'data' => $data->values()->all(),
                ],
            ],
            'xaxis' => [
                'categories' => $labels->values()->all(),
                'labels' => ['style' => ['fontFamily' => 'inherit']],
            ],
            'yaxis' => [
                'labels' => ['style' => ['fontFamily' => 'inherit']],
            ],
            'colors' => ['#10b981'],
            'plotOptions' => [
                'bar' => [
                    'borderRadius' => 4,
                    'columnWidth' => '60%',
                ],
            ],
            'dataLabels' => ['enabled' => false],
            'grid' => [
                'borderColor' => 'rgba(0,0,0,0.05)',
            ],
        ];
    }

    /**
     * @return array{select: string, groupBy: string}
     */
    private function monthlyTotalExpressions(string $column): array
    {
        return match (DB::connection()->getDriverName()) {
            'pgsql' => [
                'select' => "EXTRACT(YEAR FROM created_at)::int as year, EXTRACT(MONTH FROM created_at)::int as month, SUM({$column}) as total",
                'groupBy' => 'EXTRACT(YEAR FROM created_at), EXTRACT(MONTH FROM created_at)',
            ],
            'sqlite' => [
                'select' => "CAST(strftime('%Y', created_at) AS INTEGER) as year, CAST(strftime('%m', created_at) AS INTEGER) as month, SUM({$column}) as total",
                'groupBy' => "strftime('%Y', created_at), strftime('%m', created_at)",
            ],
            default => [
                'select' => "YEAR(created_at) as year, MONTH(created_at) as month, SUM({$column}) as total",
                'groupBy' => 'YEAR(created_at), MONTH(created_at)',
            ],
        };
    }
}
