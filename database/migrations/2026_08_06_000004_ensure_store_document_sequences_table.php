<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('store_invoice_sequences')) {
            Schema::create('store_invoice_sequences', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('store_id');
                $table->string('channel', 12);
                $table->unsignedSmallInteger('year');
                $table->unsignedBigInteger('last_number')->default(0);
                $table->timestamps();

                $table->unique(
                    ['store_id', 'channel', 'year'],
                    'store_invoice_sequences_store_channel_year_unique'
                );
                $table->index(['store_id', 'year']);
            });
        }
    }

    public function down(): void
    {
        // Preserve the shared sequence table during rollback.
    }
};
