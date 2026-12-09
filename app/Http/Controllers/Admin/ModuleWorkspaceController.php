<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Services\MasterCapabilityRegistry;
use App\Services\PlatformCapabilityService;
use App\Services\ScopePolicyResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ModuleWorkspaceController extends Controller
{
    private function authorizeMasterAdmin(): void
    {
        abort_unless(
            auth('admin')->check() && (int) auth('admin')->user()->role_id === 1,
            403,
            'Module workspace access is restricted to the Global Super Admin.'
        );
    }

    public function index(
        int $module,
        MasterCapabilityRegistry $registry,
        ScopePolicyResolver $policies
    ) {
        $this->authorizeMasterAdmin();

        $moduleRecord = Module::query()->findOrFail($module);
        $scopes = $policies->scopesForEntity('module', $module);
        $availability = $policies->resolve('module.available.'.$module, $scopes);

        $storeSummary = DB::table('stores as s')
            ->leftJoin('zones as z', 'z.id', '=', 's.zone_id')
            ->leftJoin('countries as country_by_code', function ($join) {
                $join->on(DB::raw('UPPER(country_by_code.iso2)'), '=', DB::raw('UPPER(s.country_code)'));
            })
            ->leftJoin('countries as country_by_zone', 'country_by_zone.id', '=', 'z.country')
            ->where('s.module_id', $module)
            ->selectRaw("COALESCE(NULLIF(UPPER(s.country_code), ''), UPPER(country_by_zone.iso2), UPPER(country_by_code.iso2)) as country_iso2")
            ->selectRaw('COUNT(*) as stores_count')
            ->selectRaw('SUM(CASE WHEN s.active = 1 THEN 1 ELSE 0 END) as active_stores_count')
            ->groupByRaw("COALESCE(NULLIF(UPPER(s.country_code), ''), UPPER(country_by_zone.iso2), UPPER(country_by_code.iso2))")
            ->orderByDesc('stores_count')
            ->get();

        $zoneCoverage = collect();
        if ((int) $moduleRecord->all_zone_service === 1) {
            // The legacy Module Master flag means this Module serves all
            // active Zones; do not interpret an empty module_zone pivot as no
            // coverage when this existing flag is enabled.
            $zoneCoverage = DB::table('zones as z')
                ->leftJoin('countries as c', 'c.id', '=', 'z.country')
                ->leftJoin('states as st', 'st.id', '=', 'z.state')
                ->leftJoin('cities as ci', 'ci.id', '=', 'z.city')
                ->where('z.status', 1)
                ->orderBy('c.name')
                ->orderBy('st.name')
                ->orderBy('ci.name')
                ->orderBy('z.name')
                ->get([
                    'z.id',
                    'z.name as zone_name',
                    'z.display_name',
                    'z.status as zone_status',
                    'c.name as country_name',
                    'c.iso2 as country_iso2',
                    'st.name as state_name',
                    'ci.name as city_name',
                ]);
            $zoneCoverage = $zoneCoverage->map(function ($zone) {
                $zone->per_km_shipping_charge = null;
                $zone->minimum_shipping_charge = null;
                $zone->maximum_shipping_charge = null;
                $zone->maximum_cod_order_amount = null;
                return $zone;
            });
        } elseif (Schema::hasTable('module_zone')) {
            $zoneCoverage = DB::table('module_zone as mz')
                ->join('zones as z', 'z.id', '=', 'mz.zone_id')
                ->leftJoin('countries as c', 'c.id', '=', 'z.country')
                ->leftJoin('states as st', 'st.id', '=', 'z.state')
                ->leftJoin('cities as ci', 'ci.id', '=', 'z.city')
                ->where('mz.module_id', $module)
                ->orderBy('c.name')
                ->orderBy('st.name')
                ->orderBy('ci.name')
                ->orderBy('z.name')
                ->get([
                    'z.id',
                    'z.name as zone_name',
                    'z.display_name',
                    'z.status as zone_status',
                    'c.name as country_name',
                    'c.iso2 as country_iso2',
                    'st.name as state_name',
                    'ci.name as city_name',
                    'mz.per_km_shipping_charge',
                    'mz.minimum_shipping_charge',
                    'mz.maximum_shipping_charge',
                    'mz.maximum_cod_order_amount',
                ]);
        }

        $featureGroups = [];
        foreach (PlatformCapabilityService::catalog() as $group => $items) {
            $featureGroups[$group] = array_map(function (array $item) use ($policies, $scopes) {
                $decision = $policies->resolve($item['key'], $scopes);
                $item['enabled'] = (bool) $decision['allowed'];
                $item['reason'] = $decision['reason'];
                $item['local_override'] = $this->localOverride($item['key'], (int) $scopes[count($scopes) - 1]['id']);
                return $item;
            }, $items);
        }

        $canonical = $registry->canonicalModules();
        $canonicalName = $canonical[$moduleRecord->module_type] ?? null;
        $totalStores = (int) DB::table('stores')->where('module_id', $module)->count();
        $activeStores = (int) DB::table('stores')->where('module_id', $module)->where('active', 1)->count();
        $totalZones = $zoneCoverage->count();
        $activeZones = $zoneCoverage->where('zone_status', 1)->count();

        return view('admin-views.module-workspaces.index', compact(
            'moduleRecord',
            'canonicalName',
            'availability',
            'storeSummary',
            'zoneCoverage',
            'featureGroups',
            'totalStores',
            'activeStores',
            'totalZones',
            'activeZones'
        ));
    }

    private function localOverride(string $key, int $moduleId): ?bool
    {
        if (Schema::hasTable('platform_scope_policies')) {
            $row = DB::table('platform_scope_policies')
                ->where('scope_type', 'module')
                ->where('scope_id', $moduleId)
                ->where('capability_key', $key)
                ->where(function ($query) {
                    $query->whereNull('effective_at')->orWhere('effective_at', '<=', now());
                })
                ->orderByDesc('version')
                ->orderByDesc('id')
                ->first();

            if ($row) {
                return (bool) $row->is_enabled;
            }
        }

        if (Schema::hasTable('platform_feature_controls')) {
            $value = DB::table('platform_feature_controls')
                ->where('scope_type', 'module')
                ->where('scope_id', $moduleId)
                ->where('capability_key', $key)
                ->value('is_enabled');

            return $value === null ? null : (bool) $value;
        }

        return null;
    }
}
