<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'shipping_provider_key')) {
                $table->string('shipping_provider_key', 120)->nullable();
            }
            if (! Schema::hasColumn('orders', 'shipping_quote_reference')) {
                $table->string('shipping_quote_reference', 180)->nullable();
            }
            if (! Schema::hasColumn('orders', 'shipping_quote_expires_at')) {
                $table->timestamp('shipping_quote_expires_at')->nullable();
            }
            if (! Schema::hasColumn('orders', 'shipping_quote_snapshot')) {
                $table->json('shipping_quote_snapshot')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Retain provider quote history on rollback.
    }
};
