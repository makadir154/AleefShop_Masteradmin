<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Currency;
use App\Models\Module;
use App\Models\Store;
use App\Models\Zone;
use App\Scopes\ZoneScope;
use Illuminate\Http\Request;

class PlatformWorkspaceController extends Controller
{
    /**
     * Render the first integrated Global Control Plane overview.
     *
     * Read the existing platform masters; never create duplicate masters here.
     */
    public function index(Request $request)
    {
        abort_unless(
            auth('admin')->check() && (int) auth('admin')->user()->role_id === 1,
            403,
            'Global Control Plane access is restricted to Super Admin.'
        );

        $selectedCountryCode = (string) session('selected_country', 'all');
        $selectedCountry = null;

        if ($selectedCountryCode !== 'all') {
            $selectedCountry = Country::query()->where('iso2', $selectedCountryCode)->first();
            if (!$selectedCountry) {
                $selectedCountryCode = 'all';
            }
        }

        $totalCountries = Country::query()->count();
        $activeCountries = Country::query()->where('is_active', true)->count();
        $currencyReadyCountries = Country::query()
            ->whereNotNull('currency_code')
            ->whereNotNull('currency_symbol')
            ->count();
        $activeCurrencies = Currency::query()->where('is_active', true)->count();

        $modules = Module::query()->withCount('stores')->orderBy('module_name')->get();
        $totalModules = $modules->count();
        $activeModules = $modules->where('status', 1)->count();

        $zoneQuery = Zone::withoutGlobalScope(ZoneScope::class)
            ->with('countryRelation:id,name,iso2')
            ->withCount('stores');

        if ($selectedCountry) {
            $zoneQuery->where('country', $selectedCountry->id);
        }

        $totalZones = (clone $zoneQuery)->count();
        $activeZones = (clone $zoneQuery)->where('status', 1)->count();
        $zones = (clone $zoneQuery)->orderBy('name')->limit(12)->get();

        $storeQuery = Store::query();
        if ($selectedCountry) {
            $storeQuery->where('country_code', $selectedCountry->iso2);
        }

        $totalStores = (clone $storeQuery)->count();
        $activeStores = (clone $storeQuery)->where('active', 1)->count();

        $countries = Country::query()->orderBy('name')->paginate(20, [
            'id', 'name', 'iso2', 'iso3', 'phone_code',
            'currency_code', 'currency_symbol', 'is_active', 'is_default',
        ]);

        return view('admin-views.platform-workspaces.index', [
            'selectedCountryCode' => $selectedCountryCode,
            'selectedCountry' => $selectedCountry,
            'countries' => $countries,
            'modules' => $modules,
            'zones' => $zones,
            'metrics' => [
                'countries' => $totalCountries,
                'active_countries' => $activeCountries,
                'currency_ready_countries' => $currencyReadyCountries,
                'active_currencies' => $activeCurrencies,
                'modules' => $totalModules,
                'active_modules' => $activeModules,
                'zones' => $totalZones,
                'active_zones' => $activeZones,
                'stores' => $totalStores,
                'active_stores' => $activeStores,
            ],
        ]);
    }
}
