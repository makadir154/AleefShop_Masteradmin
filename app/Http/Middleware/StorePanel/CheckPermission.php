<?php

namespace App\Http\Middleware\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use Closure;
use Illuminate\Http\Request;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions)
    {
        if (storeConfigHelper::isAdmin() || storeConfigHelper::vendor()) {
            return $next($request);
        }

        $employee = storeConfigHelper::employee();
        if (!$employee || !$employee->store_id) {
            abort(403, 'You do not have permission to access this resource.');
        }

        // AleefMart employee roles store broad module keys rather than the
        // extension's granular permission keys. Map granular permissions to them.
        $modules = (array) json_decode((string) ($employee->role?->modules ?? '[]'), true);
        $broad = $this->broadModules($permissions);

        if (!$modules || array_intersect($modules, $broad)) {
            return $next($request);
        }

        abort(403, 'You do not have permission to access this resource.');
    }

    private function broadModules(array $permissions): array
    {
        $keys = [];
        foreach ($permissions as $permission) {
            $prefix = explode('.', $permission)[0] ?? '';
            $keys[] = match ($prefix) {
                'products', 'categories', 'brands', 'product_units' => 'item',
                'sales', 'pos' => 'pos',
                'purchases', 'suppliers' => 'purchase',
                'expenses', 'accounts' => 'account',
                'reports' => 'report',
                'restaurant' => 'restaurant',
                'pharmacy' => 'item',
                'courier' => 'order',
                default => $prefix,
            };
        }

        return array_values(array_unique(array_filter($keys)));
    }
}
