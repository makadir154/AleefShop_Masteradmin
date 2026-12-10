<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('aleefshop_subscription_plan_catalog')) {
            Schema::create('aleefshop_subscription_plan_catalog', function (Blueprint $table) {
                $table->id();
                $table->string('plan_code', 80)->unique();
                $table->string('name', 150);
                $table->text('description')->nullable();
                $table->char('currency_code', 3)->nullable();
                $table->decimal('base_price', 18, 4)->default(0);
                $table->unsignedInteger('billing_interval_count')->default(1);
                $table->string('billing_interval_unit', 16)->default('month');
                $table->unsignedInteger('trial_duration_value')->default(0);
                $table->string('trial_duration_unit', 16)->default('day');
                $table->unsignedSmallInteger('grace_period_days')->default(0);
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(100);
                $table->json('metadata')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->index(['is_active', 'sort_order'], 'aleefshop_subscription_plan_active_idx');
            });
        }

        if (! Schema::hasTable('aleefshop_subscription_component_catalog')) {
            Schema::create('aleefshop_subscription_component_catalog', function (Blueprint $table) {
                $table->id();
                $table->string('component_key', 120)->unique();
                $table->string('label', 160);
                $table->string('component_type', 32); // module_addon | feature_pack | capacity_upgrade | service_mode | other
                $table->string('charge_model', 16)->default('flat');
                $table->decimal('default_price', 18, 4)->default(0);
                $table->char('currency_code', 3)->nullable();
                $table->string('billing_unit', 24)->default('per_period');
                $table->string('reference_key', 120)->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(100);
                $table->json('configuration')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->index(['component_type', 'is_active'], 'aleefshop_subscription_component_idx');
            });
        }

        if (! Schema::hasTable('aleefshop_subscriptions')) {
            Schema::create('aleefshop_subscriptions', function (Blueprint $table) {
                $table->id();
                $table->string('subscription_code', 80)->unique();
                $table->string('subject_type', 32); // vendor | store | provider | organization
                $table->unsignedBigInteger('subject_id');
                $table->unsignedBigInteger('vendor_id')->nullable();
                $table->unsignedBigInteger('store_id')->nullable();
                $table->unsignedBigInteger('plan_id')->nullable();
                $table->string('status', 24)->default('pending');
                $table->char('currency_code', 3);
                $table->decimal('base_price', 18, 4)->default(0);
                $table->decimal('components_total', 18, 4)->default(0);
                $table->decimal('discount_total', 18, 4)->default(0);
                $table->decimal('tax_total', 18, 4)->default(0);
                $table->decimal('grand_total', 18, 4)->default(0);
                $table->unsignedInteger('billing_interval_count')->default(1);
                $table->string('billing_interval_unit', 16)->default('month');
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('trial_ends_at')->nullable();
                $table->timestamp('current_period_start')->nullable();
                $table->timestamp('current_period_end')->nullable();
                $table->timestamp('next_billing_at')->nullable();
                $table->timestamp('grace_ends_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamp('suspended_at')->nullable();
                $table->boolean('auto_renew')->default(false);
                $table->json('terms_snapshot')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->index(['subject_type', 'subject_id', 'status'], 'aleefshop_subscription_subject_idx');
                $table->index(['store_id', 'status'], 'aleefshop_subscription_store_idx');
                $table->index(['vendor_id', 'status'], 'aleefshop_subscription_vendor_idx');
                $table->index(['status', 'next_billing_at'], 'aleefshop_subscription_due_idx');
            });
        }

        if (! Schema::hasTable('aleefshop_subscription_items')) {
            Schema::create('aleefshop_subscription_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('subscription_id');
                $table->string('component_key', 120);
                $table->string('component_type', 32);
                $table->string('description', 180);
                $table->decimal('quantity', 14, 4)->default(1);
                $table->decimal('unit_price', 18, 4)->default(0);
                $table->decimal('line_total', 18, 4)->default(0);
                $table->char('currency_code', 3);
                $table->json('configuration')->nullable();
                $table->timestamps();
                $table->foreign('subscription_id', 'aleefshop_subscription_item_fk')
                    ->references('id')->on('aleefshop_subscriptions')->cascadeOnDelete();
                $table->index(['subscription_id', 'component_type'], 'aleefshop_subscription_items_idx');
            });
        }

        if (! Schema::hasTable('aleefshop_subscription_entitlements')) {
            Schema::create('aleefshop_subscription_entitlements', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('subscription_id');
                $table->string('entitlement_type', 32); // module | feature | button | capacity | service_mode | other
                $table->string('entitlement_key', 140);
                $table->boolean('is_enabled')->default(false);
                $table->decimal('quantity', 18, 4)->nullable();
                $table->string('quantity_unit', 32)->nullable();
                $table->json('configuration')->nullable();
                $table->timestamp('effective_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
                $table->foreign('subscription_id', 'aleefshop_subscription_entitlement_fk')
                    ->references('id')->on('aleefshop_subscriptions')->cascadeOnDelete();
                $table->unique(['subscription_id', 'entitlement_type', 'entitlement_key'], 'aleefshop_sub_entitlement_unique');
                $table->index(['entitlement_type', 'entitlement_key', 'is_enabled'], 'aleefshop_sub_entitlement_lookup_idx');
            });
        }

        if (! Schema::hasTable('aleefshop_subscription_invoices')) {
            Schema::create('aleefshop_subscription_invoices', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('subscription_id');
                $table->string('invoice_no', 100)->unique();
                $table->string('status', 20)->default('pending');
                $table->char('currency_code', 3);
                $table->decimal('subtotal', 18, 4)->default(0);
                $table->decimal('discount_total', 18, 4)->default(0);
                $table->decimal('tax_total', 18, 4)->default(0);
                $table->decimal('grand_total', 18, 4)->default(0);
                $table->timestamp('period_start')->nullable();
                $table->timestamp('period_end')->nullable();
                $table->timestamp('due_at')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->string('idempotency_key', 160)->unique();
                $table->json('snapshot')->nullable();
                $table->timestamps();
                $table->foreign('subscription_id', 'aleefshop_subscription_invoice_fk')
                    ->references('id')->on('aleefshop_subscriptions')->cascadeOnDelete();
                $table->index(['status', 'due_at'], 'aleefshop_subscription_invoice_due_idx');
            });
        }

        if (! Schema::hasTable('aleefshop_subscription_invoice_lines')) {
            Schema::create('aleefshop_subscription_invoice_lines', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('invoice_id');
                $table->string('component_key', 120)->nullable();
                $table->string('description', 180);
                $table->decimal('quantity', 14, 4)->default(1);
                $table->decimal('unit_price', 18, 4)->default(0);
                $table->decimal('line_total', 18, 4)->default(0);
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->foreign('invoice_id', 'aleefshop_subscription_invoice_line_fk')
                    ->references('id')->on('aleefshop_subscription_invoices')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('aleefshop_subscription_billing_attempts')) {
            Schema::create('aleefshop_subscription_billing_attempts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('invoice_id');
                $table->unsignedSmallInteger('attempt_no');
                $table->string('provider', 60)->nullable();
                $table->string('external_reference', 160)->nullable();
                $table->string('status', 20);
                $table->json('request_snapshot')->nullable();
                $table->json('response_snapshot')->nullable();
                $table->timestamp('attempted_at');
                $table->timestamps();
                $table->foreign('invoice_id', 'aleefshop_subscription_attempt_invoice_fk')
                    ->references('id')->on('aleefshop_subscription_invoices')->cascadeOnDelete();
                $table->unique(['invoice_id', 'attempt_no'], 'aleefshop_subscription_attempt_unique');
            });
        }

        if (! Schema::hasTable('aleefshop_subscription_events')) {
            Schema::create('aleefshop_subscription_events', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('subscription_id');
                $table->string('event_key', 48);
                $table->string('status_from', 24)->nullable();
                $table->string('status_to', 24)->nullable();
                $table->string('actor_type', 24)->default('system');
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->text('reason')->nullable();
                $table->json('snapshot')->nullable();
                $table->timestamp('occurred_at');
                $table->foreign('subscription_id', 'aleefshop_subscription_event_fk')
                    ->references('id')->on('aleefshop_subscriptions')->cascadeOnDelete();
                $table->index(['subscription_id', 'occurred_at'], 'aleefshop_subscription_history_idx');
            });
        }
    }

    public function down(): void
    {
        // Subscription contracts, invoices and billing evidence are financial records; preserve them.
    }
};
