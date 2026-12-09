<?php

namespace App\Http\Controllers\StorePanel;

use App\Http\Controllers\Controller;
use App\Models\StorePanel\PosRegister;
use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PosNegativeStockPolicyController extends Controller
{
    public function index()
    {
        $this->authorizedStoreId();

        return view('store_panel.pos_settings.negative_stock_policy');
    }

    public function show()
    {
        $storeId = $this->authorizedStoreId();

        $policy = DB::table('pos_negative_stock_policies')
            ->where('store_id', $storeId)
            ->first();

        return response()->json([
            'ok' => true,
            'policy' => [
                'enabled' => (bool) ($policy->enabled ?? false),
                'physical_only' => true,
            ],
            'registers' => DB::table('pos_registers')
                ->where('store_id', $storeId)
                ->orderBy('name')
                ->get(['id', 'name', 'status', 'allow_negative_stock']),
            'assignments' => DB::table('pos_negative_stock_access')
                ->where('store_id', $storeId)
                ->orderBy('pos_register_id')
                ->orderBy('subject_type')
                ->get([
                    'id', 'pos_register_id', 'subject_type', 'subject_id',
                    'actor_type', 'is_active',
                ]),
            'assignment_help' => [
                'role' => 'Use the vendor employee role ID. This grants every active employee with that role access on the selected POS register.',
                'user' => 'Use the registered actor ID and its authentication guard: vendor_employee, vendor, or admin.',
            ],
        ]);
    }

    public function update(Request $request)
    {
        $storeId = $this->authorizedStoreId();

        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'registers' => ['required', 'array', 'min:1'],
            'registers.*.id' => ['required', 'integer', 'min:1'],
            'registers.*.allow_negative_stock' => ['required', 'boolean'],
            'assignments' => ['present', 'array'],
            'assignments.*.pos_register_id' => ['required', 'integer', 'min:1'],
            'assignments.*.subject_type' => ['required', 'in:role,user'],
            'assignments.*.subject_id' => ['required', 'integer', 'min:1'],
            'assignments.*.actor_type' => ['required', 'in:vendor_employee,vendor,admin'],
            'assignments.*.is_active' => ['sometimes', 'boolean'],
        ]);

        foreach ($data['assignments'] as $index => $assignment) {
            if ($assignment['subject_type'] === 'role' && $assignment['actor_type'] !== 'vendor_employee') {
                throw ValidationException::withMessages([
                    "assignments.{$index}.actor_type" => 'Role grants are only supported for vendor employees.',
                ]);
            }
        }

        $registerIds = collect($data['registers'])
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($registerIds->count() !== count($data['registers'])) {
            throw ValidationException::withMessages([
                'registers' => 'A POS register may only appear once in the configuration.',
            ]);
        }

        $ownedRegisterIds = DB::table('pos_registers')
            ->where('store_id', $storeId)
            ->whereIn('id', $registerIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id);

        if ($ownedRegisterIds->count() !== $registerIds->count()) {
            throw ValidationException::withMessages([
                'registers' => 'One or more POS registers do not belong to the selected Store.',
            ]);
        }

        $enabledRegisterIds = collect($data['registers'])
            ->filter(fn ($register) => (bool) $register['allow_negative_stock'])
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values();

        if ($data['enabled'] && $enabledRegisterIds->isEmpty()) {
            throw ValidationException::withMessages([
                'registers' => 'Enable at least one POS register before enabling negative-stock sales.',
            ]);
        }

        $activeAssignments = collect($data['assignments'])
            ->filter(fn ($assignment) => (bool) ($assignment['is_active'] ?? true));

        foreach ($activeAssignments as $assignment) {
            if (! $enabledRegisterIds->contains((int) $assignment['pos_register_id'])) {
                throw ValidationException::withMessages([
                    'assignments' => 'Cashier/user/role access can only be assigned to a POS register with negative-stock sales enabled.',
                ]);
            }
        }

        if ($data['enabled'] && $activeAssignments->isEmpty()) {
            throw ValidationException::withMessages([
                'assignments' => 'Assign at least one registered cashier/seller user or employee role before enabling this policy.',
            ]);
        }

        return DB::transaction(function () use ($storeId, $data, $registerIds) {
            $before = [
                'policy' => DB::table('pos_negative_stock_policies')->where('store_id', $storeId)->first(),
                'registers' => DB::table('pos_registers')->where('store_id', $storeId)
                    ->get(['id', 'allow_negative_stock'])->toArray(),
                'assignments' => DB::table('pos_negative_stock_access')->where('store_id', $storeId)->get()->toArray(),
            ];

            $now = now();
            DB::table('pos_negative_stock_policies')->updateOrInsert(
                ['store_id' => $storeId],
                [
                    'enabled' => (bool) $data['enabled'],
                    'physical_only' => true,
                    'updated_by_type' => storeConfigHelper::authType(),
                    'updated_by_id' => storeConfigHelper::actorId(),
                    'updated_at' => $now,
                    'created_at' => $before['policy']->created_at ?? $now,
                ]
            );

            foreach ($data['registers'] as $register) {
                DB::table('pos_registers')
                    ->where('store_id', $storeId)
                    ->where('id', (int) $register['id'])
                    ->update([
                        'allow_negative_stock' => (bool) $register['allow_negative_stock'],
                        'updated_at' => $now,
                    ]);
            }

            DB::table('pos_negative_stock_access')->where('store_id', $storeId)->delete();

            foreach ($data['assignments'] as $assignment) {
                DB::table('pos_negative_stock_access')->insert([
                    'store_id' => $storeId,
                    'pos_register_id' => (int) $assignment['pos_register_id'],
                    'subject_type' => $assignment['subject_type'],
                    'subject_id' => (int) $assignment['subject_id'],
                    'actor_type' => $assignment['actor_type'],
                    'is_active' => (bool) ($assignment['is_active'] ?? true),
                    'created_by_type' => storeConfigHelper::authType(),
                    'created_by_id' => storeConfigHelper::actorId(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $after = [
                'policy' => DB::table('pos_negative_stock_policies')->where('store_id', $storeId)->first(),
                'registers' => DB::table('pos_registers')->where('store_id', $storeId)
                    ->get(['id', 'allow_negative_stock'])->toArray(),
                'assignments' => DB::table('pos_negative_stock_access')->where('store_id', $storeId)->get()->toArray(),
            ];

            DB::table('pos_negative_stock_policy_audits')->insert([
                'store_id' => $storeId,
                'actor_type' => storeConfigHelper::authType(),
                'actor_id' => storeConfigHelper::actorId(),
                'action' => 'policy.updated',
                'before_state' => json_encode($before, JSON_THROW_ON_ERROR),
                'after_state' => json_encode($after, JSON_THROW_ON_ERROR),
                'created_at' => $now,
            ]);

            return response()->json([
                'ok' => true,
                'message' => 'Negative-stock policy saved. Only the enabled register and assigned cashier/role can use it.',
            ]);
        });
    }

    private function authorizedStoreId(): int
    {
        abort_unless(
            storeConfigHelper::isAdmin() || storeConfigHelper::vendor(),
            403,
            'Only the Store Admin/owner can configure negative-stock permissions.'
        );

        $storeId = (int) (storeConfigHelper::storeId() ?? 0);
        abort_unless($storeId > 0 && storeConfigHelper::canAccessStore($storeId), 403, 'Store access denied.');

        return $storeId;
    }
}
