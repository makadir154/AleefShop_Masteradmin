<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('am_reward_programs')) {
            Schema::create('am_reward_programs', function (Blueprint $table): void {
                $table->id(); $table->string('program_key', 64)->unique();
                $table->json('name'); $table->string('asset_type', 32);
                $table->boolean('is_redeemable')->default(false);
                $table->unsignedInteger('minimum_redemption_points')->nullable();
                $table->boolean('is_enabled')->default(true); $table->timestamps();
            });
        }
        if (!Schema::hasTable('am_reward_rule_versions')) {
            Schema::create('am_reward_rule_versions', function (Blueprint $table): void {
                $table->id(); $table->string('rule_identity', 64);
                $table->string('program_key', 64); $table->string('scope_type', 24)->default('global');
                $table->unsignedBigInteger('scope_id')->default(0);
                $table->unsignedBigInteger('country_id')->nullable(); $table->char('country_code', 2)->nullable();
                $table->unsignedBigInteger('zone_id')->nullable(); $table->unsignedBigInteger('module_id')->nullable();
                $table->unsignedBigInteger('store_id')->nullable(); $table->char('currency_code', 3)->nullable();
                $table->unsignedInteger('version'); $table->string('status', 24)->default('draft');
                $table->json('rule_payload'); $table->text('change_reason'); $table->timestamp('effective_at')->nullable();
                $table->unsignedBigInteger('created_by'); $table->unsignedBigInteger('submitted_by')->nullable();
                $table->unsignedBigInteger('reviewed_by')->nullable(); $table->unsignedBigInteger('approved_by')->nullable();
                $table->unsignedBigInteger('published_by')->nullable(); $table->timestamp('submitted_at')->nullable();
                $table->timestamp('reviewed_at')->nullable(); $table->timestamp('approved_at')->nullable();
                $table->timestamp('published_at')->nullable(); $table->timestamps();
                $table->unique(['rule_identity', 'version'], 'am_reward_rule_identity_version_uq');
                $table->index(['program_key', 'status', 'effective_at'], 'am_reward_rule_effective_idx');
                $table->index(['country_id', 'currency_code', 'status'], 'am_reward_rule_country_idx');
            });
        }
        if (!Schema::hasTable('am_reward_approvals')) {
            Schema::create('am_reward_approvals', function (Blueprint $table): void {
                $table->id(); $table->unsignedBigInteger('rule_version_id');
                $table->string('action', 24); $table->unsignedBigInteger('actor_id');
                $table->text('reason')->nullable(); $table->json('snapshot')->nullable();
                $table->timestamp('acted_at'); $table->index(['rule_version_id', 'acted_at']);
            });
        }
        if (!Schema::hasTable('am_reward_ledger_entries')) {
            Schema::create('am_reward_ledger_entries', function (Blueprint $table): void {
                $table->id(); $table->unsignedBigInteger('legacy_settlement_id')->nullable();
                $table->unsignedBigInteger('legacy_entry_id')->nullable(); $table->string('source_type', 40);
                $table->unsignedBigInteger('source_id'); $table->string('reward_key', 64);
                $table->string('beneficiary_type', 32); $table->unsignedBigInteger('beneficiary_id');
                $table->string('asset_type', 32); $table->string('asset_code', 64);
                $table->decimal('amount', 20, 4)->default(0); $table->decimal('points', 24, 4)->default(0);
                $table->char('currency_code', 3)->nullable(); $table->decimal('fx_rate_snapshot', 20, 8)->nullable();
                $table->json('fx_snapshot')->nullable(); $table->unsignedBigInteger('country_id')->nullable();
                $table->char('country_code', 2)->nullable(); $table->unsignedBigInteger('module_id')->nullable();
                $table->unsignedBigInteger('store_id')->nullable(); $table->unsignedBigInteger('branch_id')->nullable();
                $table->unsignedBigInteger('rule_version_id')->nullable(); $table->timestamp('source_completed_at')->nullable();
                $table->timestamp('fully_paid_at')->nullable(); $table->timestamp('eligible_at')->nullable();
                $table->string('status', 24)->default('pending'); $table->string('idempotency_key', 160)->unique();
                $table->json('source_snapshot')->nullable(); $table->timestamp('released_at')->nullable();
                $table->timestamp('reversed_at')->nullable(); $table->timestamps();
                $table->index(['country_id', 'currency_code', 'status'], 'am_reward_ledger_country_idx');
                $table->index(['beneficiary_type', 'beneficiary_id', 'asset_code'], 'am_reward_ledger_beneficiary_idx');
                $table->index(['source_type', 'source_id', 'reward_key'], 'am_reward_ledger_source_idx');
                $table->index(['status', 'eligible_at'], 'am_reward_ledger_due_idx');
            });
        }
        if (!Schema::hasTable('am_reward_reservations')) {
            Schema::create('am_reward_reservations', function (Blueprint $table): void {
                $table->id(); $table->string('source_type', 40); $table->unsignedBigInteger('source_id');
                $table->string('owner_type', 32); $table->unsignedBigInteger('owner_id');
                $table->string('asset_code', 64); $table->decimal('amount', 20, 4)->default(0);
                $table->decimal('points', 24, 4)->default(0); $table->char('currency_code', 3)->nullable();
                $table->string('status', 24)->default('active'); $table->string('idempotency_key', 160)->unique();
                $table->timestamp('consumed_at')->nullable(); $table->timestamp('released_at')->nullable();
                $table->text('release_reason')->nullable(); $table->timestamps();
                $table->index(['owner_type', 'owner_id', 'asset_code', 'status'], 'am_reward_reservation_owner_idx');
            });
        }
        if (!Schema::hasTable('am_reward_holds')) {
            Schema::create('am_reward_holds', function (Blueprint $table): void {
                $table->id(); $table->unsignedBigInteger('ledger_entry_id')->nullable();
                $table->string('source_type', 40)->nullable(); $table->unsignedBigInteger('source_id')->nullable();
                $table->string('hold_type', 24)->default('manual'); $table->string('previous_status', 24)->default('pending');
                $table->string('actor_type', 24); $table->unsignedBigInteger('actor_id'); $table->text('reason');
                $table->boolean('is_active')->default(true); $table->timestamp('held_at');
                $table->string('released_by_type', 24)->nullable(); $table->unsignedBigInteger('released_by_id')->nullable();
                $table->timestamp('released_at')->nullable(); $table->text('release_reason')->nullable(); $table->timestamps();
                $table->index(['ledger_entry_id', 'is_active'], 'am_reward_hold_entry_idx');
            });
        }
        if (!Schema::hasTable('am_reward_payout_batches')) {
            Schema::create('am_reward_payout_batches', function (Blueprint $table): void {
                $table->id(); $table->unsignedBigInteger('country_id')->nullable(); $table->char('country_code', 2)->nullable();
                $table->char('currency_code', 3); $table->string('status', 24)->default('draft');
                $table->unsignedInteger('item_count')->default(0); $table->decimal('total_amount', 20, 4)->default(0);
                $table->string('provider', 48)->nullable(); $table->string('provider_batch_reference', 120)->nullable();
                $table->unsignedBigInteger('created_by')->nullable(); $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable(); $table->timestamp('submitted_at')->nullable();
                $table->timestamp('completed_at')->nullable(); $table->json('snapshot')->nullable(); $table->timestamps();
                $table->index(['country_id', 'currency_code', 'status'], 'am_reward_payout_scope_idx');
            });
        }
        if (!Schema::hasTable('am_reward_payout_items')) {
            Schema::create('am_reward_payout_items', function (Blueprint $table): void {
                $table->id(); $table->unsignedBigInteger('payout_batch_id'); $table->unsignedBigInteger('ledger_entry_id')->unique();
                $table->decimal('amount', 20, 4); $table->char('currency_code', 3); $table->string('status', 24)->default('queued');
                $table->string('provider_reference', 120)->nullable(); $table->timestamp('paid_at')->nullable();
                $table->json('response_snapshot')->nullable(); $table->timestamps();
                $table->index(['payout_batch_id', 'status'], 'am_reward_payout_item_status_idx');
            });
        }
        if (!Schema::hasTable('am_reward_reconciliations')) {
            Schema::create('am_reward_reconciliations', function (Blueprint $table): void {
                $table->id(); $table->unsignedBigInteger('country_id')->nullable(); $table->char('country_code', 2)->nullable();
                $table->char('currency_code', 3)->nullable(); $table->date('period_start'); $table->date('period_end');
                $table->string('status', 24)->default('draft'); $table->decimal('ledger_total', 20, 4)->default(0);
                $table->decimal('external_total', 20, 4)->default(0); $table->decimal('variance', 20, 4)->default(0);
                $table->unsignedBigInteger('created_by')->nullable(); $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable(); $table->json('evidence')->nullable(); $table->timestamps();
                $table->index(['country_id', 'currency_code', 'period_start', 'period_end'], 'am_reward_recon_period_idx');
            });
        }
        if (!Schema::hasTable('am_reward_reconciliation_items')) {
            Schema::create('am_reward_reconciliation_items', function (Blueprint $table): void {
                $table->id(); $table->unsignedBigInteger('reconciliation_id'); $table->unsignedBigInteger('ledger_entry_id')->nullable();
                $table->string('item_type', 32); $table->string('reference', 160)->nullable();
                $table->decimal('expected_amount', 20, 4)->default(0); $table->decimal('actual_amount', 20, 4)->default(0);
                $table->decimal('variance', 20, 4)->default(0); $table->json('snapshot')->nullable(); $table->timestamps();
                $table->index(['reconciliation_id', 'item_type'], 'am_reward_recon_item_idx');
            });
        }
        if (!Schema::hasTable('am_reward_source_mappings')) {
            Schema::create('am_reward_source_mappings', function (Blueprint $table): void {
                $table->id(); $table->string('source_type', 40); $table->unsignedBigInteger('source_id');
                $table->string('reward_key', 64); $table->string('legacy_table', 80)->nullable();
                $table->unsignedBigInteger('legacy_id')->nullable(); $table->unsignedBigInteger('ledger_entry_id')->nullable();
                $table->string('mapping_status', 24)->default('mapped'); $table->json('snapshot')->nullable(); $table->timestamps();
                $table->unique(['source_type', 'source_id', 'reward_key', 'legacy_table', 'legacy_id'], 'am_reward_source_mapping_uq');
            });
        }
        if (!Schema::hasTable('am_reward_outbox')) {
            Schema::create('am_reward_outbox', function (Blueprint $table): void {
                $table->id(); $table->string('event_type', 80); $table->string('aggregate_type', 40);
                $table->unsignedBigInteger('aggregate_id'); $table->json('payload'); $table->string('idempotency_key', 160)->unique();
                $table->string('status', 20)->default('pending'); $table->unsignedSmallInteger('attempts')->default(0);
                $table->timestamp('available_at')->nullable(); $table->timestamp('processed_at')->nullable();
                $table->text('last_error')->nullable(); $table->timestamps();
                $table->index(['status', 'available_at'], 'am_reward_outbox_dispatch_idx');
            });
        }

        $programs = [
            ['customer_loyalty_points','Customer Loyalty Points','redeemable_points',true,2000],
            ['action_reward_points','Action Reward Points','action_points',false,null],
            ['shopping_reward_points','Shopping Reward Points','redeemable_points',true,2000],
            ['grade_incentive_points','Grade Incentive Points','progression_points',false,null],
            ['referral_rewards','Referral Rewards','mixed',false,null],
            ['promo_rewards','Promotion Rewards','mixed',false,null],
            ['prize_rewards','Prize Rewards','mixed',false,null],
            ['pro_upgrade_points','Pro Upgrade Points','progression_points',false,null],
            ['social_rank_points','Social Rank Points','progression_points',false,null],
            ['store_points','Store Points','store_points',false,null],
            ['cashback','Cashback','money',false,null],
            ['affiliate_commission','Affiliate Commission','money',false,null],
            ['leadership_commission','Leadership Commission','money',false,null],
            ['vendor_referral_commission','Vendor Referral Commission','money',false,null],
            ['reseller_referral_rewards','Reseller Referral Rewards','mixed',false,null],
        ];
        foreach ($programs as [$key,$name,$asset,$redeemable,$minimum]) {
            DB::table('am_reward_programs')->updateOrInsert(['program_key'=>$key],[
                'name'=>json_encode(['en'=>$name]), 'asset_type'=>$asset, 'is_redeemable'=>$redeemable,
                'minimum_redemption_points'=>$minimum, 'is_enabled'=>true, 'created_at'=>now(), 'updated_at'=>now(),
            ]);
        }
    }

    public function down(): void
    {
        // Preserve reward financial evidence; disable via feature policy instead.
    }
};
