<?php

declare(strict_types=1);

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('aleefshop_order_reward_settlements')
            && ! Schema::hasColumn('aleefshop_order_reward_settlements', 'fully_paid_at')) {
            Schema::table('aleefshop_order_reward_settlements', function (Blueprint $table): void {
                $table->timestamp('fully_paid_at')->nullable()->after('completed_at');
            });
        }

        if (! Schema::hasTable('am_rank_definitions')) {
            Schema::create('am_rank_definitions', function (Blueprint $table): void {
                $table->id();
                $table->string('rank_key', 64);
                $table->unsignedInteger('rank_order');
                $table->string('rank_group', 32)->default('customer');
                $table->json('name');
                $table->unsignedBigInteger('country_id')->nullable();
                $table->char('country_code', 2)->nullable();
                $table->boolean('is_enabled')->default(true);
                $table->string('status', 24)->default('draft');
                $table->unsignedInteger('version')->default(1);
                $table->json('badge_config')->nullable();
                $table->timestamp('effective_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
                $table->unique(['rank_key', 'country_id', 'version'], 'am_rank_key_country_version_uq');
                $table->index(['rank_group', 'rank_order', 'is_enabled'], 'am_rank_order_idx');
            });
        }

        if (! Schema::hasTable('am_rank_requirement_versions')) {
            Schema::create('am_rank_requirement_versions', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('rank_definition_id');
                $table->unsignedInteger('version');
                $table->string('status', 24)->default('draft');
                $table->json('requirements');
                $table->string('evaluation_mode', 24)->default('all_required');
                $table->boolean('allow_manual_override')->default(false);
                $table->timestamp('effective_at')->nullable();
                $table->unsignedBigInteger('created_by');
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('published_at')->nullable();
                $table->text('change_reason');
                $table->timestamps();
                $table->unique(['rank_definition_id', 'version'], 'am_rank_requirement_version_uq');
                $table->index(['status', 'effective_at'], 'am_rank_requirement_status_idx');
            });
        }

        if (! Schema::hasTable('am_rank_progress_snapshots')) {
            Schema::create('am_rank_progress_snapshots', function (Blueprint $table): void {
                $table->id();
                $table->string('subject_type', 32);
                $table->unsignedBigInteger('subject_id');
                $table->unsignedBigInteger('current_rank_id')->nullable();
                $table->unsignedBigInteger('target_rank_id')->nullable();
                $table->decimal('progress_percent', 7, 3)->default(0);
                $table->json('requirement_results');
                $table->string('evaluation_status', 24)->default('in_progress');
                $table->string('source_event_key', 160)->nullable();
                $table->timestamp('evaluated_at');
                $table->timestamps();
                $table->index(['subject_type', 'subject_id', 'evaluated_at'], 'am_rank_progress_subject_idx');
                $table->index(['evaluation_status', 'target_rank_id'], 'am_rank_progress_status_idx');
            });
        }

        if (! Schema::hasTable('am_rank_history')) {
            Schema::create('am_rank_history', function (Blueprint $table): void {
                $table->id();
                $table->string('subject_type', 32);
                $table->unsignedBigInteger('subject_id');
                $table->unsignedBigInteger('from_rank_id')->nullable();
                $table->unsignedBigInteger('to_rank_id');
                $table->string('change_type', 24)->default('automatic');
                $table->string('status', 24)->default('pending_approval');
                $table->json('qualification_snapshot');
                $table->unsignedBigInteger('requirement_version_id')->nullable();
                $table->unsignedBigInteger('requested_by')->nullable();
                $table->unsignedBigInteger('verified_by')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('verified_at')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('effective_at')->nullable();
                $table->text('reason')->nullable();
                $table->timestamps();
                $table->index(['subject_type', 'subject_id', 'status'], 'am_rank_history_subject_idx');
                $table->index(['status', 'created_at'], 'am_rank_history_queue_idx');
            });
        }

        if (! Schema::hasTable('am_rank_approvals')) {
            Schema::create('am_rank_approvals', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('rank_history_id');
                $table->string('action', 24);
                $table->unsignedBigInteger('actor_id');
                $table->text('reason')->nullable();
                $table->json('snapshot')->nullable();
                $table->timestamp('acted_at');
                $table->index(['rank_history_id', 'acted_at'], 'am_rank_approval_history_idx');
            });
        }

        if (! Schema::hasTable('am_referral_attributions')) {
            Schema::create('am_referral_attributions', function (Blueprint $table): void {
                $table->id();
                $table->string('referral_code', 80)->unique();
                $table->string('referrer_type', 32);
                $table->unsignedBigInteger('referrer_id');
                $table->string('invitee_type', 32)->nullable();
                $table->unsignedBigInteger('invitee_id')->nullable();
                $table->string('channel', 32)->default('invite');
                $table->string('status', 24)->default('pending');
                $table->unsignedBigInteger('country_id')->nullable();
                $table->char('country_code', 2)->nullable();
                $table->char('currency_code', 3)->nullable();
                $table->string('source_key', 160)->unique();
                $table->timestamp('clicked_at')->nullable();
                $table->timestamp('registered_at')->nullable();
                $table->timestamp('qualified_at')->nullable();
                $table->json('attribution_snapshot')->nullable();
                $table->timestamps();
                $table->index(['referrer_type', 'referrer_id', 'status'], 'am_referral_referrer_idx');
                $table->index(['invitee_type', 'invitee_id'], 'am_referral_invitee_idx');
            });
        }

        if (! Schema::hasTable('am_commission_rule_versions')) {
            Schema::create('am_commission_rule_versions', function (Blueprint $table): void {
                $table->id();
                $table->string('rule_key', 64);
                $table->string('commission_type', 32);
                $table->string('scope_type', 24)->default('global');
                $table->unsignedBigInteger('scope_id')->default(0);
                $table->unsignedBigInteger('country_id')->nullable();
                $table->char('country_code', 2)->nullable();
                $table->char('currency_code', 3)->nullable();
                $table->unsignedInteger('version');
                $table->string('status', 24)->default('draft');
                $table->json('commission_config');
                $table->unsignedTinyInteger('max_levels')->default(1);
                $table->unsignedBigInteger('created_by');
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('effective_at')->nullable();
                $table->timestamp('published_at')->nullable();
                $table->text('change_reason');
                $table->timestamps();
                $table->unique(['rule_key', 'scope_type', 'scope_id', 'country_id', 'currency_code', 'version'], 'am_commission_rule_version_uq');
                $table->index(['commission_type', 'status', 'effective_at'], 'am_commission_rule_effective_idx');
            });
        }

        if (! Schema::hasTable('am_commission_ledger_entries')) {
            Schema::create('am_commission_ledger_entries', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('commission_rule_version_id')->nullable();
                $table->string('source_type', 32);
                $table->unsignedBigInteger('source_id');
                $table->string('commission_type', 32);
                $table->unsignedTinyInteger('level')->default(0);
                $table->string('beneficiary_type', 32);
                $table->unsignedBigInteger('beneficiary_id');
                $table->decimal('base_amount', 20, 4)->default(0);
                $table->decimal('rate_percent', 9, 4)->default(0);
                $table->decimal('commission_amount', 20, 4)->default(0);
                $table->char('currency_code', 3);
                $table->unsignedBigInteger('country_id')->nullable();
                $table->char('country_code', 2)->nullable();
                $table->string('status', 24)->default('pending');
                $table->string('idempotency_key', 160)->unique();
                $table->json('upline_snapshot')->nullable();
                $table->timestamp('eligible_at')->nullable();
                $table->timestamp('released_at')->nullable();
                $table->timestamp('reversed_at')->nullable();
                $table->timestamps();
                $table->index(['source_type', 'source_id', 'commission_type'], 'am_commission_source_idx');
                $table->index(['beneficiary_type', 'beneficiary_id', 'status'], 'am_commission_beneficiary_idx');
                $table->index(['country_id', 'currency_code', 'status'], 'am_commission_country_idx');
            });
        }

        if (! Schema::hasTable('am_reward_audit_logs')) {
            Schema::create('am_reward_audit_logs', function (Blueprint $table): void {
                $table->id();
                $table->string('actor_type', 24);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('action', 80);
                $table->string('subject_type', 48);
                $table->unsignedBigInteger('subject_id')->nullable();
                $table->unsignedBigInteger('country_id')->nullable();
                $table->char('currency_code', 3)->nullable();
                $table->json('before_snapshot')->nullable();
                $table->json('after_snapshot')->nullable();
                $table->text('reason')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index(['subject_type', 'subject_id', 'created_at'], 'am_reward_audit_subject_idx');
            });
        }

        // Seed the agreed default rank ladder only if the platform has not
        // already provisioned a definition. Country overrides are separate rows.
        $ranks = [
            ['guest', 0, 'Guest'], ['registered_user', 10, 'Registered User'],
            ['verified_user', 20, 'Verified User'], ['bronze_user', 30, 'Bronze User'],
            ['silver_affiliate_first_pro', 40, 'Silver / Affiliate Member / First Pro'],
            ['gold_reseller', 50, 'Gold / Reseller'], ['platinum_stock_partner', 60, 'Platinum / Stock Partner'],
            ['city_manager', 70, 'City Manager'], ['state_manager', 80, 'State Manager'],
            ['country_manager', 90, 'Country Manager'], ['regional_director', 100, 'Regional Director'],
            ['global_director', 110, 'Global Director'],
        ];
        foreach ($ranks as [$key, $order, $name]) {
            DB::table('am_rank_definitions')->updateOrInsert(
                ['rank_key' => $key, 'country_id' => null, 'version' => 1],
                [
                    'rank_order' => $order, 'rank_group' => 'customer',
                    'name' => json_encode(['en' => $name], JSON_UNESCAPED_UNICODE),
                    'is_enabled' => true, 'status' => 'draft',
                    'badge_config' => json_encode(['display' => true]),
                    'created_at' => now(), 'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        // Financial, rank and approval evidence is retained. Use feature flags
        // to disable the module; never cascade-delete audit/ledger history.
    }
};
