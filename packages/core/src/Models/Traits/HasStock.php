<?php

declare(strict_types=1);

namespace Shopper\Core\Models\Traits;

use Closure;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Shopper\Core\Events\Products\ProductStockLow;
use Shopper\Core\Exceptions\LazyStockLoadingException;
use Shopper\Core\Models\Contracts\Product;
use Shopper\Core\Models\Contracts\ProductVariant;
use Shopper\Core\Models\InventoryHistory;
use Shopper\Core\Models\StockLevel;

trait HasStock
{
    protected static bool $preventLazyStockLoading = false;

    public static function preventLazyStockLoading(bool $prevent = true): void
    {
        static::$preventLazyStockLoading = $prevent;
    }

    /**
     * Batch-load current stock for a collection of stockable models in a single query,
     * avoiding N+1 when iterating over products or variants.
     *
     * @param  Collection<int, Model>  $models
     */
    public static function loadCurrentStock(Collection $models): void
    {
        if ($models->isEmpty()) {
            return;
        }

        $first = $models->first();

        $stocks = StockLevel::query()
            ->selectRaw('stockable_id, SUM(quantity) as aggregate')
            ->where('stockable_type', $first->getMorphClass())
            ->whereIn('stockable_id', $models->pluck($first->getKeyName()))
            ->groupBy('stockable_id')
            ->pluck('aggregate', 'stockable_id');

        $models->each(function (Model $model) use ($stocks): void {
            $model->setAttribute('real_stock', (int) ($stocks[$model->getKey()] ?? 0));
        });
    }

    /**
     * Batch-load stock for a specific inventory location.
     *
     * @param  Collection<int, Model>  $models
     */
    public static function loadStockForInventory(Collection $models, int $inventoryId): void
    {
        if ($models->isEmpty()) {
            return;
        }

        $first = $models->first();

        $stocks = StockLevel::query()
            ->where('stockable_type', $first->getMorphClass())
            ->whereIn('stockable_id', $models->pluck($first->getKeyName()))
            ->where('inventory_id', $inventoryId)
            ->pluck('quantity', 'stockable_id');

        $models->each(function (Model $model) use ($stocks): void {
            $model->setAttribute('real_stock', (int) ($stocks[$model->getKey()] ?? 0));
        });
    }

    public function inStock(int $quantity = 1): bool
    {
        return $this->stock > 0 && $this->stock >= $quantity;
    }

    /**
     * @return Closure(QueryBuilder): QueryBuilder
     */
    public function hasStockQuery(): Closure
    {
        return fn (QueryBuilder $query): QueryBuilder => $query
            ->selectRaw('SUM(quantity)')
            ->from((new StockLevel)->getTable())
            ->where('stockable_type', $this->getMorphClass())
            ->whereColumn('stockable_id', $this->qualifyColumn('id'))
            ->havingRaw('SUM(quantity) > 0');
    }

    /**
     * The current stock is a single indexed read on the snapshot; the ledger
     * is only replayed for point-in-time queries, so the cost of a stock read
     * stays flat no matter how much movement history a product accumulates.
     */
    public function getStock(string|DateTimeInterface|null $date = null): int
    {
        if ($date === null) {
            return (int) $this->stockLevels()->sum('quantity');
        }

        if (! $date instanceof DateTimeInterface) {
            $date = Carbon::create($date);
        }

        return (int) $this->inventoryHistories()
            ->where('created_at', '<=', $date->format('Y-m-d H:i:s'))
            ->sum('quantity');
    }

    public function stockInventory(int $inventoryId, ?string $date = null): int
    {
        if ($date === null) {
            return (int) $this->stockLevels()
                ->where('inventory_id', $inventoryId)
                ->when($this->getConnection()->transactionLevel() > 0, fn ($query) => $query->lockForUpdate())
                ->value('quantity');
        }

        return (int) $this->inventoryHistories()
            ->where('created_at', '<=', Carbon::create($date)->format('Y-m-d H:i:s'))
            ->where('inventory_id', $inventoryId)
            ->sum('quantity');
    }

    public function mutateStock(
        int $inventoryId,
        int $quantity = 1,
        int $oldQuantity = 0,
        ?string $event = null,
        ?string $description = null,
        ?int $userId = null,
        ?Model $reference = null,
    ): InventoryHistory {
        return $this->createStockMutation($quantity, $inventoryId, $oldQuantity, $event, $description, $userId, $reference);
    }

    public function decreaseStock(
        int $inventoryId,
        int $quantity = 1,
        int $oldQuantity = 0,
        ?string $event = null,
        ?string $description = null,
        ?int $userId = null,
        ?Model $reference = null,
    ): InventoryHistory {
        $history = $this->createStockMutation(-1 * abs($quantity), $inventoryId, $oldQuantity, $event, $description, $userId, $reference);

        $this->dispatchLowStock(abs($quantity));

        return $history;
    }

