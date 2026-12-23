<?php

declare(strict_types=1);

namespace Tests\\Feature;

use App\\Services\\AleefShopRewardLedgerService;
use Illuminate\\Foundation\\Testing\\DatabaseTransactions;
use Illuminate\\Support\\Facades\\DB;
use Tests\\TestCase;

class AleefShopRewardLedgerServiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_legacy_settlement_entry_is_mirrored_once_without_wallet_posting(): void
    {
        $settlementId = DB::table('aleefshop_order_reward_settlements')->insertGetId([
            'source_type' => 'order', 'source_id' => 998001, 'store_id' => 1,
            'currency_code' => 'AED', 'status' => 'pending',
            'completed_at' => now()->subDays(8), 'fully_paid_at' => now()->subDays(8),
            'eligible_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $entryId = DB::table('aleefshop_order_reward_entries')->insertGetId([
            'settlement_id' => $settlementId, 'reward_key' => 'customer_loyalty_points',
            'beneficiary_type' => 'customer', 'beneficiary_id' => 998,
            'entry_kind' => 'points', 'amount' => 0, 'points' => 120,
            'currency_code' => 'AED', 'status' => 'pending',
            'idempotency_key' => 'legacy-test:998001:loyalty',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $service = app(AleefShopRewardLedgerService::class);
        $service->syncLegacySettlement($settlementId);
        $service->syncLegacySettlement($settlementId);

        $this->assertSame(1, DB::table('am_reward_ledger_entries')->where('legacy_entry_id', $entryId)->count());
        $this->assertSame('pending', DB::table('am_reward_ledger_entries')->where('legacy_entry_id', $entryId)->value('status'));
        $this->assertSame(1, DB::table('am_reward_source_mappings')->where('legacy_id', $entryId)->count());
    }
}
