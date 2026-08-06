<?php

namespace App\Http\Middleware\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use Closure;
use Illuminate\Http\Request;

class AuthenticateStorePanel
{
    public function handle(Request $request, Closure $next)
    {
        if (!storeConfigHelper::authenticated()) {
            return redirect()->route('home');
        }

        return $next($request);
    }
}
