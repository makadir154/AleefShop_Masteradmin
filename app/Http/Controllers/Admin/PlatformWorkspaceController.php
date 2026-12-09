<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Country;
use App\Models\Currency;
use App\Models\Module;
use App\Models\State;
use App\Models\Store;
use App\Models\Zone;
use App\Scopes\ZoneScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PlatformWorkspaceController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(
            auth('admin')->check() && (int) auth('admin')->user()->role_id === 1,
            403,
            'Global Control Plane access is restricted to Super Admin.'
        );

        $filters = [
            'country_id' => (int) $request->query('country_id', 0),
            'state_id' => (int) $request->query('state_id', 0),
            'city_id' => (int) $request->query('city_id', 0),
            'zone_id' => (int) $request->query('zone_id', 0),
            'module_id' => (int) $request->query('module_id', 0),
            'store_id' => (int) $request->query('store_id', 0),
            'branch_id' => (int) $request->query('branch_id', 0),
            'warehouse_id' => (int) $request->query('warehouse_id', 0),
        ];

        // Preserve the legacy top-bar country selection when no explicit
        // overview filter was selected. "all" remains a true global view.
        if (! $filters['country_id'] && ! $request->has('country_id')) {
            $selectedCountryCode = (string) session('selected_country', 'all');
            if ($selectedCountryCode !== 'all') {
                $filters['country_id'] = (int) Country::query()
                    ->where('iso2', strtoupper($selectedCountryCode))->value('id');
            }
        }

        $country = $filters['country_id']
            ? Country::query()->find($filters['country_id'])
            : null;
        $state = $filters['state_id'] ? State::query()->find($filters['state_id']) : null;
        $city = $filters['city_id'] ? City::query()->find($filters['city_id']) : null;
        $zone = $filters['zone_id']
            ? Zone::withoutGlobalScope(ZoneScope::class)->find($filters['zone_id'])
            : null;
        $module = $filters['module_id'] ? Module::query()->find($filters['module_id']) : null;
        $store = $filters['store_id'] ? Store::query()->find($filters['store_id']) : null;

        // Reject inconsistent filter chains instead of silently mixing records
        // from different countries or administrative areas.
        abort_if($filters['country_id'] && ! $country, 404, 'Country not found.');
        abort_if($filters['state_id'] && (! $state || ($filters['country_id'] && (int) $state->country_id !== $filters['country_id'])), 422, 'State does not belong to the selected country.');
        abort_if($filters['city_id'] && (! $city || ($filters['state_id'] && (int) $city->state_id !== $filters['state_id']) || ($filters['country_id'] && (int) $city->country_id !== $filters['country_id'])), 422, 'City does not belong to the selected geography.');
        abort_if($filters['zone_id'] && (! $zone
            || ($filters['country_id'] && (int) $zone->country !== $filters['country_id'])
            || ($filters['state_id'] && (int) $zone->state !== $filters['state_id'])
            || ($filters['city_id'] && (int) $zone->city !== $filters['city_id'])), 422, 'Zone does not belong to the selected geography.');
        abort_if($filters['module_id'] && ! $module, 404, 'Module not found.');
        abort_if($filters['store_id'] && ! $store, 404, 'Store not found.');

        $countryQuery = Country::query();
        if ($country) {
            $countryQuery->whereKey($country->id);
        }

        // Metric queries resolve to the exact selected entity. Separate
        // option queries retain the child lists needed for cascading filters.
        $stateQuery = State::query();
        if ($filters['country_id']) {
            $stateQuery->where('country_id', $filters['country_id']);
        }
        if ($filters['state_id']) {
            $stateQuery->whereKey($filters['state_id']);
        }

        $cityQuery = City::query();
        if ($filters['country_id']) {
            $cityQuery->where('country_id', $filters['country_id']);
        }
        if ($filters['state_id']) {
            $cityQuery->where('state_id', $filters['state_id']);
        }
        if ($filters['city_id']) {
            $cityQuery->whereKey($filters['city_id']);
        }

        $zoneQuery = Zone::withoutGlobalScope(ZoneScope::class);
        if ($filters['country_id']) {
            $zoneQuery->where('country', $filters['country_id']);
        }
        if ($filters['state_id']) {
            $zoneQuery->where('state', $filters['state_id']);
        }
        if ($filters['city_id']) {
            $zoneQuery->where('city', $filters['city_id']);
        }
        if ($filters['zone_id']) {
            $zoneQuery->whereKey($filters['zone_id']);
        }

        $stateOptionsQuery = State::query();
        if ($filters['country_id']) {
            $stateOptionsQuery->where('country_id', $filters['country_id']);
        }

        $cityOptionsQuery = City::query();
        if ($filters['country_id']) {
            $cityOptionsQuery->where('country_id', $filters['country_id']);
        }
        if ($filters['state_id']) {
            $cityOptionsQuery->where('state_id', $filters['state_id']);
        }

        $zoneOptionsQuery = Zone::withoutGlobalScope(ZoneScope::class);
        if ($filters['country_id']) {
            $zoneOptionsQuery->where('country', $filters['country_id']);
        }
        if ($filters['state_id']) {
            $zoneOptionsQuery->where('state', $filters['state_id']);
        }
        if ($filters['city_id']) {
            $zoneOptionsQuery->where('city', $filters['city_id']);
        }

        $selectedBranch = $filters['branch_id'] && Schema::hasTable('branches')
            ? DB::table('branches')->where('id', $filters['branch_id'])->first()
            : null;
        $selectedWarehouse = $filters['warehouse_id'] && Schema::hasTable('warehouses')
            ? DB::table('warehouses')->where('id', $filters['warehouse_id'])->first()
            : null;

        abort_if($filters['branch_id'] && ! $selectedBranch, 404, 'Branch not found.');
        abort_if($filters['warehouse_id'] && ! $selectedWarehouse, 404, 'Warehouse not found.');
        abort_if($selectedBranch && $filters['store_id'] && (int) $selectedBranch->store_id !== $filters['store_id'], 422, 'Branch does not belong to the selected Store.');
        abort_if($selectedWarehouse && $filters['store_id'] && (int) $selectedWarehouse->store_id !== $filters['store_id'], 422, 'Warehouse does not belong to the selected Store.');
        abort_if($selectedWarehouse && $selectedBranch && Schema::hasColumn('warehouses', 'branch_id')
            && (int) ($selectedWarehouse->branch_id ?? 0) !== (int) $selectedBranch->id,
            422,
            'Warehouse is not assigned to the selected Branch.');

        $storeQuery = Store::query();
        if ($filters['country_id']) {
            $iso2 = strtoupper((string) ($country?->iso2 ?? ''));
            $countryZoneIds = DB::table('zones')
                ->where('country', $filters['country_id'])
                ->pluck('id');

            if ($iso2 !== '') {
                $storeQuery->where(function ($query) use ($iso2, $countryZoneIds) {
                    $query->where('country_code', $iso2);

                    // Older Store rows may not have country_code populated.
                    // Fall back to the Store's existing Zone only when the
                    // country_code is null; conflicting explicit codes are not
                    // silently overridden by a location relationship.
                    if ($countryZoneIds->isNotEmpty()) {
                        $query->orWhere(function ($legacy) use ($countryZoneIds) {
                            $legacy->whereNull('country_code')->whereIn('zone_id', $countryZoneIds);
                        });
                    }
                });
            }
        }
        if ($filters['state_id'] || $filters['city_id']) {
            $matchingZones = DB::table('zones')
                ->when($filters['state_id'], fn ($q) => $q->where('state', $filters['state_id']))
                ->when($filters['city_id'], fn ($q) => $q->where('city', $filters['city_id']))
                ->pluck('id');
            $storeQuery->whereIn('zone_id', $matchingZones);
        }
        if ($filters['zone_id']) {
            $storeQuery->where('zone_id', $filters['zone_id']);
        }
        if ($filters['module_id']) {
            $storeQuery->where('module_id', $filters['module_id']);
        }
        if ($filters['store_id']) {
            $storeQuery->whereKey($filters['store_id']);
        }
        if ($selectedBranch) {
            abort_unless(
                (clone $storeQuery)->whereKey((int) $selectedBranch->store_id)->exists(),
                422,
                'Selected Branch is outside the current geography / module filters.'
            );
            $storeQuery->whereKey((int) $selectedBranch->store_id);
        }
        if ($selectedWarehouse) {
            abort_unless(
                (clone $storeQuery)->whereKey((int) $selectedWarehouse->store_id)->exists(),
                422,
                'Selected Warehouse is outside the current geography / module filters.'
            );
            $storeQuery->whereKey((int) $selectedWarehouse->store_id);
        }

        $locationScope = app(\App\Services\PlatformWorkspaceScopeResolver::class)->resolve($filters, $storeQuery);
        $storeQuery = $locationScope['store_query'];
        $storeIds = $locationScope['store_ids'];
        $selectedBranch = $locationScope['branch'];
        $selectedWarehouse = $locationScope['warehouse'];
        $effectiveBranchId = $filters['branch_id'] ?: (int) ($selectedWarehouse->branch_id ?? 0);
        $reportFilters = $filters;
        if ($effectiveBranchId > 0) {
            $reportFilters['branch_id'] = $effectiveBranchId;
        }
        $geographyOrBusinessFilterActive = collect($filters)->contains(fn ($value) => $value > 0);

        $branchQuery = Schema::hasTable('branches') ? DB::table('branches') : null;
        if ($branchQuery) {
            if (Schema::hasColumn('branches', 'deleted_at')) {
                $branchQuery->whereNull('deleted_at');
            }
            if ($storeIds) {
                $branchQuery->whereIn('store_id', $storeIds);
            } else {
                $branchQuery->whereRaw('1 = 0');
            }
            if ($effectiveBranchId > 0) {
                $branchQuery->where('id', $effectiveBranchId);
            } elseif ($filters['warehouse_id']) {
                // The selected legacy Warehouse has no branch link. Do not
                // imply that every Store Branch owns that Warehouse.
                $branchQuery->whereRaw('1 = 0');
            }
        }

        $branchIds = $branchQuery ? (clone $branchQuery)->pluck('id')->all() : [];
        $warehouseQuery = Schema::hasTable('warehouses') ? DB::table('warehouses') : null;
        if ($warehouseQuery) {
            if (Schema::hasColumn('warehouses', 'deleted_at')) {
                $warehouseQuery->whereNull('deleted_at');
            }
            if ($storeIds) {
                $warehouseQuery->whereIn('store_id', $storeIds);
            } else {
                $warehouseQuery->whereRaw('1 = 0');
            }

            if ($filters['warehouse_id']) {
                $warehouseQuery->where('id', $filters['warehouse_id']);
            } elseif ($filters['branch_id'] && Schema::hasColumn('warehouses', 'branch_id')) {
                // Existing warehouses created before branch linkage remain
                // visible within their own Store; new warehouses are branch-bound.
                $warehouseQuery->where(function ($query) use ($filters) {
                    $query->where('branch_id', $filters['branch_id'])
                        ->orWhereNull('branch_id');
                });
            }
        }

        $warehouseIds = $warehouseQuery ? (clone $warehouseQuery)->pluck('id')->all() : [];
        $counterQuery = Schema::hasTable('cash_counters') ? DB::table('cash_counters') : null;
        if ($counterQuery) {
            if (Schema::hasColumn('cash_counters', 'deleted_at')) {
                $counterQuery->whereNull('deleted_at');
            }
            if ($storeIds) {
                $counterQuery->whereIn('store_id', $storeIds);
            } else {
                $counterQuery->whereRaw('1 = 0');
            }

            if ($effectiveBranchId > 0 && Schema::hasColumn('cash_counters', 'branch_id')) {
                $counterQuery->where('branch_id', $effectiveBranchId);
            } elseif ($filters['warehouse_id']) {
                // A warehouse without a branch_id cannot safely be attributed
                // to any cash counter.
                $counterQuery->whereRaw('1 = 0');
            } elseif ($branchIds && Schema::hasColumn('cash_counters', 'branch_id')) {
                $counterQuery->whereIn('branch_id', $branchIds);
            }
        }

        $modules = Module::query()->orderBy('module_name')->get();
        // Show the 20 approved AleefShop business domains without inserting
        // placeholder rows into the legacy Mostofa-Adnan modules master.
        $canonicalModuleDirectory = collect(app(\\App\\Services\\MasterCapabilityRegistry::class)->canonicalModules())
            ->map(function (string $label, string $type) use ($modules) {
                $matches = $modules->where('module_type', $type)->values();
                return [
                    'type' => $type,
                    'label' => $label,
                    'records' => $matches,
                    'provisioned' => $matches->isNotEmpty(),
                ];
            })->values();
        $moduleCounts = $storeIds
            ? DB::table('stores')->select('module_id', DB::raw('COUNT(*) as stores_count'))
                ->whereIn('id', $storeIds)->groupBy('module_id')->pluck('stores_count', 'module_id')
            : collect();

        $stores = (clone $storeQuery)->orderBy('name')->limit(20)->get([
            'id', 'name', 'store_category', 'country_code', 'currency_code',
            'zone_id', 'module_id', 'active', 'vendor_id',
        ]);

        $zones = (clone $zoneQuery)->orderBy('name')->limit(20)->get();
        $branches = $branchQuery ? (clone $branchQuery)->orderBy('name')->limit(20)->get() : collect();
        $warehouses = $warehouseQuery ? (clone $warehouseQuery)->orderBy('name')->limit(20)->get() : collect();

        $metrics = [
            'countries' => (clone $countryQuery)->count(),
            'active_countries' => (clone $countryQuery)->where('is_active', true)->count(),
            'states' => (clone $stateQuery)->count(),
            'cities' => (clone $cityQuery)->count(),
            'zones' => (clone $zoneQuery)->count(),
            'active_zones' => (clone $zoneQuery)->where('status', 1)->count(),
            'modules' => $modules->count(),
            'active_modules' => $modules->where('status', 1)->count(),
            'stores' => count($storeIds),
            'active_stores' => (clone $storeQuery)->where('active', 1)->count(),
            'branches' => $branchQuery ? (clone $branchQuery)->count() : 0,
            'warehouses' => $warehouseQuery ? (clone $warehouseQuery)->count() : 0,
            'cash_counters' => $counterQuery ? (clone $counterQuery)->count() : 0,
            'active_currencies' => Currency::query()->where('is_active', true)->count(),
        ];

        $reportCounts = [
            'orders' => $this->countScopedTable('orders', $storeIds, $geographyOrBusinessFilterActive, $reportFilters, $warehouseIds),
            'sales' => $this->countScopedTable('sales', $storeIds, $geographyOrBusinessFilterActive, $reportFilters, $warehouseIds),
            'stock_movements' => $this->countScopedTable('stock_movements', $storeIds, $geographyOrBusinessFilterActive, $reportFilters, $warehouseIds),
            'account_transactions' => $this->countScopedTable('store_account_transactions', $storeIds, $geographyOrBusinessFilterActive, $reportFilters, $warehouseIds),
            'journal_entries' => $this->countScopedTable('store_journal_entries', $storeIds, $geographyOrBusinessFilterActive, $reportFilters, $warehouseIds),
            'audit_events' => $this->countScopedTable('aleefshop_audit_events', $storeIds, $geographyOrBusinessFilterActive, $reportFilters, $warehouseIds),
        ];

        $recentAudits = collect();
        if (Schema::hasTable('aleefshop_audit_events')) {
            $auditTable = 'aleefshop_audit_events';
            $auditQuery = DB::table($auditTable);

            if (Schema::hasColumn($auditTable, 'store_id')) {
                if ($storeIds) {
                    $auditQuery->whereIn('store_id', $storeIds);
                } elseif ($geographyOrBusinessFilterActive) {
                    $auditQuery->whereRaw('1 = 0');
                }
            } elseif ($geographyOrBusinessFilterActive) {
                $auditQuery->whereRaw('1 = 0');
            }

            // Audit rows without Branch/Warehouse columns are not treated as
            // branch-level evidence. Never show broader Store events as if they
            // were scoped to the selected physical location.
            if ($effectiveBranchId > 0) {
                if (Schema::hasColumn($auditTable, 'branch_id')) {
                    $auditQuery->where('branch_id', $effectiveBranchId);
                } elseif (Schema::hasColumn($auditTable, 'warehouse_id') && $warehouseIds) {
                    $auditQuery->whereIn('warehouse_id', $warehouseIds);
                } else {
                    $auditQuery->whereRaw('1 = 0');
                }
            }

            if ($filters['warehouse_id']) {
                if (Schema::hasColumn($auditTable, 'warehouse_id')) {
                    $auditQuery->where('warehouse_id', $filters['warehouse_id']);
                } else {
                    $auditQuery->whereRaw('1 = 0');
                }
            }

            $recentAudits = $auditQuery->orderByDesc('occurred_at')->limit(8)->get();
        }

        $storeCategories = $storeIds
            ? DB::table('stores')->whereIn('id', $storeIds)->select('store_category', DB::raw('COUNT(*) as total'))
                ->groupBy('store_category')->orderByDesc('total')->get()
            : collect();

        // Global Country Business Directory: aggregate counts by existing ISO2
        // country code and existing zone.country ID without creating a second
        // country directory table.
        $storeCountsByCountry = DB::table('stores')
            ->leftJoin('zones as store_zones', 'stores.zone_id', '=', 'store_zones.id')
            ->leftJoin('countries as zone_countries', 'store_zones.country', '=', 'zone_countries.id')
            ->selectRaw("COALESCE(NULLIF(UPPER(stores.country_code), ''), UPPER(zone_countries.iso2)) as resolved_country_code, COUNT(*) as total")
            ->groupByRaw("COALESCE(NULLIF(UPPER(stores.country_code), ''), UPPER(zone_countries.iso2))")
            ->pluck('total', 'resolved_country_code');
        $zoneCountsByCountry = DB::table('zones')
            ->select('country', DB::raw('COUNT(*) as total'))
            ->groupBy('country')->pluck('total', 'country');
        $stateCountsByCountry = DB::table('states')
            ->select('country_id', DB::raw('COUNT(*) as total'))
            ->groupBy('country_id')->pluck('total', 'country_id');
        $countryDirectory = Country::query()->orderBy('name')->get([
            'id', 'name', 'iso2', 'currency_code', 'is_active',
        ])->map(function ($item) use ($storeCountsByCountry, $zoneCountsByCountry, $stateCountsByCountry) {
            $item->stores_count = (int) ($storeCountsByCountry[strtoupper((string) $item->iso2)] ?? 0);
            $item->zones_count = (int) ($zoneCountsByCountry[$item->id] ?? 0);
            $item->states_count = (int) ($stateCountsByCountry[$item->id] ?? 0);
            return $item;
        });

        $filtersData = [
            'countries' => Country::query()->orderBy('name')->get(['id', 'name', 'iso2']),
            'states' => (clone $stateOptionsQuery)->orderBy('name')->get(['id', 'name', 'country_id']),
            'cities' => (clone $cityOptionsQuery)->orderBy('name')->get(['id', 'name', 'state_id', 'country_id']),
            'zones' => (clone $zoneOptionsQuery)->orderBy('name')->get(['id', 'name', 'country', 'state', 'city']),
            'modules' => $modules,
            'stores' => (clone $storeQuery)->orderBy('name')->limit(500)->get(['id', 'name', 'module_id', 'zone_id']),
            'branches' => $branchQuery ? (clone $branchQuery)->orderBy('name')->limit(500)->get(['id', 'name', 'store_id']) : collect(),
            'warehouses' => $warehouseQuery ? (clone $warehouseQuery)->orderBy('name')->limit(500)->get(['id', 'name', 'store_id', 'branch_id']) : collect(),
        ];

        return view('admin-views.platform-workspaces.index', [
            'filters' => $filters,
            'selectedCountry' => $country,
            'selectedState' => $state,
            'selectedCity' => $city,
            'selectedZone' => $zone,
            'selectedModule' => $module,
            'selectedStore' => $store,
            'selectedBranch' => $selectedBranch,
            'selectedWarehouse' => $selectedWarehouse,
            'metrics' => $metrics,
            'reportCounts' => $reportCounts,
            'modules' => $modules,
            'canonicalModuleDirectory' => $canonicalModuleDirectory,
            'moduleCounts' => $moduleCounts,
            'zones' => $zones,
            'stores' => $stores,
            'branches' => $branches,
            'warehouses' => $warehouses,
            'storeCategories' => $storeCategories,
            'countryDirectory' => $countryDirectory,
            'recentAudits' => $recentAudits,
            'filtersData' => $filtersData,
        ]);
    }

    private function countScopedTable(string $table, array $storeIds, bool $filtered, array $filters, array $warehouseIds): int
    {
        if (! Schema::hasTable($table)) {
            return 0;
        }

        $hasStore = Schema::hasColumn($table, 'store_id');
        $hasBranch = Schema::hasColumn($table, 'branch_id');
        $hasWarehouse = Schema::hasColumn($table, 'warehouse_id');

        $query = DB::table($table);

        if ($hasStore) {
            if ($storeIds) {
                $query->whereIn('store_id', $storeIds);
            } elseif ($filtered) {
                return 0;
            }
        } elseif ($hasWarehouse) {
            if ($warehouseIds) {
                $query->whereIn('warehouse_id', $warehouseIds);
            } elseif ($filtered) {
                return 0;
            }
        } elseif ($filtered) {
            return 0;
        }

        $branchId = (int) ($filters['branch_id'] ?? 0);
        $warehouseId = (int) ($filters['warehouse_id'] ?? 0);

        if ($branchId > 0) {
            if ($hasBranch) {
                $query->where('branch_id', $branchId);
            } elseif ($hasWarehouse && $warehouseIds) {
                $query->whereIn('warehouse_id', $warehouseIds);
            } else {
                // This source table cannot prove that its rows belong to the
                // requested physical branch, so do not expose broader totals.
                return 0;
            }
        }

        if ($warehouseId > 0) {
            if (! $hasWarehouse) {
                // A Branch-level column cannot prove that a row belongs to
                // one selected Warehouse; do not widen a Warehouse report.
                return 0;
            }

            $query->where('warehouse_id', $warehouseId);
        } elseif ($branchId > 0 && $hasWarehouse && ! $hasBranch) {
            if ($warehouseIds) {
                $query->whereIn('warehouse_id', $warehouseIds);
            } else {
                return 0;
            }
        } elseif ($hasWarehouse && $filtered && $warehouseIds) {
            $query->whereIn('warehouse_id', $warehouseIds);
        }

        return (int) $query->count();
    }
}
