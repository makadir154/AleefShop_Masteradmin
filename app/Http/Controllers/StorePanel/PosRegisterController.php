<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\PosRegister;
use App\Models\StorePanel\PosRegisterSession;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Schema;

class PosRegisterController extends Controller
{
    public function index()
    {
        return view('store-panel::pos_registers.index');
    }


    public function sessions(Request $request)
    {
        $storeId = $this->currentStoreId();
        $q = trim((string) $request->get('q', ''));
        $status = (string) $request->get('status', '');
        $registerId = (int) $request->get('register_id', 0);
        $from = $request->date('from_date');
        $to = $request->date('to_date');

        $sessions = PosRegisterSession::query()
            ->with('register:id,name,location')
            ->where('store_id', $storeId)
            ->when($registerId > 0, fn ($query) => $query->where('pos_register_id', $registerId))
            ->when(in_array($status, ['open', 'closed'], true), fn ($query) => $query->where('status', $status))
            ->when($from, fn ($query) => $query->whereDate('opened_at', '>=', $from->toDateString()))
            ->when($to, fn ($query) => $query->whereDate('opened_at', '<=', $to->toDateString()))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($where) use ($q) {
                    $where->where('id', $q)
                        ->orWhere('closing_note', 'like', "%{$q}%")
                        ->orWhereHas('register', fn ($register) => $register
                            ->where('name', 'like', "%{$q}%")
                            ->orWhere('location', 'like', "%{$q}%"));
                });
            })
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $actorMaps = $this->actorMaps($sessions->getCollection());
        $registers = PosRegister::query()
            ->with(['openSession'])
            ->withCount(['sessions', 'sales as sales_count' => fn ($q) => $q->where('status','confirmed')])
            ->withSum(['sales as sales_total' => fn ($q) => $q->where('status','confirmed')], 'total')
            ->where('store_id', $storeId)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('store-panel::pos_registers.sessions', compact('sessions', 'registers', 'actorMaps'));
    }

    private function actorMaps($sessions): array
    {
        $idsByType = [];
        foreach ($sessions as $session) {
            foreach ([['id' => $session->opened_by, 'type' => $session->opened_by_type ?? null], ['id' => $session->closed_by, 'type' => $session->closed_by_type ?? null]] as $actor) {
                if (! $actor['id']) {
                    continue;
                }
                $type = $actor['type'] ?: 'unknown';
                $idsByType[$type][(int) $actor['id']] = (int) $actor['id'];
            }
        }

        $result = [];
        foreach ($idsByType as $type => $ids) {
            if ($type === 'admin') {
                $rows = \App\Models\Admin::query()->whereIn('id', $ids)->get(['id', 'f_name', 'l_name', 'email']);
            } elseif ($type === 'vendor') {
                $rows = \App\Models\Vendor::query()->whereIn('id', $ids)->get(['id', 'f_name', 'l_name', 'email']);
            } elseif ($type === 'vendor_employee') {
                $rows = \App\Models\VendorEmployee::query()->whereIn('id', $ids)->get(['id', 'f_name', 'l_name', 'email']);
            } else {
                continue;
            }

            foreach ($rows as $row) {
                $name = trim((string) (($row->f_name ?? '') . ' ' . ($row->l_name ?? '')));
                $result[$type . ':' . $row->id] = $name !== '' ? $name : ($row->email ?: ucfirst(str_replace('_', ' ', $type)) . ' #' . $row->id);
            }
        }

        return $result;
    }

    public function fetch(Request $request)
    {
        $storeId = $this->currentStoreId();

        $q = trim((string) $request->get('q', ''));
        $status = $request->get('status');

        $perPage = (int) $request->get('per_page', 10);
        $perPage = in_array($perPage, [10, 20, 30, 40, 50, 100], true) ? $perPage : 10;

        $registers = PosRegister::query()
            ->where('store_id', $storeId)
            ->when($q, function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('location', 'like', "%{$q}%");
                });
            })
            ->when(in_array($status, ['active', 'inactive'], true), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->orderByDesc('id')
            ->paginate($perPage)
            ->appends([
                'q' => $q,
                'status' => $status,
                'per_page' => $perPage,
            ]);

        $openSessions = $registers->getCollection()->pluck('openSession')->filter()->values();
        $actorMaps = $this->actorMaps($openSessions);

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::pos_registers.partials.rows', compact('registers','actorMaps'))->render(),
            'pagination_html' => view('store-panel::pos_registers.partials.pagination', compact('registers'))->render(),
            'total' => $registers->total(),
            'per_page' => $registers->perPage(),
            'current_page' => $registers->currentPage(),
            'last_page' => $registers->lastPage(),
        ]);
    }

    public function show(Request $request, PosRegister $posRegister)
    {
        $storeId = $this->currentStoreId();
        $this->ensureOwnRegister($posRegister, $storeId);
        $from = $request->date('from_date')?->toDateString() ?: now()->startOfMonth()->toDateString();
        $to = $request->date('to_date')?->toDateString() ?: now()->toDateString();

        $sessions = PosRegisterSession::query()->where('store_id',$storeId)->where('pos_register_id',$posRegister->id)
            ->whereDate('opened_at','>=',$from)->whereDate('opened_at','<=',$to)->latest('id')->paginate(20)->withQueryString();
        $salesQuery = \App\Models\StorePanel\Sale::query()->where('store_id',$storeId)->where('pos_register_id',$posRegister->id)
            ->whereDate('sale_date','>=',$from)->whereDate('sale_date','<=',$to)->where('status','confirmed');
        $summary = [
            'sale_count'=>(clone $salesQuery)->count(),
            'sale_total'=>(float)(clone $salesQuery)->sum('total'),
            'paid_total'=>(float)(clone $salesQuery)->sum('paid_amount'),
            'due_total'=>(float)(clone $salesQuery)->sum('due_amount'),
            'session_count'=>$sessions->total(),
        ];
        $sales = $salesQuery->with('customer:id,f_name,l_name,name,phone')->latest('id')->paginate(30, ['*'], 'sales_page')->withQueryString();
        $currentSession = PosRegisterSession::query()->where('store_id',$storeId)->where('pos_register_id',$posRegister->id)->where('status','open')->latest('id')->first();
        $actorMaps = $this->actorMaps($sessions->getCollection()->concat($currentSession ? collect([$currentSession]) : collect()));
        return view('store-panel::pos_registers.show', compact('posRegister','sessions','sales','summary','from','to','currentSession','actorMaps'));
    }

    public function store(Request $request)
    {
        $storeId = $this->currentStoreId();

        $data = $this->validatedData($request, $storeId);

        $register = PosRegister::create([
            'store_id' => $storeId,
            'name' => $data['name'],
            'location' => $data['location'] ?? null,
            'status' => $data['status'] ?? 'active',
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'POS register created successfully.',
            'register' => $register,
        ]);
    }

    public function update(Request $request, PosRegister $posRegister)
    {
        $storeId = $this->currentStoreId();
        $this->ensureOwnRegister($posRegister, $storeId);

        $data = $this->validatedData($request, $storeId, $posRegister->id);

        $posRegister->update([
            'name' => $data['name'],
            'location' => $data['location'] ?? null,
            'status' => $data['status'] ?? 'active',
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'POS register updated successfully.',
            'register' => $posRegister->fresh(),
        ]);
    }

    public function destroy(PosRegister $posRegister)
    {
        $storeId = $this->currentStoreId();
        $this->ensureOwnRegister($posRegister, $storeId);

        /*
        |--------------------------------------------------------------------------
        | Safety
        |--------------------------------------------------------------------------
        | If register sessions table exists and has linked rows, block deletion.
        | This avoids deleting a register that already has POS session history.
        */
        if (\Illuminate\Support\Facades\Schema::hasTable('pos_register_sessions')) {
            $hasSessions = \DB::table('pos_register_sessions')
                ->where('pos_register_id', $posRegister->id)
                ->exists();

            if ($hasSessions) {
                return response()->json([
                    'ok' => false,
                    'message' => 'This register has session history. Set it inactive instead of deleting.',
                ], 422);
            }
        }

        $posRegister->delete();

        return response()->json([
            'ok' => true,
            'message' => 'POS register deleted successfully.',
        ]);
    }

    public function toggleStatus(PosRegister $posRegister)
    {
        $storeId = $this->currentStoreId();
        $this->ensureOwnRegister($posRegister, $storeId);

        $posRegister->update([
            'status' => $posRegister->status === 'active' ? 'inactive' : 'active',
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Register status updated.',
            'status' => $posRegister->status,
        ]);
    }

    private function validatedData(Request $request, int $storeId, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('pos_registers', 'name')
                    ->where(fn ($query) => $query->where('store_id', $storeId))
                    ->ignore($ignoreId),
            ],
            'location' => ['nullable', 'string', 'max:120'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
    }

    private function currentStoreId(): int
    {
        $storeId = storeConfigHelper::storeId();

        abort_if(! $storeId, 403, 'No store assigned to this vendor.');

        return (int) $storeId;
    }

    private function ensureOwnRegister(PosRegister $posRegister, int $storeId): void
    {
        abort_if(
            (int) $posRegister->store_id !== (int) $storeId,
            403,
            'This register does not belong to your store.'
        );
    }
}
