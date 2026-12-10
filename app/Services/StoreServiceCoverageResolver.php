<?php

namespace App\Services;

use App\Models\Zone;
use App\Scopes\ZoneScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use MatanYadaev\EloquentSpatial\Objects\Point;

class StoreServiceCoverageResolver
{
    public const MODES = ['zone', 'nearby', 'global'];

    public function settings(int $storeId): array
    {
        $store = DB::table('stores')->where('id', $storeId)->first();
        if (! $store) {
            return [];
        }

        $row = Schema::hasTable('store_service_modes')
            ? DB::table('store_service_modes')->where('store_id', $storeId)->first()
            : null;

        return [
            'store_id' => $storeId,
            'zone_enabled' => $row ? (bool) $row->zone_enabled : ! empty($store->zone_id),
            'nearby_enabled' => $row ? (bool) $row->nearby_enabled : false,
            'global_enabled' => $row ? (bool) $row->global_enabled : false,
            'nearby_radius_km' => $row?->nearby_radius_km !== null ? (float) $row->nearby_radius_km : null,
            'international_shipping_enabled' => (bool) ($row->international_shipping_enabled ?? false),
            'shipping_provider_key' => $row->shipping_provider_key ?? null,
            'serviceable_countries' => $this->decodeCountries($row->serviceable_countries ?? null),
            'vendor_updated_at' => $row->vendor_updated_at ?? null,
        ];
    }

    public function entitlement(int $storeId, string $mode): array
    {
        if (! in_array($mode, self::MODES, true)) {
            return ['allowed' => false, 'reason' => 'invalid_service_mode'];
        }

        if (! Schema::hasTable('store_service_modes')
            || ! Schema::hasTable('aleefshop_subscription_service_mode_entitlements')) {
            return ['allowed' => false, 'reason' => 'service_mode_entitlement_schema_unavailable'];
        }

        $scopes = app(ScopePolicyResolver::class)->scopesForEntity('store', $storeId);
        $scopeDecision = app(ScopePolicyResolver::class)->resolve(
            'commerce.service_mode.'.$mode,
            $scopes
        );
        if (! ($scopeDecision['allowed'] ?? false)) {
            return ['allowed' => false, 'reason' => 'higher_scope_policy_denied', 'scope' => $scopeDecision];
        }

        if (! Schema::hasTable('store_subscriptions')) {
            return $mode === 'zone'
                ? ['allowed' => true, 'reason' => 'legacy_zone_mode_and_scope_allow', 'scope' => $scopeDecision]
                : ['allowed' => false, 'reason' => 'active_platform_subscription_required'];
        }

        $subscription = DB::table('store_subscriptions')
            ->where('store_id', $storeId)
            ->where('status', 1)
            ->orderByDesc('id')
            ->first();

        // Zone remains compatible with legacy commission Stores. Where a package
        // has an explicit Zone row, Master Admin's decision is still respected.
        if ($mode === 'zone') {
            if ($subscription && ! empty($subscription->package_id)) {
                $zoneGrant = DB::table('aleefshop_subscription_service_mode_entitlements')
                    ->where('subscription_package_id', (int) $subscription->package_id)
                    ->where('service_mode', 'zone')
                    ->where(function ($query) {
                        $query->whereNull('effective_at')->orWhere('effective_at', '<=', now());
                    })->orderByDesc('id')->first();

                if ($zoneGrant && ! (bool) $zoneGrant->is_enabled) {
                    return ['allowed' => false, 'reason' => 'zone_mode_disabled_in_subscription_package'];
                }
            }

            return ['allowed' => true, 'reason' => 'legacy_zone_mode_and_scope_allow', 'scope' => $scopeDecision];
        }

        if (! $subscription || empty($subscription->package_id)) {
            return ['allowed' => false, 'reason' => 'active_platform_subscription_required'];
        }
        if (! empty($subscription->expiry_date)
            && now()->greaterThan(\Illuminate\Support\Carbon::parse($subscription->expiry_date)->endOfDay())) {
            return ['allowed' => false, 'reason' => 'platform_subscription_expired'];
        }

        $package = DB::table('subscription_packages')->where('id', $subscription->package_id)->first();
        if (! $package || (property_exists($package, 'status') && (string) $package->status !== '1')) {
            return ['allowed' => false, 'reason' => 'subscription_package_unavailable'];
        }

        $planTerm = DB::table('aleefshop_subscription_plan_terms')
            ->where('subscription_package_id', (int) $package->id)
            ->where('is_active', 1)
            ->first();
        if (! $planTerm) {
            return ['allowed' => false, 'reason' => 'aleefshop_platform_plan_term_not_configured'];
        }

        $grant = DB::table('aleefshop_subscription_service_mode_entitlements')
            ->where('subscription_package_id', (int) $package->id)
            ->where('service_mode', $mode)
            ->where('is_enabled', 1)
            ->where(function ($query) {
                $query->whereNull('effective_at')->orWhere('effective_at', '<=', now());
            })
            ->orderByDesc('id')
            ->first();

        if (! $grant) {
            return [
                'allowed' => false,
                'reason' => 'service_mode_not_granted_by_subscription_package',
                'package_id' => (int) $package->id,
            ];
        }

        return [
            'allowed' => true,
            'reason' => 'master_admin_plan_entitlement_and_scope_allow',
            'package_id' => (int) $package->id,
            'subscription_id' => (int) $subscription->id,
            'grant_id' => (int) $grant->id,
            'scope' => $scopeDecision,
        ];
    }

