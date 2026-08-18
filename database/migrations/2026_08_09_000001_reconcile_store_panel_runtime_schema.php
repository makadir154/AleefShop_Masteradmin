<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Runtime transaction labels evolve as modules are added. Persist them as strings
        // instead of MySQL ENUMs so an application release cannot be blocked by a stale enum.
        if (Schema::hasTable('loyalty_point_transactions') && Schema::hasColumn('loyalty_point_transactions', 'transaction_type')) {
            DB::statement("ALTER TABLE `loyalty_point_transactions` MODIFY `transaction_type` VARCHAR(80) NOT NULL");
        }

        if (Schema::hasTable('store_account_transactions') && Schema::hasColumn('store_account_transactions', 'type')) {
            DB::statement("ALTER TABLE `store_account_transactions` MODIFY `type` VARCHAR(60) NOT NULL DEFAULT 'other'");
        }

        // FIFO customer payments do not belong to one invoice at header level.
        if (Schema::hasTable('customer_payments') && Schema::hasColumn('customer_payments', 'sale_id')) {
            DB::statement("ALTER TABLE `customer_payments` MODIFY `sale_id` BIGINT UNSIGNED NULL");
        }

        // Older supplier schemas in production were missing the canonical name field.
        if (Schema::hasTable('suppliers')) {
            if (! Schema::hasColumn('suppliers', 'name')) {
                Schema::table('suppliers', function (Blueprint $table) {
                    $table->string('name', 255)->nullable()->after('id');
                });
            }

            DB::table('suppliers')
                ->where(function ($query) {
                    $query->whereNull('name')->orWhere('name', '');
                })
                ->update(['name' => DB::raw("CONCAT('Supplier #', id)")]);
            DB::statement("ALTER TABLE `suppliers` MODIFY `name` VARCHAR(255) NOT NULL");
        }

        if (Schema::hasTable('payment_methods')) {
            if (! Schema::hasColumn('payment_methods', 'is_active')) {
                Schema::table('payment_methods', fn (Blueprint $table) => $table->boolean('is_active')->default(true)->after('code'));
            }
            if (Schema::hasColumn('payment_methods', 'status')) {
                DB::statement("UPDATE `payment_methods` SET `is_active` = CASE WHEN `status` = 'active' THEN 1 ELSE 0 END");
            }
            if (Schema::hasColumn('payment_methods', 'code')) {
                DB::statement("ALTER TABLE `payment_methods` MODIFY `code` VARCHAR(40) NOT NULL");
            }
        }

        // Tag mirrored sale payments so they can be removed deterministically.
        if (Schema::hasTable('sale_payments')) {
            Schema::table('sale_payments', function (Blueprint $table) {
                if (! Schema::hasColumn('sale_payments', 'source_type')) {
                    $table->string('source_type', 40)->nullable()->after('reference');
                }
                if (! Schema::hasColumn('sale_payments', 'source_id')) {
                    $table->unsignedBigInteger('source_id')->nullable()->after('source_type');
                }
            });
        }

        // Courier collections need an account destination to reconcile with cash/bank ledgers.
        if (Schema::hasTable('courier_payments') && ! Schema::hasColumn('courier_payments', 'account_id')) {
            Schema::table('courier_payments', fn (Blueprint $table) => $table->unsignedBigInteger('account_id')->nullable()->after('payment_method'));
        }

        // Preserve historical direct courier cash collections that predate the canonical
        // courier_payments/allocation flow. Account destination is intentionally left null
        // because the legacy shipment snapshot did not record which cash/bank account was used.
        if (Schema::hasTable('courier_shipments')
            && Schema::hasTable('courier_payments')
            && Schema::hasTable('courier_payment_allocations')) {
            DB::table('courier_shipments')
                ->where('paid_amount', '>', 0)
                ->whereNotNull('sender_user_id')
                ->whereNotNull('store_id')
                ->orderBy('id')
                ->chunkById(100, function ($shipments) {
                    foreach ($shipments as $shipment) {
                        $hasAllocation = DB::table('courier_payment_allocations')
                            ->where('courier_shipment_id', $shipment->id)
                            ->exists();
                        if ($hasAllocation) {
                            continue;
                        }

                        $method = strtolower(trim((string) ($shipment->payment_method ?? 'cash')));
                        if (! in_array($method, ['cash', 'bank', 'bkash', 'nagad', 'card', 'other'], true)) {
                            $method = 'other';
                        }

                        $paymentNo = 'LEGACY-CR-' . $shipment->id;
                        if (DB::table('courier_payments')->where('payment_no', $paymentNo)->exists()) {
                            continue;
                        }

                        $now = now();
                        $paymentId = DB::table('courier_payments')->insertGetId([
                            'store_id' => $shipment->store_id,
                            'payment_no' => $paymentNo,
                            'sender_id' => $shipment->sender_user_id,
                            'courier_shipment_id' => $shipment->id,
                            'apply_mode' => 'shipment',
                            'payment_date' => $shipment->booking_date ?: $now->toDateString(),
                            'amount' => $shipment->paid_amount,
                            'discount' => 0,
                            'payment_method' => $method,
                            'account_id' => null,
                            'reference' => $shipment->payment_reference,
                            'notes' => 'Migrated from legacy courier shipment paid_amount snapshot.',
                            'created_at' => $shipment->created_at ?: $now,
                            'updated_at' => $now,
                        ]);

                        DB::table('courier_payment_allocations')->insert([
                            'courier_payment_id' => $paymentId,
                            'sender_id' => $shipment->sender_user_id,
                            'courier_shipment_id' => $shipment->id,
                            'amount' => $shipment->paid_amount,
                            'discount' => 0,
                            'alloc_date' => $shipment->booking_date ?: $now->toDateString(),
                            'note' => 'Legacy shipment payment migration',
                            'created_at' => $shipment->created_at ?: $now,
                            'updated_at' => $now,
                        ]);
                    }
                }, 'id');
        }
    }

    public function down(): void
    {
        // Deliberately non-destructive: this is a reconciliation migration for legacy databases.
    }
};
