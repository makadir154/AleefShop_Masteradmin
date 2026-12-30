<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('customer_wallet_holds')) {
            Schema::create('customer_wallet_holds', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->decimal('amount', 20, 4)->default(0);
                $table->char('currency_code', 3)->nullable();
                $table->string('status', 24)->default('pending')->index();
                $table->string('reason', 191)->nullable();
                $table->string('reference', 191)->nullable();
                $table->timestamp('held_at')->nullable();
                $table->timestamp('released_at')->nullable();
                $table->timestamp('reversed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('customer_collaboration_members')) {
            Schema::create('customer_collaboration_members', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('owner_user_id')->index();
                $table->unsignedBigInteger('member_user_id')->index();
                $table->string('role', 24)->default('member');
                $table->string('status', 24)->default('invited')->index();
                $table->decimal('sales_amount', 20, 4)->default(0);
                $table->unsignedInteger('orders_count')->default(0);
                $table->decimal('points_awarded', 20, 4)->default(0);
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
                $table->unique(['owner_user_id', 'member_user_id'], 'ccm_owner_member_uq');
            });
        }

        if (! Schema::hasTable('customer_vendor_subscriptions')) {
            Schema::create('customer_vendor_subscriptions', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('store_id')->index();
                $table->string('plan_name', 120)->default('Standard');
                $table->decimal('amount', 20, 4)->default(0);
                $table->char('currency_code', 3)->nullable();
                $table->string('currency_symbol', 8)->nullable();
                $table->string('billing_cycle', 24)->default('monthly');
                $table->string('status', 24)->default('active')->index();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('next_due_at')->nullable();
                $table->decimal('due_amount', 20, 4)->default(0);
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('customer_vendor_subscription_payments')) {
            Schema::create('customer_vendor_subscription_payments', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('subscription_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->decimal('amount', 20, 4)->default(0);
                $table->char('currency_code', 3)->nullable();
                $table->string('payment_method', 64)->nullable();
                $table->string('status', 24)->default('paid');
                $table->string('reference', 191)->nullable();
                $table->string('note', 191)->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('customer_khatabook_accounts')) {
            Schema::create('customer_khatabook_accounts', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('store_id')->index();
                $table->char('currency_code', 3)->nullable();
                $table->string('currency_symbol', 8)->nullable();
                $table->decimal('credit_limit', 20, 4)->default(0);
                $table->decimal('balance', 20, 4)->default(0);
                $table->string('status', 24)->default('active')->index();
                $table->timestamp('last_entry_at')->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'store_id'], 'cka_user_store_uq');
            });
        }

        if (! Schema::hasTable('customer_khatabook_entries')) {
            Schema::create('customer_khatabook_entries', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('account_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('store_id')->index();
                $table->string('entry_type', 24)->default('credit');
                $table->decimal('amount', 20, 4)->default(0);
                $table->decimal('balance_after', 20, 4)->default(0);
                $table->string('payment_method', 64)->nullable();
                $table->string('reference', 191)->nullable();
                $table->string('note', 255)->nullable();
                $table->date('entry_date')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->index(['account_id', 'entry_date'], 'cke_account_date_idx');
            });
        }

        if (! Schema::hasTable('customer_support_cases')) {
            Schema::create('customer_support_cases', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->string('subject', 191);
                $table->string('category', 48)->nullable();
                $table->string('priority', 16)->default('normal');
                $table->string('status', 24)->default('open')->index();
                $table->timestamp('last_response_at')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('customer_support_case_events')) {
            Schema::create('customer_support_case_events', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('case_id')->index();
                $table->string('actor_type', 16)->default('customer');
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('event_type', 24)->default('message');
                $table->text('message')->nullable();
                $table->string('status_from', 24)->nullable();
                $table->string('status_to', 24)->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index(['case_id', 'created_at'], 'csce_case_created_idx');
            });
        }

        if (! Schema::hasTable('customer_login_devices')) {
            Schema::create('customer_login_devices', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('device_name', 120)->nullable();
                $table->string('device_type', 24)->nullable();
                $table->string('os', 64)->nullable();
                $table->string('browser', 64)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent_hash', 64);
                $table->boolean('is_current')->default(false);
                $table->timestamp('last_active_at')->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'user_agent_hash'], 'cld_user_agent_uq');
            });
        }

        if (! Schema::hasTable('customer_consents')) {
            Schema::create('customer_consents', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('consent_key', 64);
                $table->boolean('is_granted')->default(false);
                $table->timestamps();
                $table->unique(['user_id', 'consent_key'], 'cc_user_key_uq');
            });
        }

        if (! Schema::hasTable('customer_kyc_documents')) {
            Schema::create('customer_kyc_documents', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('customer_kyc_profile_id')->index();
                $table->string('document_type', 48);
                $table->string('document_number', 96)->nullable();
                $table->string('file_path', 255)->nullable();
                $table->string('file_url', 512)->nullable();
                $table->string('status', 24)->default('pending')->index();
                $table->text('review_note')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'document_type'], 'ckd_user_type_idx');
            });
        }
    }

    public function down(): void
    {
        // Account history is financial evidence; disable the feature instead of dropping.
    }
};
