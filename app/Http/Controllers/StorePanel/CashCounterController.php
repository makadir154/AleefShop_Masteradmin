<?php

namespace App\Http\Controllers\StorePanel;

use App\Http\Controllers\StorePanel\Controller;
use App\Models\StorePanel\CashCounter;
use App\Services\EffectiveCapabilityResolver;
use App\Services\ScopePolicyResolver;
use App\Services\SubscriptionEntitlementResolver;
use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CashCounterController extends Controller
{
    public function index(SubscriptionEntitlementResolver $entitlements)
    {
        $storeId = $this->currentStoreId();
        $counters = CashCounter::query()
            ->with('branch:id,name')
            ->withCount('registers')
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->paginate(20);

        $counterUsage = $entitlements->usageFor($storeId, 'cash_counters');
        $counterLimit = $entitlements->limitFor($storeId, 'cash_counters');
        $canAddCounter = $this->canAddCounter($storeId);

        return view('store-panel::pos_counters.index', compact(
            'counters',
            'counterUsage',
            'counterLimit',
            'canAddCounter'
        ));
    }

    public function create()
    {
        $storeId = $this->currentStoreId();
        $this->assertCanAddCounter($storeId);

        $branches = DB::table('branches')
            ->where('store_id', $storeId)
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->orderBy('is_default', 'desc')
            ->orderBy('name')
            ->get(['id', 'name', 'is_default']);

        abort_if($branches->isEmpty(), 422, 'Create or restore an active Branch before adding a Cash Counter.');

        $counter = new CashCounter([
            'branch_id' => $branches->firstWhere('is_default', true)->id ?? $branches->first()->id,
            'counter_type' => 'pos',
            'is_active' => true,
        ]);

        return view('store-panel::pos_counters.form', compact('counter', 'branches'));
    }

    public function store(Request $request)
    {
        $storeId = $this->currentStoreId();
        $data = $this->validated($request, $storeId);

        $counter = DB::transaction(function () use ($data, $storeId) {
            // Serialize quota checks and creation by Store to prevent two
            // concurrent requests from consuming the same last counter slot.
            DB::table('stores')->where('id', $storeId)->lockForUpdate()->first();
            $this->assertCanAddCounter($storeId);

            $data['store_id'] = $storeId;
            $data['code'] = $data['code'] ?: $this->nextCode((int) $data['branch_id']);
            $data['counter_type'] = 'pos';

            if (! empty($data['is_default'])) {
                CashCounter::query()->where('branch_id', $data['branch_id'])
                    ->update(['is_default' => false]);
            }

            $counter = CashCounter::create($data);
            $this->audit('store.cash_counter.created', $counter, [], $counter->only([
                'branch_id', 'code', 'name', 'counter_type', 'is_default', 'is_active',
            ]));

            return $counter;
        });

        return redirect()
            ->route('store-panel.cash-counters.index')
            ->with('success', 'Cash Counter created successfully.');
    }

    public function edit(CashCounter $cashCounter)
    {
        $this->ensureOwnCounter($cashCounter);
        $storeId = $this->currentStoreId();

        $branches = DB::table('branches')
            ->where('store_id', $storeId)
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->orderBy('is_default', 'desc')
            ->orderBy('name')
            ->get(['id', 'name', 'is_default']);

        return view('store-panel::pos_counters.form', [
            'counter' => $cashCounter,
            'branches' => $branches,
        ]);
    }

    public function update(Request $request, CashCounter $cashCounter)
    {
        $this->ensureOwnCounter($cashCounter);
        $data = $this->validated($request, $this->currentStoreId(), (int) $cashCounter->id);

        DB::transaction(function () use ($cashCounter, $data) {
            // Serialize Store quota before locking the individual counter.
            DB::table('stores')->where('id', $cashCounter->store_id)->lockForUpdate()->first();
            $locked = CashCounter::query()->lockForUpdate()->findOrFail($cashCounter->id);
            $before = $locked->only([
                'branch_id', 'code', 'name', 'counter_type', 'is_default', 'is_active',
            ]);

            if ($locked->is_default && empty($data['is_default'])) {
                abort(422, 'The Store must retain one Main Cash Counter. Mark another active Counter as Main first.');
            }

            if ($locked->is_default && empty($data['is_active'])) {
                abort(422, 'The Main Cash Counter must remain active. Assign another counter as Main before changing this one.');
            }

            if (! $locked->is_active && ! empty($data['is_active'])) {
                $this->assertCanAddCounter((int) $locked->store_id);
            }

            if (! empty($data['is_default'])) {
                CashCounter::query()->where('branch_id', $data['branch_id'])
                    ->whereKeyNot($locked->id)
                    ->update(['is_default' => false]);
            }

            $data['counter_type'] = 'pos';
            $locked->update($data);
            $this->audit('store.cash_counter.updated', $locked, $before, $locked->fresh()->only(array_keys($before)));
        });

        return redirect()
            ->route('store-panel.cash-counters.index')
            ->with('success', 'Cash Counter updated successfully.');
    }

    public function destroy(CashCounter $cashCounter)
    {
        $this->ensureOwnCounter($cashCounter);
        abort_if($cashCounter->is_default, 422, 'The Main Cash Counter cannot be disabled.');

        $hasActiveRegisters = Schema::hasTable('pos_registers')
            && DB::table('pos_registers')
                ->where('store_id', $cashCounter->store_id)
                ->where('cash_counter_id', $cashCounter->id)
                ->where('status', 'active')
                ->exists();

        abort_if($hasActiveRegisters, 422, 'Move or deactivate the active POS Register before disabling this Cash Counter.');

        $before = $cashCounter->only(['is_active', 'is_default']);
        $cashCounter->update(['is_active' => false, 'is_default' => false]);
        $this->audit('store.cash_counter.deactivated', $cashCounter, $before, [
            'is_active' => false,
            'is_default' => false,
        ]);

        return redirect()
            ->route('store-panel.cash-counters.index')
            ->with('success', 'Cash Counter deactivated. Register and transaction history is retained.');
    }

    private function validated(Request $request, int $storeId, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'branch_id' => [
                'required',
                'integer',
                Rule::exists('branches', 'id')->where(fn ($query) => $query
                    ->where('store_id', $storeId)
                    ->where('is_active', true)
                    ->whereNull('deleted_at')),
            ],
            'name' => ['required', 'string', 'max:120'],
            'code' => [
                'nullable',
                'string',
                'max:64',
                Rule::unique('cash_counters', 'code')
                    ->where(fn ($query) => $query->where('branch_id', $request->input('branch_id')))
                    ->ignore($ignoreId),
            ],
            'is_default' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_default'] = (bool) ($data['is_default'] ?? false);
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        return $data;
    }

    private function canAddCounter(int $storeId): bool
    {
        $entitlements = app(SubscriptionEntitlementResolver::class);
        if (! $entitlements->canCreateResource($storeId, 'cash_counters')) {
            return false;
        }

        // The first Main Cash Counter is included in the base allowance.
        // Further counters require both plan capacity and the extra-counter pack.
        if ($entitlements->usageFor($storeId, 'cash_counters') > 0) {
            $scopes = app(ScopePolicyResolver::class)->scopesForEntity('store', $storeId);
            $decision = app(EffectiveCapabilityResolver::class)->resolve(
                'store.cash_counters',
                $scopes,
                $storeId
            );

            return (bool) $decision['allowed'];
        }

        return true;
    }

    private function assertCanAddCounter(int $storeId): void
    {
        abort_unless(
            $this->canAddCounter($storeId),
            403,
            'Your subscription or an upper-level platform rule does not allow another Cash Counter. Existing records and POS history are retained.'
        );
    }

    private function ensureOwnCounter(CashCounter $counter): void
    {
        abort_unless(
            (int) $counter->store_id === $this->currentStoreId(),
            403,
            'This Cash Counter does not belong to your current Store.'
        );
    }

    private function nextCode(int $branchId): string
    {
        $next = (int) DB::table('cash_counters')->where('branch_id', $branchId)->max('id') + 1;
        do {
            $code = 'CC-' . $branchId . '-' . str_pad((string) $next++, 4, '0', STR_PAD_LEFT);
        } while (DB::table('cash_counters')->where('branch_id', $branchId)->where('code', $code)->exists());

        return $code;
    }

    private function audit(string $event, CashCounter $counter, array $before, array $after): void
    {
        if (! Schema::hasTable('aleefshop_audit_events')) {
            return;
        }

        DB::table('aleefshop_audit_events')->insert([
            'event_key' => $event,
            'subject_type' => CashCounter::class,
            'subject_id' => $counter->id,
            'actor_id' => storeConfigHelper::actorId(),
            'actor_type' => 'store_user',
            'store_id' => $counter->store_id,
            'branch_id' => $counter->branch_id,
            'cash_counter_id' => $counter->id,
            'before_data' => json_encode($before),
            'after_data' => json_encode($after),
            'reason' => 'Cash Counter configuration changed by an authorized Store Admin.',
            'occurred_at' => now(),
        ]);
    }

    private function currentStoreId(): int
    {
        $storeId = (int) storeConfigHelper::storeId();
        abort_if($storeId < 1, 403, 'No active Store is selected.');

        return $storeId;
    }
}
