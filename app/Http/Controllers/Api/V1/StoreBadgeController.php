<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StoreBadgeController extends Controller
{
    private const MAX_IDS = 100;

    /**
     * Public seller trust badges for a batch of stores: GET /stores/badges?ids=32,33.
     * Read-only and additive, so legacy store payloads consumed by the apps stay unchanged.
     * Stores without a badge row or without the verified column answer verified=false.
     */
    public function index(Request $request)
    {
        $raw = (string) $request->query('ids', '');
        $ids = [];
        foreach (explode(',', $raw) as $part) {
            $part = trim($part);
            if ($part !== '' && ctype_digit($part)) {
                $ids[(int) $part] = (int) $part;
            }
        }
        $ids = array_slice(array_values($ids), 0, self::MAX_IDS);

        $badges = [];
        if ($ids !== [] && Schema::hasTable('stores')) {
            $hasVerified = Schema::hasColumn('stores', 'verified');
            $select = ['id'];
            if ($hasVerified) {
                $select[] = 'verified';
            }
            if (Schema::hasColumn('stores', 'verified_at')) {
                $select[] = 'verified_at';
            }

            $followers = [];
            if (Schema::hasTable('store_follows')) {
                $followers = DB::table('store_follows')->whereIn('store_id', $ids)
                    ->selectRaw('store_id, count(*) as aggregate')->groupBy('store_id')
                    ->pluck('aggregate', 'store_id')->all();
            }

            foreach (DB::table('stores')->whereIn('id', $ids)->get($select) as $row) {
                $id = (int) $row->id;
                $badges[(string) $id] = [
                    'store_id' => $id,
                    'verified' => $hasVerified ? (bool) ($row->verified ?? false) : false,
                    'verified_at' => $row->verified_at ?? null,
                    'followers_count' => (int) ($followers[$id] ?? 0),
                ];
            }
        }

        return response()->json([
            'available' => Schema::hasTable('stores') && Schema::hasColumn('stores', 'verified'),
            'badges' => (object) $badges,
        ], 200);
    }
}
