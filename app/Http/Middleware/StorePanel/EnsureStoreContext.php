<?php

namespace App\Http\Middleware\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;

class EnsureStoreContext
{
    public function handle(Request $request, Closure $next)
    {
        $store = storeConfigHelper::store();

        if (!$store) {
            if (storeConfigHelper::isAdmin()) {
                return redirect()->route('admin.store-panel.modules')
                    ->with('warning', 'Select a module and store first.');
            }

            abort(403, 'No active store is assigned to this account.');
        }

        $module = storeConfigHelper::module();
        Config::set('module.current_module_id', $store->module_id);
        Config::set('module.current_module_type', $module?->module_type);
        Config::set('module.current_module_data', $module ? (array) $module : null);
        Config::set('store-panel.currency_code', storeConfigHelper::currencyCode());

        return $next($request);
    }
}
