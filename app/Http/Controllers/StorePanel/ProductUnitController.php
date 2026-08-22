<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\ProductUnit;
use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductUnitController extends Controller
{
    public function index()
    {
        return view('store-panel::product_units.index');
    }

    // AJAX list: pagination + search
    public function fetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $items = ProductUnit::query()
            ->when($q, function ($qr) use ($q) {
                $qr->where('unit', 'like', "%{$q}%");
            })
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->appends(['q' => $q]);

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::product_units.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::product_units.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'unit' => ['required', 'string', 'max:191', Rule::unique('units','unit')->where(fn ($q) => $q->whereIn('store_id', [0, (int) storeConfigHelper::storeId()]))],
        ]);

        $unit = ProductUnit::create([
            'unit' => trim($validated['unit']),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Unit created successfully.',
            'data' => $unit,
        ]);
    }

    public function update(Request $request, ProductUnit $product_unit)
    {
        if ((int) $product_unit->store_id === 0) {
            return response()->json(['ok'=>false,'message'=>'Shared units are read-only. Create a store-specific unit instead.'], 422);
        }
        if (DB::table('items')->where('unit_id', $product_unit->id)->where('store_id', '!=', (int) storeConfigHelper::storeId())->exists()) {
            return response()->json(['ok'=>false,'message'=>'This shared unit is used by another store and cannot be renamed here.'], 422);
        }
        $validated = $request->validate([
            'unit' => [
                'required',
                'string',
                'max:191',
                Rule::unique('units', 'unit')->where(fn ($q) => $q->whereIn('store_id', [0, (int) storeConfigHelper::storeId()]))->ignore($product_unit->id),
            ],
        ]);

        $product_unit->update([
            'unit' => trim($validated['unit']),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Unit updated successfully.',
            'data' => $product_unit,
        ]);
    }

    public function destroy(ProductUnit $product_unit)
    {
        if ((int) $product_unit->store_id === 0) {
            return response()->json(['ok'=>false,'message'=>'Shared units cannot be deleted.'], 422);
        }
        $unitId = $product_unit->id;
        $isUsed = DB::table('items')->where('unit_id', $unitId)->exists()
            || DB::table('sale_items')->where('product_unit_id', $unitId)->exists()
            || DB::table('purchase_items')->where('unit_id', $unitId)->exists()
            || DB::table('stock_movements')->where('product_unit_id', $unitId)->exists();

        if ($isUsed) {
            return response()->json([
                'ok' => false,
                'message' => 'This unit is already used in inventory or transaction history and cannot be deleted.',
            ], 422);
        }

        $product_unit->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Unit deleted successfully.',
        ]);
    }
}