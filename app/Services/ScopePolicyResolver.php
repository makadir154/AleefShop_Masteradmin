<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ScopePolicyResolver
{
    /**
     * Resolve a capability across an explicitly ordered list of applicable
     * scopes. The caller supplies the actual geography/business associations;
     * Module is not treated as a geographic parent.
     *
     * Example scopes:
     * [['type' => 'global', 'id' => 0], ['type' => 'country', 'id' => 4],
     *  ['type' => 'zone', 'id' => 12], ['type' => 'module', 'id' => 2],
     *  ['type' => 'store', 'id' => 88], ['type' => 'branch', 'id' => 9]]
     */
    public function resolve(string $capabilityKey, array $scopes): array
    {
        if (! app(MasterCapabilityRegistry::class)->isAvailable($capabilityKey)) {
            return ['allowed' => false, 'reason' => 'capability_not_registered_or_retired', 'matched_scope' => null];
        }

        if (! Schema::hasTable('platform_scope_policies')) {
            return ['allowed' => false, 'reason' => 'scope_policy_table_missing', 'matched_scope' => null];
        }

        $matched = [];
        foreach ($scopes as $scope) {
            if (! isset($scope['type'], $scope['id'])) {
                continue;
            }

            $row = DB::table('platform_scope_policies')
                ->where('scope_type', (string) $scope['type'])
                ->where('scope_id', (int) $scope['id'])
                ->where('capability_key', $capabilityKey)
                ->where(function ($query) {
                    $query->whereNull('effective_at')->orWhere('effective_at', '<=', now());
                })
                ->orderByDesc('version')
                ->first();

            if (! $row) {
                continue;
            }

            $matched[] = [
                'scope_type' => $row->scope_type,
                'scope_id' => (int) $row->scope_id,
                'is_enabled' => (bool) $row->is_enabled,
                'version' => (int) $row->version,
            ];

            // A child scope can narrow access, never override a parent denial.
            if (! (bool) $row->is_enabled) {
                return [
                    'allowed' => false,
                    'reason' => 'denied_by_scope_policy',
                    'matched_scope' => end($matched),
                    'evaluated' => $matched,
                ];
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
            $query = DB::table('platform_scope_policies')
                ->where('scope_type', $scopeType)
                ->where('scope_id', $scopeId)
                ->where('capability_key', $capabilityKey);
            $current = (clone $query)->lockForUpdate()->orderByDesc('version')->first();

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
