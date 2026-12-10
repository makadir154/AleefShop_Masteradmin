<?php

namespace App\\Http\\Controllers\\StorePanel;

use App\\Http\\Controllers\\StorePanel\\Controller;
use App\\Services\\StoreCoverageAutomationAdvisor;
use App\\Services\\StoreServiceCoverageResolver;
use App\\StorePanel\\Helpers\\storeConfigHelper;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Validation\\ValidationException;

class StoreServiceCoverageController extends Controller
{
    public function index(
        StoreServiceCoverageResolver $coverage,
        StoreCoverageAutomationAdvisor $advisor
    ) {
        $store = storeConfigHelper::store();
        abort_unless($store, 403, 'No active Store context is selected.');

        $settings = $coverage->settings((int) $store->id);
        $countries = DB::table('countries')
            ->where('is_active', 1)
            ->orderBy('name')
            ->get(['iso2', 'name']);

        $entitlements = [];
        foreach (StoreServiceCoverageResolver::MODES as $mode) {
            $entitlements[$mode] = $coverage->entitlement((int) $store->id, $mode);
        }

        $recommendations = $advisor->recommendations((int) $store->id, $coverage);

        return view('store_panel.store_settings.service_coverage', compact(
            'store', 'settings', 'countries', 'entitlements', 'recommendations'
        ));
    }

    public function update(Request $request, StoreServiceCoverageResolver $coverage)
    {
        $store = storeConfigHelper::store();
        abort_unless($store, 403, 'No active Store context is selected.');

        $data = $request->validate([
            'zone_enabled' => ['required', 'boolean'],
            'nearby_enabled' => ['required', 'boolean'],
            'global_enabled' => ['required', 'boolean'],
            'nearby_radius_km' => ['nullable', 'numeric', 'min:0.1', 'max:20000'],
            'international_shipping_enabled' => ['required', 'boolean'],
            'shipping_provider_key' => ['nullable', 'string', 'max:120'],
            'serviceable_countries' => ['nullable', 'array', 'max:249'],
            'serviceable_countries.*' => ['required', 'string', 'size:2', 'distinct'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $countries = array_map('strtoupper', $data['serviceable_countries'] ?? []);
        if ($countries !== []) {
            $known = DB::table('countries')->whereIn('iso2', $countries)->pluck('iso2')
                ->map(fn ($code) => strtoupper((string) $code))->all();
            $unknown = array_values(array_diff($countries, $known));
            if ($unknown !== []) {
                throw ValidationException::withMessages([
                    'serviceable_countries' => 'Unknown destination country code(s): '.implode(', ', $unknown),
                ]);
            }
        }

        $data['serviceable_countries'] = $countries;
        $coverage->saveVendorSettings(
            (int) $store->id,
            $data,
            storeConfigHelper::actorId(),
            storeConfigHelper::authType() === 'admin' ? 'admin' : 'store_user'
        );

        return redirect()
            ->route('store-panel.store-settings.service-coverage.index')
            ->with('success', 'Service coverage preferences saved. Master Admin plan entitlement and higher-level policies remain authoritative.');
    }
}
