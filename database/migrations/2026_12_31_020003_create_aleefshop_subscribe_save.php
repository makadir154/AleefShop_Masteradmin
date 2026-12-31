<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase C - Subscribe & Save: a vendor offers a recurring plan on a product
 * (weekly / biweekly / monthly / custom days) with its own discount. A
 * customer subscribes with a quantity and preferred delivery slot; charging
 * and order creation happen elsewhere (renewal job) - this layer only holds
 * the schedule and its history.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('am_subscription_plans')) {
            Schema::create('am_subscription_plans', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('product_id')->index();
                $table->unsignedBigInteger('store_id')->nullable()->index();
                $table->unsignedBigInteger('zone_id')->nullable()->index(); // null = every zone
                $table->string('name', 120);
                // weekly | biweekly | monthly | custom
                $table->string('interval_type', 16)->default('monthly');
                $table->unsignedSmallInteger('interval_days')->nullable(); // set for custom
                $table->decimal('discount_percent', 5, 2)->default(0);
                $table->string('delivery_slot', 60)->nullable(); // plan default slot
                $table->unsignedSmallInteger('max_cycles')->nullable(); // null = until cancelled
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('am_customer_subscriptions')) {
            Schema::create('am_customer_subscriptions', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('plan_id')->index();
                $table->unsignedBigInteger('product_id')->index();
                $table->unsignedBigInteger('store_id')->nullable()->index();
                $table->unsignedInteger('quantity')->default(1);
                $table->string('delivery_slot', 60)->nullable();
                // active | paused | cancelled | completed
                $table->string('status', 16)->default('active')->index();
                $table->unsignedInteger('cycles_done')->default(0);
                $table->timestamp('next_run_at')->nullable()->index();
                $table->timestamp('paused_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'status'], 'am_customer_subs_user_status_idx');
            });
        }

        if (! Schema::hasTable('am_subscription_events')) {
            Schema::create('am_subscription_events', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('subscription_id')->index();
                // created | quantity_changed | slot_changed | paused | resumed | skipped | cancelled | renewed | payment_failed
                $table->string('event_type', 24);
                $table->string('note', 255)->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }

        if (Schema::hasTable('customer_feature_catalog')
            && Schema::hasColumn('customer_feature_catalog', 'feature_key')
            && ! DB::table('customer_feature_catalog')->where('feature_key', 'customer.subscribe_save')->exists()) {
            DB::table('customer_feature_catalog')->insert([
                'feature_key' => 'customer.subscribe_save', 'group_key' => 'Commerce', 'label' => 'Subscribe & Save',
                'description' => 'Recurring product subscriptions with a subscription discount.',
                'default_enabled' => true, 'default_required' => false, 'is_active' => true,
                'display_order' => 33, 'updated_at' => now(), 'created_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('am_subscription_events');
        Schema::dropIfExists('am_customer_subscriptions');
        Schema::dropIfExists('am_subscription_plans');
        if (Schema::hasTable('customer_feature_catalog')) {
            DB::table('customer_feature_catalog')->where('feature_key', 'customer.subscribe_save')->delete();
        }
    }
};
