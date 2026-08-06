<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('currency_code', 3)->default('USD')->after('order_amount');
            $table->decimal('exchange_rate', 10, 6)->default(1.000000)->after('currency_code');
            $table->decimal('original_order_amount', 24, 3)->nullable()->after('exchange_rate');
            
            $table->index(['currency_code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['currency_code']);
            $table->dropColumn(['currency_code', 'exchange_rate', 'original_order_amount']);
        });
    }
};