<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Scopes\ZoneScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerStoreFollowController extends Controller
{
    private const LIST_LIMIT = 100;

    /**
     * Sellers followed by the signed-in customer. Every query is scoped to the
     * token's own user_id, so one customer can never read another's follow list.
     */
    public function index(Request $request)
    {
        $userId = (int) $request->user()->id;

        if (! Schema::hasTable('store_follows')) {
            return response()->json(['available' => false, 'stores' => [], 'total_size' => 0], 200);
        }

        $follows = DB::table('store_follows')
            ->where('user_id', $userId)
            ->orderByDesc('created_at')->orderByDesc('id')
            ->limit(self::LIST_LIMIT)
            ->get(['store_id', 'created_at']);

        $followedAt = $follows->pluck('created_at', 'store_id');
        $storeIds = $follows->pluck('store_id')->map(static fn ($id): int => (int) $id)->all();

        $stores = [];
        if ($storeIds !== []) {
            $models = Store::withoutGlobalScope(ZoneScope::class)
                ->whereIn('id', $storeIds)->get();
            $formatted = Helpers::store_data_formatting($models, true);
            foreach ($formatted as $store) {
                $id = (int) ($store['id'] ?? 0);
                $store['followed_at'] = $followedAt[$id] ?? null;
                $stores[] = $store;
            }
        }

        return response()->json([
            'available' => true,
            'stores' => $stores,
            'total_size' => count($stores),
            'limit' => self::LIST_LIMIT,
            'offset' => 0,
        ], 200);
    }

    /**
     * Idempotent follow: posting twice keeps one row (unique user_id + store_id).
     */
    public function follow(Request $request, $store)
    {
        $userId = (int) $request->user()->id;
        $storeId = (int) $store;

        if (! Schema::hasTable('store_follows')) {
            return response()->json([
                'message' => 'Store follow is not available on this server yet.',
                'available' => false,
            ], 503);
        }

        $exists = Store::withoutGlobalScope(ZoneScope::class)->whereKey($storeId)->exists();
        if (! $exists) {
            return response()->json(['errors' => [['code' => 'store', 'message' => 'Store not found.']]], 404);
        }

        DB::table('store_follows')->insertOrIgnore([
            'user_id' => $userId,
            'store_id' => $storeId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'store_id' => $storeId,
            'followed' => true,
            'followers_count' => $this->followersCount($storeId),
        ], 200);
    }

    /**
     * Idempotent unfollow: removing a row that does not exist still answers 200.
     */
    public function unfollow(Request $request, $store)
    {
        $userId = (int) $request->user()->id;
        $storeId = (int) $store;

        if (Schema::hasTable('store_follows')) {
            DB::table('store_follows')->where('user_id', $userId)->where('store_id', $storeId)->delete();
        }

        return response()->json([
            'store_id' => $storeId,
            'followed' => false,
            'followers_count' => $this->followersCount($storeId),
        ], 200);
    }

    private function followersCount(int $storeId): int
    {
        if (! Schema::hasTable('store_follows')) {
            return 0;
        }

        return (int) DB::table('store_follows')->where('store_id', $storeId)->count();
    }
}
