<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pos_register_sessions')) {
            $columns = [
                'cashier_declared_cash' => fn (Blueprint $t) => $t->decimal('cashier_declared_cash', 14, 2)->nullable(),
                'blind_close_submitted_at' => fn (Blueprint $t) => $t->timestamp('blind_close_submitted_at')->nullable()->index(),
                'finance_review_status' => fn (Blueprint $t) => $t->string('finance_review_status', 24)->default('not_submitted')->index(),
                'finance_reviewed_by' => fn (Blueprint $t) => $t->unsignedBigInteger('finance_reviewed_by')->nullable()->index(),
                'finance_reviewed_by_type' => fn (Blueprint $t) => $t->string('finance_reviewed_by_type', 30)->nullable(),
                'finance_reviewed_at' => fn (Blueprint $t) => $t->timestamp('finance_reviewed_at')->nullable(),
                'finance_variance' => fn (Blueprint $t) => $t->decimal('finance_variance', 14, 2)->nullable(),
                'finance_note' => fn (Blueprint $t) => $t->text('finance_note')->nullable(),
                'finance_posted_at' => fn (Blueprint $t) => $t->timestamp('finance_posted_at')->nullable(),
                'locked_at' => fn (Blueprint $t) => $t->timestamp('locked_at')->nullable(),
            ];
            foreach ($columns as $name => $add) {
                if (! Schema::hasColumn('pos_register_sessions', $name)) {
                    Schema::table('pos_register_sessions', fn (Blueprint $table) => $add($table));
                }
            }
        }

        if (! Schema::hasTable('pos_session_reconciliations')) {
            Schema::create('pos_session_reconciliations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('store_id')->index();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->unsignedBigInteger('cash_counter_id')->nullable()->index();
                $table->unsignedBigInteger('pos_register_id')->index();
                $table->unsignedBigInteger('pos_register_session_id')->unique();
                $table->string('currency_code', 3)->nullable();
                $table->decimal('declared_cash', 14, 2)->nullable();
                $table->decimal('expected_cash', 14, 2)->nullable();
                $table->decimal('cash_variance', 14, 2)->nullable();
                $table->json('declared_tenders')->nullable();
                $table->json('expected_tenders')->nullable();
                $table->string('status', 24)->default('pending')->index();
                $table->unsignedBigInteger('submitted_by')->nullable();
                $table->string('submitted_by_type', 30)->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->string('reviewed_by_type', 30)->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('review_note')->nullable();
                $table->unsignedBigInteger('posted_by')->nullable();
                $table->timestamp('posted_at')->nullable();
                $table->timestamps();
                $table->index(['store_id', 'status', 'submitted_at'], 'pos_recon_store_status_idx');
            });
        }

        if (! Schema::hasTable('aleefshop_audit_events')) {
            Schema::create('aleefshop_audit_events', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('event_key', 120)->index();
                $table->string('subject_type', 120)->nullable()->index();
                $table->unsignedBigInteger('subject_id')->nullable()->index();
                $table->unsignedBigInteger('actor_id')->nullable()->index();
                $table->string('actor_type', 40)->nullable();
                $table->unsignedBigInteger('country_id')->nullable()->index();
                $table->unsignedBigInteger('store_id')->nullable()->index();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->unsignedBigInteger('cash_counter_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->string('request_id', 80)->nullable()->index();
                $table->json('before_data')->nullable();
                $table->json('after_data')->nullable();
                $table->text('reason')->nullable();
                $table->timestamp('occurred_at')->useCurrent()->index();
                $table->index(['subject_type', 'subject_id', 'occurred_at'], 'aleef_audit_subject_date_idx');
            });
        }

        if (! Schema::hasTable('country_governance_revisions')) {
            Schema::create('country_governance_revisions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('country_id')->index();
                $table->string('section', 40)->index();
                $table->string('status', 24)->default('draft')->index();
                $table->unsignedInteger('version')->default(1);
                $table->json('configuration');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('submitted_by')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->unsignedBigInteger('published_by')->nullable();
                $table->timestamp('published_at')->nullable();
                $table->timestamp('effective_at')->nullable();
                $table->text('change_reason')->nullable();
                $table->timestamps();
                $table->index(['country_id', 'section', 'status'], 'country_gov_section_status_idx');
            });
        }

        if (! Schema::hasTable('store_feature_entitlements')) {
            Schema::create('store_feature_entitlements', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('store_id')->index();
                $table->string('feature_key', 120);
                $table->string('entitlement_type', 24)->default('boolean');
                $table->string('source_type', 32)->default('subscription');
                $table->unsignedBigInteger('source_id')->nullable();
                $table->decimal('quantity_limit', 14, 2)->nullable();
                $table->json('configuration')->nullable();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
                $table->unique(['store_id', 'feature_key'], 'store_feature_entitlement_unique');
                $table->index(['store_id', 'is_active', 'ends_at'], 'store_feature_active_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('store_feature_entitlements');
        Schema::dropIfExists('country_governance_revisions');
        Schema::dropIfExists('aleefshop_audit_events');
        Schema::dropIfExists('pos_session_reconciliations');

        if (Schema::hasTable('pos_register_sessions')) {
            foreach (['cashier_declared_cash','blind_close_submitted_at','finance_review_status','finance_reviewed_by','finance_reviewed_by_type','finance_reviewed_at','finance_variance','finance_note','finance_posted_at','locked_at'] as $column) {
                if (Schema::hasColumn('pos_register_sessions', $column)) {
                    Schema::table('pos_register_sessions', fn (Blueprint $table) => $table->dropColumn($column));
                }
            }
        }
    }
};
