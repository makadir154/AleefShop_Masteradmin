<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\OrderRewardSettlementService;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OrderRewardSettlementServiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_vendor_hold_blocks_release_after_the_seven_day_window(): void
    {
        $settlementId = $this->createSettlement('order', 880001, now()->subDay());

        $service = app(OrderRewardSettlementService::class);
        $service->hold('order', 880001, 'vendor', 77, 'Customer refund investigation');

        $row = DB::table('aleefshop_order_reward_settlements')->where('id', $settlementId)->first();
        $this->assertSame('held', $row->status);
        $this->assertFalse($service->settle('order', 880001));
        $this->assertNull(DB::table('aleefshop_order_reward_settlements')->where('id', $settlementId)->value('released_at'));
        $this->assertDatabaseHas('aleefshop_order_reward_holds', [
            'settlement_id' => $settlementId,
            'held_by_type' => 'vendor',
            'held_by_id' => 77,
            'is_active' => 1,
        ]);
    }

    public function test_master_admin_can_release_vendor_hold_but_timer_is_still_checked(): void
    {
        $settlementId = $this->createSettlement('pos_sale', 880002, now()->addDay());
        $service = app(OrderRewardSettlementService::class);
        $service->hold('pos_sale', 880002, 'vendor', 78, 'Check replacement product');
        $service->releaseHold('pos_sale', 880002, 'admin', 1, 'Replacement investigation closed');

        $this->assertSame('pending', DB::table('aleefshop_order_reward_settlements')->where('id', $settlementId)->value('status'));
        $this->assertDatabaseHas('aleefshop_order_reward_holds', [
            'settlement_id' => $settlementId,
            'held_by_type' => 'vendor',
            'is_active' => 0,
            'released_by_type' => 'admin',
            'released_by_id' => 1,
        ]);

        // The seven-day eligibility date is still in the future.
        $this->assertFalse($service->settle('pos_sale', 880002));
        $this->assertNull(DB::table('aleefshop_order_reward_settlements')->where('id', $settlementId)->value('released_at'));
    }

    public function test_manual_hold_can_skip_automatic_customer_notification(): void
    {
        $settlementId = $this->createSettlement('order', 880004, now()->addDays(7));
        DB::table('aleefshop_order_reward_settlements')->where('id', $settlementId)->update(['customer_id' => 70004]);

        app(OrderRewardSettlementService::class)->hold(
            'order',
            880004,
            'vendor',
            80,
            'Manual customer contact will be made by support',
            false
        );

        $this->assertDatabaseMissing('aleefshop_order_reward_notifications', [
            'settlement_id' => $settlementId,
            'recipient_id' => 70004,
            'event_key' => 'reward_settlement_held',
        ]);
        $this->assertSame('held', DB::table('aleefshop_order_reward_settlements')->where('id', $settlementId)->value('status'));
    }

    public function test_manual_hold_queues_customer_notification_by_default(): void
    {
        Queue::fake();
        $settlementId = $this->createSettlement('order', 880005, now()->addDays(7));
        DB::table('aleefshop_order_reward_settlements')->where('id', $settlementId)->update(['customer_id' => 70005]);

        app(OrderRewardSettlementService::class)->hold('order', 880005, 'admin', 1, 'Order requires manual quality review');

        $this->assertDatabaseHas('aleefshop_order_reward_notifications', [
            'settlement_id' => $settlementId,
            'recipient_id' => 70005,
            'event_key' => 'reward_settlement_held',
            'status' => 'pending',
        ]);
    }

    public function test_admin_or_vendor_can_queue_an_audited_manual_customer_notification(): void
    {
        Queue::fake();
        $settlementId = $this->createSettlement('order', 880006, now()->addDays(7));
        DB::table('aleefshop_order_reward_settlements')->where('id', $settlementId)->update(['customer_id' => 70006]);

        app(OrderRewardSettlementService::class)->notifyCustomer(
            'order',
            880006,
            'vendor',
            81,
            'We are reviewing the replacement request and will update you shortly.'
        );

        $this->assertDatabaseHas('aleefshop_order_reward_notifications', [
            'settlement_id' => $settlementId,
            'recipient_id' => 70006,
            'event_key' => 'reward_settlement_manual_notice',
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('aleefshop_order_reward_events', [
            'settlement_id' => $settlementId,
            'event_key' => 'manual_customer_notice',
            'actor_type' => 'vendor',
            'actor_id' => 81,
        ]);
    }

    public function test_all_current_order_linked_legacy_reward_types_are_captured_as_separate_pending_entries(): void
    {
        $orderId = 880007;
        $settlementId = $this->createSettlement('order', $orderId, now()->addDays(7));

        $beneficiaries = User::factory()->count(5)->create();
        $types = [
            'shopping_rewards' => (int) $beneficiaries[0]->id,
            'cashback_reward' => (int) $beneficiaries[1]->id,
            'product_affiliate' => (int) $beneficiaries[2]->id,
            'purchase_refer' => (int) $beneficiaries[3]->id,
            'store_refer_earn' => (int) $beneficiaries[4]->id,
        ];

        foreach ($types as $type => $userId) {
            DB::table('loyalty_point_transactions')->insert([
                'user_id' => $userId,
                'transaction_id' => (string) \Illuminate\Support\Str::uuid(),
                'credit' => 20,
                'debit' => 0,
                'balance' => 0,
                'reference' => $type,
                'transaction_type' => $type,
                'currency_code' => 'AED',
                'exchange_rate' => 1,
                'status' => 0,
                'payload' => json_encode(['order_id' => $orderId, 'store_id' => 1]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $service = app(OrderRewardSettlementService::class);
        $capture = new \ReflectionMethod($service, 'captureLegacyOrderEntries');
        $capture->setAccessible(true);
        $capture->invoke($service, $settlementId, $orderId);

        $this->assertDatabaseHas('aleefshop_order_reward_entries', [
            'settlement_id' => $settlementId,
            'reward_key' => 'customer_loyalty_points',
            'beneficiary_type' => 'customer',
            'beneficiary_id' => (int) $beneficiaries[0]->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('aleefshop_order_reward_entries', [
            'settlement_id' => $settlementId,
            'reward_key' => 'pro_progression_points',
            'beneficiary_type' => 'customer',
            'beneficiary_id' => (int) $beneficiaries[0]->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('aleefshop_order_reward_entries', [
            'settlement_id' => $settlementId,
            'reward_key' => 'cashback_reward_points',
            'beneficiary_id' => (int) $beneficiaries[1]->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('aleefshop_order_reward_entries', [
            'settlement_id' => $settlementId,
            'reward_key' => 'affiliate_commission_points',
            'beneficiary_type' => 'affiliate',
            'beneficiary_id' => (int) $beneficiaries[2]->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('aleefshop_order_reward_entries', [
            'settlement_id' => $settlementId,
            'reward_key' => 'reseller_referral_points',
            'beneficiary_type' => 'reseller',
            'beneficiary_id' => (int) $beneficiaries[3]->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('aleefshop_order_reward_entries', [
            'settlement_id' => $settlementId,
            'reward_key' => 'store_referral_incentive_points',
            'beneficiary_type' => 'store_referrer',
            'beneficiary_id' => (int) $beneficiaries[4]->id,
            'status' => 'pending',
        ]);
    }

    public function test_pending_entries_are_reversed_without_becoming_wallet_credits(): void
    {
        $settlementId = $this->createSettlement('pos_sale', 880003, now()->addDays(7));
        DB::table('aleefshop_order_reward_entries')->insert([
            'settlement_id' => $settlementId,
            'reward_key' => 'customer_loyalty_points',
            'beneficiary_type' => 'customer',
            'beneficiary_id' => 9999,
            'entry_kind' => 'points',
            'amount' => 0,
            'points' => 125,
            'status' => 'pending',
            'idempotency_key' => 'test:pos-sale:880003:loyalty',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(OrderRewardSettlementService::class)->reverse('pos_sale', 880003, 'vendor', 79, 'POS sale voided');

        $this->assertSame('reversed', DB::table('aleefshop_order_reward_settlements')->where('id', $settlementId)->value('status'));
        $this->assertSame('reversed', DB::table('aleefshop_order_reward_entries')->where('settlement_id', $settlementId)->value('status'));
        $this->assertDatabaseHas('aleefshop_order_reward_events', [
            'settlement_id' => $settlementId,
            'event_key' => 'settlement_reversed',
        ]);
    }

    private function createSettlement(string $sourceType, int $sourceId, $eligibleAt): int
    {
        return (int) DB::table('aleefshop_order_reward_settlements')->insertGetId([
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'store_id' => 1,
            'status' => 'pending',
            'completed_at' => \\Illuminate\\Support\\Carbon::parse($eligibleAt)->subDays(7),
            'fully_paid_at' => \\Illuminate\\Support\\Carbon::parse($eligibleAt)->subDays(7),
            'eligible_at' => $eligibleAt,
            'source_snapshot' => json_encode(['test' => true]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
