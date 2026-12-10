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

        // Prefer the independent AleefShop contract engine when a Store or its
        // Vendor has a contract. This keeps all 20 modules on one entitlement
        // model while preserving legacy packages for stores not migrated yet.
        $independent = $this->independentSubscriptionEnvelope($storeId);
        if ($independent['managed']) {
            if (! $independent['valid']) {
                return ['allowed' => false, 'base_allowed' => false, 'reason' => 'independent_subscription_inactive_or_expired', 'limit' => null];
            }

            $entry = $this->findIndependentEntitlement($independent['entitlements'], $featureKey);
            if (! $entry) {
                return ['allowed' => false, 'base_allowed' => false, 'reason' => 'not_in_independent_subscription_entitlements', 'limit' => null];
            }
            if (! (bool) $entry->is_enabled) {
                return ['allowed' => false, 'base_allowed' => false, 'reason' => 'disabled_by_independent_subscription', 'limit' => $entry->quantity !== null ? (float) $entry->quantity : null];
            }
            if ($requestedQuantity !== null && $entry->quantity !== null && $requestedQuantity > (float) $entry->quantity) {
                return ['allowed' => false, 'base_allowed' => false, 'reason' => 'independent_subscription_quantity_limit_exceeded', 'limit' => (float) $entry->quantity];
            }

            // Store-level seller controls may narrow purchased entitlements,
            // but may never create access missing from the subscription.
            if (Schema::hasTable('store_feature_entitlements')) {
                $storeOverride = DB::table('store_feature_entitlements')
                    ->where('store_id', $storeId)
                    ->where('feature_key', $featureKey)
                    ->orderByDesc('id')
                    ->first();

                if ($storeOverride) {
                    $active = (bool) $storeOverride->is_active
                        && (empty($storeOverride->starts_at) || now()->greaterThanOrEqualTo($storeOverride->starts_at))
                        && (empty($storeOverride->ends_at) || now()->lessThan($storeOverride->ends_at));
                    if (! $active) {
                        return ['allowed' => false, 'base_allowed' => true, 'reason' => 'disabled_by_store_feature_toggle', 'limit' => null];
                    }
                    if ($requestedQuantity !== null && $storeOverride->quantity_limit !== null
                        && $requestedQuantity > (float) $storeOverride->quantity_limit) {
                        return ['allowed' => false, 'base_allowed' => true, 'reason' => 'store_feature_quantity_limit_exceeded', 'limit' => (float) $storeOverride->quantity_limit];
                    }
                }
            }

            $configuration = $entry->configuration ? $this->decodeJson($entry->configuration) : [];
            $limit = $entry->quantity !== null ? (float) $entry->quantity : null;
            if (Schema::hasTable('store_feature_entitlements')) {
                $override = DB::table('store_feature_entitlements')
                    ->where('store_id', $storeId)->where('feature_key', $featureKey)
                    ->orderByDesc('id')->first();
                if ($override && $override->quantity_limit !== null) {
                    $limit = $limit === null ? (float) $override->quantity_limit : min($limit, (float) $override->quantity_limit);
                }
            }

            return [
                'allowed' => true,
                'base_allowed' => true,
                'reason' => 'independent_subscription_allows',
                'limit' => $limit,
                'source_type' => 'aleefshop_subscription',
                'source_id' => (int) $entry->subscription_id,
                'configuration' => $configuration,
            ];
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

        $independent = $this->independentSubscriptionEnvelope($storeId);
        if ($independent['managed']) {
            if (! $independent['valid']) {
                return 0;
            }
            $entry = $independent['entitlements']['capacity:'.$resource] ?? null;
            if (! $entry || ! (bool) $entry->is_enabled) {
                return 0;
            }

            $limit = $this->normalizeIndependentLimit($entry->quantity);
            if (Schema::hasTable('store_feature_entitlements')) {
                $override = DB::table('store_feature_entitlements')
                    ->where('store_id', $storeId)
                    ->where('feature_key', 'limit.'.$resource)
                    ->orderByDesc('id')->first();
                if ($override) {
                    $active = (bool) $override->is_active
                        && (empty($override->starts_at) || now()->greaterThanOrEqualTo($override->starts_at))
                        && (empty($override->ends_at) || now()->lessThan($override->ends_at));
                    if (! $active) {
                        return 0;
                    }
                    if ($override->quantity_limit !== null) {
                        $storeLimit = max(0, (int) $override->quantity_limit);
                        $limit = $limit === null ? $storeLimit : min($limit, $storeLimit);
                    }
                }
            }
            return $limit;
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

    /**
     * Resolve the newest Store-specific and Vendor-wide AleefShop subscriptions.
     * Vendor entitlements are inherited; matching Store entitlements override.
     * A detected new-engine contract is authoritative and does not fall back
     * to an old package when it is expired or pending payment.
     */
    private function independentSubscriptionEnvelope(int $storeId): array
    {
        if (! Schema::hasTable('aleefshop_subscriptions')
            || ! Schema::hasTable('aleefshop_subscription_entitlements')
            || ! Schema::hasTable('stores')) {
            return ['managed' => false, 'valid' => false, 'entitlements' => []];
        }

        $store = DB::table('stores')->where('id', $storeId)->first(['id', 'vendor_id']);
        if (! $store) {
            return ['managed' => false, 'valid' => false, 'entitlements' => []];
        }

        $vendorSubscription = (int) ($store->vendor_id ?? 0) > 0
            ? DB::table('aleefshop_subscriptions')
                ->where('subject_type', 'vendor')->where('subject_id', (int) $store->vendor_id)
                ->orderByDesc('id')->first()
            : null;
        $storeSubscription = DB::table('aleefshop_subscriptions')
            ->where('subject_type', 'store')->where('subject_id', $storeId)
            ->orderByDesc('id')->first();

        if (! $vendorSubscription && ! $storeSubscription) {
            return ['managed' => false, 'valid' => false, 'entitlements' => []];
        }

        // A Store-specific contract is the narrowest commercial scope. If one
        // exists but is expired, suspended or pending payment, it blocks access
        // instead of silently inheriting an otherwise active Vendor contract.
        if ($storeSubscription && ! $this->independentSubscriptionIsValid($storeSubscription)) {
            return ['managed' => true, 'valid' => false, 'entitlements' => []];
        }

        $merged = [];
        $validCount = 0;
        foreach ([$vendorSubscription, $storeSubscription] as $subscription) {
            if (! $subscription || ! $this->independentSubscriptionIsValid($subscription)) {
                continue;
            }

            $validCount++;
            $now = now();
            $rows = DB::table('aleefshop_subscription_entitlements')
                ->where('subscription_id', (int) $subscription->id)
                ->where(function ($q) use ($now) {
                    $q->whereNull('effective_at')->orWhere('effective_at', '<=', $now);
                })
                ->where(function ($q) use ($now) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now);
                })
                ->orderBy('id')->get();

            foreach ($rows as $row) {
                $merged[$row->entitlement_type.':'.$row->entitlement_key] = $row;
            }
        }

        return [
            'managed' => true,
            'valid' => $validCount > 0,
            'entitlements' => $merged,
        ];
    }

    private function independentSubscriptionIsValid(object $subscription): bool
    {
        $now = now();
        if (! empty($subscription->starts_at) && $now->lt(\Illuminate\Support\Carbon::parse($subscription->starts_at))) {
            return false;
        }

        $status = (string) $subscription->status;
        if ($status === 'trialing') {
            return empty($subscription->trial_ends_at) || $now->lte(\Illuminate\Support\Carbon::parse($subscription->trial_ends_at));
        }
        if ($status === 'active') {
            return empty($subscription->current_period_end) || $now->lte(\Illuminate\Support\Carbon::parse($subscription->current_period_end));
        }
        if ($status === 'past_due') {
            return ! empty($subscription->grace_ends_at)
                && $now->lte(\Illuminate\Support\Carbon::parse($subscription->grace_ends_at));
        }

        return false;
    }

    private function findIndependentEntitlement(array $entitlements, string $featureKey): ?object
    {
        $candidates = [['feature', $featureKey]];

        if (preg_match('/^module\\.available\\.([1-9][0-9]*)$/', $featureKey, $matches)
            && Schema::hasTable('modules')) {
            $module = DB::table('modules')->where('id', (int) $matches[1])->first(['module_type', 'module_name']);
            if ($module) {
                $type = strtolower(trim((string) ($module->module_type ?? '')));
                $reference = [
                    'grocery' => 'grocery_supermarket',
                    'food' => 'food_restaurant',
                    'pharmacy' => 'pharmacy',
                    'fish_seafood' => 'fish_seafood_marination',
                    'meat' => 'meat_marination',
                    'vegetables_fruits' => 'vegetables_fruits',
                    'ecommerce' => 'ecommerce_shopping',
                    'parcel_courier' => 'parcel_courier',
                    'delivery_rider' => 'delivery_rider',
                    'personal_shopper' => 'personal_shopper',
                    'passenger_rider' => 'passenger_rider',
                    'car_rental' => 'car_rental',
                    'services_provider' => 'services_provider',
                    'b2b' => 'b2b',
                    'buy_sell' => 'buy_sell',
                    'auction' => 'auction',
                    'appointment' => 'appointment',
                    'booking' => 'booking',
                    'digital_products' => 'digital_products',
                    'library_bookshop' => 'library_book_shop',
                ][$type] ?? null;

                if ($reference) {
                    $candidates[] = ['module', $reference];
                }
                if ($type !== '') {
                    $candidates[] = ['module', $type];
                }
                $moduleNameKey = strtolower(trim((string) ($module->module_name ?? '')));
                if ($moduleNameKey !== '') {
                    $candidates[] = ['module', $moduleNameKey];
                }
            }
        } elseif (str_starts_with($featureKey, 'module.')) {
            $candidates[] = ['module', substr($featureKey, 7)];
        } elseif (str_starts_with($featureKey, 'module:')) {
            $candidates[] = ['module', substr($featureKey, 7)];
        }

        if (str_starts_with($featureKey, 'commerce.service_mode.')) {
            $candidates[] = ['service_mode', substr($featureKey, strlen('commerce.service_mode.'))];
        }
        if (str_starts_with($featureKey, 'limit.')) {
            $candidates[] = ['capacity', substr($featureKey, 6)];
        }

        foreach ($candidates as [$type, $key]) {
            $entry = $entitlements[$type.':'.$key] ?? null;
            if ($entry) {
                return $entry;
            }
        }

        return null;
    }

    private function normalizeIndependentLimit(mixed $value): ?int
    {
        if ($value === null || $value === 'unlimited' || $value === -1 || $value === '-1') {
            return null;
        }

        return max(0, (int) $value);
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
