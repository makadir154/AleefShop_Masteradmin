<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * This migration adds currency tracking to loyalty point transactions
     * to support multi-currency loyalty points
     */
    public function up(): void
    {
        Schema::table('loyalty_point_transactions', function (Blueprint $table) {
            // Add currency code to track which currency the transaction was in
            $table->string('currency_code', 3)->default('AED')->after('transaction_type');
            
            // Add exchange rate at time of transaction for historical accuracy
            $table->decimal('exchange_rate', 10, 4)->default(1.0000)->after('currency_code');
            
            // Add index for better query performance
            $table->index(['user_id', 'currency_code']);
        });

        // Add comment to table
        DB::statement("ALTER TABLE `loyalty_point_transactions` COMMENT = 'Stores loyalty point transactions with multi-currency support'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loyalty_point_transactions', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'currency_code']);
            $table->dropColumn(['currency_code', 'exchange_rate']);
        });
    }
};
