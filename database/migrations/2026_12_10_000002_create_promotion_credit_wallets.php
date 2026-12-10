<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('aleefshop_promotion_credit_packages')) {
            Schema::create('aleefshop_promotion_credit_packages', function (Blueprint $table) {
                $table->id();
                $table->string('package_key', 80)->unique();
                $table->string('name', 120);
                $table->decimal('credits', 16, 4);
                $table->decimal('price', 16, 4);
                $table->char('currency_code', 3);
                $table->unsignedInteger('validity_days')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->index(['is_active', 'currency_code'], 'aleefshop_credit_package_active_idx');
            });
        }

        if (! Schema::hasTable('aleefshop_promotion_credit_wallets')) {
            Schema::create('aleefshop_promotion_credit_wallets', function (Blueprint $table) {
                $table->id();
                $table->string('owner_type', 24); // store | vendor | customer
                $table->unsignedBigInteger('owner_id');
                $table->decimal('available_credits', 18, 4)->default(0);
                $table->decimal('lifetime_purchased', 18, 4)->default(0);
                $table->decimal('lifetime_spent', 18, 4)->default(0);
                $table->timestamps();
                $table->unique(['owner_type', 'owner_id'], 'aleefshop_promo_wallet_owner_unique');
            });
        }

        if (! Schema::hasTable('aleefshop_promotion_credit_ledger')) {
            Schema::create('aleefshop_promotion_credit_ledger', function (Blueprint $table) {
                $table->id();
                $table->string('source_key', 180)->unique();
                $table->string('owner_type', 24);
                $table->unsignedBigInteger('owner_id');
                $table->string('entry_type', 20); // purchase | spend | refund | expiry | adjustment
                $table->decimal('credits_delta', 18, 4);
                $table->decimal('balance_after', 18, 4);
                $table->string('revenue_stream', 48)->nullable();
                $table->string('campaign_type', 32)->nullable();
                $table->string('reference_type', 48)->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->string('payment_reference', 180)->nullable();
                $table->string('status', 16)->default('posted');
                $table->timestamp('expires_at')->nullable();
                $table->json('metadata')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index(['owner_type', 'owner_id', 'created_at'], 'aleefshop_promo_ledger_owner_idx');
                $table->index(['entry_type', 'status', 'expires_at'], 'aleefshop_promo_ledger_status_idx');
            });
        }

        if (! Schema::hasTable('aleefshop_promotion_campaigns')) {
            Schema::create('aleefshop_promotion_campaigns', function (Blueprint $table) {
                $table->id();
                $table->string('owner_type', 24);
                $table->unsignedBigInteger('owner_id');
                $table->string('campaign_type', 32); // product | store_feature | ads | social | affiliate_reach
                $table->string('target_type', 24);
                $table->unsignedBigInteger('target_id');
                $table->decimal('budget_credits', 18, 4);
                $table->decimal('spent_credits', 18, 4)->default(0);
                $table->json('targeting')->nullable();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->string('status', 16)->default('draft'); // draft | submitted | approved | scheduled | active | completed | rejected | cancelled
                $table->unsignedBigInteger('submitted_by')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->json('performance_snapshot')->nullable();
                $table->timestamps();
                $table->index(['owner_type', 'owner_id', 'status'], 'aleefshop_promo_campaign_owner_idx');
                $table->index(['campaign_type', 'status', 'starts_at', 'ends_at'], 'aleefshop_promo_campaign_delivery_idx');
            });
        }
    }

    public function down(): void
    {
        // Preserve purchased credits and campaign history on rollback.
    }
};
