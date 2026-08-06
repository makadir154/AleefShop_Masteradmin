<?php

namespace App\Http\Middleware\StorePanel;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

class DisableCustomerManagement
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::guard('admin')->check() && Route::has('admin.users.customer.list')) {
            return redirect()->route('admin.users.customer.list', ['zone_id' => 'all']);
        }

        abort(404);
    }
}
