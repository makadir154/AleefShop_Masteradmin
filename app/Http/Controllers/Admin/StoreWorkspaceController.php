<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\EffectiveCapabilityResolver;
use App\Services\ScopePolicyResolver;
use App\Services\SubscriptionEntitlementResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StoreWorkspaceController extends Controller
{
    private const RESOURCES = [
        'branches' => 'Branches',
        'warehouses' => 'Warehouses',
        'cash_counters' => 'Cash Counters',
        'staff_users' => 'Staff Seats',
    ];

    private function authorizeMasterAdmin(): void
    {
        abort_unless(
            auth('admin')->check() && (int) auth('admin')->user()->role_id === 1,
            403,
            'Store workspace access is restricted to the Global Super Admin.'
        );
    }

    public function index(
        int $store,
        ScopePolicyResolver $policies,
        SubscriptionEntitlementResolver $entitlements,
        EffectiveCapabilityResolver $effective
    ) {
        $this->authorizeMasterAdmin();

        $storeRecord = DB::table('stores as s')
            ->leftJoin('modules as m', 'm.id', '=', 's.module_id')
            ->leftJoin('zones as z', 'z.id', '=', 's.zone_id')
            ->leftJoin('countries as c', function ($join) {
                $join->on('c.iso2', '=', 's.country_code');
            })
            ->where('s.id', $store)
            ->select([
                's.*',
                'm.module_name',
                'm.module_type',
                'm.status as module_status',
                'z.name as zone_name',
                'z.country as zone_country_id',
                'z.state as zone_state_id',
                'z.city as zone_city_id',
                'z.status as zone_status',
                'c.id as country_id',
                'c.name as country_name',
                'c.iso2 as country_iso2',
            ])
            ->first();

        abort_unless($storeRecord, 404, 'Store not found.');

        $scopes = $policies->scopesForEntity('store', $store);
        $subscription = $entitlements->subscriptionContext($store);
        $package = $subscription['package'] ?? null;

        $resources = [];
        foreach (self::RESOURCES as $key => $label) {
            $usage = $entitlements->usageFor($store, $key);
            $limit = $entitlements->limitFor($store, $key);
            $resources[$key] = [
                'label' => $label,
                'usage' => $usage,
                'limit' => $limit,
                'unlimited' => $limit === null,
                'plan_capacity_available' => $entitlements->canCreateResource($store, $key),
                'remaining' => $limit === null ? null : max(0, $limit - $usage),
            ];
        }

        $capabilityKeys = [
            'store.multi_branch' => 'Multiple Branches',
            'inventory.multi_warehouse' => 'Multiple Warehouses',
            'store.cash_counters' => 'Additional Cash Counters',
            'shared.staff_roles' => 'Additional Staff Seats & Role Permissions',
        ];
        $capabilities = [];
        foreach ($capabilityKeys as $key => $label) {
            $decision = $effective->resolve($key, $scopes, $store);
            $capabilities[] = [
                'key' => $key,
                'label' => $label,
                'allowed' => (bool) ($decision['allowed'] ?? false),
                'reason' => $decision['reason'] ?? 'unavailable',
            ];
        }

        $branches = Schema::hasTable('branches')
            ? DB::table('branches')->where('store_id', $store)
                ->whereNull('deleted_at')->orderByDesc('is_default')->orderBy('name')->get()
            : collect();
        $warehouses = Schema::hasTable('warehouses')
            ? DB::table('warehouses')->where('store_id', $store)
                ->when(Schema::hasColumn('warehouses', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
                ->orderByDesc('is_default')->orderBy('name')->get()
            : collect();
        $counters = Schema::hasTable('cash_counters')
            ? DB::table('cash_counters')->where('store_id', $store)
                ->whereNull('deleted_at')->orderByDesc('is_default')->orderBy('name')->get()
            : collect();
        $registers = Schema::hasTable('pos_registers')
            ? DB::table('pos_registers')->where('store_id', $store)->orderBy('name')->get()
            : collect();

        $subscriptionRow = $subscription['subscription'] ?? null;
        $subscriptionSummary = [
            'business_model' => (string) ($storeRecord->store_business_model ?? 'commission'),
            'valid' => (bool) ($subscription['subscription_valid'] ?? false),
            'package_name' => $package->package_name ?? null,
            'package_id' => $package->id ?? $subscriptionRow?->package_id,
            'expiry_date' => $subscriptionRow?->expiry_date,
            'capabilities' => $package->capabilities ?? null,
            'resource_limits' => $package->resource_limits ?? null,
        ];

        return view('admin-views.store-workspaces.index', compact(
            'storeRecord', 'scopes', 'resources', 'capabilities',
            'branches', 'warehouses', 'counters', 'registers',
            'subscriptionSummary'
        ));
    }

    public function update(Request $request, int $store)
    {
        $this->authorizeMasterAdmin();

        abort_unless(Schema::hasColumn('stores', 'store_category'), 409, 'The existing Store Master does not expose a store_category field.');

        $data = $request->validate([
            'store_category' => ['nullable', 'string', 'max:120'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($store, $data) {
            $record = DB::table('stores')->where('id', $store)->lockForUpdate()->first();
            abort_unless($record, 404, 'Store not found.');

            $before = ['store_category' => $record->store_category];
            DB::table('stores')->where('id', $store)->update([
                'store_category' => $data['store_category'] ?: null,
                'updated_at' => now(),
            ]);

            if (Schema::hasTable('aleefshop_audit_events')) {
                DB::table('aleefshop_audit_events')->insert([
                    'event_key' => 'store.business_category.updated',
                    'subject_type' => 'stores',
                    'subject_id' => $store,
                    'actor_id' => auth('admin')->id(),
                    'actor_type' => 'admin',
                    'store_id' => $store,
                    'before_data' => json_encode($before),
                    'after_data' => json_encode(['store_category' => $data['store_category'] ?: null]),
                    'reason' => $data['reason'],
                    'occurred_at' => now(),
                ]);
            }
        });

        return redirect()->route('admin.business-settings.store-workspaces.index', $store)
            ->with('success', 'Store business category updated and audit logged.');
    }
}
