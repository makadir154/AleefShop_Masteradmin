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
        Schema::table('items', function (Blueprint $table) {
            $table->string('currency_code', 3)->nullable()->after('price')->comment('Currency code in which the item price is set');
            
            $table->index(['currency_code']);
        });
        
        // Set default currency for existing items based on their store's currency
        DB::statement("
            UPDATE items i
            INNER JOIN stores s ON i.store_id = s.id
            SET i.currency_code = COALESCE(s.currency_code, 'AED')
            WHERE i.currency_code IS NULL
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropIndex(['currency_code']);
            $table->dropColumn(['currency_code']);
        });
    }
};
