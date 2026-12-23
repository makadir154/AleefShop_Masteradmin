<?php

declare(strict_types=1);

namespace Tests\\Feature;

use App\\Services\\AleefShopReferralCommissionService;
use Illuminate\\Foundation\\Testing\\DatabaseTransactions;
use Illuminate\\Support\\Facades\\DB;
use Tests\\TestCase;

class AleefShopReferralCommissionServiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_one_invitation_code_can_attribute_multiple_invitees_idempotently(): void
    {
        $service = app(AleefShopReferralCommissionService::class);
        $code = $service->createInviteCode('customer', 3001);
        $first = $service->attributeInvite($code, 'customer', 3002, 'registration:3002', ['country_code' => 'BD', 'currency_code' => 'BDT']);
        $again = $service->attributeInvite($code, 'customer', 3002, 'registration:3002', ['country_code' => 'BD', 'currency_code' => 'BDT']);
        $second = $service->attributeInvite($code, 'customer', 3003, 'registration:3003', ['country_code' => 'AE', 'currency_code' => 'AED']);

        $this->assertSame((int) $first->id, (int) $again->id);
        $this->assertNotSame((int) $first->id, (int) $second->id);
        $this->assertSame(2, DB::table('am_referral_attributions')->where('referral_code', $code)->whereNotNull('invitee_id')->count());
    }

    public function test_ten_level_commission_is_pending_and_idempotent(): void
    {
        $service = app(AleefShopReferralCommissionService::class);
        $uplines = [];
        $rates = [];
        for ($level = 1; $level <= 10; $level++) {
            $uplines[] = ['type' => 'affiliate', 'id' => 9000 + $level];
            $rates[$level] = 1.0;
        }
        $keys = $service->recordTenLevelCommission('order', 777001, 'leadership_commission', 1000, 'AED', $rates, $uplines, 7, 2, 'AE', now()->addDays(7));
        $again = $service->recordTenLevelCommission('order', 777001, 'leadership_commission', 1000, 'AED', $rates, $uplines, 7, 2, 'AE', now()->addDays(7));

        $this->assertCount(10, $keys);
        $this->assertCount(10, $again);
        $this->assertSame(10, DB::table('am_commission_ledger_entries')->where('source_id', 777001)->count());
        $this->assertSame(10, DB::table('am_commission_ledger_entries')->where('source_id', 777001)->where('status', 'pending')->count());
        $this->assertEquals(100.0, (float) DB::table('am_commission_ledger_entries')->where('source_id', 777001)->sum('commission_amount'));
    }
}
