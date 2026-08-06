<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('currency_pricing_rules', function (Blueprint $table) {
            $table->id();
            $table->string('currency_code', 3);
            $table->enum('rule_type', ['markup', 'discount', 'fixed_adjustment', 'rounding']);
            $table->decimal('rule_value', 10, 4); // Percentage or fixed amount
            $table->enum('apply_to', ['all_products', 'category', 'product', 'brand']);
            $table->unsignedBigInteger('target_id')->nullable(); // Category ID, Product ID, or Brand ID
            $table->decimal('min_amount', 15, 2)->nullable(); // Minimum order amount
            $table->decimal('max_amount', 15, 2)->nullable(); // Maximum order amount
            $table->enum('rounding_method', ['up', 'down', 'nearest'])->nullable();
            $table->decimal('rounding_precision', 5, 2)->default(1.00); // Round to nearest X (e.g., 0.99, 5.00)
            $table->boolean('is_active')->default(true);
            $table->integer('priority')->default(0); // Higher priority rules apply first
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['currency_code', 'is_active']);
            $table->index(['apply_to', 'target_id']);
            $table->index('priority');
            
            $table->foreign('currency_code')->references('currency_code')->on('currencies')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('currency_pricing_rules');
    }
};