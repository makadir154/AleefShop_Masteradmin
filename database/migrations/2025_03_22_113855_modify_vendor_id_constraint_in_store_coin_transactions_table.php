<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE store_coin_transactions DROP FOREIGN KEY store_coin_transactions_vendor_id_foreign');

        // Now re-add the correct one
        Schema::table('store_coin_transactions', function (Blueprint $table) {
            $table->foreign('vendor_id')
                  ->references('id')
                  ->on('vendors')
                  ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('store_coin_transactions', function (Blueprint $table) {
            //
        });
    }
};