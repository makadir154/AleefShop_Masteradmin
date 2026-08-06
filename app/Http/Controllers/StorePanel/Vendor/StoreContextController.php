<?php

namespace App\Http\Controllers\StorePanel\Vendor;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Http\Controllers\StorePanel\Controller;
use App\Models\StorePanel\Store;
use Illuminate\Http\Request;

class StoreContextController extends Controller
{
    public function index()
    {
        $stores = storeConfigHelper::vendorStores();
        $currentStore = storeConfigHelper::store();

        return view('store-panel::store_context.index', compact('stores', 'currentStore'));
    }

    public function switch(Request $request)
    {
        $data = $request->validate([
            'store_id' => ['required', 'integer', 'exists:stores,id'],
        ]);

        abort_unless(storeConfigHelper::canAccessStore((int) $data['store_id']), 403, 'You do not have access to this store.');

        $store = Store::query()
            ->whereKey($data['store_id'])
            ->where('status', 1)
            ->firstOrFail();

        storeConfigHelper::setStore($store);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Store switched.',
                'store_id' => $store->id,
                'module_id' => $store->module_id,
            ]);
        }

        return redirect()->back()->with('success', 'Store switched to ' . $store->name . '.');
    }
}
