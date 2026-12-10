<?php

declare(strict_types=1);

namespace Shopper\Api\Actions;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Shopper\Core\Contracts\Priceable;
use Shopper\Core\Enum\ProductType;
use Shopper\Core\Models\Contracts\Product;
use Shopper\Core\Models\Contracts\ProductVariant;
use Shopper\Http\Enum\ErrorCode;
use Shopper\Http\Exceptions\ApiValidationException;

final class ResolvePurchasableAction
{
    public function execute(string $type, string $publicId, ?int $channelId = null): Priceable&Model
    {
        $purchasable = $type === 'variant'
            ? $this->findVariant($publicId, $channelId)
            : $this->findProduct($publicId, $channelId);

        if (! $purchasable instanceof Priceable) {
            throw ApiValidationException::withCode(ErrorCode::PurchasableUnavailable, [
                'purchasable_id' => __('shopper-api::messages.purchasable.not_available'),
            ]);
        }

        if ($purchasable instanceof Product && $purchasable->canUseVariants()) {
            throw ApiValidationException::withCode(ErrorCode::VariantRequired, [
                'purchasable_id' => __('shopper-api::messages.purchasable.sold_through_variants'),
            ]);
        }

        return $purchasable;
    }

    /**
     * @return (Product&Model)|null
     */
    private function findProduct(string $publicId, ?int $channelId): ?Model
    {
        return $this->sellableProducts($channelId)
            ->where('type', '<>', ProductType::External->value)
            ->wherePublicId($publicId)
            ->first();
    }

    /**
     * @return (Priceable&Model)|null
     */
    private function findVariant(string $publicId, ?int $channelId): ?Model
    {
        $variant = resolve(ProductVariant::class)::query()
            ->wherePublicId($publicId)
            ->first();

        if (! $variant instanceof Model || ! $variant instanceof Priceable) {
            return null;
        }

        $parentIsSellable = $this->sellableProducts($channelId)
            ->whereKey($variant->getAttribute('product_id'))
            ->exists();

        return $parentIsSellable ? $variant : null;
    }

    /**
     * @return Builder<Model&Product>
     */
    private function sellableProducts(?int $channelId): Builder
    {
        return resolve(Product::class)::query()
            ->publish()
            ->when($channelId !== null, fn (Builder $query): Builder => $query->scopes(['channel' => [[$channelId]]]));
    }
}
