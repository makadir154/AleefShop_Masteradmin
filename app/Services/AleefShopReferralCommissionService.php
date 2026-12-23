<?php

declare(strict_types=1);

namespace App\\Services;

use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Str;
use Illuminate\\Validation\\ValidationException;
use RuntimeException;

class AleefShopReferralCommissionService
{
    public function createInviteCode(string $referrerType, int $referrerId, string $channel = 'invite'): string
    {
        $this->assertParty($referrerType, $referrerId);
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $code = strtoupper(Str::random(10));
            try {
                DB::table('am_referral_attributions')->insert([
                    'referral_code' => $code,
                    'referrer_type' => $referrerType,
                    'referrer_id' => $referrerId,
                    'channel' => $channel,
                    'status' => 'pending',
                    'source_key' => 'invite-code:'.$referrerType.':'.$referrerId.':'.$code,
                    'attribution_snapshot' => json_encode(['created_via' => 'aleefshop_invitation'], JSON_THROW_ON_ERROR),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                return $code;
            } catch (\\Illuminate\\Database\\QueryException $exception) {
                if ($attempt === 4) throw $exception;
            }
        }
        throw new RuntimeException('Unable to create a unique invitation code.');
    }

    public function attributeInvite(string $code, string $inviteeType, int $inviteeId, string $sourceKey, array $context = []): object
    {
        $this->assertParty($inviteeType, $inviteeId);
        $sourceKey = trim($sourceKey);
        if ($sourceKey === '') {
            throw ValidationException::withMessages(['source_key' => 'A stable registration/order source key is required.']);
        }
        $invite = DB::table('am_referral_attributions')->where('referral_code', strtoupper(trim($code)))->first();
        if (! $invite) {
            throw new RuntimeException('Invitation code was not found.');
        }
        if ($invite->referrer_type === $inviteeType && (int) $invite->referrer_id === $inviteeId) {
            throw new RuntimeException('Self-referral is not allowed.');
        }

        DB::table('am_referral_attributions')->insertOrIgnore([
            'referral_code' => $invite->referral_code,
            'referrer_type' => $invite->referrer_type, 'referrer_id' => $invite->referrer_id,
            'invitee_type' => $inviteeType, 'invitee_id' => $inviteeId,
            'channel' => $invite->channel, 'status' => 'registered',
            'country_id' => $context['country_id'] ?? null,
            'country_code' => isset($context['country_code']) ? strtoupper($context['country_code']) : null,
            'currency_code' => isset($context['currency_code']) ? strtoupper($context['currency_code']) : null,
            'source_key' => $sourceKey,
            'registered_at' => now(),
            'attribution_snapshot' => json_encode($context, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return DB::table('am_referral_attributions')->where('source_key', $sourceKey)->first();
    }

    public function qualifyInvite(string $sourceKey, string $qualificationEventKey, array $snapshot = []): object
    {
        return DB::transaction(function () use ($sourceKey, $qualificationEventKey, $snapshot) {
            $invite = DB::table('am_referral_attributions')->where('source_key', $sourceKey)->lockForUpdate()->first();
            if (! $invite) throw new RuntimeException('Referral attribution was not found.');
            if ($invite->status === 'qualified') return $invite;
            if ($invite->status === 'rejected') throw new RuntimeException('Rejected referral attribution cannot be qualified.');
            DB::table('am_referral_attributions')->where('id', $invite->id)->update([
                'status' => 'qualified', 'qualified_at' => now(),
                'attribution_snapshot' => json_encode([
                    'previous' => $invite->attribution_snapshot ? json_decode($invite->attribution_snapshot, true) : [],
                    'qualification_event_key' => $qualificationEventKey,
                    'qualification' => $snapshot,
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'updated_at' => now(),
            ]);
            return DB::table('am_referral_attributions')->where('id', $invite->id)->first();
        });
    }

    public function recordFromPublishedRule(
        int $ruleVersionId, string $sourceType, int $sourceId, float $baseAmount,
        string $currencyCode, array $uplines, ?int $countryId = null,
        ?string $countryCode = null, ?\\DateTimeInterface $eligibleAt = null
    ): array {
        $rule = DB::table('am_commission_rule_versions')
            ->where('id', $ruleVersionId)->where('status', 'published')
            ->whereNotNull('published_at')->where('effective_at', '<=', now())->first();
        if (! $rule) throw new RuntimeException('Only an effective published commission rule can create income entries.');
        $config = json_decode((string) $rule->commission_config, true) ?: [];
        $rates = $config['level_rates'] ?? [];
        $maximum = min(10, max(1, (int) $rule->max_levels));
        return $this->recordTenLevelCommission(
            $sourceType, $sourceId, $rule->commission_type, $baseAmount, $currencyCode,
            array_slice($rates, 0, $maximum, true), array_slice($uplines, 0, $maximum),
            $ruleVersionId, $countryId, $countryCode, $eligibleAt
        );
    }

    /**
     * Record up to ten distinct upline beneficiaries as pending commission
     * entries. The caller must resolve the chain server-side from the
     * authoritative sponsor/referral graph; no client-provided uplines.
     */
    public function recordTenLevelCommission(
        string $sourceType,
        int $sourceId,
        string $commissionType,
        float $baseAmount,
        string $currencyCode,
        array $levelRates,
        array $uplines,
        ?int $ruleVersionId = null,
        ?int $countryId = null,
        ?string $countryCode = null,
        ?\\DateTimeInterface $eligibleAt = null
    ): array {
        if ($sourceId < 1 || $baseAmount <= 0 || ! preg_match('/^[A-Z]{3}$/', strtoupper($currencyCode))) {
            throw ValidationException::withMessages(['commission' => 'A valid source, positive base amount and ISO currency are required.']);
        }
        if (count($uplines) > 10 || count($levelRates) > 10) {
            throw ValidationException::withMessages(['levels' => 'The commission engine supports a maximum of ten levels.']);
        }
        $totalRate = array_sum(array_map('floatval', array_values($levelRates)));
        if ($totalRate > 100.0000) {
            throw ValidationException::withMessages(['level_rates' => 'Combined ten-level commission rates cannot exceed 100%.']);
        }
        $seen = [];
        $created = [];
        foreach (array_values($uplines) as $index => $upline) {
            $level = $index + 1;
            $beneficiaryType = (string) ($upline['type'] ?? '');
            $beneficiaryId = (int) ($upline['id'] ?? 0);
            if (! in_array($beneficiaryType, ['customer', 'seller', 'vendor', 'affiliate', 'reseller', 'leader'], true) || $beneficiaryId < 1) {
                continue;
            }
            $unique = $beneficiaryType.':'.$beneficiaryId;
            if (isset($seen[$unique])) {
                continue; // a cyclic/duplicated sponsor graph cannot pay twice
            }
            $seen[$unique] = true;
            $rate = (float) ($levelRates[$level] ?? $levelRates[(string) $level] ?? 0);
            if ($rate <= 0) continue;
            if ($rate > 100) {
                throw ValidationException::withMessages(['level_rates' => 'A level commission rate cannot exceed 100%.']);
            }
            $amount = round($baseAmount * $rate / 100, 4);
            if ($amount <= 0) continue;
            $key = implode(':', ['commission', $sourceType, $sourceId, $commissionType, 'L'.$level, $beneficiaryType, $beneficiaryId, 'v'.($ruleVersionId ?? 0)]);
            DB::table('am_commission_ledger_entries')->insertOrIgnore([
                'commission_rule_version_id' => $ruleVersionId,
                'source_type' => $sourceType, 'source_id' => $sourceId,
                'commission_type' => $commissionType, 'level' => $level,
                'beneficiary_type' => $beneficiaryType, 'beneficiary_id' => $beneficiaryId,
                'base_amount' => round($baseAmount, 4), 'rate_percent' => $rate,
                'commission_amount' => $amount, 'currency_code' => strtoupper($currencyCode),
                'country_id' => $countryId, 'country_code' => $countryCode ? strtoupper($countryCode) : null,
                'status' => 'pending', 'idempotency_key' => $key,
                'upline_snapshot' => json_encode(['level' => $level, 'upline' => $upline], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'eligible_at' => $eligibleAt,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $created[] = $key;
        }
        return $created;
    }

    private function assertParty(string $type, int $id): void
    {
        if (! in_array($type, ['customer', 'seller', 'vendor', 'affiliate', 'reseller', 'leader'], true) || $id < 1) {
            throw new RuntimeException('Invalid referral party.');
        }
    }
}
