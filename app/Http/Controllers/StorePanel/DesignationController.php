<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Designation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DesignationController extends Controller
{
    public function index()
    {
        return view('store-panel::designations.index');
    }

    public function fetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $items = Designation::query()
            ->when($q, fn($qr) => $qr->where('name', 'like', "%{$q}%"))
            ->orderBy('name')
            ->paginate(10)
            ->appends(['q' => $q]);

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::designations.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::designations.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required','string','max:120',Rule::unique('designations','name')->where(fn ($q) => $q->where('store_id', (int) storeConfigHelper::storeId()))],
            'status' => ['required', Rule::in(['active','inactive'])],
        ]);

        Designation::create($data);

        return response()->json(['ok'=>true,'message'=>'Role created successfully.']);
    }

    public function update(Request $request, Designation $designation)
    {
        if ((int) $designation->store_id === 0) return response()->json(['ok'=>false,'message'=>'Shared designations are read-only.'], 422);
        $data = $request->validate([
            'name' => ['required','string','max:120', Rule::unique('designations','name')->where(fn ($q) => $q->where('store_id', (int) storeConfigHelper::storeId()))->ignore($designation->id)],
            'status' => ['required', Rule::in(['active','inactive'])],
        ]);

        $designation->update($data);

        return response()->json(['ok'=>true,'message'=>'Role updated successfully.']);
    }

    public function destroy(Designation $designation)
    {
        if ((int) $designation->store_id === 0) return response()->json(['ok'=>false,'message'=>'Shared designations cannot be deleted.'], 422);
        if (DB::table('vendor_employees')->where('designation_id', $designation->id)->exists()) {
            return response()->json(['ok'=>false,'message'=>'This designation is assigned to staff and cannot be deleted.'], 422);
        }
        $designation->delete();
        return response()->json(['ok'=>true,'message'=>'Role deleted successfully.']);
    }
}
