<?php

declare(strict_types=1);

namespace Shopper\Livewire\Components\Dashboard;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Shopper\Core\Enum\ProductType;
use Shopper\Core\Models\Contracts\Product as ProductContract;
use Shopper\Core\Models\Contracts\ProductVariant;
use Shopper\Core\Models\StockLevel;

/**
 * @property-read Collection $products
 */
final class LowStock extends Component
{
    public function mount(): void
    {
        $this->authorize('products.browse');
    }

    #[Computed]
    public function products(): Collection
    {
        /** @var array<int, array<string, mixed>> $cached */
        $cached = Cache::flexible('dashboard:low-stock', [60, 300], fn (): array => $this->buildLowStock());

        return collect($cached);
    }

    public function render(): View
    {
        return view('shopper::livewire.components.dashboard.low-stock');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildLowStock(): array
    {
        $products = resolve(ProductContract::class)::query();
        $securityStock = $products->qualifyColumn('security_stock');

        return $products
            ->select($products->qualifyColumn('*'))
            ->selectSub($this->stockOfProduct($products), 'current_stock')
            ->where('is_visible', true)
            ->where('security_stock', '>', 0)
            ->where(fn (Builder $query): Builder => $query
                ->whereIn('type', [ProductType::Standard, ProductType::Variant])
                ->orWhereNull('type'))
            ->where(
                $this->stockOfProduct($products),
                '<=',
                new Expression($products->getQuery()->getGrammar()->wrap($securityStock))
            )
            ->with('media')
            ->orderBy('current_stock')
            ->orderBy('name')
            ->limit(7)
            ->get()
            ->map(fn (ProductContract $product): array => [
                'id' => $product->getKey(),
                'name' => $product->name,
                'thumbnail' => $product->getThumbnailUrl(),
                'stock' => (int) $product->getAttribute('current_stock'),
                'security_stock' => (int) $product->security_stock,
            ])
            ->all();
    }

    /**
     * The stock of a product with variants is the one of its variants.
     *
     * @param  Builder<ProductContract>  $products
     * @return Builder<StockLevel>
     */
    private function stockOfProduct(Builder $products): Builder
    {
        $variant = resolve(ProductVariant::class);
        $id = $products->qualifyColumn('id');
        $type = $products->qualifyColumn('type');

        return StockLevel::query()
            ->selectRaw('COALESCE(SUM(quantity), 0)')
            ->where(fn (Builder $query): Builder => $query
                ->where(fn (Builder $query): Builder => $query
                    ->where('stockable_type', resolve(ProductContract::class)->getMorphClass())
                    ->whereColumn('stockable_id', $id)
                    ->where(fn (Builder $query): Builder => $query
                        ->whereNot($type, ProductType::Variant)
                        ->orWhereNull($type)))
                ->orWhere(fn (Builder $query): Builder => $query
                    ->where('stockable_type', $variant->getMorphClass())
                    ->where($type, ProductType::Variant)
                    ->whereIn('stockable_id', $variant::query()
                        ->select('id')
                        ->whereColumn('product_id', $id))));
    }
}
