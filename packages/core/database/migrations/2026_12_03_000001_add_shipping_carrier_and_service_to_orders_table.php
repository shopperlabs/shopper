<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Shopper\Core\Helpers\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table($this->getTableName('orders'), function (Blueprint $table): void {
            $table->after('shipping_option_id', function (Blueprint $table): void {
                $this->addForeignKey($table, 'shipping_carrier_id', $this->getTableName('carriers'));
                $table->string('shipping_service_code')->nullable();
                $table->string('shipping_service_name')->nullable();
            });
        });
    }

    public function down(): void
    {
        Schema::table($this->getTableName('orders'), function (Blueprint $table): void {
            $this->removeForeignKeyAndColumn($table, 'shipping_carrier_id');
            $table->dropColumn(['shipping_service_code', 'shipping_service_name']);
        });
    }
};
