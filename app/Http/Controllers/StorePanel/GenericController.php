<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Generic;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class GenericController extends Controller
{
    public function index()
    {
        return view('store-panel::generics.index');
    }

    public function fetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $items = Generic::query()
            ->when(
                $q,
                fn($qr) =>
                $qr->where('name', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
            )
            ->latest('id')
            ->paginate(10)
            ->appends(['q' => $q]);

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::generics.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::generics.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180', 'unique:generics,name'],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $data['slug'] = $this->uniqueSlug(Str::slug($data['name']));

        $item = Generic::create($data);

        return response()->json([
            'ok' => true,
            'message' => 'Generic created successfully.',
            'data' => $item,
        ]);
    }

    public function update(Request $request, Generic $generic)
    {
        if ((int) $generic->store_id === 0) {
            return response()->json(['ok' => false, 'message' => 'Shared generics are read-only. Create a store-specific record instead.'], 422);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180', Rule::unique('generics', 'name')->ignore($generic->id)],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        if ($data['name'] !== $generic->name) {
            $data['slug'] = $this->uniqueSlug(Str::slug($data['name']), $generic->id);
        }

        $generic->update($data);

        return response()->json([
            'ok' => true,
            'message' => 'Generic updated successfully.',
            'data' => $generic,
        ]);
    }

    public function destroy(Generic $generic)
    {
        if ((int) $generic->store_id === 0) {
            return response()->json(['ok' => false, 'message' => 'Shared generics cannot be deleted.'], 422);
        }

        if ($generic->medicines()->exists()) {
            return response()->json([
                'ok' => false,
                'message' => 'This generic is already used.',
            ], 422);
        }

        $generic->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Generic deleted successfully.',
        ]);
    }

    private function uniqueSlug(string $base, ?int $ignoreId = null): string
    {
        $slug = $base ?: 'generic';
        $i = 1;

        while (
            Generic::query()
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->where('slug', $slug)
            ->exists()
        ) {
            $slug = $base . '-' . $i;
            $i++;
        }

        return $slug;
    }
}
