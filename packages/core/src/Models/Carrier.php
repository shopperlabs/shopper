<?php

declare(strict_types=1);

namespace Shopper\Core\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Shopper\Core\Database\Factories\CarrierFactory;
use Shopper\Core\Models\Contracts\Carrier as CarrierContract;
use Shopper\Core\Models\Traits\HasPublicId;
use Shopper\Core\Models\Traits\HasSlug;
use Shopper\Core\Models\Traits\HasZones;

/**
 * @property-read int $id
 * @property-read ?string $public_id
 * @property-read string $name
 * @property-read bool $is_enabled
 * @property-read ?string $slug
 * @property-read string $driver
 * @property-read ?string $link_url
 * @property-read ?string $description
 * @property-read ?int $shipping_amount
 * @property-read array<string, mixed>|null $metadata
 * @property-read CarbonInterface $created_at
 * @property-read CarbonInterface $updated_at
 * @property-read Collection<int, CarrierOption> $options
 * @property-read ?bool $options_exists
 * @property-read ?bool $shipments_exists
 * @property-read ?bool $orders_exists
 */
class Carrier extends Model implements CarrierContract
{
    /** @use HasFactory<CarrierFactory> */
    use HasFactory;

    use HasPublicId;
    use HasSlug;
    use HasZones;

    protected $guarded = [];

    public function getTable(): string
    {
        return shopper_table('carriers');
    }

    /**
     * @return HasMany<CarrierOption, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(CarrierOption::class);
    }

    /**
     * @return HasMany<OrderShipping, $this>
     */
    public function shipments(): HasMany
    {
        return $this->hasMany(OrderShipping::class, 'carrier_id');
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(config('shopper.models.order'), 'shipping_carrier_id');
    }

    public function logo(): ?string
    {
        if (! app()->bound('shopper.carrier.logo')) {
            return null;
        }

        /** @var callable(static): ?string $resolver */
        $resolver = app('shopper.carrier.logo');

        return $resolver($this);
    }

    protected static function newFactory(): CarrierFactory
    {
        return CarrierFactory::new();
    }

    /**
     * @param  Builder<Carrier>  $query
     * @return Builder<Carrier>
     */
    #[Scope]
    protected function enabled(Builder $query): Builder
    {
        return $query->where('is_enabled', true);
    }

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'metadata' => 'array',
        ];
    }
}
