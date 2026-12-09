<?php

namespace App\Services;

class EffectiveCapabilityResolver
{
    public function __construct(
        private readonly MasterCapabilityRegistry $registry,
        private readonly ScopePolicyResolver $scopePolicies,
        private readonly SubscriptionEntitlementResolver $entitlements
    ) {
    }

    /**
     * One authoritative decision for all application layers.
     * Staff role authorization remains a final independent gate.
     */
    public function resolve(
        string $capabilityKey,
        array $scopes,
        ?int $storeId = null,
        ?float $requestedQuantity = null
    ): array {
        if (! $this->registry->isAvailable($capabilityKey)) {
            return ['allowed' => false, 'reason' => 'global_capability_disabled'];
        }

        $scope = $this->scopePolicies->resolve($capabilityKey, $scopes);
        if (! $scope['allowed']) {
            return ['allowed' => false, 'reason' => $scope['reason'], 'scope' => $scope];
        }

        if ($storeId !== null) {
            $entitlement = $this->entitlements->resolve($storeId, $capabilityKey, $requestedQuantity);
            if (! $entitlement['allowed']) {
                return ['allowed' => false, 'reason' => $entitlement['reason'], 'entitlement' => $entitlement];
            }

            return [
                'allowed' => true,
                'reason' => 'global_scope_and_subscription_allow',
                'scope' => $scope,
                'entitlement' => $entitlement,
            ];
        }

        return ['allowed' => true, 'reason' => 'global_and_scope_policies_allow', 'scope' => $scope];
    }
}
