<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\PosRegister;
use App\Models\StorePanel\PosRegisterSession;
use App\Models\StorePanel\RegisterCashTransaction;
use App\Models\StorePanel\Sale;
use App\StorePanel\Services\StoreActivityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PosRegisterController extends Controller
{
    public function index()
    {
        return view('store-panel::pos_registers.index');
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

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::pos_registers.partials.rows', compact('registers'))->render(),
            'pagination_html' => view('store-panel::pos_registers.partials.pagination', compact('registers'))->render(),
            'total' => $registers->total(),
            'per_page' => $registers->perPage(),
            'current_page' => $registers->currentPage(),
            'last_page' => $registers->lastPage(),
        ]);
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


    public function sessions(Request $request)
    {
        $storeId=$this->currentStoreId();
        $sessions=PosRegisterSession::query()->where('store_id',$storeId)->with('register')
            ->when($request->get('status'),fn($q,$v)=>$q->where('status',$v))->latest('id')->paginate(30)->withQueryString();
        return view('store-panel::pos_registers.sessions', compact('sessions'));
    }

    public function session(PosRegisterSession $session)
    {
        abort_unless((int)$session->store_id===$this->currentStoreId(),404);
        $session->load('register');
        $transactions=RegisterCashTransaction::where('pos_register_session_id',$session->id)->orderBy('at')->get();
        $sales=Sale::where('pos_register_session_id',$session->id)->where('status','confirmed')->latest('id')->get(['id','invoice_no','total','paid_amount','sale_time','created_at']);
        return view('store-panel::pos_registers.session',compact('session','transactions','sales'));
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
