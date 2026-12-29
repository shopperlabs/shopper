<?php

declare(strict_types=1);

namespace Shopper\Livewire\Components\Dashboard;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Shopper\Core\Enum\PaymentStatus;
use Shopper\Core\Models\Contracts\Product as ProductContract;
use Shopper\Core\Models\Contracts\ProductVariant;
use Shopper\Models\Product;

/**
 * @property-read Collection $products
 */
final class TopSellingProducts extends Component
{
    public function mount(): void
    {
        $this->authorize('orders.browse');
    }

    #[Computed]
    public function products(): Collection
    {
        /** @var array<int, array<string, mixed>> $cached */
        $cached = Cache::flexible('dashboard:top-products', [300, 1800], fn (): array => $this->buildTopProducts());

        return collect($cached);
    }

    public function placeholder(): View
    {
        return view('shopper::livewire.components.dashboard.placeholders.top-selling-products');
    }

    public function render(): View
    {
        return view('shopper::livewire.components.dashboard.top-selling-products');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildTopProducts(): array
    {
        $variantType = resolve(ProductVariant::class)->getMorphClass();

        $topProducts = DB::table(shopper_table('order_items').' as oi')
            ->join(shopper_table('orders').' as o', 'o.id', '=', 'oi.order_id')
            ->leftJoin(shopper_table('product_variants').' as pv', function (JoinClause $join) use ($variantType): void {
                $join->on('pv.id', '=', 'oi.product_id')
                    ->where('oi.product_type', '=', $variantType);
            })
            ->whereIn('o.payment_status', array_map(fn (PaymentStatus $status): string => $status->value, PaymentStatus::revenueBearing()))
            ->where('o.created_at', '>=', now()->subDays(90))
            ->selectRaw('CASE WHEN oi.product_type = ? THEN pv.product_id ELSE oi.product_id END as parent_product_id', [$variantType])
            ->selectRaw('CASE WHEN oi.product_type = ? AND pv.product_id IS NULL THEN oi.product_id END as orphan_variant_id', [$variantType])
            ->selectRaw('MAX(oi.name) as sold_name, SUM(oi.quantity) as total_sales')
            ->groupBy('parent_product_id', 'orphan_variant_id')
            ->orderByDesc('total_sales')
            ->limit(6)
            ->get();

        $productIds = $topProducts->pluck('parent_product_id')->filter()->all();

        /** @var \Illuminate\Database\Eloquent\Collection<int, Product> $products */
        $products = resolve(ProductContract::class)::query()
            ->withTrashed()
            ->whereIn('id', $productIds)
            ->with([
                'media',
                'ratings' => fn ($query) => $query->where('approved', true),
            ])
            ->get()
            ->keyBy('id');

        return $topProducts
            ->map(function (object $row) use ($products): array {
                $product = $products->get((int) $row->parent_product_id);
                $approvedRatings = $product?->getRelation('ratings');

                return [
                    'name' => $product?->getAttribute('name') ?? $row->sold_name,
                    'thumbnail' => $product?->getThumbnailUrl(),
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
