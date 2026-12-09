<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PlatformWorkspaceScopeResolver
{
    /**
     * Apply the selected Store/Branch/Warehouse filters to the existing Store
     * query and reject cross-scope combinations. All lookups use the existing
     * Mostofa-Adnan masters; this service creates no geography or business data.
     *
     * @return array{store_query: Builder, store_ids: array<int>, branch: ?object, warehouse: ?object}
     */
    public function resolve(array $filters, Builder $storeQuery): array
    {
        $branch = null;
        $warehouse = null;

        if (! empty($filters['branch_id'])) {
            abort_unless(Schema::hasTable('branches'), 404, 'Branch records are not available.');
            $branchQuery = DB::table('branches')->where('id', (int) $filters['branch_id']);
            if (Schema::hasColumn('branches', 'deleted_at')) {
                $branchQuery->whereNull('deleted_at');
            }
            $branch = $branchQuery->first();
            abort_unless($branch, 404, 'Selected branch was not found.');
        }

        if (! empty($filters['warehouse_id'])) {
            abort_unless(Schema::hasTable('warehouses'), 404, 'Warehouse records are not available.');
            $warehouseQuery = DB::table('warehouses')->where('id', (int) $filters['warehouse_id']);
            if (Schema::hasColumn('warehouses', 'deleted_at')) {
                $warehouseQuery->whereNull('deleted_at');
            }
            $warehouse = $warehouseQuery->first();
            abort_unless($warehouse, 404, 'Selected warehouse was not found.');
        }

        if ($branch && $warehouse) {
            abort_if(
                (int) $branch->store_id !== (int) $warehouse->store_id,
                422,
                'Selected warehouse does not belong to the selected branch Store.'
            );

            if (Schema::hasColumn('warehouses', 'branch_id') && ! empty($warehouse->branch_id)) {
                abort_if(
                    (int) $warehouse->branch_id !== (int) $branch->id,
                    422,
                    'Selected warehouse is assigned to a different branch.'
                );
            }
        }

        // Resolve the candidate Store set before narrowing it by a physical
        // location. This detects a Store/Branch/Warehouse selected from another
        // country, city, zone or module instead of silently showing mixed data.
        $candidateStoreIds = (clone $storeQuery)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (! empty($filters['store_id'])) {
            abort_if(
                ! in_array((int) $filters['store_id'], $candidateStoreIds, true),
                422,
                'Selected Store does not belong to the selected geography or module.'
            );
        }

        if ($branch) {
            abort_if(
                $candidateStoreIds && ! in_array((int) $branch->store_id, $candidateStoreIds, true),
                422,
                'Selected branch is outside the selected Store/geography/module scope.'
            );

            $storeQuery->whereKey((int) $branch->store_id);
        }

        if ($warehouse) {
            abort_if(
                $candidateStoreIds && ! in_array((int) $warehouse->store_id, $candidateStoreIds, true),
                422,
                'Selected warehouse is outside the selected Store/geography/module scope.'
            );

            $storeQuery->whereKey((int) $warehouse->store_id);
        }

        $storeIds = (clone $storeQuery)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($branch) {
            abort_if(
                ! in_array((int) $branch->store_id, $storeIds, true),
                422,
                'Selected branch does not match the resolved Store scope.'
            );
        }

        if ($warehouse) {
            abort_if(
                ! in_array((int) $warehouse->store_id, $storeIds, true),
                422,
                'Selected warehouse does not match the resolved Store scope.'
            );
        }

        return [
            'store_query' => $storeQuery,
            'store_ids' => $storeIds,
            'branch' => $branch,
            'warehouse' => $warehouse,
        ];
    }
}
