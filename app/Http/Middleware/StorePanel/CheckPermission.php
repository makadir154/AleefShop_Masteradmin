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

        // A route group protected with *.view must never become writable only
        // because the employee has the exact *.view key. Mutations require an
        // explicit action/manage permission first.
        if (! $request->isMethodSafe() && $this->viewOnly($permissions)) {
            $actionKeys = $this->actionPermissionKeys($permissions, $request->method());
            if (! array_intersect($modules, $actionKeys)) {
                abort(403, 'Your role may view this section but cannot modify it.');
            }

            // An explicit create/update/delete/manage permission is sufficient for
            // the enclosing *.view group. Any route-specific middleware still
            // runs afterwards and can require a stricter permission.
            return $next($request);
        }

        // Explicit granular permission keys win for safe/read requests and for
        // mutation routes after the action permission check above has passed.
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

    /**
     * Read-only permission probe used by StorePanel navigation/UI.
     * It mirrors the GET permission logic without throwing an exception.
     */
    public function canViewCurrentActor(array $permissions): bool
    {
        if (storeConfigHelper::isAdmin() || storeConfigHelper::vendor()) {
            return true;
        }

        $employee = storeConfigHelper::employee();
        if (! $employee || ! $employee->store_id) {
            return false;
        }

        $decoded = json_decode((string) ($employee->role?->modules ?? '[]'), true);
        $modules = is_array($decoded) ? array_values(array_filter(array_map('strval', $decoded))) : [];
        if ($modules === []) {
            return false;
        }

        return (bool) array_intersect($modules, array_merge($permissions, $this->broadModules($permissions)));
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
