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
                $table->integer('coin')->default(0);
                $table->boolean('is_affiliate')->default(0);
            $table->decimal('affiliate_commission_rate')->default(0);
                $table->date('affiliate_expires_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn([
                'coin',
                'is_affiliate',
                'affiliate_commission_rate',
                'affiliate_expires_at'
            ]);
        });
    }
};