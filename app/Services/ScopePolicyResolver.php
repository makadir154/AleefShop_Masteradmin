<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ScopePolicyResolver
{
    private const ORDER = [
        'global', 'country', 'state', 'city', 'zone', 'module',
        'store', 'branch', 'warehouse', 'cash_counter', 'pos_register',
    ];

    public function resolve(string $capabilityKey, array $scopes): array
    {
        if (! app(MasterCapabilityRegistry::class)->isAvailable($capabilityKey)) {
            return ['allowed' => false, 'reason' => 'capability_not_registered_or_retired', 'matched_scope' => null, 'evaluated' => []];
        }

        $matched = [];
        foreach ($this->orderScopes($scopes) as $scope) {
            $type = (string) $scope['type'];
            $id = (int) $scope['id'];
            $policy = null;
            if (Schema::hasTable('platform_scope_policies')) {
                $policy = DB::table('platform_scope_policies')
                    ->where('scope_type', $type)->where('scope_id', $id)
                    ->where('capability_key', $capabilityKey)
                    ->where(function ($query) {
                        $query->whereNull('effective_at')->orWhere('effective_at', '<=', now());
                    })->orderByDesc('version')->orderByDesc('id')->first();
            }

            // Once a versioned policy is effective it is authoritative. The
            // legacy control is a fallback only for scopes not yet migrated.
            $legacy = ! $policy && Schema::hasTable('platform_feature_controls')
                ? DB::table('platform_feature_controls')->where('scope_type', $type)
                    ->where('scope_id', $id)->where('capability_key', $capabilityKey)->first()
                : null;

            foreach ([
                $policy ? ['source' => 'platform_scope_policies', 'enabled' => (bool) $policy->is_enabled, 'version' => (int) $policy->version] : null,
                $legacy ? ['source' => 'platform_feature_controls', 'enabled' => (bool) $legacy->is_enabled, 'version' => (int) ($legacy->version ?? 1)] : null,
            ] as $decision) {
                if (! $decision) {
                    continue;
                }
                $entry = [
                    'scope_type' => $type, 'scope_id' => $id,
                    'source' => $decision['source'], 'is_enabled' => $decision['enabled'],
                    'version' => $decision['version'],
                ];
                $matched[] = $entry;
                if (! $decision['enabled']) {
                    return ['allowed' => false, 'reason' => 'denied_by_'.$type, 'matched_scope' => $entry, 'evaluated' => $matched];
                }
            }
        }

        foreach ($scopes as $scope) {
            $scopeType = (string) ($scope['type'] ?? '');
            $scopeId = (int) ($scope['id'] ?? 0);
            $masterStatus = $this->masterScopeStatus($scopeType, $scopeId);
            if ($masterStatus === false) {
                return [
                    'allowed' => false,
                    'reason' => $scopeType.'_disabled_in_existing_master',
                    'matched_scope' => [
                        'scope_type' => $scopeType.'_master',
                        'scope_id' => $scopeId,
                        'source' => $scopeType.'_master_status',
                        'is_enabled' => false,
                    ],
                    'evaluated' => $matched,
                ];
            }

            if (($scope['type'] ?? null) === 'module' && Schema::hasTable('modules')) {
                $status = DB::table('modules')->where('id', (int) $scope['id'])->value('status');
                if ($status === null || (string) $status !== '1') {
                    return [
                        'allowed' => false, 'reason' => 'module_disabled_in_existing_module_master',
                        'matched_scope' => ['scope_type' => 'module_master', 'scope_id' => (int) $scope['id'], 'source' => 'modules.status', 'is_enabled' => false],
                        'evaluated' => $matched,
                    ];
                }
            }
        }

        return ['allowed' => true, 'reason' => 'all_applicable_scope_policies_allow', 'matched_scope' => $matched ? end($matched) : null, 'evaluated' => $matched];
    }

    public function resolveForEntity(string $capabilityKey, string $scopeType, int $scopeId): array
    {
        return $this->resolve($capabilityKey, $this->scopesForEntity($scopeType, $scopeId));
    }

    public function scopesForEntity(string $scopeType, int $scopeId): array
    {
        $tables = [
            'country' => 'countries', 'state' => 'states', 'city' => 'cities',
            'zone' => 'zones', 'module' => 'modules', 'store' => 'stores',
            'branch' => 'branches', 'warehouse' => 'warehouses',
            'cash_counter' => 'cash_counters', 'pos_register' => 'pos_registers',
        ];
        if (! isset($tables[$scopeType]) || $scopeId < 1) {
            throw new \InvalidArgumentException('Unsupported scope entity.');
        }
        $table = $tables[$scopeType];
        if (! Schema::hasTable($table)) {
            throw new \RuntimeException("The existing {$table} table is not available.");
        }
        $row = DB::table($table)->where('id', $scopeId)->first();
        if (! $row) {
            throw new \Illuminate\Database\Eloquent\ModelNotFoundException("{$scopeType} scope not found.");
        }

        $context = [];
        if ($scopeType === 'country') {
            $context['country'] = $scopeId;
        } elseif ($scopeType === 'state') {
            $context = ['country' => $row->country_id ?? null, 'state' => $scopeId];
        } elseif ($scopeType === 'city') {
            $context = ['country' => $row->country_id ?? null, 'state' => $row->state_id ?? null, 'city' => $scopeId];
        } elseif ($scopeType === 'zone') {
            $context = ['country' => $row->country ?? null, 'state' => $row->state ?? null, 'city' => $row->city ?? null, 'zone' => $scopeId];
        } elseif ($scopeType === 'module') {
            $context = ['module' => $scopeId];
        } elseif ($scopeType === 'store') {
            $context = $this->storeContext($row) + ['store' => $scopeId];
        } elseif (in_array($scopeType, ['branch', 'warehouse', 'cash_counter', 'pos_register'], true)) {
            $context = $this->locationContext($scopeType, $row, $scopeId);
        }

        $chain = [['type' => 'global', 'id' => 0]];
        foreach (self::ORDER as $type) {
            if ($type !== 'global' && isset($context[$type]) && (int) $context[$type] > 0) {
                $chain[] = ['type' => $type, 'id' => (int) $context[$type]];
            }
        }
        return $chain;
    }

    public function set(string $scopeType, int $scopeId, string $capabilityKey, bool $enabled, ?int $actorId = null, ?string $reason = null, ?\DateTimeInterface $effectiveAt = null): void
    {
        if (! in_array($scopeType, self::ORDER, true)
            || ($scopeType === 'global' && $scopeId !== 0)
            || ($scopeType !== 'global' && $scopeId < 1)) {
            throw ValidationException::withMessages(['scope' => 'Invalid capability policy scope.']);
        }
        if (! app(MasterCapabilityRegistry::class)->isAvailable($capabilityKey)) {
            throw ValidationException::withMessages(['capability' => 'Unknown or retired capability.']);
        }
        if (! Schema::hasTable('platform_scope_policies')) {
            throw new \RuntimeException('Run the platform capability and scope policy migrations first.');
        }

        if ($scopeType !== 'global' && $enabled) {
            $parents = array_values(array_filter(
                $this->scopesForEntity($scopeType, $scopeId),
                fn ($scope) => $scope['type'] !== $scopeType
            ));
            // Module availability is bounded by the existing Module
            // Master status, not by a descendant Module-scope override.
            // The Module-scope policy is a child decision and must not block
            // its Country/Zone parent from changing its own policy.
            if (preg_match('/^module\\.available\\.([1-9][0-9]*)$/', $capabilityKey, $matches)
                && Schema::hasTable('modules')) {
                $moduleStatus = DB::table('modules')->where('id', (int) $matches[1])->value('status');
                if ($moduleStatus === null || (string) $moduleStatus !== '1') {
                    throw ValidationException::withMessages([
                        'enabled' => 'A disabled Module Master cannot be re-enabled by a lower workspace.',
                    ]);
                }
            }
            if ($scopeType === 'module' && Schema::hasTable('modules')) {
                $moduleStatus = DB::table('modules')->where('id', $scopeId)->value('status');
                if ($moduleStatus === null || (string) $moduleStatus !== '1') {
                    throw ValidationException::withMessages([
                        'enabled' => 'A globally disabled module cannot be re-enabled from its own lower-level workspace.',
                    ]);
                }
                // Module.status is the master gate. Do not append the same
                // module scope policy being edited to the parent chain, or a
                // local deny would permanently prevent its own authorized
                // Super Admin from restoring it.
            }
            $parent = $this->resolve($capabilityKey, $parents);
            if (! $parent['allowed']) {
                throw ValidationException::withMessages(['enabled' => 'A higher-level rule disabled this capability. A lower administrator cannot override it.']);
            }
        }

        DB::transaction(function () use ($scopeType, $scopeId, $capabilityKey, $enabled, $actorId, $reason, $effectiveAt) {
            $current = DB::table('platform_scope_policies')->where('scope_type', $scopeType)
                ->where('scope_id', $scopeId)->where('capability_key', $capabilityKey)
                ->orderByDesc('version')->lockForUpdate()->first();
            $version = $current ? (int) $current->version + 1 : 1;
            $now = now();

            DB::table('platform_scope_policies')->insert([
                'scope_type' => $scopeType, 'scope_id' => $scopeId,
                'capability_key' => $capabilityKey, 'is_enabled' => $enabled,
                'version' => $version, 'changed_by' => $actorId, 'reason' => $reason,
                'effective_at' => $effectiveAt, 'created_at' => $now, 'updated_at' => $now,
            ]);

            if (Schema::hasTable('platform_feature_controls')
                && (! $effectiveAt || $effectiveAt <= now())) {
                $legacy = DB::table('platform_feature_controls')->where('scope_type', $scopeType)
                    ->where('scope_id', $scopeId)->where('capability_key', $capabilityKey)->first();
                DB::table('platform_feature_controls')->updateOrInsert(
                    ['scope_type' => $scopeType, 'scope_id' => $scopeId, 'capability_key' => $capabilityKey],
                    [
                        'is_enabled' => $enabled, 'configuration' => null, 'version' => $version,
                        'changed_by' => $actorId, 'changed_at' => $now, 'updated_at' => $now,
                        'created_at' => $legacy?->created_at ?? $now,
                    ]
                );
            }

            if (Schema::hasTable('aleefshop_audit_events')) {
                DB::table('aleefshop_audit_events')->insert([
                    'event_key' => 'platform.scope_policy.changed',
                    'subject_type' => 'platform_scope_policies', 'subject_id' => null,
                    'actor_id' => $actorId, 'actor_type' => 'admin',
                    'before_data' => json_encode(['scope_type' => $scopeType, 'scope_id' => $scopeId, 'capability_key' => $capabilityKey, 'enabled' => $current ? (bool) $current->is_enabled : true]),
                    'after_data' => json_encode(['scope_type' => $scopeType, 'scope_id' => $scopeId, 'capability_key' => $capabilityKey, 'enabled' => $enabled, 'version' => $version]),
                    'reason' => $reason ?: 'Scope capability configuration changed.', 'occurred_at' => $now,
                ]);
            }
        });
    }

    private function storeContext(object $store): array
    {
        $context = [];
        if (! empty($store->country_code) && Schema::hasTable('countries')) {
            $id = DB::table('countries')->where('iso2', strtoupper($store->country_code))->value('id');
            if ($id) {
                $context['country'] = (int) $id;
            }
        }
        if (! empty($store->zone_id)) {
            $context['zone'] = (int) $store->zone_id;
            if (Schema::hasTable('zones')) {
                $zone = DB::table('zones')->where('id', $store->zone_id)->first();
                if ($zone) {
                    $context['country'] = (int) ($zone->country ?? $context['country'] ?? 0);
                    $context['state'] = (int) ($zone->state ?? 0);
                    $context['city'] = (int) ($zone->city ?? 0);
                }
            }
        }
        if (! empty($store->module_id)) {
            $context['module'] = (int) $store->module_id;
        }
        return array_filter($context, fn ($value) => (int) $value > 0);
    }

    private function locationContext(string $scopeType, object $row, int $scopeId): array
    {
        $context = [];
        if (! empty($row->store_id)) {
            $store = DB::table('stores')->where('id', $row->store_id)->first();
            if ($store) {
                $context = $this->storeContext($store) + ['store' => (int) $store->id];
            }
        }
        if ($scopeType === 'branch') {
            foreach (['country_id' => 'country', 'state_id' => 'state', 'city_id' => 'city', 'zone_id' => 'zone'] as $column => $scope) {
                if (! empty($row->{$column})) {
                    $context[$scope] = (int) $row->{$column};
                }
            }
            $context['branch'] = $scopeId;
        } else {
            if (! empty($row->branch_id) && Schema::hasTable('branches')) {
                $branch = DB::table('branches')->where('id', $row->branch_id)->first();
                if ($branch) {
                    $context = array_merge($context, $this->locationContext('branch', $branch, (int) $branch->id));
                }
            }
            if ($scopeType === 'warehouse') {
                $context['warehouse'] = $scopeId;
            } elseif ($scopeType === 'cash_counter') {
                $context['cash_counter'] = $scopeId;
            } elseif ($scopeType === 'pos_register') {
                foreach (['warehouse_id' => 'warehouse', 'cash_counter_id' => 'cash_counter'] as $column => $scope) {
                    if (! empty($row->{$column})) {
                        $context[$scope] = (int) $row->{$column};
                    }
                }
                $context['pos_register'] = $scopeId;
            }
        }
        return $context;
    }


    /**
     * Existing geography masters remain authoritative. A disabled Country,
     * State, City or Zone blocks all descendant workspaces even if no explicit
     * capability override has yet been written for that record.
     */
    private function masterScopeStatus(string $scopeType, int $scopeId): ?bool
    {
        $tables = [
            'country' => 'countries',
            'state' => 'states',
            'city' => 'cities',
            'zone' => 'zones',
            'store' => 'stores',
            'branch' => 'branches',
            'warehouse' => 'warehouses',
            'cash_counter' => 'cash_counters',
            'pos_register' => 'pos_registers',
        ];
        $table = $tables[$scopeType] ?? null;
        if (! $table || $scopeId < 1 || ! Schema::hasTable($table)) {
            return null;
        }

        $row = DB::table($table)->where('id', $scopeId)->first();
        if (! $row) {
            return false;
        }

        // A soft-deleted or deactivated physical location cannot grant a
        // capability merely because an older policy row remains enabled.
        if (Schema::hasColumn($table, 'deleted_at') && ! empty($row->deleted_at)) {
            return false;
        }

        $columns = match ($scopeType) {
            'country' => ['is_active', 'status'],
            'state', 'city' => ['is_active', 'status'],
            'zone' => ['status', 'is_active'],
            'store' => ['status'],
            'branch', 'warehouse', 'cash_counter' => ['is_active'],
            'pos_register' => ['status'],
            default => [],
        };

        $foundStatusColumn = false;
        foreach ($columns as $column) {
            if (! Schema::hasColumn($table, $column)) {
                continue;
            }
            $foundStatusColumn = true;
            $value = $row->{$column};
            if ($value === null || ! in_array(strtolower((string) $value), ['1', 'true', 'yes', 'active'], true)) {
                return false;
            }
        }

        return $foundStatusColumn ? true : null;
    }

    private function orderScopes(array $scopes): array
    {
        $normalized = [];
        foreach ($scopes as $scope) {
            if (isset($scope['type'], $scope['id'])) {
                $normalized[] = ['type' => (string) $scope['type'], 'id' => (int) $scope['id']];
            }
        }
        usort($normalized, fn ($a, $b) => array_search($a['type'], self::ORDER, true) <=> array_search($b['type'], self::ORDER, true));
        return $normalized;
    }
}
