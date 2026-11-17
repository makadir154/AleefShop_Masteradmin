<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sale_items')) {
            return;
        }
        // New installations already have these columns in the merged ERP schema.
        // Older stores may have an existing sale_items table without them.
        if (!Schema::hasColumn('sale_items', 'product_bundle_id')) {
            Schema::table('sale_items', fn (Blueprint $table) => $table->unsignedBigInteger('product_bundle_id')->nullable()->index());
        }
        if (!Schema::hasColumn('sale_items', 'bundle_group_uuid')) {
            Schema::table('sale_items', fn (Blueprint $table) => $table->string('bundle_group_uuid', 80)->nullable()->index());
        }
        if (!Schema::hasColumn('sale_items', 'is_bundle_component')) {
            Schema::table('sale_items', fn (Blueprint $table) => $table->boolean('is_bundle_component')->default(false));
        }
        if (!Schema::hasColumn('sale_items', 'bundle_name')) {
            Schema::table('sale_items', fn (Blueprint $table) => $table->string('bundle_name', 200)->nullable());
        }
        if (!Schema::hasColumn('sale_items', 'bundle_qty')) {
            Schema::table('sale_items', fn (Blueprint $table) => $table->decimal('bundle_qty', 12, 3)->nullable());
        }
    }

    public function down(): void
    {
        // Intentionally preserve bundle metadata and pre-existing schema on rollback.
        // Removing these columns would orphan the provenance of historical sales.
    }
};
