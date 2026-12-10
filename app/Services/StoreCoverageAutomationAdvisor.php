<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class StoreCoverageAutomationAdvisor
{
    public function recommendations(int $storeId, StoreServiceCoverageResolver $coverage): array
    {
        $store = DB::table('stores')->where('id', $storeId)->first();
        if (! $store) {
            return [];
        }

        $settings = $coverage->settings($storeId);
        $hasCoordinates = is_numeric($store->latitude) && is_numeric($store->longitude);
        $hasZone = ! empty($store->zone_id);
        $hasShippingSetup = ! empty($settings['shipping_provider_key'])
            && ! empty($settings['serviceable_countries'])
            && ! empty($settings['international_shipping_enabled']);
        $hasLiveShippingAdapter = app(GlobalShippingQuoteResolver::class)
            ->available($settings['shipping_provider_key'] ?? null);

        $readiness = [
            'zone' => [
                'ready' => $hasZone,
                'suggestion' => $hasZone
                    ? 'Keep Zone service available for the Store’s existing home Zone.'
                    : 'Assign the Store to an operational Zone before enabling Zone service.',
            ],
            'nearby' => [
                'ready' => $hasCoordinates && (bool) $store->delivery,
                'suggestion' => $hasCoordinates && (bool) $store->delivery
                    ? 'Nearby Zones can be offered in nearest-first order. Set a Store / carrier radius only when needed.'
                    : 'Add accurate Store GPS coordinates and enable local delivery before offering Nearby Zones.',
            ],
            'global' => [
                'ready' => $hasCoordinates && $hasShippingSetup && $hasLiveShippingAdapter,
                'suggestion' => ! $hasShippingSetup
                    ? 'Connect an international shipping provider and configure destination-country coverage before enabling Global orders.'
                    : (! $hasLiveShippingAdapter
                        ? 'The provider identifier is saved, but no live quote adapter is connected. Register and test a ShippingProviderAdapter before accepting Global checkout.'
                        : 'Global discovery is enabled only for configured destination countries; checkout will require a fresh carrier quote.'),
            ],
        ];

        foreach (['zone', 'nearby', 'global'] as $mode) {
            $entitlement = $coverage->entitlement($storeId, $mode);
            $readiness[$mode]['plan_allowed'] = (bool) ($entitlement['allowed'] ?? false);
            $readiness[$mode]['effective'] = (bool) ($settings[$mode.'_enabled'] ?? false)
                && (bool) ($entitlement['allowed'] ?? false)
                && (bool) ($readiness[$mode]['ready'] ?? false);
            $readiness[$mode]['action_requires_vendor_approval'] = true;
        }

        return $readiness;
    }
}
