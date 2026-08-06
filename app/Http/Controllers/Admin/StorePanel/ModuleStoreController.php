<?php

namespace App\Http\Controllers\Admin\StorePanel;

use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Models\StorePanel\Store;
use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Http\Request;

class ModuleStoreController extends Controller
{
    public function modules()
    {
        $modules = Module::query()
            ->where('status', 1)
            ->withCount(['stores' => fn ($query) => $query->where('status', 1)])
            ->orderBy('module_name')
            ->get();

        return view('admin-views.store-panel.modules', compact('modules'));
    }

    public function stores(Module $module)
    {
        abort_unless((int) $module->status === 1, 404);

        $stores = Store::query()
            ->where('module_id', $module->id)
            ->where('status', 1)
            ->with('vendor')
            ->orderBy('name')
            ->paginate(20);

        session()->put('store_panel.module_id', (int) $module->id);

        return view('admin-views.store-panel.stores', compact('module', 'stores'));
    }

    public function enter(Request $request, Module $module, Store $store)
    {
        abort_unless((int) $module->status === 1, 404);
        abort_unless((int) $store->status === 1 && (int) $store->module_id === (int) $module->id, 404);

        storeConfigHelper::setStore($store);

        return redirect()->route('store-panel.home')
            ->with('success', 'Store panel opened for ' . $store->name . '.');
    }


    /**
     * Redirect obsolete admin store screens to the unified module selector.
     */
    public function legacyRedirect()
    {
        return redirect()->route('admin.store-panel.modules');
    }

    /**
     * Open an existing AleefMart store directly in the unified StorePanel.
     */
    public function openLegacyStore(Store $store)
    {
        if ((int) $store->status !== 1) {
            return back()->with('warning', 'Activate the store before opening its Store ERP panel.');
        }

        if (!$store->module_id) {
            return back()->with('warning', 'Assign a module to this store before opening Store ERP.');
        }

        $module = Module::query()
            ->whereKey($store->module_id)
            ->where('status', 1)
            ->first();

        if (!$module) {
            return back()->with('warning', 'The module assigned to this store is not active.');
        }

        storeConfigHelper::setStore($store);

        return redirect()->route('store-panel.home')
            ->with('success', 'Store panel opened for ' . $store->name . '.');
    }

    public function leave()
    {
        storeConfigHelper::clear();

        return redirect()->route('admin.store-panel.modules')
            ->with('success', 'Returned to the AleefMart admin module selector.');
    }
}
