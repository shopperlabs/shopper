<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Shopper\Core\Helpers\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table($this->getTableName('payment_transactions'), function (Blueprint $table): void {
            $table->unsignedBigInteger('order_refund_id')->nullable()->after('order_id');

            $table->foreign('order_refund_id')
                ->references('id')
                ->on($this->getTableName('order_refunds'))
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table($this->getTableName('payment_transactions'), static function (Blueprint $table): void {
            $table->dropForeign(['order_refund_id']);
            $table->dropColumn('order_refund_id');
        });
    }
};
