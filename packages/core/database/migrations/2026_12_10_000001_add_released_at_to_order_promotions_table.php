<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Shopper\Core\Helpers\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table($this->getTableName('order_promotions'), function (Blueprint $table): void {
            $table->timestamp('released_at')->nullable()->after('currency_code');
        });
    }

    public function down(): void
    {
        Schema::table($this->getTableName('order_promotions'), function (Blueprint $table): void {
            $table->dropColumn('released_at');
        });
    }
};
