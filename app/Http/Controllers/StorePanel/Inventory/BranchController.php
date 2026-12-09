<?php

namespace App\Http\Controllers\StorePanel\Inventory;

use App\Http\Controllers\StorePanel\Controller;
use App\Models\City;
use App\Models\Country;
use App\Models\State;
use App\Models\StorePanel\Branch;
use App\Models\Zone;
use App\Scopes\ZoneScope;
use App\Services\ScopePolicyResolver;
use App\Services\SubscriptionEntitlementResolver;
use App\Services\EffectiveCapabilityResolver;
use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class BranchController extends Controller
{
    public function index()
    {
        $storeId = (int) storeConfigHelper::storeId();
        $quota = app(SubscriptionEntitlementResolver::class);
        $branches = $this->baseQuery()->latest('id')->paginate(20);
        $branchUsage = $quota->usageFor($storeId, 'branches');
        $branchLimit = $quota->limitFor($storeId, 'branches');
        $canAddBranch = $this->canAddBranch($storeId);

        return view('store-panel::inventory.branches.index', compact(
            'branches', 'branchUsage', 'branchLimit', 'canAddBranch'
        ));
    }

    public function create()
    {
        $storeId = (int) storeConfigHelper::storeId();
        $this->assertCanAddBranch($storeId);

        $branch = new Branch([
            'branch_type' => 'retail',
            'is_active' => true,
            'country_code' => storeConfigHelper::store()->country_code ?? null,
        ]);
        return $this->formView($branch);
    }

    public function store(Request $request)
    {
        $storeId = (int) storeConfigHelper::storeId();
        $data = $this->validated($request);

        return DB::transaction(function () use ($data, $storeId) {
            // Serialize usage/limit checks by the Store row to prevent
            // concurrent requests from exceeding subscription capacity.
            DB::table('stores')->where('id', $storeId)->lockForUpdate()->first();
            $this->assertCanAddBranch($storeId);
            $data['code'] = $data['code'] ?: $this->nextCode($storeId);

            if (! empty($data['is_default'])) {
                Branch::query()->where('store_id', $storeId)->update(['is_default' => false]);
            }

            $branch = Branch::create($data + ['store_id' => $storeId]);
            $this->audit('store.branch.created', $branch, [], $branch->only([
                'code', 'name', 'branch_type', 'country_id', 'state_id', 'city_id', 'zone_id', 'is_default', 'is_active',
            ]));

            return redirect()->route('store-panel.inventory.branches.index')->with('success', 'Branch created.');
        });
    }

    public function edit(Branch $branch)
    {
        $this->ensureOwnBranch($branch);
        return $this->formView($branch);
    }

    public function update(Request $request, Branch $branch)
    {
        $this->ensureOwnBranch($branch);
        $data = $this->validated($request, $branch->id);

        return DB::transaction(function () use ($data, $branch) {
            // Lock in Store -> Branch order consistently with branch creation.
            DB::table('stores')->where('id', $branch->store_id)->lockForUpdate()->first();
            $locked = Branch::query()->lockForUpdate()->findOrFail($branch->id);
            $before = $locked->only([
                'code', 'name', 'branch_type', 'country_id', 'state_id', 'city_id', 'zone_id', 'is_default', 'is_active',
            ]);

            if ($locked->is_default && empty($data['is_default'])) {
                abort(422, 'The Store must retain one Main Branch. Mark another active Branch as Main first.');
            }

            if ($locked->is_default && empty($data['is_active'])) {
                abort(422, 'The Main Branch must remain active. Assign another branch as Main before changing this one.');
            }

            if (! $locked->is_active && ! empty($data['is_active'])) {
                $this->assertCanAddBranch((int) $locked->store_id);
            }

            if (! empty($data['is_default'])) {
                Branch::query()->where('store_id', $locked->store_id)->whereKeyNot($locked->id)
                    ->update(['is_default' => false]);
            }

            $locked->update($data);
            $this->audit('store.branch.updated', $locked, $before, $locked->fresh()->only(array_keys($before)));

            return redirect()->route('store-panel.inventory.branches.index')->with('success', 'Branch updated.');
        });
    }

    public function destroy(Branch $branch)
    {
        $this->ensureOwnBranch($branch);
        abort_if($branch->is_default, 422, 'The Main Branch cannot be disabled while it is the default branch.');

        // Branch IDs are referenced by warehouses, POS sessions and historical
        // sales. Deactivate rather than hard-delete or cascade historical data.
        $before = $branch->only(['is_active', 'is_default']);
        $branch->update(['is_active' => false, 'is_default' => false]);
        $this->audit('store.branch.deactivated', $branch, $before, ['is_active' => false, 'is_default' => false]);

        return redirect()->route('store-panel.inventory.branches.index')
            ->with('success', 'Branch deactivated. Historical warehouse, POS and ledger records were retained.');
    }

    private function formView(Branch $branch)
    {
        $countries = Country::query()->orderBy('name')->get(['id', 'name', 'iso2']);
        $states = State::query()->when($branch->country_id, fn ($q) => $q->where('country_id', $branch->country_id))
            ->orderBy('name')->get(['id', 'name', 'country_id']);
        $cities = City::query()->when($branch->state_id, fn ($q) => $q->where('state_id', $branch->state_id))
            ->orderBy('name')->get(['id', 'name', 'state_id', 'country_id']);
        $zones = Zone::withoutGlobalScope(ZoneScope::class)
            ->when($branch->country_id, fn ($q) => $q->where('country', $branch->country_id))
            ->when($branch->state_id, fn ($q) => $q->where('state', $branch->state_id))
            ->when($branch->city_id, fn ($q) => $q->where('city', $branch->city_id))
            ->orderBy('name')->get(['id', 'name', 'country', 'state', 'city']);

        return view('store-panel::inventory.branches.form', compact('branch', 'countries', 'states', 'cities', 'zones'));
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'code' => [
                'nullable', 'string', 'max:64',
                Rule::unique('branches', 'code')
                    ->where(fn ($q) => $q->where('store_id', storeConfigHelper::storeId()))
                    ->ignore($ignoreId),
            ],
            'branch_type' => ['required', Rule::in(['main', 'retail', 'warehouse', 'pickup', 'service', 'office'])],
            'country_id' => ['nullable', 'integer', 'exists:countries,id'],
            'state_id' => ['nullable', 'integer', 'exists:states,id'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'zone_id' => ['nullable', 'integer', 'exists:zones,id'],
            'country_code' => ['nullable', 'string', 'size:2'],
            'address' => ['nullable', 'string', 'max:1000'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:160'],
            'is_default' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $countryId = (int) ($data['country_id'] ?? 0);
        $stateId = (int) ($data['state_id'] ?? 0);
        $cityId = (int) ($data['city_id'] ?? 0);
        $zoneId = (int) ($data['zone_id'] ?? 0);

        if ($stateId && ! DB::table('states')->where('id', $stateId)
            ->when($countryId, fn ($q) => $q->where('country_id', $countryId))->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['state_id' => 'Selected State does not belong to the selected Country.']);
        }
        if ($cityId && ! DB::table('cities')->where('id', $cityId)
            ->when($countryId, fn ($q) => $q->where('country_id', $countryId))
            ->when($stateId, fn ($q) => $q->where('state_id', $stateId))->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['city_id' => 'Selected City does not belong to the selected State/Country.']);
        }
        if ($zoneId && ! DB::table('zones')->where('id', $zoneId)
            ->when($countryId, fn ($q) => $q->where('country', $countryId))
            ->when($stateId, fn ($q) => $q->where('state', $stateId))
            ->when($cityId, fn ($q) => $q->where('city', $cityId))->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['zone_id' => 'Selected Zone does not belong to the selected geography.']);
        }

        return $data;
    }

    private function nextCode(int $storeId): string
    {
        $next = (int) DB::table('branches')->where('store_id', $storeId)->max('id') + 1;
        do {
            $code = 'BR-'.$storeId.'-'.str_pad((string) $next++, 4, '0', STR_PAD_LEFT);
        } while (DB::table('branches')->where('store_id', $storeId)->where('code', $code)->exists());

        return $code;
    }

    private function baseQuery()
    {
        $storeId = (int) storeConfigHelper::storeId();
        $vendorId = (int) storeConfigHelper::vendorId();
        abort_unless($storeId && $vendorId, 403, 'No active store selected.');

        return Branch::query()->where('store_id', $storeId);
    }

    private function ensureOwnBranch(Branch $branch): void
    {
        abort_unless(
            (int) $branch->store_id === (int) storeConfigHelper::storeId(),
            403,
            'This branch does not belong to your current store.'
        );
    }

    private function canAddBranch(int $storeId): bool
    {
        $entitlements = app(SubscriptionEntitlementResolver::class);
        if (! $entitlements->canCreateResource($storeId, 'branches')) {
            return false;
        }

        if ($entitlements->usageFor($storeId, 'branches') > 0) {
            $scopes = app(ScopePolicyResolver::class)->scopesForEntity('store', $storeId);
            $decision = app(EffectiveCapabilityResolver::class)->resolve(
                'store.multi_branch',
                $scopes,
                $storeId
            );

            if (! $decision['allowed']) {
                return false;
            }
        }

        return true;
    }

    private function assertCanAddBranch(int $storeId): void
    {
        abort_unless($this->canAddBranch($storeId), 403,
            'Your subscription or an upper-level platform rule does not allow another branch. Existing branch data is retained.');
    }

    private function audit(string $event, Branch $branch, array $before, array $after): void
    {
        if (! Schema::hasTable('aleefshop_audit_events')) {
            return;
        }

        DB::table('aleefshop_audit_events')->insert([
            'event_key' => $event,
            'subject_type' => Branch::class,
            'subject_id' => $branch->id,
            'actor_id' => storeConfigHelper::actorId(),
            'actor_type' => 'store_user',
            'store_id' => $branch->store_id,
            'branch_id' => $branch->id,
            'before_data' => json_encode($before),
            'after_data' => json_encode($after),
            'reason' => 'Store branch configuration changed by an authorized Store Admin.',
            'occurred_at' => now(),
        ]);
    }
}
