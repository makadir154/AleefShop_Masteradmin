<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Designation;
use Illuminate\Http\Request;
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
            'name' => ['required','string','max:120','unique:designations,name'],
            'status' => ['required', Rule::in(['active','inactive'])],
        ]);

        Designation::create($data);

        return response()->json(['ok'=>true,'message'=>'Role created successfully.']);
    }

    public function update(Request $request, Designation $designation)
    {
        $data = $request->validate([
            'name' => ['required','string','max:120', Rule::unique('designations','name')->ignore($designation->id)],
            'status' => ['required', Rule::in(['active','inactive'])],
        ]);

        $designation->update($data);

        return response()->json(['ok'=>true,'message'=>'Role updated successfully.']);
    }

    public function destroy(Designation $designation)
    {
        $designation->delete();
        return response()->json(['ok'=>true,'message'=>'Role deleted successfully.']);
    }
}
