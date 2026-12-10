<?php

declare(strict_types=1);

namespace Shopper\Core\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Shopper\Core\Database\Factories\SettingFactory;
use Shopper\Core\Models\Contracts\Setting as SettingContract;

/**
 * @property-read int $id
 * @property-read string $key
 * @property-read string $display_name
 * @property-read mixed $value
 * @property-read CarbonInterface $created_at
 * @property-read CarbonInterface $updated_at
 */
class Setting extends Model implements SettingContract
{
    /** @use HasFactory<SettingFactory> */
    use HasFactory;

    protected $guarded = [];

    protected $hidden = [
        'locked',
    ];

    public static function cacheKey(string $key): string
    {
        return 'shopper.settings.'.$key;
    }

    public static function lockedAttributesDisplayName(string $key): string
    {
        return match ($key) {
            'name' => __('shopper::forms.label.store_name'),
            'legal_name' => __('shopper::forms.label.legal_name'),
            'email' => __('shopper::forms.label.email'),
            'logo' => __('shopper::forms.label.logo'),
            'cover' => __('shopper::forms.label.cover_photo'),
            'about' => __('shopper::forms.label.about'),
            'country_id' => __('shopper::forms.label.country'),
            'default_currency_id' => __('shopper::forms.label.currency'),
            'default_product_type' => __('shopper::pages/products.type'),
            'currencies' => __('shopper::forms.label.currencies'),
            'street_address' => __('shopper::forms.label.street_address'),
            'postal_code' => __('shopper::forms.label.postal_code'),
            'city' => __('shopper::forms.label.city'),
            'phone_number' => __('shopper::forms.label.phone_number'),
            'longitude' => __('shopper::forms.label.longitude'),
            'latitude' => __('shopper::forms.label.latitude'),
            'social_links' => __('shopper::pages/settings/global.general.social_links'),
            'admin_theme' => __('shopper::forms.label.admin_theme'),
            default => Str::title($key),
        };
    }

    public function getTable(): string
    {
        return shopper_table('settings');
    }

    protected static function booted(): void
    {
        static::saved(fn (Setting $setting) => $setting->forgetCachedValue());
        static::deleted(fn (Setting $setting) => $setting->forgetCachedValue());
    }

    protected static function newFactory(): SettingFactory
    {
        return SettingFactory::new();
    }

    protected function casts(): array
    {
        return [
            'value' => 'array',
            'locked' => 'boolean',
        ];
    }

    private function forgetCachedValue(): void
    {
        $this->getConnection()->afterCommit(function (): void {
            Cache::forget(self::cacheKey($this->key));

            if ($this->key === 'default_currency_id') {
                Cache::forget(self::cacheKey('default_currency'));
            }
        });
    }
}
