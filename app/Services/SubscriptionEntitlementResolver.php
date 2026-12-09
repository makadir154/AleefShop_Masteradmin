<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SubscriptionEntitlementResolver
{
    /**
     * store_feature_entitlements is the subscription projection table. The
     * existing SubscriptionPackage and StoreSubscription remain the billing
     * source of truth; this resolver only consumes the effective projection.
     */
    public function resolve(int $storeId, string $featureKey, ?float $requestedQuantity = null): array
    {
        if (! Schema::hasTable('store_feature_entitlements')) {
            return ['allowed' => false, 'reason' => 'entitlement_table_missing', 'limit' => null];
        }

        $row = DB::table('store_feature_entitlements')
            ->where('store_id', $storeId)
            ->where('feature_key', $featureKey)
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('ends_at')->orWhere('ends_at', '>', now());
            })
            ->orderByDesc('id')
            ->first();

        if (! $row) {
            return ['allowed' => false, 'reason' => 'not_in_active_subscription_entitlements', 'limit' => null];
        }

        $limit = $row->quantity_limit === null ? null : (float) $row->quantity_limit;
        if ($requestedQuantity !== null && $limit !== null && $requestedQuantity > $limit) {
            return ['allowed' => false, 'reason' => 'subscription_quantity_limit_exceeded', 'limit' => $limit];
        }

        return [
            'allowed' => true,
            'reason' => 'active_subscription_entitlement',
            'limit' => $limit,
            'source_type' => $row->source_type,
            'source_id' => $row->source_id ? (int) $row->source_id : null,
            'configuration' => $row->configuration ? json_decode($row->configuration, true) : null,
        ];
    }

    public function allows(int $storeId, string $featureKey, ?float $requestedQuantity = null): bool
    {
        return (bool) $this->resolve($storeId, $featureKey, $requestedQuantity)['allowed'];
    }
}
