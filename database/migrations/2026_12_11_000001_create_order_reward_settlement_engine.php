<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('aleefshop_order_reward_settlements')) {
            Schema::create('aleefshop_order_reward_settlements', function (Blueprint $table) {
                $table->id();
                $table->string('source_type', 32);
                $table->unsignedBigInteger('source_id');
                $table->unsignedBigInteger('store_id')->nullable();
                $table->unsignedBigInteger('vendor_id')->nullable();
                $table->unsignedBigInteger('customer_id')->nullable();
                $table->string('source_reference', 100)->nullable();
                $table->char('currency_code', 3)->nullable();
                $table->string('status', 24)->default('pending');
                $table->timestamp('completed_at')->nullable();
                $table->timestamp('eligible_at')->nullable();
                $table->timestamp('released_at')->nullable();
                $table->timestamp('reversed_at')->nullable();
                $table->string('last_event_key', 48)->nullable();
                $table->json('source_snapshot')->nullable();
                $table->timestamps();
                $table->unique(['source_type', 'source_id'], 'aleefshop_reward_source_unique');
                $table->index(['status', 'eligible_at'], 'aleefshop_reward_due_idx');
                $table->index(['store_id', 'status'], 'aleefshop_reward_store_idx');
                $table->index(['vendor_id', 'status'], 'aleefshop_reward_vendor_idx');
                $table->index(['customer_id', 'status'], 'aleefshop_reward_customer_idx');
            });
        }

        if (! Schema::hasTable('aleefshop_order_reward_entries')) {
            Schema::create('aleefshop_order_reward_entries', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('settlement_id');
                $table->string('reward_key', 64);
                $table->string('beneficiary_type', 32)->nullable();
                $table->unsignedBigInteger('beneficiary_id')->nullable();
                $table->string('entry_kind', 16); // money | points
                $table->decimal('amount', 18, 4)->default(0);
                $table->decimal('points', 18, 4)->default(0);
                $table->char('currency_code', 3)->nullable();
                $table->string('status', 24)->default('pending');
                $table->string('ledger_table', 80)->nullable();
                $table->unsignedBigInteger('ledger_id')->nullable();
                $table->string('idempotency_key', 160)->unique();
                $table->json('payload')->nullable();
                $table->timestamp('released_at')->nullable();
                $table->timestamp('reversed_at')->nullable();
                $table->timestamps();
                $table->foreign('settlement_id', 'aleefshop_reward_entry_settlement_fk')
                    ->references('id')->on('aleefshop_order_reward_settlements')->cascadeOnDelete();
                $table->index(['settlement_id', 'status'], 'aleefshop_reward_entry_status_idx');
                $table->index(['reward_key', 'beneficiary_type', 'beneficiary_id'], 'aleefshop_reward_beneficiary_idx');
                $table->index(['ledger_table', 'ledger_id'], 'aleefshop_reward_legacy_ledger_idx');
            });
        }

        if (! Schema::hasTable('aleefshop_order_reward_holds')) {
            Schema::create('aleefshop_order_reward_holds', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('settlement_id');
                $table->string('held_by_type', 24); // admin | vendor
                $table->unsignedBigInteger('held_by_id');
                $table->text('reason');
                $table->boolean('is_active')->default(true);
                $table->timestamp('held_at');
                $table->string('released_by_type', 24)->nullable();
                $table->unsignedBigInteger('released_by_id')->nullable();
                $table->timestamp('released_at')->nullable();
                $table->text('release_reason')->nullable();
                $table->timestamps();
                $table->foreign('settlement_id', 'aleefshop_reward_hold_settlement_fk')
                    ->references('id')->on('aleefshop_order_reward_settlements')->cascadeOnDelete();
                $table->index(['settlement_id', 'is_active'], 'aleefshop_reward_active_hold_idx');
                $table->index(['held_by_type', 'held_by_id'], 'aleefshop_reward_hold_actor_idx');
            });
        }

        if (! Schema::hasTable('aleefshop_order_reward_events')) {
            Schema::create('aleefshop_order_reward_events', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('settlement_id');
                $table->string('event_key', 48);
                $table->string('status_from', 24)->nullable();
                $table->string('status_to', 24)->nullable();
                $table->string('actor_type', 24)->default('system');
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->text('reason')->nullable();
                $table->json('event_snapshot')->nullable();
                $table->timestamp('occurred_at');
                $table->foreign('settlement_id', 'aleefshop_reward_event_settlement_fk')
                    ->references('id')->on('aleefshop_order_reward_settlements')->cascadeOnDelete();
                $table->index(['settlement_id', 'occurred_at'], 'aleefshop_reward_event_history_idx');
            });
        }

        if (! Schema::hasTable('aleefshop_order_reward_notifications')) {
            Schema::create('aleefshop_order_reward_notifications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('settlement_id');
                $table->string('recipient_type', 24);
                $table->unsignedBigInteger('recipient_id');
                $table->string('event_key', 48);
                $table->string('channel', 24)->default('in_app');
                $table->json('payload')->nullable();
                $table->string('status', 16)->default('pending');
                $table->unsignedSmallInteger('attempts')->default(0);
                $table->timestamp('sent_at')->nullable();
                $table->text('last_error')->nullable();
                $table->timestamps();
                $table->foreign('settlement_id', 'aleefshop_reward_notice_settlement_fk')
                    ->references('id')->on('aleefshop_order_reward_settlements')->cascadeOnDelete();
                $table->index(['status', 'created_at'], 'aleefshop_reward_notice_queue_idx');
                $table->index(['recipient_type', 'recipient_id'], 'aleefshop_reward_notice_recipient_idx');
            });
        }
    }

    public function down(): void
    {
        // Preserve reward, hold and audit history. Disable the feature in policy instead.
    }
};
