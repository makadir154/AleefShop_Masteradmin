<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sales') && ! Schema::hasColumn('sales', 'add_on_total')) {
            Schema::table('sales', function (Blueprint $table): void {
                $table->decimal('add_on_total', 14, 2)->default(0)->after('subtotal');
            });
        }

        if (Schema::hasTable('sale_items')) {
            $hasAddOns = Schema::hasColumn('sale_items', 'add_ons');
            $hasAddOnTotal = Schema::hasColumn('sale_items', 'total_add_on_price');

            if (! $hasAddOns || ! $hasAddOnTotal) {
                Schema::table('sale_items', function (Blueprint $table) use ($hasAddOns, $hasAddOnTotal): void {
                    if (! $hasAddOns) {
                        $table->longText('add_ons')->nullable()->after('line_total');
                    }
                    if (! $hasAddOnTotal) {
                        $table->decimal('total_add_on_price', 14, 2)->default(0)->after('add_ons');
                    }
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sale_items')) {
            $hasAddOns = Schema::hasColumn('sale_items', 'add_ons');
            $hasAddOnTotal = Schema::hasColumn('sale_items', 'total_add_on_price');

            if ($hasAddOns || $hasAddOnTotal) {
                Schema::table('sale_items', function (Blueprint $table) use ($hasAddOns, $hasAddOnTotal): void {
                    if ($hasAddOnTotal) {
                        $table->dropColumn('total_add_on_price');
                    }
                    if ($hasAddOns) {
                        $table->dropColumn('add_ons');
                    }
                });
            }
        }

        if (Schema::hasTable('sales') && Schema::hasColumn('sales', 'add_on_total')) {
            Schema::table('sales', function (Blueprint $table): void {
                $table->dropColumn('add_on_total');
            });
        }
    }
};
