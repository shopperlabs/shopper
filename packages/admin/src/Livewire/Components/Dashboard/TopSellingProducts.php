<?php

declare(strict_types=1);

namespace Shopper\Livewire\Components\Dashboard;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Shopper\Core\Enum\PaymentStatus;
use Shopper\Core\Models\Contracts\Product as ProductContract;
use Shopper\Core\Models\Contracts\ProductVariant;

/**
 * @property-read Collection $products
 */
final class TopSellingProducts extends Component
{
    public function mount(): void
    {
        $this->authorize('browse_orders');
    }

    #[Computed]
    public function products(): Collection
    {
        /** @var array<int, array{product_id: int, name: string|null, sales: int, reviews_count: int, average_rating: float|null}> $cached */
        $cached = Cache::flexible(
            'dashboard.products:top-selling',
            [300, 1800],
            fn (): array => $this->buildTopProductsData()
        );

        if ($cached === []) {
            return new Collection;
        }

        $productIds = array_column($cached, 'product_id');

        /** @var Collection<int, Model> $products */
        $products = resolve(ProductContract::class)::query()
            ->withTrashed()
            ->whereIn('id', $productIds)
            ->with('media')
            ->get()
            ->keyBy('id');

        return collect($cached)->map(fn (array $row): array => [
            'product' => $products->get($row['product_id']),
            'name' => $products->get($row['product_id'])?->getAttribute('name') ?? $row['name'] ?? null,
            'sales' => $row['sales'],
            'reviews_count' => $row['reviews_count'],
            'average_rating' => $row['average_rating'],
        ]);
    }

    public function render(): View
    {
        return view('shopper::livewire.components.dashboard.top-selling-products');
    }

    /**
     * @return array<int, array{product_id: int, name: string|null, sales: int, reviews_count: int, average_rating: float|null}>
     */
    private function buildTopProductsData(): array
    {
        $variant = resolve(ProductVariant::class);
        $variantTypes = [$variant->getMorphClass(), $variant::class];

        $topProducts = DB::table(shopper_table('order_items').' as oi')
            ->join(shopper_table('orders').' as o', 'o.id', '=', 'oi.order_id')
            ->leftJoin(shopper_table('product_variants').' as pv', function (JoinClause $join) use ($variantTypes): void {
                $join->on('pv.id', '=', 'oi.product_id')
                    ->whereIn('oi.product_type', $variantTypes);
            })
            ->where('o.payment_status', PaymentStatus::Paid->value)
            ->selectRaw('CASE WHEN oi.product_type IN (?, ?) THEN pv.product_id ELSE oi.product_id END as parent_product_id', $variantTypes)
            ->selectRaw('CASE WHEN oi.product_type IN (?, ?) AND pv.product_id IS NULL THEN oi.product_id END as orphan_variant_id', $variantTypes)
            ->selectRaw('MAX(oi.name) as sold_name, SUM(oi.quantity) as total_sales')
            ->groupBy('parent_product_id', 'orphan_variant_id')
            ->orderByDesc('total_sales')
            ->limit(6)
            ->get();

        $productIds = $topProducts->pluck('parent_product_id')->filter()->all();

        /** @var Collection<int, Model> $ratingsByProduct */
        $ratingsByProduct = resolve(ProductContract::class)::query()
            ->withTrashed()
            ->whereIn('id', $productIds)
            ->with(['ratings' => fn ($query) => $query->where('approved', true)])
            ->get()
            ->keyBy('id');

        return $topProducts
            ->map(function (object $row) use ($ratingsByProduct): array {
                $product = $ratingsByProduct->get((int) $row->parent_product_id);
                $approvedRatings = $product?->getRelation('ratings');

                return [
                    'product_id' => (int) $row->parent_product_id,
                    'name' => $row->sold_name,
                    'sales' => (int) $row->total_sales,
                    'reviews_count' => $approvedRatings?->count() ?? 0,
                    'average_rating' => $approvedRatings?->isNotEmpty()
                        ? round($approvedRatings->avg('rating'), 1)
                        : null,
                ];
            })
            ->all();
    }
}
