<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class SubscriptionEntitlementResolver
{
    private const DEFAULT_LIMITS = [
        'branches' => 1,
        'warehouses' => 1,
        'cash_counters' => 1,
        'staff_users' => null,
    ];

    public function subscriptionContext(int $storeId): array
    {
        if ($storeId < 1 || ! Schema::hasTable('stores')) {
            return ['store' => null, 'subscription' => null, 'package' => null];
        }

        $store = DB::table('stores')->where('id', $storeId)->first();
        if (! $store) {
            return ['store' => null, 'subscription' => null, 'package' => null];
        }

        $subscription = null;
        if (Schema::hasTable('store_subscriptions')) {
            $subscription = DB::table('store_subscriptions')
                ->where('store_id', $storeId)
                ->where('status', 1)
                ->orderByDesc('id')
                ->first();

            if ($subscription && ! empty($subscription->expiry_date)
                && now()->greaterThan(\Illuminate\Support\Carbon::parse($subscription->expiry_date)->endOfDay())) {
                $subscription = null;
            }
        }

        $requiresSubscription = strtolower((string) ($store->store_business_model ?? 'commission')) === 'subscription';
        $packageId = $requiresSubscription
            ? ($subscription->package_id ?? null)
            : null;
        $package = null;
        if ($packageId && Schema::hasTable('subscription_packages')) {
            $package = DB::table('subscription_packages')->where('id', $packageId)->first();
        }

        // A current subscription row is not sufficient if its linked
        // package has since been disabled in the existing Package Master.
        $packageActive = $package !== null
            && (! property_exists($package, 'status') || (string) $package->status === '1');

        return [
            'store' => $store,
            'subscription' => $subscription,
            'package' => $package,
            'requires_subscription' => $requiresSubscription,
            'package_active' => $packageActive,
            'subscription_valid' => ! $requiresSubscription || ($subscription !== null && $packageActive),
        ];
    }

    /**
     * SubscriptionPackage remains the plan source. store_feature_entitlements
     * is an additional, narrowing projection for store-level entitlements.
     * Legacy packages with no capability JSON keep their existing behavior.
     */
    /**
     * Resolve the subscription/entitlement envelope without the Store Admin's
     * local preference. A Store may turn an entitled feature back on, but
     * cannot use this method to broaden the plan or a parent platform policy.
     */
    public function resolveBase(int $storeId, string $featureKey, ?float $requestedQuantity = null): array
    {
        $context = $this->subscriptionContext($storeId);
        if (! $context['store']) {
            return ['allowed' => false, 'base_allowed' => false, 'reason' => 'store_not_found', 'limit' => null];
        }

        if ($context['requires_subscription'] && ! $context['subscription_valid']) {
            return [
                'allowed' => false,
                'base_allowed' => false,
                'reason' => 'subscription_missing_expired_or_package_unavailable',
                'limit' => null,
            ];
        }

        $package = $context['package'];
        $hasPlanConfig = $package && isset($package->capabilities) && $package->capabilities !== null;
        $capabilities = $this->decodeJson($package->capabilities ?? null);
        // Keep existing Zone stores backward compatible, but require explicit
        // package entitlement for the new Nearby and Global expansion modes.
        $legacyDefault = ! $hasPlanConfig
            && ! in_array($featureKey, ['commerce.service_mode.nearby', 'commerce.service_mode.global'], true);
        $planAllows = $this->capabilityDecision($capabilities, $featureKey, $legacyDefault);
        if (! $planAllows) {
            return [
                'allowed' => false,
                'base_allowed' => false,
                'reason' => 'not_in_subscription_package',
                'limit' => null,
                'source_type' => 'subscription_package',
                'source_id' => $package->id ?? null,
            ];
        }

        $entitlement = null;
        if (Schema::hasTable('store_feature_entitlements')) {
            $entitlement = DB::table('store_feature_entitlements')
                ->where('store_id', $storeId)
                ->where('feature_key', $featureKey)
                ->orderByDesc('id')
                ->first();
        }

        if ($entitlement) {
            $active = (bool) $entitlement->is_active
                && (empty($entitlement->starts_at) || now()->greaterThanOrEqualTo($entitlement->starts_at))
                && (empty($entitlement->ends_at) || now()->lessThan($entitlement->ends_at));
            if (! $active) {
                return [
                    'allowed' => false,
                    'base_allowed' => false,
                    'reason' => 'store_entitlement_inactive_or_out_of_date',
                    'limit' => null,
                    'source_type' => $entitlement->source_type,
                    'source_id' => $entitlement->source_id,
                ];
            }

            if ($entitlement->entitlement_type === 'quantity'
                && $requestedQuantity !== null
                && $entitlement->quantity_limit !== null
                && $requestedQuantity > (float) $entitlement->quantity_limit) {
                return [
                    'allowed' => false,
                    'base_allowed' => false,
                    'reason' => 'store_entitlement_quantity_limit_exceeded',
                    'limit' => (float) $entitlement->quantity_limit,
                    'source_type' => $entitlement->source_type,
                    'source_id' => $entitlement->source_id,
                ];
            }
        }

        $configuration = $entitlement && $entitlement->configuration
            ? $this->decodeJson($entitlement->configuration)
            : [];

        return [
            'allowed' => true,
            'base_allowed' => true,
            'reason' => $entitlement ? 'package_and_store_entitlement_allow' : 'subscription_package_allows',
            'limit' => $entitlement?->quantity_limit !== null ? (float) $entitlement->quantity_limit : null,
            'source_type' => $entitlement->source_type ?? 'subscription_package',
            'source_id' => isset($entitlement->source_id) ? (int) $entitlement->source_id : ($package->id ?? null),
            'configuration' => $configuration,
        ];
    }

    /**
     * Effective entitlement includes the Store Admin preference, but remains
     * bounded by resolveBase() and the scope policy resolver.
     */
    public function resolve(int $storeId, string $featureKey, ?float $requestedQuantity = null): array
    {
        $base = $this->resolveBase($storeId, $featureKey, $requestedQuantity);
        if (! $base['allowed']) {
            return $base;
        }

        $configuration = $base['configuration'] ?? [];
        if (array_key_exists('store_enabled', $configuration)
            && ! filter_var($configuration['store_enabled'], FILTER_VALIDATE_BOOLEAN)) {
            return [
                'allowed' => false,
                'base_allowed' => true,
                'reason' => 'disabled_by_store_configuration',
                'limit' => $base['limit'] ?? null,
                'source_type' => $base['source_type'] ?? null,
                'source_id' => $base['source_id'] ?? null,
                'configuration' => $configuration,
            ];
        }

        return $base;
    }

    public function allows(int $storeId, string $featureKey, ?float $requestedQuantity = null): bool
    {
        return (bool) $this->resolve($storeId, $featureKey, $requestedQuantity)['allowed'];
    }

    /**
     * Resource limits are total allowed resource counts, including the
     * provisioned Main Branch, Main Warehouse and Main Cash Counter.
     * -1 / "unlimited" means no numeric cap.
     */
    public function limitFor(int $storeId, string $resource): ?int
    {
        if (! array_key_exists($resource, self::DEFAULT_LIMITS)) {
            throw new \InvalidArgumentException('Unsupported subscription resource: '.$resource);
        }

        $context = $this->subscriptionContext($storeId);
        if (! $context['store']) {
            return 0;
        }

        if ($context['requires_subscription'] && ! $context['subscription_valid']) {
            return 0;
        }

        $package = $context['package'];
        $limits = $this->decodeJson($package->resource_limits ?? null);
        $limit = array_key_exists($resource, $limits)
            ? $this->normalizeLimit($limits[$resource])
            : self::DEFAULT_LIMITS[$resource];

        if (Schema::hasTable('store_feature_entitlements')) {
            $row = DB::table('store_feature_entitlements')
                ->where('store_id', $storeId)
                ->where('feature_key', 'limit.'.$resource)
                ->orderByDesc('id')
                ->first();

            if ($row) {
                $active = (bool) $row->is_active
                    && (empty($row->starts_at) || now()->greaterThanOrEqualTo($row->starts_at))
                    && (empty($row->ends_at) || now()->lessThan($row->ends_at));
                if (! $active) {
                    return 0;
                }
                if ($row->quantity_limit !== null) {
                    $storeLimit = max(0, (int) $row->quantity_limit);
                    $limit = $limit === null ? $storeLimit : min($limit, $storeLimit);
                }
            }
        }

        return $limit;
    }

    public function usageFor(int $storeId, string $resource): int
    {
        $tableMap = [
            'branches' => 'branches',
            'warehouses' => 'warehouses',
            'cash_counters' => 'cash_counters',
        ];
        if (! array_key_exists($resource, self::DEFAULT_LIMITS)) {
            throw new \InvalidArgumentException('Unsupported subscription resource: '.$resource);
        }

        $table = $tableMap[$resource] ?? null;
        if ($resource === 'staff_users') {
            $table = Schema::hasTable('vendor_employees')
                ? 'vendor_employees'
                : (Schema::hasTable('employees') ? 'employees' : null);
        }
        if (! $table || ! Schema::hasTable($table)) {
            return 0;
        }

        $query = DB::table($table);
        if (Schema::hasColumn($table, 'store_id')) {
            $query->where('store_id', $storeId);
        } elseif ($resource === 'staff_users' && Schema::hasColumn($table, 'vendor_id')) {
            $vendorId = DB::table('stores')->where('id', $storeId)->value('vendor_id');
            $query->where('vendor_id', $vendorId);
        }
        if (Schema::hasColumn($table, 'deleted_at')) {
            $query->whereNull('deleted_at');
        }
        if (Schema::hasColumn($table, 'is_active')) {
            $query->where('is_active', true);
        }

        return (int) $query->count();
    }

    public function canCreateResource(int $storeId, string $resource): bool
    {
        $context = $this->subscriptionContext($storeId);
        if (! $context['store']) {
            return false;
        }

        $limit = $this->limitFor($storeId, $resource);
        return $limit === null || $this->usageFor($storeId, $resource) < $limit;
    }

    public function assertCanCreateResource(int $storeId, string $resource): void
    {
        if (! $this->canCreateResource($storeId, $resource)) {
            $limit = $this->limitFor($storeId, $resource);
            throw ValidationException::withMessages([
                $resource => 'Your current subscription allows '.$limit.' '.$resource.'. Upgrade the plan to add another resource. Existing records are retained and are never deleted on downgrade.',
            ]);
        }
    }

    private function capabilityDecision(array $capabilities, string $featureKey, bool $legacyDefault): bool
    {
        if ($legacyDefault) {
            return true;
        }
        if (array_is_list($capabilities)) {
            return in_array($featureKey, $capabilities, true);
        }

        return array_key_exists($featureKey, $capabilities)
            && filter_var($capabilities[$featureKey], FILTER_VALIDATE_BOOLEAN);
    }

    private function decodeJson(mixed $value): array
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

    private function normalizeLimit(mixed $value): ?int
    {
        if ($value === null || $value === 'unlimited' || $value === -1 || $value === '-1') {
            return null;
        }

        return max(0, (int) $value);
    }
}