    public function clearStock(
        ?int $inventoryId = null,
        ?int $newQuantity = null,
        int $oldQuantity = 0,
        ?string $event = null,
        ?string $description = null,
        ?int $userId = null,
        ?Model $reference = null,
    ): bool {
        $this->inventoryHistories()->delete();
        $this->stockLevels()->delete();

        if ($inventoryId && $newQuantity) {
            $this->createStockMutation($newQuantity, $inventoryId, $oldQuantity, $event, $description, $userId, $reference);
        }

        return true;
    }

    public function setStock(
        int $newQuantity,
        int $inventoryId,
        int $oldQuantity = 0,
        ?string $event = null,
        ?string $description = null,
        ?int $userId = null,
        ?Model $reference = null,
    ): ?InventoryHistory {
        return DB::transaction(function () use ($newQuantity, $inventoryId, $oldQuantity, $event, $description, $userId, $reference): ?InventoryHistory {
            $this->newQuery()->lockForUpdate()->find($this->getKey());

            $deltaStock = $newQuantity - $this->stockInventory($inventoryId);

            if (! $deltaStock) {
                return null;
            }

            return $this->createStockMutation($deltaStock, $inventoryId, $oldQuantity, $event, $description, $userId, $reference);
        });
    }

    public function createStockMutation(
        int $quantity,
        int $inventoryId,
        int $oldQuantity = 0,
        ?string $event = null,
        ?string $description = null,
        ?int $userId = null,
        ?Model $reference = null,
    ): InventoryHistory {
        $createArguments = [
            'quantity' => $quantity,
            'description' => $description,
            'event' => $event,
            'inventory_id' => $inventoryId,
            'user_id' => $userId,
        ];

        if ($reference) {
            $createArguments['reference_type'] = $reference->getMorphClass();
            $createArguments['reference_id'] = $reference->getKey();
        }

        return DB::transaction(function () use ($createArguments, $inventoryId, $quantity): InventoryHistory {
            $this->applyToStockLevel($inventoryId, $quantity);

            return $this->inventoryHistories()->create([
                ...$createArguments,
                'old_quantity' => $this->stockInventory($inventoryId) - $quantity,
            ]);
        });
    }

    /**
     * @return MorphMany<InventoryHistory, $this>
     */
    public function inventoryHistories(): MorphMany
    {
        return $this->morphMany(InventoryHistory::class, 'stockable');
    }

    /**
     * @return MorphMany<StockLevel, $this>
     */
    public function stockLevels(): MorphMany
    {
        return $this->morphMany(StockLevel::class, 'stockable');
    }

    protected function dispatchLowStock(int $quantity): void
    {
        $isVariant = $this instanceof ProductVariant;

        $product = $isVariant ? $this->loadMissing('product')->getRelation('product') : $this;

        if (! $product instanceof Product || $product->security_stock <= 0) {
            return;
        }

        $stock = $isVariant
            ? (int) StockLevel::query()
                ->where('stockable_type', $this->getMorphClass())
                ->whereIn('stockable_id', $product->variants()->select('id'))
                ->sum('quantity')
            : $this->getStock();

        if ($stock <= $product->security_stock && $stock + $quantity > $product->security_stock) {
            event(new ProductStockLow($product->withoutRelations(), $stock));
        }
    }

    /**
     * The snapshot moves with every ledger write, atomically: an increment on
     * the existing row, or an insert raced against the unique index with one
     * increment retry when another writer created the row first.
     */
    protected function applyToStockLevel(int $inventoryId, int $delta): void
    {
        $constraint = [
            'stockable_type' => $this->getMorphClass(),
            'stockable_id' => $this->getKey(),
            'inventory_id' => $inventoryId,
        ];

        $updated = StockLevel::query()->where($constraint)->increment('quantity', $delta);

        if ($updated > 0) {
            return;
        }

        try {
            DB::transaction(fn () => StockLevel::query()->create([...$constraint, 'quantity' => $delta]));
        } catch (QueryException) {
            StockLevel::query()->where($constraint)->increment('quantity', $delta);
        }
    }

    protected function stock(): Attribute
    {
        return Attribute::make(
            get: function (): int {
                if (array_key_exists('real_stock', $this->attributes)) {
                    return (int) $this->attributes['real_stock'];
                }

                if (static::$preventLazyStockLoading) {
                    throw new LazyStockLoadingException(static::class);
                }

                return $this->getStock();
            },
        );
    }
}
