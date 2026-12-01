<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Shopper\Core\Helpers\Migration;

return new class extends Migration
{
    public function up(): void
    {
        DB::table($this->getTableName('currencies'))
            ->where('code', 'AMD')
            ->where('symbol', '&#1423;')
            ->update([
                'symbol' => "\u{058F}",
                'format' => "1,0.00 \u{058F}",
            ]);
    }
};
