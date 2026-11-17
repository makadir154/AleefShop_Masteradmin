<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table): void {
                $columns = [
                    'ecommerce_inventory_reversed_at' => fn () => $table->timestamp('ecommerce_inventory_reversed_at')->nullable(),
                    'ecommerce_loyalty_reversed_at' => fn () => $table->timestamp('ecommerce_loyalty_reversed_at')->nullable(),
                    'ecommerce_refund_processed_at' => fn () => $table->timestamp('ecommerce_refund_processed_at')->nullable(),
                    'ecommerce_refund_amount' => fn () => $table->decimal('ecommerce_refund_amount', 24, 2)->default(0),
                    'ecommerce_refund_account_id' => fn () => $table->unsignedBigInteger('ecommerce_refund_account_id')->nullable()->index(),
                    'ecommerce_refund_method' => fn () => $table->string('ecommerce_refund_method', 80)->nullable(),
                    'ecommerce_coupon_reversed_at' => fn () => $table->timestamp('ecommerce_coupon_reversed_at')->nullable(),
                    'status_reason' => fn () => $table->text('status_reason')->nullable(),
                    'status_updated_by' => fn () => $table->unsignedBigInteger('status_updated_by')->nullable(),
                    'status_updated_at' => fn () => $table->timestamp('status_updated_at')->nullable(),
                    'confirmed_at' => fn () => $table->timestamp('confirmed_at')->nullable(),
                    'processing_at' => fn () => $table->timestamp('processing_at')->nullable(),
                    'ready_at' => fn () => $table->timestamp('ready_at')->nullable(),
                    'out_for_delivery_at' => fn () => $table->timestamp('out_for_delivery_at')->nullable(),
                    'canceled_at' => fn () => $table->timestamp('canceled_at')->nullable(),
                    'returned_at' => fn () => $table->timestamp('returned_at')->nullable(),
                    'refunded_at' => fn () => $table->timestamp('refunded_at')->nullable(),
                    'failed_at' => fn () => $table->timestamp('failed_at')->nullable(),
                ];

                foreach ($columns as $name => $definition) {
                    if (! Schema::hasColumn('orders', $name)) {
                        $definition();
                    }
                }
            });
        }

        if (Schema::hasTable('order_details')) {
            Schema::table('order_details', function (Blueprint $table): void {
                if (! Schema::hasColumn('order_details', 'product_variant_id')) {
                    $table->unsignedBigInteger('product_variant_id')->nullable()->index();
                }
                if (! Schema::hasColumn('order_details', 'product_batch_id')) {
                    $table->unsignedBigInteger('product_batch_id')->nullable()->index();
                }
                if (! Schema::hasColumn('order_details', 'warehouse_id')) {
                    $table->unsignedBigInteger('warehouse_id')->nullable()->index();
                }
                if (! Schema::hasColumn('order_details', 'batch_no')) {
                    $table->string('batch_no', 120)->nullable()->index();
                }
                if (! Schema::hasColumn('order_details', 'lot_no')) {
                    $table->string('lot_no', 120)->nullable();
                }
                if (! Schema::hasColumn('order_details', 'mfg_date')) {
                    $table->date('mfg_date')->nullable();
                }
                if (! Schema::hasColumn('order_details', 'expiry_date')) {
                    $table->date('expiry_date')->nullable()->index();
                }
                if (! Schema::hasColumn('order_details', 'buy_price')) {
                    $table->decimal('buy_price', 24, 6)->default(0);
                }
                if (! Schema::hasColumn('order_details', 'buy_total')) {
                    $table->decimal('buy_total', 24, 6)->default(0);
                }
                if (! Schema::hasColumn('order_details', 'price_override_reason')) {
                    $table->string('price_override_reason', 500)->nullable();
                }
            });
        }

        if (Schema::hasTable('order_payments')) {
            // Only create our named unique index when this migration is also adding
            // the idempotency column. Existing installations that already own such
            // a column may have a differently named equivalent index, and blindly
            // adding another named index can fail on deployment.
            $addIdempotencyColumn = ! Schema::hasColumn('order_payments', 'idempotency_key');

            Schema::table('order_payments', function (Blueprint $table) use ($addIdempotencyColumn): void {
                if (! Schema::hasColumn('order_payments', 'account_id')) {
                    $table->unsignedBigInteger('account_id')->nullable()->index();
                }
                if ($addIdempotencyColumn) {
                    $table->string('idempotency_key', 80)->nullable()->index();
                }
                if (! Schema::hasColumn('order_payments', 'created_by')) {
                    $table->unsignedBigInteger('created_by')->nullable();
                }
                if (! Schema::hasColumn('order_payments', 'refunded_amount')) {
                    $table->decimal('refunded_amount', 24, 2)->default(0);
                }
                if (! Schema::hasColumn('order_payments', 'refunded_at')) {
                    $table->timestamp('refunded_at')->nullable();
                }
                if ($addIdempotencyColumn) {
                    $table->unique(['order_id', 'idempotency_key'], 'order_payment_order_idem_uq');
                }
            });
        }

        if (! Schema::hasTable('ecommerce_order_status_histories')) {
            Schema::create('ecommerce_order_status_histories', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('store_id')->index();
                $table->unsignedBigInteger('order_id')->index();
                $table->string('event', 80)->default('status');
                $table->string('old_order_status', 60)->nullable();
                $table->string('new_order_status', 60)->nullable();
                $table->string('old_delivery_status', 60)->nullable();
                $table->string('new_delivery_status', 60)->nullable();
                $table->string('old_payment_status', 60)->nullable();
                $table->string('new_payment_status', 60)->nullable();
                $table->text('reason')->nullable();
                $table->text('note')->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->index(['store_id', 'order_id', 'created_at'], 'ecom_order_history_lookup_idx');
            });
        }

        if (! Schema::hasTable('ecommerce_order_refunds')) {
            Schema::create('ecommerce_order_refunds', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('store_id')->index();
                $table->unsignedBigInteger('order_id')->index();
                $table->decimal('amount', 24, 2)->default(0);
                $table->unsignedBigInteger('account_id')->nullable()->index();
                $table->string('payment_method', 80)->nullable();
                $table->string('reference', 160)->nullable();
                $table->string('idempotency_key', 80)->nullable()->index();
                $table->string('status', 30)->default('completed');
                $table->text('reason')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->unique(['order_id', 'idempotency_key'], 'ecom_refund_order_idem_uq');
            });
        }
    }

    public function down(): void
    {
        // Operational audit/refund history is intentionally retained.
    }
};
