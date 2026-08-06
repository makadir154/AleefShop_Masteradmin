<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\AddOn;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AddOnController extends Controller
{
    public function index()
    {
        return view('store-panel::addons.index');
    }

    public function fetch(Request $request)
    {
        $storeId = storeConfigHelper::storeId();

        abort_if(!$storeId, 403, 'No store assigned to this vendor.');

        $q = trim((string) $request->get('q', ''));

        $items = AddOn::query()
            ->where('store_id', $storeId)
            ->when($q, function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%");
            })
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->appends(['q' => $q]);

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::addons.partials.rows', compact('items'))->render(),
            'pagination_html' => $this->paginationHtml($items),
            'total' => $items->total(),
        ]);
    }

    public function store(Request $request)
    {
        $storeId = storeConfigHelper::storeId();
        abort_if(!$storeId, 403, 'No store assigned to this vendor.');
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:191'],
            'price' => ['required', 'numeric', 'min:0'],
            'status' => ['nullable', Rule::in([0, 1, '0', '1'])],
        ]);

        $addon = AddOn::create([
            'name' => $data['name'] ?? null,
            'price' => $data['price'],
            'store_id' => $storeId,
            'status' => $request->input('status', 1),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Add-on created successfully.',
            'data' => $addon,
        ]);
    }

    public function update(Request $request, AddOn $add_on)
    {
        $storeId = storeConfigHelper::storeId();

        abort_if(!$storeId, 403, 'No store assigned to this vendor.');
        abort_if((int) $add_on->store_id !== (int) $storeId, 403, 'This add-on does not belong to your store.');

        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:191'],
            'price' => ['required', 'numeric', 'min:0'],
            'status' => ['nullable', Rule::in([0, 1, '0', '1'])],
        ]);

        $add_on->update([
            'name' => $data['name'] ?? null,
            'price' => $data['price'],
            'store_id' => $storeId,
            'status' => $request->input('status', 1),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Add-on updated successfully.',
            'data' => $add_on,
        ]);
    }

    public function destroy(AddOn $add_on)
    {
        $storeId = storeConfigHelper::storeId();

        abort_if(!$storeId, 403, 'No store assigned to this vendor.');
        abort_if((int) $add_on->store_id !== (int) $storeId, 403, 'This add-on does not belong to your store.');

        $add_on->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Add-on deleted successfully.',
        ]);
    }

    private function paginationHtml($items): string
    {
        if ($items->lastPage() <= 1) {
            return '';
        }

        $html = '<div class="flex flex-wrap gap-1 justify-end">';

        for ($i = 1; $i <= $items->lastPage(); $i++) {
            $active = $i === $items->currentPage()
                ? 'bg-gray-900 text-white'
                : 'bg-white text-gray-700 hover:bg-gray-100';

            $html .= '<button type="button" data-page="' . $i . '" class="px-3 h-9 border ' . $active . '">' . $i . '</button>';
        }

        $html .= '</div>';

        return $html;
    }
}