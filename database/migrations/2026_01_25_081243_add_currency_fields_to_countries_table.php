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
        Schema::table('countries', function (Blueprint $table) {
            $table->string('currency_code', 3)->nullable()->after('name');
            $table->string('currency_symbol', 10)->nullable()->after('currency_code');
            $table->string('flag_url')->nullable()->after('currency_symbol');
            $table->boolean('is_active')->default(true)->after('flag_url');
            $table->boolean('is_default')->default(false)->after('is_active');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('countries', function (Blueprint $table) {
            $table->dropColumn(['currency_code', 'currency_symbol', 'flag_url', 'is_active', 'is_default', 'created_at', 'updated_at']);
        });
    }
};