    public function evaluate(
        int $storeId,
        string $mode,
        ?float $latitude,
        ?float $longitude,
        ?string $destinationCountryCode = null,
        string $fulfillment = 'delivery'
    ): array {
        if (! in_array($mode, self::MODES, true)) {
            return ['allowed' => false, 'reason' => 'invalid_service_mode'];
        }

        $store = DB::table('stores')->where('id', $storeId)->first();
        if (! $store || (string) ($store->status ?? 0) !== '1' || (string) ($store->active ?? 0) !== '1') {
            return ['allowed' => false, 'reason' => 'store_inactive_or_missing'];
        }

        $entitlement = $this->entitlement($storeId, $mode);
        if (! ($entitlement['allowed'] ?? false)) {
            return ['allowed' => false, 'reason' => 'plan_or_platform_policy_denied', 'entitlement' => $entitlement];
        }

        $settings = $this->settings($storeId);
        if (empty($settings[$mode.'_enabled'])) {
            return ['allowed' => false, 'reason' => 'disabled_by_store_admin'];
        }

        $providedDestination = strtoupper(substr(trim((string) $destinationCountryCode), 0, 2));
        if ($mode === 'global' && $providedDestination === '') {
            return ['allowed' => false, 'reason' => 'global_destination_country_required'];
        }
        $destination = $providedDestination !== '' ? $providedDestination : strtoupper(substr(trim((string) ($store->country_code ?: '')), 0, 2));
        $storeCountry = strtoupper(substr(trim((string) ($store->country_code ?: $this->countryCodeFromZone($store->zone_id))), 0, 2));
        $distanceKm = null;

        if ($mode === 'zone') {
            // Zone means the customer point must be inside the Store's assigned
            // service polygon, including pickup; the Store cannot be discovered
            // from an unrelated Zone just because take-away is enabled.
            if (! $store->zone_id || $latitude === null || $longitude === null) {
                return ['allowed' => false, 'reason' => 'zone_and_customer_coordinates_required'];
            }

            try {
                $point = new Point($latitude, $longitude, defined('POINT_SRID') ? POINT_SRID : 4326);
                $zone = Zone::withoutGlobalScope(ZoneScope::class)
                    ->whereKey((int) $store->zone_id)
                    ->where('status', 1)
                    ->whereContains('coordinates', $point)
                    ->first();
            } catch (\Throwable $exception) {
                report($exception);
                $zone = null;
            }

            if (! $zone) {
                return ['allowed' => false, 'reason' => 'outside_store_zone'];
            }
            if ($fulfillment === 'pickup' && ! (bool) $store->take_away) {
                return ['allowed' => false, 'reason' => 'store_pickup_disabled'];
            }
            if ($fulfillment === 'delivery' && ! (bool) $store->delivery) {
                return ['allowed' => false, 'reason' => 'store_delivery_disabled'];
            }

            if (is_numeric($store->latitude) && is_numeric($store->longitude)) {
                $distanceKm = $this->distanceKm(
                    (float) $store->latitude,
                    (float) $store->longitude,
                    $latitude,
                    $longitude
                );
            }

            return [
                'allowed' => true,
                'reason' => $fulfillment === 'pickup' ? 'inside_store_zone_pickup_available' : 'inside_store_zone',
                'zone_id' => (int) $zone->id,
                'distance_km' => $distanceKm,
            ];
        }

        if ($latitude === null || $longitude === null) {
            return ['allowed' => false, 'reason' => 'customer_coordinates_required'];
        }

        if (! is_numeric($store->latitude) || ! is_numeric($store->longitude)) {
            return ['allowed' => false, 'reason' => 'store_coordinates_missing'];
        }

        $distanceKm = $this->distanceKm(
            (float) $store->latitude,
            (float) $store->longitude,
            $latitude,
            $longitude
        );

        if ($mode === 'nearby') {
            if ($fulfillment === 'pickup' && ! (bool) $store->take_away) {
                return ['allowed' => false, 'reason' => 'store_pickup_disabled'];
            }
            // Nearby Zones is cross-Zone discovery, not cross-country shipping.
            // The store/carrier may set a radius; null means no AleefShop radius cap.
            if ($storeCountry !== '' && $destination !== '' && $storeCountry !== $destination) {
                return ['allowed' => false, 'reason' => 'nearby_mode_is_same_country_only'];
            }
            if ($fulfillment === 'delivery' && ! (bool) $store->delivery) {
                return ['allowed' => false, 'reason' => 'store_delivery_disabled'];
            }
            if ($fulfillment === 'shipping') {
                if (! $this->countryIsServiceable($settings, $destination)) {
                    return ['allowed' => false, 'reason' => 'destination_not_in_store_shipping_coverage'];
                }
                if (! app(GlobalShippingQuoteResolver::class)->available($settings['shipping_provider_key'] ?? null)) {
                    return ['allowed' => false, 'reason' => 'domestic_shipping_provider_adapter_not_connected'];
                }
            }
            if ($settings['nearby_radius_km'] !== null && $distanceKm > $settings['nearby_radius_km']) {
                return ['allowed' => false, 'reason' => 'outside_store_nearby_radius', 'distance_km' => $distanceKm];
            }

            return ['allowed' => true, 'reason' => 'nearby_zone_serviceable', 'distance_km' => $distanceKm];
        }

        // Global mode means worldwide discovery, but checkout is allowed only
        // for a destination explicitly covered by the store's configured shipper.
        if ($fulfillment !== 'shipping') {
            return ['allowed' => false, 'reason' => 'global_mode_requires_shipping'];
        }
        if (! $settings['international_shipping_enabled'] || empty($settings['shipping_provider_key'])) {
            return ['allowed' => false, 'reason' => 'international_shipping_provider_not_configured'];
        }
        if (! app(GlobalShippingQuoteResolver::class)->available($settings['shipping_provider_key'])) {
            return ['allowed' => false, 'reason' => 'global_shipping_provider_adapter_not_connected'];
        }
        if (! $this->countryIsServiceable($settings, $destination)) {
            return ['allowed' => false, 'reason' => 'destination_not_in_global_shipping_coverage'];
        }

        return ['allowed' => true, 'reason' => 'global_shipping_country_configured', 'distance_km' => $distanceKm];
    }

