<?php

declare(strict_types=1);

namespace App\\Services;

use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;
use RuntimeException;

class AleefShopRewardLedgerService
{
    /**
     * One-way, idempotent mirror from the existing seven-day settlement
     * envelope. Legacy ledgers remain the posting authority in this phase.
     */
    public function syncLegacySettlement(int $settlementId): int
    {
        if (! Schema::hasTable('aleefshop_order_reward_entries')
            || ! Schema::hasTable('am_reward_ledger_entries')) return 0;

        $settlement = DB::table('aleefshop_order_reward_settlements')->where('id', $settlementId)->first();
        if (! $settlement) throw new RuntimeException('Legacy reward settlement not found.');
        $store = $settlement->store_id ? DB::table('stores')->where('id', $settlement->store_id)->first() : null;
        $countryId = $store && isset($store->country_id) ? (int) $store->country_id : null;
        $countryCode = null;
        if ($countryId && Schema::hasTable('countries')) {
            $countryCode = DB::table('countries')->where('id', $countryId)->value('iso2');
        }

        $rows = DB::table('aleefshop_order_reward_entries')->where('settlement_id', $settlementId)->orderBy('id')->get();
        $synced = 0;
        foreach ($rows as $entry) {
            $isMoney = (string) $entry->entry_kind === 'money';
            $rewardKey = (string) $entry->reward_key;
            $assetType = $isMoney ? 'money' : (
                str_contains($rewardKey, 'progression') || str_contains($rewardKey, 'pro_') ? 'progression_points' :
                (str_contains($rewardKey, 'loyalty') || str_contains($rewardKey, 'shopping') ? 'redeemable_points' : 'action_points')
            );
            $assetCode = strtoupper(preg_replace('/[^A-Za-z0-9_]/', '_', $rewardKey));
            $idempotency = 'legacy-order-reward-entry:'.(int) $entry->id;
            $status = match ((string) $entry->status) {
                'released' => 'released', 'reversed' => 'reversed', 'held' => 'held', default => 'pending',
            };
            $payload = [
                'legacy_settlement_id' => $settlementId, 'legacy_entry_id' => (int) $entry->id,
                'source_type' => $settlement->source_type, 'source_id' => (int) $settlement->source_id,
                'reward_key' => $rewardKey, 'beneficiary_type' => $entry->beneficiary_type ?: 'unknown',
                'beneficiary_id' => (int) ($entry->beneficiary_id ?: 0),
                'asset_type' => $assetType, 'asset_code' => $assetCode,
                'amount' => $isMoney ? (float) $entry->amount : 0,
                'points' => $isMoney ? 0 : (float) $entry->points,
                'currency_code' => $entry->currency_code ?: $settlement->currency_code,
                'country_id' => $countryId, 'country_code' => $countryCode ? strtoupper($countryCode) : null,
                'store_id' => $settlement->store_id, 'rule_version_id' => null,
                'source_completed_at' => $settlement->completed_at,
                'fully_paid_at' => $settlement->fully_paid_at ?? null,
                'eligible_at' => $settlement->eligible_at,
                'status' => $status, 'idempotency_key' => $idempotency,
                'source_snapshot' => json_encode([
                    'legacy_entry_id' => (int) $entry->id, 'legacy_ledger_table' => $entry->ledger_table,
                    'legacy_ledger_id' => $entry->ledger_id, 'legacy_status' => $entry->status,
                    'legacy_payload' => $entry->payload ? json_decode($entry->payload, true) : null,
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'released_at' => $entry->released_at, 'reversed_at' => $entry->reversed_at,
                'updated_at' => now(),
            ];
            $existing = DB::table('am_reward_ledger_entries')->where('idempotency_key', $idempotency)->first();
            if ($existing) {
                // Never move an already released/reversed canonical entry backwards.
                if (in_array($existing->status, ['released', 'reversed'], true)) continue;
                DB::table('am_reward_ledger_entries')->where('id', $existing->id)->update($payload);
            } else {
                $payload['created_at'] = now();
                DB::table('am_reward_ledger_entries')->insert($payload);
            }
            DB::table('am_reward_source_mappings')->updateOrInsert(
                ['source_type' => $settlement->source_type, 'source_id' => (int) $settlement->source_id,
                 'reward_key' => $rewardKey, 'legacy_table' => 'aleefshop_order_reward_entries', 'legacy_id' => (int) $entry->id],
                ['mapping_status' => 'mapped', 'snapshot' => json_encode(['legacy_entry_id' => (int) $entry->id]),
                 'updated_at' => now(), 'created_at' => now()]
            );
            $synced++;
        }
        return $synced;
    }

    public function markSettlementReleased(int $settlementId): void
    {
        DB::table('am_reward_ledger_entries')->where('legacy_settlement_id', $settlementId)
            ->whereNotIn('status', ['reversed'])->update(['status' => 'released', 'released_at' => now(), 'updated_at' => now()]);
    }

    public function markSettlementReversed(int $settlementId): void
    {
        DB::table('am_reward_ledger_entries')->where('legacy_settlement_id', $settlementId)
            ->whereNotIn('status', ['released'])->update(['status' => 'reversed', 'reversed_at' => now(), 'updated_at' => now()]);
    }
}
