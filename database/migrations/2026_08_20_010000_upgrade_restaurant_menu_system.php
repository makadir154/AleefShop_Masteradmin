<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('items') && ! Schema::hasColumn('items', 'restaurant_direct_menu')) {
            Schema::table('items', function (Blueprint $table): void {
                $table->boolean('restaurant_direct_menu')->default(false)->index()->after('track_stock');
            });
        }

        if (! Schema::hasTable('restaurant_menus')) {
            Schema::create('restaurant_menus', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('store_id')->index();
                $table->unsignedBigInteger('module_id')->index();
                $table->unsignedBigInteger('category_id')->nullable()->index();
                $table->unsignedBigInteger('direct_product_id')->nullable()->index();
                $table->string('name', 220);
                $table->string('code', 80)->nullable();
                $table->text('description')->nullable();
                $table->string('image')->nullable();
                $table->decimal('base_price', 18, 2)->default(0);
                $table->boolean('send_to_kitchen')->default(true);
                $table->boolean('status')->default(true)->index();
                $table->unsignedInteger('sort_order')->default(0);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->unique(['store_id', 'code'], 'restaurant_menus_store_code_unique');
                $table->unique(['store_id', 'direct_product_id'], 'restaurant_menus_store_direct_product_unique');
            });
        }

        if (! Schema::hasTable('restaurant_menu_variations')) {
            Schema::create('restaurant_menu_variations', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('restaurant_menu_id')->index();
                $table->string('name', 120);
                $table->decimal('price', 18, 2)->default(0);
                $table->boolean('is_default')->default(false);
                $table->boolean('status')->default(true)->index();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
                $table->unique(['restaurant_menu_id', 'name'], 'restaurant_menu_variation_name_unique');
            });
        }

        if (! Schema::hasTable('restaurant_menu_recipes')) {
            Schema::create('restaurant_menu_recipes', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('restaurant_menu_id')->index();
                $table->unsignedBigInteger('restaurant_menu_variation_id')->nullable()->index();
                $table->unsignedBigInteger('product_id')->index();
                $table->unsignedBigInteger('unit_id')->nullable();
                $table->decimal('quantity', 18, 6);
                $table->string('note')->nullable();
                $table->timestamps();
                $table->index(['restaurant_menu_id', 'restaurant_menu_variation_id'], 'restaurant_menu_recipe_lookup');
            });
        }

        if (Schema::hasTable('kitchen_productions')) {
            Schema::table('kitchen_productions', function (Blueprint $table): void {
                if (! Schema::hasColumn('kitchen_productions', 'store_id')) $table->unsignedBigInteger('store_id')->nullable()->index()->after('id');
                if (! Schema::hasColumn('kitchen_productions', 'module_id')) $table->unsignedBigInteger('module_id')->nullable()->index()->after('store_id');
                if (! Schema::hasColumn('kitchen_productions', 'restaurant_menu_id')) $table->unsignedBigInteger('restaurant_menu_id')->nullable()->index()->after('module_id');
                if (! Schema::hasColumn('kitchen_productions', 'restaurant_menu_variation_id')) $table->unsignedBigInteger('restaurant_menu_variation_id')->nullable()->index()->after('restaurant_menu_id');
                if (! Schema::hasColumn('kitchen_productions', 'warehouse_id')) $table->unsignedBigInteger('warehouse_id')->nullable()->index()->after('restaurant_menu_variation_id');
                if (! Schema::hasColumn('kitchen_productions', 'quantity')) $table->decimal('quantity', 18, 6)->default(1)->after('production_date');
                if (! Schema::hasColumn('kitchen_productions', 'total_cost')) $table->decimal('total_cost', 18, 6)->default(0)->after('amount');
                if (! Schema::hasColumn('kitchen_productions', 'posted_at')) $table->timestamp('posted_at')->nullable()->after('status');
                if (! Schema::hasColumn('kitchen_productions', 'created_by')) $table->unsignedBigInteger('created_by')->nullable()->after('posted_at');
            });
        }

        if (! Schema::hasTable('kitchen_production_items')) {
            Schema::create('kitchen_production_items', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('kitchen_production_id')->index();
                $table->unsignedBigInteger('product_id')->index();
                $table->unsignedBigInteger('unit_id')->nullable();
                $table->decimal('quantity', 18, 6);
                $table->decimal('unit_cost', 18, 6)->default(0);
                $table->decimal('line_cost', 18, 6)->default(0);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('restaurant_order_items')) {
            Schema::table('restaurant_order_items', function (Blueprint $table): void {
                if (! Schema::hasColumn('restaurant_order_items', 'restaurant_menu_id')) $table->unsignedBigInteger('restaurant_menu_id')->nullable()->index()->after('restaurant_order_id');
                if (! Schema::hasColumn('restaurant_order_items', 'restaurant_menu_variation_id')) $table->unsignedBigInteger('restaurant_menu_variation_id')->nullable()->index()->after('restaurant_menu_id');
                if (! Schema::hasColumn('restaurant_order_items', 'source_type')) $table->string('source_type', 20)->default('menu')->index()->after('product_id');
                if (! Schema::hasColumn('restaurant_order_items', 'send_to_kitchen')) $table->boolean('send_to_kitchen')->default(true)->index()->after('source_type');
            });
        }

        // Existing rows are historical product-based restaurant orders. Mark them as direct product sources.
        if (Schema::hasTable('restaurant_order_items') && Schema::hasColumn('restaurant_order_items', 'source_type')) {
            DB::table('restaurant_order_items')->whereNotNull('product_id')->whereNull('restaurant_menu_id')->update([
                'source_type' => 'direct_product',
                'send_to_kitchen' => 0,
            ]);
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive: restaurant order/production history must remain recoverable.
    }
};
