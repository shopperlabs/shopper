<?php

declare(strict_types=1);

namespace Shopper\Actions\Store\Product;

use Illuminate\Database\Eloquent\Model;
use Shopper\Core\Models\Price;

final class SavePricingAction
{
    /**
     * @param  array<string, mixed>  $pricing
     */
    public function __invoke(array $pricing, Model $model): void
    {
        foreach ($pricing as $key => $price) {
            $amount = data_get($price, 'amount');

            if (filled($amount)) {
                Price::query()->updateOrCreate(
                    attributes: [
                        'currency_id' => $key,
                        'priceable_id' => $model->id, // @phpstan-ignore-line
                        'priceable_type' => $model->getMorphClass(),
                    ],
                    values: array_merge($price, [
                        'priceable_id' => $model->id, // @phpstan-ignore-line
                        'priceable_type' => $model->getMorphClass(),
                    ])
                );
            }
        }
    }
}
