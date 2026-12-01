<?php

declare(strict_types=1);

namespace Shopper\Models;

use Spatie\Permission\Models\Permission as Model;

/**
 * @property-read int $id
 * @property-read string $name
 * @property-read ?string $display_name
 * @property-read bool $can_be_removed
 */
final class Permission extends Model
{
    public const array ACTIONS = ['browse', 'read', 'edit', 'create', 'delete'];

    /**
     * @return array<string, array<string, mixed>|string|null>
     */
    public static function groups(): array
    {
        return [
            'system' => __('shopper::words.system'),
            'catalog' => __('shopper::words.catalog'),
            'products' => __('shopper::pages/products.menu'),
            'sales' => __('shopper::words.sales'),
            'customers' => __('shopper::pages/customers.menu'),
            'inventory' => __('shopper::words.inventory'),
        ];
    }

    public static function generate(string $item, ?string $group = null): void
    {
        foreach (self::ACTIONS as $action) {
            self::query()->firstOrCreate([
                'name' => $item.'.'.$action,
                'group_name' => $group ?? $item,
                'display_name' => __("shopper::permissions.generate.{$action}.display_name", ['item' => ucfirst($item)]),
                'description' => __("shopper::permissions.generate.{$action}.description", ['item' => $item]),
                'can_be_removed' => false,
            ]);
        }
    }

    protected function casts(): array
    {
        return [
            'can_be_removed' => 'boolean',
        ];
    }
}
