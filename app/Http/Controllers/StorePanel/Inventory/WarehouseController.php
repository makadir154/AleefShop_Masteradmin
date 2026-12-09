<?php

namespace App\Http\Controllers\StorePanel\Inventory;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Http\Controllers\StorePanel\Controller;
use App\Models\StorePanel\Warehouse;
use App\Services\ScopePolicyResolver;
use App\Services\SubscriptionEntitlementResolver;
use App\Services\EffectiveCapabilityResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Schema;

class WarehouseController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $storeId = (int) storeConfigHelper::storeId();
        $entitlements = app(SubscriptionEntitlementResolver::class);
        $warehouseUsage = $entitlements->usageFor($storeId, 'warehouses');
        $warehouseLimit = $entitlements->limitFor($storeId, 'warehouses');
        $canAddWarehouse = $this->canAddWarehouse($storeId);

        $warehouses = $this->baseQuery()
            ->with(['branch:id,name'])
            ->withCount('stocks')
            ->when($q, fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            }))
            ->latest('id')
            ->paginate((int) $request->get('per_page', 20));

        if (!$request->expectsJson()) {
            return view('store-panel::inventory.warehouses.index', compact('warehouses', 'q', 'warehouseUsage', 'warehouseLimit', 'canAddWarehouse'));
        }

        return response()->json(['ok' => true, 'data' => $warehouses]);
    }

    public function create()
    {
        $store = storeConfigHelper::store();
        abort_unless($store, 403, 'No active store selected.');

        $this->assertCanAddWarehouse((int) $store->id);
        $branchId = DB::table('branches')->where('store_id', $store->id)->where('is_default', true)->value('id');
        $branches = DB::table('branches')->where('store_id', $store->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        $warehouse = new Warehouse([
            'branch_id' => $branchId,
            'type' => app(SubscriptionEntitlementResolver::class)->usageFor((int) $store->id, 'warehouses') > 0 ? 'branch' : 'main',
            'country_code' => $store->country_code,
            'currency_code' => $store->currency_code,
            'is_active' => true,
        ]);

        return view('store-panel::inventory.warehouses.create', compact('warehouse', 'branches'));
    }

    public function edit(Warehouse $warehouse)
    {
        $this->ensureOwnWarehouse($warehouse);
        $branches = DB::table('branches')->where('store_id', $warehouse->store_id)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        return view('store-panel::inventory.warehouses.edit', compact('warehouse', 'branches'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $store = storeConfigHelper::store();

        abort_unless($store, 403, 'No active store selected.');

        $warehouse = DB::transaction(function () use ($request, $data, $store) {
            // Serialize the capacity check with Branch/Cash Counter creation.
            DB::table('stores')->where('id', $store->id)->lockForUpdate()->first();
            $this->assertCanAddWarehouse((int) $store->id);

            $data['store_id'] = $store->id;
            $data['vendor_id'] = $store->vendor_id;
            $data['country_code'] = $data['country_code'] ?? $store->country_code;
            $data['currency_code'] = $data['currency_code'] ?? $store->currency_code;
            $data['branch_id'] = $data['branch_id'] ?? DB::table('branches')->where('store_id', $store->id)->where('is_default', true)->value('id');
            if (! empty($data['branch_id'])) {
                abort_unless(DB::table('branches')->where('id', $data['branch_id'])->where('store_id', $store->id)->where('is_active', true)->exists(), 422, 'Selected branch is not active in this store.');
            }
            $data['code'] = $data['code'] ?: $this->nextCode($store->id);

            if (!empty($data['is_default'])) {
                Warehouse::where('store_id', $store->id)->update(['is_default' => false]);
            }

            $warehouse = Warehouse::create($data);
            $this->audit('store.warehouse.created', $warehouse, [], $warehouse->only([
                'branch_id', 'code', 'name', 'type', 'is_default', 'is_active', 'country_code', 'currency_code',
            ]));

            return $warehouse;
        });

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Warehouse created.', 'data' => $warehouse], 201);
        }

        return redirect()->route('store-panel.inventory.warehouses.index')->with('success', 'Warehouse created.');
    }

    public function show(Request $request, Warehouse $warehouse)
    {
        $this->ensureOwnWarehouse($warehouse);
        $warehouse->load(['stocks.product:id,name,sku,barcode,stock,min_stock', 'stocks.variant:id,name,sku,barcode']);

        if (!$request->expectsJson()) {
            return view('store-panel::inventory.warehouses.show', compact('warehouse'));
        }

        return response()->json(['ok' => true, 'data' => $warehouse]);
    }

    public function update(Request $request, Warehouse $warehouse)
    {
        $this->ensureOwnWarehouse($warehouse);
        $data = $this->validated($request, $warehouse->id);

        $updatedWarehouse = DB::transaction(function () use ($request, $warehouse, $data) {
            // Keep the same Store -> Warehouse lock order as resource creation.
            DB::table('stores')->where('id', $warehouse->store_id)->lockForUpdate()->first();
            $locked = Warehouse::query()->lockForUpdate()->findOrFail($warehouse->id);

            $data['store_id'] = $locked->store_id;
            $data['vendor_id'] = $locked->vendor_id;
            $before = $locked->only([
                'branch_id', 'code', 'name', 'type', 'is_default', 'is_active', 'country_code', 'currency_code',
            ]);
            if ($locked->is_default && empty($data['is_default'])) {
                abort(422, 'The Store must retain one Main Warehouse. Mark another active Warehouse as Main first.');
            }

            if ($locked->is_default && empty($data['is_active'])) {
                abort(422, 'The Main Warehouse must remain active. Assign another warehouse as Main before changing this one.');
            }

            if (! $locked->is_active && ! empty($data['is_active'])) {
                $this->assertCanAddWarehouse((int) $locked->store_id);
            }
            if (! empty($data['branch_id'])) {
                abort_unless(DB::table('branches')->where('id', $data['branch_id'])->where('store_id', $locked->store_id)->where('is_active', true)->exists(), 422, 'Selected branch is not active in this store.');
            }

            if (!empty($data['is_default'])) {
                Warehouse::where('store_id', $locked->store_id)
                    ->whereKeyNot($locked->id)
                    ->update(['is_default' => false]);
            }

            $locked->update($data);
            $this->audit('store.warehouse.updated', $locked, $before, $locked->fresh()->only(array_keys($before)));

            return $locked;
        });

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Warehouse updated.', 'data' => $updatedWarehouse->refresh()]);
        }

        return redirect()->route('store-panel.inventory.warehouses.index')->with('success', 'Warehouse updated.');
    }

    public function destroy(Request $request, Warehouse $warehouse)
    {
        $this->ensureOwnWarehouse($warehouse);
        abort_if($warehouse->is_default, 422, 'The Main Warehouse cannot be deactivated. Assign another warehouse as Main first.');

        if ($warehouse->stocks()->where('qty', '!=', 0)->exists()) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Warehouse has stock and cannot be deleted.'], 422);
            }
            return back()->with('error', 'Warehouse has stock and cannot be deleted.');
        }

        // Keep location references and inventory audit history; disable instead of deleting.
        $before = $warehouse->only(['is_active', 'is_default']);
        $warehouse->update(['is_active' => false, 'is_default' => false]);
        $this->audit('store.warehouse.deactivated', $warehouse, $before, [
            'is_active' => false,
            'is_default' => false,
        ]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Warehouse deleted.']);
        }

        return back()->with('success', 'Warehouse deleted.');
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'code' => ['nullable', 'string', 'max:80', Rule::unique('warehouses', 'code')->ignore($ignoreId)],
            'type' => ['required', Rule::in(['main', 'branch', 'vendor', '3pl'])],
            'branch_id' => [
                'nullable',
                'integer',
                Rule::exists('branches', 'id')->where(fn ($query) => $query
                    ->where('store_id', storeConfigHelper::storeId())
                    ->where('is_active', true)),
            ],
            'country' => ['nullable', 'string', 'max:100'],
            'country_code' => ['nullable', 'string', 'max:3'],
            'currency' => ['nullable', 'string', 'max:80'],
            'currency_code' => ['nullable', 'string', 'max:3'],
            'address' => ['nullable', 'string'],
            'contact_person' => ['nullable', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:160'],
            'is_default' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string'],
        ]);
    }

    private function baseQuery()
    {
        $storeId = storeConfigHelper::storeId();
        $vendorId = storeConfigHelper::vendorId();

        abort_unless($storeId && $vendorId, 403, 'No active store selected.');

        return Warehouse::query()->where('store_id', $storeId)->where('vendor_id', $vendorId);
    }

    private function ensureOwnWarehouse(Warehouse $warehouse): void
    {
        abort_if(
            (int) $warehouse->store_id !== (int) storeConfigHelper::storeId()
            || (int) $warehouse->vendor_id !== (int) storeConfigHelper::vendorId(),
            403,
            'This warehouse does not belong to your current store.'
        );
    }


    private function audit(string $event, Warehouse $warehouse, array $before, array $after): void
    {
        if (! Schema::hasTable('aleefshop_audit_events')) {
            return;
        }

        DB::table('aleefshop_audit_events')->insert([
            'event_key' => $event,
            'subject_type' => Warehouse::class,
            'subject_id' => $warehouse->id,
            'actor_id' => storeConfigHelper::actorId(),
            'actor_type' => 'store_user',
            'store_id' => $warehouse->store_id,
            'branch_id' => $warehouse->branch_id,
            'before_data' => json_encode($before),
            'after_data' => json_encode($after),
            'reason' => 'Warehouse configuration changed by an authorized Store Admin.',
            'occurred_at' => now(),
        ]);
    }

    private function canAddWarehouse(int $storeId): bool
    {
        $entitlements = app(SubscriptionEntitlementResolver::class);
        if (! $entitlements->canCreateResource($storeId, 'warehouses')) {
            return false;
        }

        // The included Main Warehouse is covered by the base plan. Additional
        // warehouses require plan capacity and the effective master policy.
        if ($entitlements->usageFor($storeId, 'warehouses') > 0) {
            $scopes = app(ScopePolicyResolver::class)->scopesForEntity('store', $storeId);
            $decision = app(EffectiveCapabilityResolver::class)->resolve(
                'inventory.multi_warehouse',
                $scopes,
                $storeId
            );
            if (! $decision['allowed']) {
                return false;
            }
        }

        return true;
    }

    private function assertCanAddWarehouse(int $storeId): void
    {
        abort_unless($this->canAddWarehouse($storeId), 403,
            'Your subscription or an upper-level platform rule does not allow another warehouse. Existing warehouse data is retained.');
    }

    private function nextCode(int $storeId): string
    {
        $last = (int) Warehouse::where('store_id', $storeId)->max('id') + 1;
        return 'WH-' . $storeId . '-' . str_pad((string) $last, 4, '0', STR_PAD_LEFT);
    }
}
