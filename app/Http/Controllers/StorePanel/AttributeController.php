<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\ProductAttribute;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\StorePanel\Helpers\storeConfigHelper;

class AttributeController extends Controller
{
    public function index()
    {
        return view('store-panel::attributes.index');
    }

    public function fetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $items = ProductAttribute::query()
            ->when($q, function ($qr) use ($q) {
                $qr->where('name', 'like', "%{$q}%");
            })
            ->orderByDesc('id')
            ->paginate(10)
            ->appends(['q' => $q]);

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::attributes.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::attributes.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        $attribute = ProductAttribute::create([
            'name' => $validated['name'],
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Attribute created successfully.',
            'data' => $attribute,
        ]);
    }

    public function update(Request $request, ProductAttribute $attribute)
    {
        if ($this->attributeUsedByOtherStore($attribute->id)) return response()->json(['ok'=>false,'message'=>'This shared attribute is used by another store and cannot be renamed here.'], 422);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        $attribute->update([
            'name' => $validated['name'],
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Attribute updated successfully.',
            'data' => $attribute,
        ]);
    }

    public function destroy(ProductAttribute $attribute)
    {
        if ($this->attributeUsed($attribute->id)) {
            return response()->json(['ok'=>false,'message'=>'This attribute is used by products and cannot be deleted.'], 422);
        }
        $attribute->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Attribute deleted successfully.',
        ]);
    }
}