<?php

declare(strict_types=1);

namespace Tests\\Feature;

use App\\Services\\AleefShopRewardRuleService;
use Illuminate\\Foundation\\Testing\\DatabaseTransactions;
use Tests\\TestCase;

class AleefShopRewardRuleServiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_reward_rule_requires_separate_maker_reviewer_and_approver(): void
    {
        $service = app(AleefShopRewardRuleService::class);
        $draft = $service->saveDraft([
            'program_key' => 'customer_loyalty_points',
            'scope_type' => 'global', 'scope_id' => 0,
            'rule_payload' => ['points_per_currency_unit' => 100, 'minimum_redemption_points' => 2000],
            'effective_at' => now()->addMinute(), 'change_reason' => 'Test reward rule governance',
        ], 7101);

        $service->transition((int) $draft->id, 7101, 'submit', 'Submitted for review');
        $this->expectException(\\RuntimeException::class);
        $service->transition((int) $draft->id, 7101, 'review', 'Maker cannot review own rule');
    }

    public function test_published_country_currency_rule_overrides_global_rule(): void
    {
        $service = app(AleefShopRewardRuleService::class);
        $global = $service->saveDraft([
            'program_key' => 'customer_loyalty_points', 'scope_type' => 'global', 'scope_id' => 0,
            'rule_payload' => ['earn_rate_percent' => 1], 'effective_at' => now()->subDay(),
            'change_reason' => 'Global baseline test',
        ], 7201);
        foreach (['submit','review','approve','publish'] as $action) {
            $actor = match ($action) { 'submit' => 7201, 'review' => 7202, 'approve' => 7203, 'publish' => 7204 };
            $service->transition((int) $global->id, $actor, $action, 'Governance test '.$action);
        }
        $country = $service->saveDraft([
            'program_key' => 'customer_loyalty_points', 'scope_type' => 'country', 'scope_id' => 44,
            'country_id' => 44, 'country_code' => 'BD', 'currency_code' => 'BDT',
            'rule_payload' => ['earn_rate_percent' => 1.5], 'effective_at' => now()->subHour(),
            'change_reason' => 'Country override test',
        ], 7301);
        foreach (['submit','review','approve','publish'] as $action) {
            $actor = match ($action) { 'submit' => 7301, 'review' => 7302, 'approve' => 7303, 'publish' => 7304 };
            $service->transition((int) $country->id, $actor, $action, 'Country governance '.$action);
        }

        $resolved = $service->resolve('customer_loyalty_points', [
            ['type' => 'global', 'id' => 0], ['type' => 'country', 'id' => 44],
        ], 'BDT');
        $this->assertNotNull($resolved);
        $this->assertSame((int) $country->id, (int) $resolved->id);
        $this->assertSame(1.5, (float) json_decode($resolved->rule_payload, true)['earn_rate_percent']);
    }
}
