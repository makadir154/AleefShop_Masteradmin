<?php

namespace App\Http\Controllers\StorePanel;

use App\Http\Controllers\StorePanel\Controller;
use App\Services\PlatformCapabilityService;
use App\Services\EffectiveCapabilityResolver;
use App\Services\ScopePolicyResolver;
use App\Services\SubscriptionEntitlementResolver;
use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class StoreBusinessFeatureController extends Controller
{
    public function index(
        ScopePolicyResolver $policies,
        SubscriptionEntitlementResolver $entitlements,
        EffectiveCapabilityResolver $effective
    ) {
        $store = storeConfigHelper::store();
        abort_unless($store, 403, 'No active Store context is selected.');

        $storeId = (int) $store->id;
        $scopes = $policies->scopesForEntity('store', $storeId);
        $groups = [];

        foreach (PlatformCapabilityService::catalog() as $group => $items) {
            $groups[$group] = array_map(function (array $item) use ($storeId, $scopes, $policies, $entitlements, $effective) {
                $scopeDecision = $policies->resolve($item['key'], $scopes);
                $baseEntitlement = $entitlements->resolveBase($storeId, $item['key']);
                $effectiveDecision = $effective->resolve($item['key'], $scopes, $storeId);
                $row = DB::table('store_feature_entitlements')
                    ->where('store_id', $storeId)
                    ->where('feature_key', $item['key'])
                    ->first();

                $configuration = $row && $row->configuration
                    ? $this->decodeConfiguration($row->configuration)
                    : [];
                $item['enabled'] = $scopeDecision['allowed'] && $effectiveDecision['allowed'];
                $item['can_configure'] = $scopeDecision['allowed'] && $baseEntitlement['allowed'];
                $item['plan_entitled'] = $baseEntitlement['allowed'];
                $item['scope_allowed'] = $scopeDecision['allowed'];
                $item['store_preference'] = $configuration['store_enabled'] ?? null;
                $item['locked_reason'] = ! $scopeDecision['allowed']
                    ? 'Disabled by Global / Country / State / City / Zone / Module policy.'
                    : (! $baseEntitlement['allowed'] ? 'Not included in the current subscription plan.' : null);

                return $item;
            }, $items);
        }

        return view('store_panel.store_settings.business_features', [
            'store' => $store,
            'groups' => $groups,
        ]);
    }

    public function update(
        Request $request,
        ScopePolicyResolver $policies,
        SubscriptionEntitlementResolver $entitlements,
        EffectiveCapabilityResolver $effective
    ) {
        $store = storeConfigHelper::store();
        abort_unless($store, 403, 'No active Store context is selected.');

        $data = $request->validate([
            'features' => ['required', 'array', 'min:1'],
            'features.*.key' => ['required', 'string', 'distinct', 'max:120'],
            'features.*.enabled' => ['required', 'boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $catalogKeys = collect(PlatformCapabilityService::catalog())
            ->flatten(1)
            ->pluck('key')
            ->all();

        foreach ($data['features'] as $feature) {
            if (! in_array($feature['key'], $catalogKeys, true)) {
                throw ValidationException::withMessages([
                    'features' => 'Unknown or unsupported capability: '.$feature['key'],
                ]);
            }
        }

        $storeId = (int) $store->id;
        $scopes = $policies->scopesForEntity('store', $storeId);

        DB::transaction(function () use ($data, $storeId, $scopes, $policies, $entitlements, $effective) {
            foreach ($data['features'] as $feature) {
                $key = $feature['key'];
                $enabled = (bool) $feature['enabled'];

                $scopeDecision = $policies->resolve($key, $scopes);
                $effectiveDecision = $effective->resolve($key, $scopes, $storeId);
                if (! $scopeDecision['allowed'] || (
                    ! $effectiveDecision['allowed']
                    && ($effectiveDecision['reason'] ?? null) !== 'disabled_by_store_configuration'
                )) {
                    throw ValidationException::withMessages([
                        'features' => 'This capability is disabled by a higher-level administrator and cannot be changed by the Store Admin: '.$key,
                    ]);
                }

                $baseEntitlement = $entitlements->resolveBase($storeId, $key);
                if (! $baseEntitlement['allowed']) {
                    throw ValidationException::withMessages([
                        'features' => 'This capability is not included or active in your current subscription: '.$key,
                    ]);
                }

                $row = DB::table('store_feature_entitlements')
                    ->where('store_id', $storeId)
                    ->where('feature_key', $key)
                    ->lockForUpdate()
                    ->first();

                $configuration = $row && $row->configuration
                    ? $this->decodeConfiguration($row->configuration)
                    : [];
                $before = $configuration['store_enabled'] ?? null;
                $configuration['store_enabled'] = $enabled;
                $now = now();

                if ($row) {
                    DB::table('store_feature_entitlements')
                        ->where('id', $row->id)
                        ->update([
                            'configuration' => json_encode($configuration),
                            'updated_at' => $now,
                        ]);
                    $entitlementId = (int) $row->id;
                } else {
                    $entitlementId = (int) DB::table('store_feature_entitlements')->insertGetId([
                        'store_id' => $storeId,
                        'feature_key' => $key,
                        'entitlement_type' => 'boolean',
                        'source_type' => 'store_preference',
                        'source_id' => null,
                        'quantity_limit' => null,
                        'configuration' => json_encode($configuration),
                        'starts_at' => null,
                        'ends_at' => null,
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                if (Schema::hasTable('aleefshop_audit_events')) {
                    DB::table('aleefshop_audit_events')->insert([
                        'event_key' => 'store.capability.preference_changed',
                        'subject_type' => 'store_feature_entitlements',
                        'subject_id' => $entitlementId,
                        'actor_id' => storeConfigHelper::actorId(),
                        'actor_type' => 'store_user',
                        'store_id' => $storeId,
                        'before_data' => json_encode([
                            'feature_key' => $key,
                            'store_enabled' => $before,
                        ]),
                        'after_data' => json_encode([
                            'feature_key' => $key,
                            'store_enabled' => $enabled,
                        ]),
                        'reason' => $data['reason'] ?? 'Store Admin changed an entitled feature preference.',
                        'occurred_at' => $now,
                    ]);
                }
            }
        });

        return redirect()
            ->route('store-panel.store-settings.business-features.index')
            ->with('success', 'Store feature preferences saved. Subscription and higher-level policies remain authoritative.');
    }

    private function decodeConfiguration(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if (! is_string($value) || trim($value) === '') {
            return [];
        }

        $decoded = json_decode($value, true);
        return is_array($decoded) ? $decoded : [];
    }
}
