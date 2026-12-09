<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ScopePolicyResolver
{
    /**
     * Scopes are supplied in authority order. Geography and business topology
     * are associations; Module is not a geographic parent.
     */
    public function resolve(string $capabilityKey, array $scopes): array
    {
        if (! app(MasterCapabilityRegistry::class)->isAvailable($capabilityKey)) {
            return ['allowed' => false, 'reason' => 'capability_not_registered_or_retired', 'matched_scope' => null];
        }

        $matched = [];
        foreach ($scopes as $scope) {
            if (! isset($scope['type'], $scope['id'])) {
                continue;
            }

            $type = (string) $scope['type'];
            $id = (int) $scope['id'];
            $policy = null;

            // New versioned scope policy history.
            if (Schema::hasTable('platform_scope_policies')) {
                $policy = DB::table('platform_scope_policies')
                    ->where('scope_type', $type)
                    ->where('scope_id', $id)
                    ->where('capability_key', $capabilityKey)
                    ->where(function ($query) {
                        $query->whereNull('effective_at')->orWhere('effective_at', '<=', now());
                    })
                    ->orderByDesc('version')
                    ->first();
            }

            // Bridge the existing Global/Country/Zone controls into the same
            // resolver so the current Super Admin switch remains authoritative.
            $legacy = null;
            if (Schema::hasTable('platform_feature_controls') && in_array($type, ['global', 'country', 'zone'], true)) {
                $legacy = DB::table('platform_feature_controls')
                    ->where('scope_type', $type)
                    ->where('scope_id', $id)
                    ->where('capability_key', $capabilityKey)
                    ->first();
            }

            foreach ([
                $policy ? ['source' => 'scope_policy', 'enabled' => (bool) $policy->is_enabled, 'version' => (int) $policy->version] : null,
                $legacy ? ['source' => 'platform_feature_controls', 'enabled' => (bool) $legacy->is_enabled, 'version' => (int) ($legacy->version ?? 1)] : null,
            ] as $decision) {
                if (! $decision) {
                    continue;
                }

                $entry = [
                    'scope_type' => $type,
                    'scope_id' => $id,
                    'source' => $decision['source'],
                    'is_enabled' => $decision['enabled'],
                    'version' => $decision['version'],
                ];
                $matched[] = $entry;

                // Explicit deny at any applicable level is final. A child
                // enable cannot re-open a capability denied by its parent.
                if (! $decision['enabled']) {
                    return [
                        'allowed' => false,
                        'reason' => 'denied_by_scope_policy',
                        'matched_scope' => $entry,
                        'evaluated' => $matched,
                    ];
                }
            }
        }

        return [
            'allowed' => true,
            'reason' => 'all_applicable_scope_policies_allow',
            'matched_scope' => $matched ? end($matched) : null,
            'evaluated' => $matched,
        ];
    }

    public function set(
        string $scopeType,
        int $scopeId,
        string $capabilityKey,
        bool $enabled,
        ?int $actorId = null,
        ?string $reason = null,
        ?\DateTimeInterface $effectiveAt = null
    ): void {
        if (! app(MasterCapabilityRegistry::class)->find($capabilityKey)) {
            throw new \InvalidArgumentException('Unknown capability: '.$capabilityKey);
        }
        if (! Schema::hasTable('platform_scope_policies')) {
            throw new \RuntimeException('Run the AleefShop scope policy migration first.');
        }

        DB::transaction(function () use ($scopeType, $scopeId, $capabilityKey, $enabled, $actorId, $reason, $effectiveAt) {
            $current = DB::table('platform_scope_policies')
                ->where('scope_type', $scopeType)
                ->where('scope_id', $scopeId)
                ->where('capability_key', $capabilityKey)
                ->lockForUpdate()
                ->orderByDesc('version')
                ->first();

            DB::table('platform_scope_policies')->insert([
                'scope_type' => $scopeType,
                'scope_id' => $scopeId,
                'capability_key' => $capabilityKey,
                'is_enabled' => $enabled,
                'version' => $current ? ((int) $current->version + 1) : 1,
                'changed_by' => $actorId,
                'reason' => $reason,
                'effective_at' => $effectiveAt,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }
}
