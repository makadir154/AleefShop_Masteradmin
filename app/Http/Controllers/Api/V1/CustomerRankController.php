<?php

declare(strict_types=1);

namespace App\\Http\\Controllers\\Api\\V1;

use App\\Http\\Controllers\\Controller;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\DB;

class CustomerRankController extends Controller
{
    /**
     * Read-only customer view of the rank engine. Qualification is never
     * evaluated from client-supplied metrics in this endpoint.
     */
    public function progress(Request $request)
    {
        $userId = (int) $request->user()->id;

        $current = DB::table('am_rank_history as h')
            ->join('am_rank_definitions as r', 'r.id', '=', 'h.to_rank_id')
            ->where('h.subject_type', 'customer')
            ->where('h.subject_id', $userId)
            ->where('h.status', 'approved')
            ->where('r.rank_group', 'customer')
            ->where('r.status', 'published')
            ->where('r.is_enabled', 1)
            ->orderByDesc('h.effective_at')
            ->orderByDesc('h.id')
            ->select('r.id', 'r.rank_key', 'r.rank_order', 'r.name', 'h.effective_at')
            ->first();

        $currentOrder = (int) ($current->rank_order ?? 0);
        $next = DB::table('am_rank_definitions')
            ->where('rank_group', 'customer')
            ->where('status', 'published')
            ->where('is_enabled', 1)
            ->whereNull('country_id')
            ->where('rank_order', '>', $currentOrder)
            ->where(function ($query) {
                $query->whereNull('effective_at')->orWhere('effective_at', '<=', now());
            })
            ->orderBy('rank_order')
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
                'effective_at' => $current->effective_at,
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
        ], 200);
    }
}
