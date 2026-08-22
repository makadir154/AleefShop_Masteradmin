<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\MedicinForm;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MedicinFormController extends Controller
{
    public function index()
    {
        return view('store-panel::medicin_forms.index');
    }

    public function fetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $items = MedicinForm::query()
            ->when($q, fn ($qr) =>
                $qr->where('name', 'like', "%{$q}%")
                   ->orWhere('short_name', 'like', "%{$q}%")
            )
            ->latest('id')
            ->paginate(10)
            ->appends(['q' => $q]);

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::medicin_forms.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::medicin_forms.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:medicin_forms,name'],
            'short_name' => ['nullable', 'string', 'max:40'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $item = MedicinForm::create($data);

        return response()->json([
            'ok' => true,
            'message' => 'Medicine form created successfully.',
            'data' => $item,
        ]);
    }

    public function update(Request $request, MedicinForm $medicin_form)
    {
        if ((int) $medicin_form->store_id === 0) {
            return response()->json(['ok' => false, 'message' => 'Shared medicine forms are read-only. Create a store-specific record instead.'], 422);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('medicin_forms', 'name')->ignore($medicin_form->id)],
            'short_name' => ['nullable', 'string', 'max:40'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $medicin_form->update($data);

        return response()->json([
            'ok' => true,
            'message' => 'Medicine form updated successfully.',
            'data' => $medicin_form,
        ]);
    }

    public function destroy(MedicinForm $medicin_form)
    {
        if ((int) $medicin_form->store_id === 0) {
            return response()->json(['ok' => false, 'message' => 'Shared medicine forms cannot be deleted.'], 422);
        }

        if ($medicin_form->medicines()->exists()) {
            return response()->json([
                'ok' => false,
                'message' => 'This form is used by products/medicines.',
            ], 422);
        }

        $medicin_form->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Medicine form deleted successfully.',
        ]);
    }
}