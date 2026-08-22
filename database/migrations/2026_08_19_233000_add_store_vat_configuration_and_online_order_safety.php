<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (Schema::hasTable('store_configs')) {
            Schema::table('store_configs', function (Blueprint $table) {
                if (!Schema::hasColumn('store_configs','vat_enabled')) $table->boolean('vat_enabled')->default(false);
                if (!Schema::hasColumn('store_configs','vat_name')) $table->string('vat_name',60)->default('VAT');
                if (!Schema::hasColumn('store_configs','vat_registration_no')) $table->string('vat_registration_no',120)->nullable();
                if (!Schema::hasColumn('store_configs','vat_rate')) $table->decimal('vat_rate',8,3)->default(0);
                if (!Schema::hasColumn('store_configs','vat_price_mode')) $table->string('vat_price_mode',20)->default('exclusive');
                if (!Schema::hasColumn('store_configs','vat_rounding')) $table->unsignedTinyInteger('vat_rounding')->default(2);
            });
        }
        if (Schema::hasTable('sales') && !Schema::hasColumn('sales','online_order_id')) {
            Schema::table('sales', fn (Blueprint $table) => $table->unsignedBigInteger('online_order_id')->nullable()->index());
        }
    }
    public function down(): void {}
};
