<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerFeaturePolicyResolver
{
    private const PRECEDENCE = ['user' => 1, 'rank' => 2, 'country' => 3, 'global' => 4];

    /**
     * Resolve a customer-facing feature without treating KYC as universally mandatory.
     * Explicit user rules override rank, country and global defaults.
     */
    public function resolve(string $featureKey, object $user, ?int $countryId = null, ?string $rankKey = null): array
    {
        $default = ['feature_key' => $featureKey, 'enabled' => true, 'required' => false,
            'source' => 'system_default', 'scope_type' => null, 'scope_id' => null, 'configuration' => []];

        if (! Schema::hasTable('customer_feature_policies')) {
            return $default;
        }

        $scopes = [
            ['scope_type' => 'global', 'scope_id' => 0],
            ['scope_type' => 'country', 'scope_id' => (int) $countryId],
            ['scope_type' => 'rank', 'scope_id' => null, 'rank_key' => $rankKey],
            ['scope_type' => 'user', 'scope_id' => (int) $user->id],
        ];

        $matches = [];
        foreach ($scopes as $scope) {
            if ($scope['scope_type'] === 'country' && $scope['scope_id'] < 1) continue;
            if ($scope['scope_type'] === 'rank' && ! $rankKey) continue;
            $query = DB::table('customer_feature_policies')
                ->where('feature_key', $featureKey)
                ->where('scope_type', $scope['scope_type'])
                ->where(function ($q) {
                    $q->whereNull('effective_at')->orWhere('effective_at', '<=', now());
                });
            if ($scope['scope_type'] === 'rank') {
                $query->where('rank_key', $rankKey);
            } else {
                $query->where('scope_id', $scope['scope_id']);
            }
            $row = $query->orderByDesc('version')->orderByDesc('id')->first();
            if ($row) $matches[] = $row;
        }

        if (! $matches) return $default;
        usort($matches, fn ($a, $b) => self::PRECEDENCE[$a->scope_type] <=> self::PRECEDENCE[$b->scope_type]);
        $row = $matches[0];

        return [
            'feature_key' => $featureKey,
            'enabled' => (bool) $row->is_enabled,
            'required' => (bool) $row->is_required,
            'source' => 'customer_feature_policies',
            'scope_type' => $row->scope_type,
            'scope_id' => $row->scope_id,
            'configuration' => json_decode((string) $row->configuration, true) ?: [],
            'version' => (int) $row->version,
        ];
    }
}
