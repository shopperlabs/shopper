<?php

declare(strict_types=1);

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Support\Facades\DB;
use Shopper\Core\Helpers\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $orders = $this->getTableName('orders');
        $options = $this->getTableName('carrier_options');

        $option = fn (string $column): Expression => DB::raw('('.DB::table($options)
            ->select($column)
            ->whereColumn("{$options}.id", "{$orders}.shipping_option_id")
            ->toSql().')');

        DB::table($orders)
            ->whereNotNull('shipping_option_id')
            ->whereNull('shipping_service_code')
            ->update([
                'shipping_carrier_id' => $option('carrier_id'),
                'shipping_service_code' => $option('public_id'),
                'shipping_service_name' => $option('name'),
            ]);

        DB::table($orders)
            ->whereNotNull('shipping_option_id')
            ->whereNull('shipping_amount')
            ->update(['shipping_amount' => $option('price')]);
    }
};
