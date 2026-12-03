<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Shopper\Core\Helpers\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table($this->getTableName('carts'), static function (Blueprint $table): void {
            $table->string('shipping_service_name')->nullable()->after('shipping_amount');
        });
    }

    public function down(): void
    {
        Schema::table($this->getTableName('carts'), static function (Blueprint $table): void {
            $table->dropColumn('shipping_service_name');
        });
    }
};
