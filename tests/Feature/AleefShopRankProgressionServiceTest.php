<?php

declare(strict_types=1);

namespace Tests\\Feature;

use App\\Services\\AleefShopRankProgressionService;
use Illuminate\\Foundation\\Testing\\DatabaseTransactions;
use Illuminate\\Support\\Facades\\DB;
use Tests\\TestCase;

class AleefShopRankProgressionServiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_qualified_subject_enters_verification_then_separate_approval(): void
    {
        $rankId = DB::table('am_rank_definitions')->insertGetId([
            'rank_key' => 'test_rank_seller_'.uniqid(), 'rank_order' => 999,
            'rank_group' => 'seller', 'name' => json_encode(['en' => 'Test Seller Rank']),
            'is_enabled' => 1, 'status' => 'published', 'version' => 1,
            'effective_at' => now()->subMinute(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('am_rank_requirement_versions')->insert([
            'rank_definition_id' => $rankId, 'version' => 1, 'status' => 'published',
            'requirements' => json_encode([
                ['metric' => 'completed_orders', 'operator' => '>=', 'target' => 10, 'weight' => 1],
                ['metric' => 'net_sales', 'operator' => '>=', 'target' => 1000, 'weight' => 1],
            ]),
            'evaluation_mode' => 'all_required', 'allow_manual_override' => 0,
            'effective_at' => now()->subMinute(), 'created_by' => 1,
            'change_reason' => 'Test rank requirements', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $currentRankId = (int) DB::table('am_rank_definitions')->where('rank_key', 'seller_global_director')->value('id');
        DB::table('am_rank_history')->insert([
            'subject_type' => 'seller', 'subject_id' => 987654,
            'to_rank_id' => $currentRankId, 'change_type' => 'manual', 'status' => 'approved',
            'qualification_snapshot' => json_encode(['baseline' => true]),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $service = app(AleefShopRankProgressionService::class);
        $snapshot = $service->evaluate('seller', 987654, ['completed_orders' => 12, 'net_sales' => 1250], 'test:seller:987654');

        $this->assertSame('eligible_for_verification', $snapshot->evaluation_status);
        $history = DB::table('am_rank_history')->where('subject_type', 'seller')->where('subject_id', 987654)->where('to_rank_id', $rankId)->first();
        $this->assertNotNull($history);
        $this->assertSame('pending_verification', $history->status);

        $service->verify((int) $history->id, 5001, 'Verified seller metrics against source records');
        $verified = DB::table('am_rank_history')->where('id', $history->id)->first();
        $this->assertSame('verified', $verified->status);

        $service->approve((int) $history->id, 5002, 'Approved after independent verification');
        $approved = DB::table('am_rank_history')->where('id', $history->id)->first();
        $this->assertSame('approved', $approved->status);
        $this->assertSame(5002, (int) $approved->approved_by);
    }

    public function test_rank_approval_cannot_be_done_by_the_verifier(): void
    {
        $historyId = DB::table('am_rank_history')->insertGetId([
            'subject_type' => 'seller', 'subject_id' => 987655, 'to_rank_id' => 1,
            'change_type' => 'automatic', 'status' => 'verified',
            'qualification_snapshot' => json_encode(['verified' => true]),
            'requested_by' => null, 'verified_by' => 5010, 'verified_at' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->expectException(\\RuntimeException::class);
        app(AleefShopRankProgressionService::class)->approve($historyId, 5010, 'Verifier must not approve own verification');
    }
}
