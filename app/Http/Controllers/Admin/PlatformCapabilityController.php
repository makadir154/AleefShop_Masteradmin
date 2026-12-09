<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Country;
use App\Models\Module;
use App\Models\State;
use App\Models\Store;
use App\Models\Zone;
use App\Scopes\ZoneScope;
use App\Services\MasterCapabilityRegistry;
use App\Services\ScopePolicyResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class PlatformCapabilityController extends Controller
{
    private const CONFIGURABLE_SCOPES = ['global', 'country', 'state', 'city', 'zone', 'module', 'store', 'branch', 'warehouse', 'cash_counter', 'pos_register'];
    private const SCOPE_ORDER = ['global', 'country', 'state', 'city', 'zone', 'module', 'store', 'branch', 'warehouse', 'cash_counter', 'pos_register'];

    private function authorizeSuperAdmin(): void
    {
        abort_unless(
            auth('admin')->check() && (int) auth('admin')->user()->role_id === 1,
            403,
            'Only the Global Super Admin can change platform-wide modules and features.'
        );
    }

    public function index(
        Request $request,
        MasterCapabilityRegistry $registry,
        ScopePolicyResolver $policies
    ) {
        $this->authorizeSuperAdmin();

        // Register code-owned capabilities without changing any administrator
        // enable/disable state already saved in the registry.
        if (Schema::hasTable('platform_capabilities')) {
            $registry->synchronize();
        }

        $selection = explode(':', (string) $request->query('scope_selection', ''), 2);
        $selectionType = count($selection) === 2 ? $selection[0] : null;
        $selectionId = count($selection) === 2 ? (int) $selection[1] : null;
        $scopeType = (string) $request->query('scope_type', $selectionType ?: 'global');
        if (! in_array($scopeType, self::CONFIGURABLE_SCOPES, true)) {
            $scopeType = 'global';
        }
        $scopeId = $scopeType === 'global'
            ? 0
            : (int) ($request->query('scope_id', $selectionType === $scopeType ? $selectionId : 0));
        if ($scopeType !== 'global' && $scopeId < 1) {
            $scopeType = 'global';
            $scopeId = 0;
        }

        $scopeOptions = $this->scopeOptions($request);
        $scopeChain = $scopeType === 'global'
            ? [['type' => 'global', 'id' => 0]]
            : $policies->scopesForEntity($scopeType, $scopeId);
        $scopeLabel = $this->scopeLabel($scopeType, $scopeId);

        $modules = Module::query()->orderBy('module_name')->get();
        $modules = $modules->map(function ($module) use ($scopeChain, $policies, $scopeType) {
            $key = 'module.available.'.(int) $module->id;
            $moduleScopes = $scopeChain;
            if (! collect($moduleScopes)->contains(fn ($scope) => $scope['type'] === 'module' && (int) $scope['id'] === (int) $module->id)) {
                $moduleScopes[] = ['type' => 'module', 'id' => (int) $module->id];
            }
            $moduleDecision = $policies->resolve($key, $moduleScopes);
            // A module's own Master status is checked separately. Its
            // module-scope policy is the setting being edited, not a parent
            // restriction that should lock its own switch permanently.
            $parentScopes = $this->parentScopesFor($scopeType, $moduleScopes);
            $parentDecision = $policies->resolve($key, $parentScopes);
            $module->effective_enabled = (string) $module->status === '1' && $moduleDecision['allowed'];
            $module->parent_allowed = $scopeType === 'global'
                || ((string) $module->status === '1' && $parentDecision['allowed']);
            $module->local_override = $this->localOverride($scopeType, $scopeId, $key);
            return $module;
        });

        $featureGroups = [];
        foreach (\App\Services\PlatformCapabilityService::catalog() as $group => $items) {
            $featureGroups[$group] = array_map(function (array $item) use ($scopeChain, $policies, $scopeType, $scopeId) {
                $decision = $policies->resolve($item['key'], $scopeChain);
                $parentScopes = $this->parentScopesFor($scopeType, $scopeChain);
                $parentDecision = $policies->resolve($item['key'], $parentScopes);
                $item['enabled'] = (bool) $decision['allowed'];
                $item['parent_allowed'] = (bool) $parentDecision['allowed'];
                if ($scopeType === 'module') {
                    $item['parent_allowed'] = $item['parent_allowed']
                        && (string) DB::table('modules')->where('id', $scopeId)->value('status') === '1';
                }
                $item['reason'] = $decision['reason'];
                $item['local_override'] = $this->localOverride($scopeType, $scopeId, $item['key']);
                $item['inherited'] = $item['local_override'] === null;
                return $item;
            }, $items);
        }

        return view('admin-views.platform-capabilities.index', compact(
            'modules',
            'featureGroups',
            'scopeType',
            'scopeId',
            'scopeLabel',
            'scopeOptions'
        ));
    }

    public function update(
        Request $request,
        ScopePolicyResolver $policies
    ) {
        $this->authorizeSuperAdmin();

        $data = $request->validate([
            'scope_type' => ['required', 'in:'.implode(',', self::CONFIGURABLE_SCOPES)],
            'scope_id' => ['required', 'integer', 'min:0'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'modules' => ['nullable', 'array'],
            'modules.*.id' => ['required', 'integer', 'distinct', 'exists:modules,id'],
            'modules.*.enabled' => ['required', 'boolean'],
            'features' => ['nullable', 'array'],
            'features.*.key' => ['required', 'string', 'distinct', 'max:140'],
            'features.*.enabled' => ['required', 'boolean'],
        ]);

        $scopeType = $data['scope_type'];
        $scopeId = (int) $data['scope_id'];
        if (($scopeType === 'global' && $scopeId !== 0) || ($scopeType !== 'global' && $scopeId < 1)) {
            throw ValidationException::withMessages(['scope_id' => 'Select a valid scope record.']);
        }

        if ($scopeType !== 'global') {
            // Confirms that the requested record exists in its authoritative
            // existing master before any policy rows are written.
            $policies->scopesForEntity($scopeType, $scopeId);
        }

        $knownKeys = collect(\App\Services\PlatformCapabilityService::catalog())
            ->flatten(1)->pluck('key')->all();
        foreach (($data['features'] ?? []) as $feature) {
            if (! in_array($feature['key'], $knownKeys, true)) {
                throw ValidationException::withMessages(['features' => 'Unknown platform feature key: '.$feature['key']]);
            }
        }

        DB::transaction(function () use ($data, $scopeType, $scopeId, $policies) {
            foreach (($data['modules'] ?? []) as $input) {
                $module = Module::query()->lockForUpdate()->findOrFail((int) $input['id']);
                $enabled = (bool) $input['enabled'];

                if ($scopeType === 'global') {
                    $before = (string) $module->status === '1';
                    if ($before !== $enabled) {
                        $module->status = $enabled ? '1' : '0';
                        $module->save();
                        $this->audit('platform.module.global_toggled', Module::class, (int) $module->id,
                            ['enabled' => $before],
                            ['enabled' => $enabled, 'module_type' => $module->module_type],
                            $data['reason'] ?? 'Global module availability changed.');
                    }
                } elseif ($scopeType !== 'module') {
                    $policies->set(
                        $scopeType,
                        $scopeId,
                        'module.available.'.(int) $module->id,
                        $enabled,
                        auth('admin')->id(),
                        $data['reason'] ?? 'Module availability changed at '.$scopeType.' scope.'
                    );
                }
            }

            foreach (($data['features'] ?? []) as $feature) {
                $policies->set(
                    $scopeType,
                    $scopeId,
                    $feature['key'],
                    (bool) $feature['enabled'],
                    auth('admin')->id(),
                    $data['reason'] ?? 'Capability setting changed at '.$scopeType.' scope.'
                );
            }
        });

        return redirect()
            ->route('admin.business-settings.platform-capabilities.index', [
                'scope_type' => $scopeType,
                'scope_id' => $scopeId,
            ])
            ->with('success', 'The selected workspace configuration was saved with an audit history.');
    }

    /**
     * Only true ancestors of the edited workspace can block its configuration.
     * Descendant policies remain effective for those descendants, but must not
     * lock an administrator out of changing the higher-level policy itself.
     */
    private function parentScopesFor(string $scopeType, array $scopeChain): array
    {
        $targetIndex = array_search($scopeType, self::SCOPE_ORDER, true);
        if ($targetIndex === false) {
            return [];
        }

        return array_values(array_filter($scopeChain, function ($scope) use ($targetIndex) {
            $scopeIndex = array_search($scope['type'] ?? '', self::SCOPE_ORDER, true);
            return $scopeIndex !== false && $scopeIndex < $targetIndex;
        }));
    }

    private function scopeOptions(Request $request): array
    {
        $countryId = (int) $request->query('country_id', 0);
        $stateId = (int) $request->query('state_id', 0);
        $cityId = (int) $request->query('city_id', 0);
        $selection = explode(':', (string) $request->query('scope_selection', ''), 2);
        $selectionType = count($selection) === 2 ? $selection[0] : '';
        $selectionId = count($selection) === 2 ? (int) $selection[1] : 0;
        $selectedType = (string) $request->query('scope_type', $selectionType);
        $selectedId = (int) $request->query('scope_id', $selectionId);
        $storeId = (int) $request->query('store_id', 0);
        $branchId = (int) $request->query('branch_id', 0);

        // Deep-linking to a physical workspace also scopes its selector lists
        // to the owning Store/Branch. This avoids showing unrelated locations.
        if ($selectedType === 'store' && $selectedId > 0) {
            $storeId = $selectedId;
        } elseif ($selectedType === 'branch' && $selectedId > 0 && Schema::hasTable('branches')) {
            $branch = DB::table('branches')->where('id', $selectedId)->first(['store_id']);
            $storeId = (int) ($branch->store_id ?? $storeId);
            $branchId = $selectedId;
        } elseif (in_array($selectedType, ['warehouse', 'cash_counter', 'pos_register'], true) && $selectedId > 0) {
            $table = [
                'warehouse' => 'warehouses',
                'cash_counter' => 'cash_counters',
                'pos_register' => 'pos_registers',
            ][$selectedType];
            if (Schema::hasTable($table)) {
                $location = DB::table($table)->where('id', $selectedId)->first();
                $storeId = (int) ($location->store_id ?? $storeId);
                $branchId = (int) ($location->branch_id ?? $branchId);
            }
        }

        $countries = Country::query()->orderBy('name')->get(['id', 'name', 'iso2']);
        $states = State::query()->when($countryId, fn ($q) => $q->where('country_id', $countryId))
            ->orderBy('name')->get(['id', 'name', 'country_id']);
        $cities = City::query()->when($stateId, fn ($q) => $q->where('state_id', $stateId))
            ->when($countryId, fn ($q) => $q->where('country_id', $countryId))
            ->orderBy('name')->get(['id', 'name', 'state_id', 'country_id']);
        $zones = Zone::withoutGlobalScope(ZoneScope::class)
            ->when($countryId, fn ($q) => $q->where('country', $countryId))
            ->when($stateId, fn ($q) => $q->where('state', $stateId))
            ->when($cityId, fn ($q) => $q->where('city', $cityId))
            ->orderBy('name')->get(['id', 'name', 'country', 'state', 'city']);
        $modules = Module::query()->orderBy('module_name')->get(['id', 'module_name']);
        $stores = Store::query()
            ->when($countryId, function ($q) use ($countryId) {
                $iso2 = strtoupper((string) Country::query()->whereKey($countryId)->value('iso2'));
                $zoneIds = DB::table('zones')->where('country', $countryId)->pluck('id');

                if ($iso2 !== '') {
                    $q->where(function ($scope) use ($iso2, $zoneIds) {
                        $scope->where('country_code', $iso2);
                        if ($zoneIds->isNotEmpty()) {
                            $scope->orWhere(function ($legacy) use ($zoneIds) {
                                $legacy->whereNull('country_code')->whereIn('zone_id', $zoneIds);
                            });
                        }
                    });
                }
            })
            ->when($stateId, fn ($q) => $q->whereHas('zone', fn ($z) => $z->where('state', $stateId)))
            ->when($cityId, fn ($q) => $q->whereHas('zone', fn ($z) => $z->where('city', $cityId)))
            ->when((int) $request->query('zone_id', 0), fn ($q, $id) => $q->where('zone_id', $id))
            ->orderBy('name')->get(['id', 'name', 'country_code', 'zone_id', 'module_id']);

        $branches = Schema::hasTable('branches')
            ? DB::table('branches')->when($storeId, fn ($q) => $q->where('store_id', $storeId))
                ->when(Schema::hasColumn('branches', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
                ->orderBy('name')->limit(500)->get(['id', 'name', 'store_id'])
            : collect();
        $warehouses = Schema::hasTable('warehouses')
            ? DB::table('warehouses')->when($storeId, fn ($q) => $q->where('store_id', $storeId))
                ->when($branchId && Schema::hasColumn('warehouses', 'branch_id'), fn ($q) => $q->where('branch_id', $branchId))
                ->when(Schema::hasColumn('warehouses', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
                ->orderBy('name')->limit(500)->get(['id', 'name', 'store_id'])
            : collect();
        $cashCounters = Schema::hasTable('cash_counters')
            ? DB::table('cash_counters')->when($storeId, fn ($q) => $q->where('store_id', $storeId))
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->when(Schema::hasColumn('cash_counters', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
                ->orderBy('name')->limit(500)->get(['id', 'name', 'store_id', 'branch_id'])
            : collect();
        $posRegisters = Schema::hasTable('pos_registers')
            ? DB::table('pos_registers')->when($storeId, fn ($q) => $q->where('store_id', $storeId))
                ->when($branchId && Schema::hasColumn('pos_registers', 'branch_id'), fn ($q) => $q->where('branch_id', $branchId))
                ->orderBy('name')->limit(500)->get(['id', 'name', 'store_id'])
            : collect();

        return compact('countries', 'states', 'cities', 'zones', 'modules', 'stores', 'branches', 'warehouses', 'cashCounters', 'posRegisters');
    }

    private function scopeLabel(string $scopeType, int $scopeId): string
    {
        if ($scopeType === 'global') {
            return 'Global · All Countries';
        }

        $table = [
            'country' => 'countries', 'state' => 'states', 'city' => 'cities',
            'zone' => 'zones', 'module' => 'modules', 'store' => 'stores',
            'branch' => 'branches', 'warehouse' => 'warehouses',
            'cash_counter' => 'cash_counters', 'pos_register' => 'pos_registers',
        ][$scopeType] ?? null;
        if (! $table || ! Schema::hasTable($table)) {
            return strtoupper($scopeType).' #'.$scopeId;
        }

        $column = $scopeType === 'module' ? 'module_name' : 'name';
        return (string) (DB::table($table)->where('id', $scopeId)->value($column) ?: (strtoupper($scopeType).' #'.$scopeId));
    }

    private function localOverride(string $scopeType, int $scopeId, string $key): ?bool
    {
        if ($scopeType === 'global') {
            $id = 0;
        } else {
            $id = $scopeId;
        }

        if (Schema::hasTable('platform_scope_policies')) {
            $row = DB::table('platform_scope_policies')
                ->where('scope_type', $scopeType)->where('scope_id', $id)->where('capability_key', $key)
                ->where(function ($q) { $q->whereNull('effective_at')->orWhere('effective_at', '<=', now()); })
                ->orderByDesc('version')->orderByDesc('id')->first();
            if ($row) {
                return (bool) $row->is_enabled;
            }
        }

        if (Schema::hasTable('platform_feature_controls')) {
            $value = DB::table('platform_feature_controls')
                ->where('scope_type', $scopeType)->where('scope_id', $id)->where('capability_key', $key)
                ->value('is_enabled');
            if ($value !== null) {
                return (bool) $value;
            }
        }

        return null;
    }

    private function audit(string $eventKey, string $subjectType, ?int $subjectId, array $before, array $after, string $reason): void
    {
        if (! Schema::hasTable('aleefshop_audit_events')) {
            return;
        }

        DB::table('aleefshop_audit_events')->insert([
            'event_key' => $eventKey, 'subject_type' => $subjectType, 'subject_id' => $subjectId,
            'actor_id' => auth('admin')->id(), 'actor_type' => 'admin',
            'before_data' => json_encode($before), 'after_data' => json_encode($after),
            'reason' => $reason, 'occurred_at' => now(),
        ]);
    }
}