    public function saveVendorSettings(int $storeId, array $data, ?int $actorId = null, string $actorType = 'vendor'): void
    {
        if (! Schema::hasTable('store_service_modes')) {
            throw new \RuntimeException('Run the AleefShop service coverage migration first.');
        }

        foreach (self::MODES as $mode) {
            if (! empty($data[$mode.'_enabled'])) {
                $decision = $this->entitlement($storeId, $mode);
                if (! ($decision['allowed'] ?? false)) {
                    throw ValidationException::withMessages([
                        $mode.'_enabled' => 'The current subscription or a higher-level Master Admin policy does not allow '.$mode.' service. Ask the Master Admin to add this capability to the Store plan.',
                    ]);
                }
            }
        }

        if (! empty($data['global_enabled']) && (
            empty($data['international_shipping_enabled'])
            || empty($data['shipping_provider_key'])
            || empty($data['serviceable_countries'])
        )) {
            throw ValidationException::withMessages([
                'global_enabled' => 'Global service requires an international shipping provider and at least one configured serviceable destination country.',
            ]);
        }

        DB::transaction(function () use ($storeId, $data, $actorId, $actorType) {
            DB::table('stores')->where('id', $storeId)->lockForUpdate()->first();
            $before = $this->settings($storeId);
            $existing = DB::table('store_service_modes')->where('store_id', $storeId)->first();
            $now = now();

            DB::table('store_service_modes')->updateOrInsert(
                ['store_id' => $storeId],
                [
                    'zone_enabled' => (bool) ($data['zone_enabled'] ?? false),
                    'nearby_enabled' => (bool) ($data['nearby_enabled'] ?? false),
                    'global_enabled' => (bool) ($data['global_enabled'] ?? false),
                    'nearby_radius_km' => ($data['nearby_radius_km'] ?? null) === '' ? null : ($data['nearby_radius_km'] ?? null),
                    'international_shipping_enabled' => (bool) ($data['international_shipping_enabled'] ?? false),
                    'shipping_provider_key' => $data['shipping_provider_key'] ?? null,
                    'serviceable_countries' => json_encode(array_values($data['serviceable_countries'] ?? [])),
                    'vendor_updated_by' => $actorId,
                    'vendor_updated_at' => $now,
                    'updated_at' => $now,
                    'created_at' => $existing->created_at ?? $now,
                ]
            );

            if (Schema::hasTable('aleefshop_audit_events')) {
                DB::table('aleefshop_audit_events')->insert([
                    'event_key' => 'store.service_coverage.vendor_updated',
                    'subject_type' => 'store_service_modes',
                    'subject_id' => $storeId,
                    'actor_id' => $actorId,
                    'actor_type' => $actorType,
                    'store_id' => $storeId,
                    'before_data' => json_encode($before),
                    'after_data' => json_encode($this->settings($storeId)),
                    'reason' => $data['reason'] ?? 'Store Admin updated Zone / Nearby Zones / Global service preferences. Subscription and Master Admin capability gates remain authoritative.',
                    'occurred_at' => $now,
                ]);
            }
        });
    }

    private function countryCodeFromZone(?int $zoneId): ?string
    {
        if (! $zoneId || ! Schema::hasTable('zones') || ! Schema::hasTable('countries')) {
            return null;
        }

        return DB::table('zones')
            ->join('countries', 'countries.id', '=', 'zones.country')
            ->where('zones.id', $zoneId)
            ->value('countries.iso2');
    }

    private function countryIsServiceable(array $settings, string $countryCode): bool
    {
        $countries = array_map('strtoupper', $settings['serviceable_countries'] ?? []);

        return $countryCode !== '' && in_array($countryCode, $countries, true);
    }

    private function decodeCountries(mixed $value): array
    {
        if (is_array($value)) {
            return array_values(array_filter(array_map('strtoupper', $value)));
        }

        $decoded = is_string($value) ? json_decode($value, true) : null;

        return is_array($decoded)
            ? array_values(array_filter(array_map('strtoupper', $decoded)))
            : [];
    }

    private function distanceKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadiusKm = 6371.0088;
        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);
        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lonDelta / 2) ** 2;

        return $earthRadiusKm * 2 * atan2(sqrt($a), sqrt(max(0, 1 - $a)));
    }
}
