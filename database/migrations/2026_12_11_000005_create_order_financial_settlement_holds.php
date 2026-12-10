<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('aleefshop_order_financial_settlements')) {
            Schema::create('aleefshop_order_financial_settlements', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id')->unique();
                $table->unsignedBigInteger('vendor_id')->nullable();
                $table->unsignedBigInteger('store_id')->nullable();
                $table->unsignedBigInteger('delivery_man_id')->nullable();
                $table->decimal('admin_commission_delta', 18, 4)->default(0);
                $table->decimal('admin_delivery_charge_delta', 18, 4)->default(0);
                $table->decimal('store_earning_delta', 18, 4)->default(0);
                $table->decimal('delivery_man_earning_delta', 18, 4)->default(0);
                $table->string('status', 24)->default('pending');
                $table->timestamp('eligible_at')->nullable();
                $table->timestamp('released_at')->nullable();
                $table->timestamp('reversed_at')->nullable();
                $table->string('reversal_reason', 500)->nullable();
                $table->json('snapshot')->nullable();
                $table->timestamps();
                $table->index(['status', 'eligible_at'], 'aleefshop_order_financial_due_idx');
                $table->index(['vendor_id', 'status'], 'aleefshop_order_financial_vendor_idx');
                $table->index(['store_id', 'status'], 'aleefshop_order_financial_store_idx');
            });
        }
    }

    public function down(): void
    {
        // Financial settlement evidence is retained for audit and reconciliation.
    }
};
