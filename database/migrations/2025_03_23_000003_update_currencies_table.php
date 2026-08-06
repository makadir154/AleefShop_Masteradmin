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
        Schema::table('currencies', function (Blueprint $table) {
            $table->boolean('is_active')->default(false)->after('exchange_rate');
            $table->boolean('is_default')->default(false)->after('is_active');
            $table->timestamp('rate_updated_at')->nullable()->after('is_default');
            $table->string('rate_source', 50)->nullable()->after('rate_updated_at');
            $table->integer('decimal_places')->default(2)->after('rate_source');
            
            $table->index(['is_active']);
            $table->index(['is_default']);
            $table->index(['currency_code', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('currencies', function (Blueprint $table) {
            $table->dropIndex(['is_active']);
            $table->dropIndex(['is_default']);
            $table->dropIndex(['currency_code', 'is_active']);
            $table->dropColumn(['is_active', 'is_default', 'rate_updated_at', 'rate_source', 'decimal_places']);
        });
    }
};