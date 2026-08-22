<?php

namespace App\Http\Controllers\StorePanel;

use Illuminate\Http\Request;
use App\Models\StorePanel\RestaurantTable;
use App\Models\StorePanel\RestaurantOrder;
use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Validation\Rule;


class ResturentTableController extends Controller
{
    public function tables()
    {
        return view('store-panel::restaurant_tables.index');
    }

    public function fetchTables(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $status = trim((string) $request->get('status', ''));
        $floor = trim((string) $request->get('floor', ''));

        $items = RestaurantTable::query()
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('floor', 'like', "%{$q}%")
                        ->orWhere('note', 'like', "%{$q}%");
                });
            })
            ->when($status, fn($qr) => $qr->where('status', $status))
            ->when($floor, fn($qr) => $qr->where('floor', $floor))
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate(12)
            ->appends(['q' => $q, 'status' => $status, 'floor' => $floor]);

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::restaurant_tables.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::restaurant_tables.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
        ]);
    }

    public function storeTable(Request $request)
    {
        $validated = $request->validate($this->rules($request));
        $table = RestaurantTable::create($this->data($validated));

        return response()->json(['ok' => true, 'message' => 'Restaurant table created successfully.', 'data' => $table]);
    }

    public function updateTable(Request $request, RestaurantTable $restaurant_table)
    {
        $validated = $request->validate($this->rules($request, $restaurant_table->id));
        $restaurant_table->update($this->data($validated));

        return response()->json(['ok' => true, 'message' => 'Restaurant table updated successfully.', 'data' => $restaurant_table]);
    }

    public function destroyTable(RestaurantTable $restaurant_table)
    {
        $hasOpenOrder = RestaurantOrder::query()
            ->where('restaurant_table_id', $restaurant_table->id)
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->exists();

        if ($hasOpenOrder) {
            return response()->json([
                'ok' => false,
                'message' => 'This table has an active restaurant order and cannot be deleted.',
            ], 422);
        }

        $restaurant_table->delete();
        return response()->json(['ok' => true, 'message' => 'Restaurant table deleted successfully.']);
    }

    private function rules(Request $request, ?int $ignoreId = null): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('restaurant_tables', 'name')
                    ->ignore($ignoreId)
                    ->where(fn($q) => $q
                        ->where('store_id', storeConfigHelper::storeId())
                        ->where('floor', $request->floor)),
            ],
            'floor' => ['nullable', 'string', 'max:80'],
            'seats' => ['required', 'integer', 'min:1', 'max:100'],
            'status' => ['required', Rule::in(['available', 'occupied', 'reserved', 'cleaning', 'inactive'])],
            'running_amount' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    private function data(array $validated): array
    {
        return [
            'name' => $validated['name'],
            'floor' => $validated['floor'] ?? null,
            'seats' => $validated['seats'],
            'status' => $validated['status'],
            'running_amount' => $validated['running_amount'] ?? 0,
            'note' => $validated['note'] ?? null,
            'sort_order' => $validated['sort_order'] ?? 0,
        ];
    }
}
