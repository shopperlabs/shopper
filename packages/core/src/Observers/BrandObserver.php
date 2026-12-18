<?php

declare(strict_types=1);

namespace Shopper\Core\Observers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Shopper\Core\Models\Contracts\Brand;
use Shopper\Core\Models\Contracts\Product;
use Shopper\Core\Models\Product as ProductModel;

class BrandObserver
{
    public function saved(Brand $brand): void
    {
        if ($brand->wasChanged(['name', 'is_enabled'])) {
            $this->reindexProducts(resolve(Product::class)::query()->where('brand_id', $brand->getKey()));
        }
    }

    public function deleting(Brand $brand): void
    {
        $brand->load('products:id,brand_id');
    }

    public function deleted(Brand $brand): void
    {
        $this->reindexProducts(resolve(Product::class)::query()->whereKey($brand->products->modelKeys()));
    }

    /**
     * @template TProduct of ProductModel
     *
     * @param  Builder<TProduct>  $products
     */
    private function reindexProducts(Builder $products): void
    {
        DB::afterCommit(fn () => resolve(Product::class)->indexer()->makeAllSearchableUsing($products)->searchable());
    }
}
