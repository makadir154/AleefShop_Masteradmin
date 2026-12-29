<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerRankController extends Controller
{
    /**
     * Read-only customer view of server-evaluated rank progress.
     * Client-submitted metrics are never accepted as qualification evidence.
     */
    public function progress(Request $request)
    {
        app(\\App\\Services\\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.rank');
        $user = $request->user();
        $userId = (int) $user->id;
        // Country-specific rank overrides require verified KYC identity. A phone prefix,
        // current delivery zone, or unverified form value is never qualification authority.
        $verifiedKyc = DB::table('customer_kyc_profiles')
            ->where('user_id', $userId)
            ->where('status', 'verified')
            ->first(['home_country_id']);
        $countryId = $verifiedKyc ? (int) $verifiedKyc->home_country_id : null;

        $currentQuery = DB::table('am_rank_history as h')
            ->join('am_rank_definitions as r', 'r.id', '=', 'h.to_rank_id')
            ->where('h.subject_type', 'customer')
            ->where('h.subject_id', $userId)
            ->where('h.status', 'approved')
            ->where('r.rank_group', 'customer')
            ->where('r.status', 'published')
            ->where('r.is_enabled', 1)
            ->where(function ($query) use ($countryId) {
                $query->whereNull('r.country_id');
                if ($countryId !== null) {
                    $query->orWhere('r.country_id', $countryId);
                }
            })
            ->orderByDesc('h.effective_at')
            ->orderByDesc('h.id')
            ->select('r.id', 'r.rank_key', 'r.rank_order', 'r.name', 'h.effective_at');

        $current = $currentQuery->first();

        // A customer without an approved promotion starts at the published
        // baseline rank (normally Guest), rather than receiving a null rank.
        if (! $current) {
            $current = DB::table('am_rank_definitions')
                ->where('rank_group', 'customer')
                ->where('rank_key', 'guest')
                ->where('status', 'published')
                ->where('is_enabled', 1)
                ->where(function ($query) use ($countryId) {
                    $query->whereNull('country_id');
                    if ($countryId !== null) {
                        $query->orWhere('country_id', $countryId);
                    }
                })
                ->orderByRaw('country_id IS NULL ASC')
                ->orderByDesc('version')
                ->select('id', 'rank_key', 'rank_order', 'name')
                ->first();
        }

        $currentOrder = (int) ($current->rank_order ?? -1);
        $next = DB::table('am_rank_definitions')
            ->where('rank_group', 'customer')
            ->where('status', 'published')
            ->where('is_enabled', 1)
            ->where('rank_order', '>', $currentOrder)
            ->where(function ($query) {
                $query->whereNull('effective_at')->orWhere('effective_at', '<=', now());
            })
            ->where(function ($query) use ($countryId) {
                $query->whereNull('country_id');
                if ($countryId !== null) {
                    $query->orWhere('country_id', $countryId);
                }
            })
            // Select the nearest higher rank first; only then prefer a country
            // override over the global definition at that same rank order.
            ->orderBy('rank_order')
            ->orderByRaw('country_id IS NULL ASC')
            ->orderByDesc('version')
            ->first();

        $latest = DB::table('am_rank_progress_snapshots')
            ->where('subject_type', 'customer')
            ->where('subject_id', $userId)
            ->orderByDesc('evaluated_at')
            ->orderByDesc('id')
            ->first();

        $pending = DB::table('am_rank_history as h')
            ->join('am_rank_definitions as r', 'r.id', '=', 'h.to_rank_id')
            ->where('h.subject_type', 'customer')
            ->where('h.subject_id', $userId)
            ->whereIn('h.status', ['pending_verification', 'verified', 'pending_approval'])
            ->orderByDesc('h.id')
            ->select('h.id', 'h.status', 'h.reason', 'h.created_at', 'r.rank_key', 'r.name')
            ->first();

        $decodeName = static function ($value): array {
            if (is_array($value)) {
                return $value;
            }
            $decoded = json_decode((string) $value, true);
            return is_array($decoded) ? $decoded : ['en' => (string) $value];
        };

        $snapshot = $latest ? [
            'progress_percent' => (float) $latest->progress_percent,
            'evaluation_status' => (string) $latest->evaluation_status,
            'requirement_results' => json_decode((string) $latest->requirement_results, true) ?: [],
            'evaluated_at' => $latest->evaluated_at,
        ] : null;

        return response()->json([
            'current_rank' => $current ? [
                'id' => (int) $current->id,
                'key' => $current->rank_key,
                'order' => (int) $current->rank_order,
                'name' => $decodeName($current->name),
                'effective_at' => $current->effective_at ?? null,
            ] : null,
            'next_rank' => $next ? [
                'id' => (int) $next->id,
                'key' => $next->rank_key,
                'order' => (int) $next->rank_order,
                'name' => $decodeName($next->name),
            ] : null,
            'progress' => $snapshot,
            'pending_request' => $pending ? [
                'id' => (int) $pending->id,
                'status' => $pending->status,
                'reason' => $pending->reason,
                'created_at' => $pending->created_at,
                'target_rank' => [
                    'key' => $pending->rank_key,
                    'name' => $decodeName($pending->name),
                ],
            ] : null,
            'qualification_source' => 'server_rank_progress_snapshot',
            'rank_country' => [
                'country_id' => $countryId,
                'source' => $countryId !== null ? 'verified_kyc_home_country' : 'global_only_pending_kyc_verification',
            ],
        ], 200);
    }
}
