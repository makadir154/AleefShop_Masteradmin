<?php

namespace App\Http\Middleware\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use Closure;
use Illuminate\Http\Request;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions)
    {
        // Store owner/admin roles remain unrestricted by employee module ACLs.
        if (storeConfigHelper::isAdmin() || storeConfigHelper::vendor()) {
            return $next($request);
        }

        $employee = storeConfigHelper::employee();
        if (! $employee || ! $employee->store_id) {
            abort(403, 'You do not have permission to access this resource.');
        }

        $decoded = json_decode((string) ($employee->role?->modules ?? '[]'), true);
        $modules = is_array($decoded) ? array_values(array_filter(array_map('strval', $decoded))) : [];

        // Fail closed. A missing/malformed/empty role permission document must
        // never grant StorePanel access.
        if ($modules === []) {
            abort(403, 'Your role has no StorePanel permissions configured.');
        }

        // A route protected by *.view may contain POST/PUT/PATCH/DELETE actions.
        // Never allow an exact *.view match to bypass mutation permissions.
        if (! $request->isMethodSafe() && $this->viewOnly($permissions)) {
            $actionKeys = $this->actionPermissionKeys($permissions, $request->method());
            if (! array_intersect($modules, $actionKeys)) {
                abort(403, 'Your role may view this section but cannot modify it.');
            }
        }

        // Explicit granular permission keys win after the unsafe-method guard.
        if (array_intersect($modules, $permissions)) {
            return $next($request);
        }

        $broad = $this->broadModules($permissions);
        $hasBroadModule = (bool) array_intersect($modules, $broad);

        if (! $hasBroadModule) {
            abort(403, 'You do not have permission to access this resource.');
        }

        return $next($request);
    }

    private function viewOnly(array $permissions): bool
    {
        return $permissions !== [] && collect($permissions)->every(fn ($permission) => str_ends_with($permission, '.view'));
    }

    private function actionPermissionKeys(array $permissions, string $method): array
    {
        $action = match (strtoupper($method)) {
            'DELETE' => 'delete',
            'PUT', 'PATCH' => 'update',
            default => 'create',
        };

        $keys = [];
        foreach ($permissions as $permission) {
            $base = preg_replace('/\.view$/', '', $permission);
            $keys[] = $base . '.' . $action;
            $keys[] = $base . '.manage';
        }

        return array_values(array_unique($keys));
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
                'expenses', 'accounts', 'cash' => 'account',
                'reports' => 'report',
                'restaurant' => 'restaurant',
                'pharmacy' => 'item',
                'courier' => 'order',
                'ecommerce' => 'order',
                default => $prefix,
            };
        }

        return array_values(array_unique(array_filter($keys)));
    }
}
