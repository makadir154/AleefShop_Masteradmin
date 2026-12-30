<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerRankJourneyController extends Controller
{
    private const PENDING_STATUSES = ['pending_verification', 'verified', 'pending_approval'];

    /**
     * Full rank ladder for the authenticated customer: requirement progress, benefits and
     * application/approval state. Country-specific definitions are only considered when the
     * customer has a verified KYC home country, mirroring CustomerRankController@progress.
     */
    public function index(Request $request)
    {
        app(\App\Services\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.rank');

        if (! Schema::hasTable('am_rank_definitions')) {
            return response()->json(['available' => false, 'ladder' => [], 'applications' => []]);
        }

        $userId = (int) $request->user()->id;
        $countryId = $this->verifiedCountryId($userId);

        $definitions = DB::table('am_rank_definitions')
            ->where('rank_group', 'customer')
            ->where('status', 'published')
            ->where('is_enabled', 1)
            ->where(function ($query) {
                $query->whereNull('effective_at')->orWhere('effective_at', '<=', now());
            })
            ->where(function ($query) use ($countryId) {
                $query->whereNull('country_id');
                if ($countryId !== null) {
                    $query->orWhere('country_id', $countryId);
                }
            })
            ->orderBy('rank_order')->orderByRaw('country_id IS NULL ASC')->orderByDesc('version')
            ->get(['id', 'rank_key', 'rank_order', 'name', 'badge_config', 'benefits', 'effective_at']);

        // Keep one definition per rank_order: the country override wins over the global row.
        $ladderDefs = [];
        foreach ($definitions as $definition) {
            $order = (int) $definition->rank_order;
            if (! isset($ladderDefs[$order])) {
                $ladderDefs[$order] = $definition;
            }
        }

        $current = $this->currentRank($userId, $countryId);
        $currentOrder = (int) ($current->rank_order ?? -1);
        $pendingTargetId = $this->pendingApplication($userId)->to_rank_id ?? null;

        $snapshots = Schema::hasTable('am_rank_progress_snapshots')
            ? DB::table('am_rank_progress_snapshots')->where('subject_type', 'customer')->where('subject_id', $userId)
                ->orderBy('id')->get()->keyBy('target_rank_id')
            : collect();

        $applications = Schema::hasTable('am_rank_history')
            ? DB::table('am_rank_history as h')
                ->join('am_rank_definitions as r', 'r.id', '=', 'h.to_rank_id')
                ->where('h.subject_type', 'customer')->where('h.subject_id', $userId)
                ->orderByDesc('h.id')
                ->get(['h.id', 'h.to_rank_id', 'h.status', 'h.change_type', 'h.reason', 'h.created_at', 'h.approved_at', 'h.effective_at', 'r.rank_key', 'r.name'])
            : collect();

        $ladder = [];
        foreach ($ladderDefs as $order => $definition) {
            $snapshot = $snapshots->get($definition->id);
            $results = $this->decodeArray($snapshot->requirement_results ?? null);
            $requirements = $results !== [] ? $results : $this->rulePreview($definition->id);
            $isAchieved = $order <= $currentOrder;
            $application = $applications->firstWhere('to_rank_id', $definition->id);

            $ladder[] = [
                'id' => (int) $definition->id,
                'rank_key' => $definition->rank_key,
                'rank_order' => $order,
                'name' => $this->decodeLocalized($definition->name),
                'benefits' => $this->benefits($definition),
                'is_current' => $order === $currentOrder,
                'is_achieved' => $isAchieved,
                'is_next' => $order === $this->nextOrder($ladderDefs, $currentOrder),
                'requirements' => $requirements,
                'progress_percent' => $snapshot ? (float) $snapshot->progress_percent : ($isAchieved ? 100.0 : 0.0),
                'evaluation_status' => $isAchieved ? 'achieved' : ($snapshot->evaluation_status ?? 'not_evaluated'),
                'application' => $application ? [
                    'id' => (int) $application->id,
                    'status' => $application->status,
                    'created_at' => $application->created_at,
                    'approved_at' => $application->approved_at,
                    'effective_at' => $application->effective_at,
                    'reason' => $application->reason,
                    'can_apply' => false,
                ] : [
                    'status' => null,
                    'can_apply' => ! $isAchieved
                        && ! self::isPending($application)
                        && $snapshot !== null
                        && $snapshot->evaluation_status === 'eligible_for_verification'
                        && (int) ($pendingTargetId ?? 0) === 0,
                ],
            ];
        }

        return response()->json([
            'available' => true,
            'current_rank' => $current ? [
                'id' => (int) $current->id, 'rank_key' => $current->rank_key,
                'rank_order' => $currentOrder, 'name' => $this->decodeLocalized($current->name),
            ] : null,
            'ladder' => $ladder,
            'applications' => $applications->map(static fn ($a): array => [
                'id' => (int) $a->id,
                'target_rank_id' => (int) $a->to_rank_id,
                'target_rank_key' => $a->rank_key,
                'target_rank_name' => is_array($name = json_decode((string) $a->name, true)) ? $name : ['en' => (string) $a->name],
                'status' => $a->status,
                'change_type' => $a->change_type,
                'reason' => $a->reason,
                'created_at' => $a->created_at,
                'approved_at' => $a->approved_at,
                'effective_at' => $a->effective_at,
            ])->values()->all(),
        ]);
    }

    /**
     * Customer-initiated promotion request for the next rank. The request only opens a
     * verification record (pending_verification); approval remains an admin action.
     */
    public function apply(Request $request)
    {
        app(\App\Services\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.rank');

        $request->validate(['rank_key' => ['nullable', 'string', 'max:64']]);

        abort_unless(Schema::hasTable('am_rank_definitions') && Schema::hasTable('am_rank_history')
            && Schema::hasTable('am_rank_progress_snapshots'), 503, 'Rank engine storage is not installed.');

        $userId = (int) $request->user()->id;
        $countryId = $this->verifiedCountryId($userId);
        $current = $this->currentRank($userId, $countryId);
        $currentOrder = (int) ($current->rank_order ?? -1);

        $next = DB::table('am_rank_definitions')
            ->where('rank_group', 'customer')->where('status', 'published')->where('is_enabled', 1)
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
            ->orderBy('rank_order')->orderByRaw('country_id IS NULL ASC')->orderByDesc('version')
            ->first(['id', 'rank_key', 'rank_order', 'name']);

        if (! $next) {
            return response()->json(['message' => 'You are already at the highest rank.'], 422);
        }
        if ($request->filled('rank_key') && $request->input('rank_key') !== $next->rank_key) {
            return response()->json(['message' => 'Only the next rank in your ladder can be requested.'], 422);
        }

        $open = $this->pendingApplication($userId);
        if ($open) {
            return response()->json(['message' => 'You already have a rank application under review.', 'application_id' => (int) $open->id], 409);
        }

        $snapshot = DB::table('am_rank_progress_snapshots')
            ->where('subject_type', 'customer')->where('subject_id', $userId)
            ->where('target_rank_id', $next->id)
            ->orderByDesc('evaluated_at')->orderByDesc('id')->first();

        if (! $snapshot || $snapshot->evaluation_status !== 'eligible_for_verification') {
            return response()->json([
                'message' => 'Rank requirements are not met yet.',
                'progress_percent' => $snapshot ? (float) $snapshot->progress_percent : 0,
            ], 422);
        }

        $application = DB::transaction(static function () use ($userId, $current, $next, $snapshot) {
            $id = DB::table('am_rank_history')->insertGetId([
                'subject_type' => 'customer',
                'subject_id' => $userId,
                'from_rank_id' => $current->id ?? null,
                'to_rank_id' => $next->id,
                'change_type' => 'customer_request',
                'status' => 'pending_verification',
                'qualification_snapshot' => json_encode([
                    'progress_percent' => $snapshot->progress_percent,
                    'requirements' => json_decode((string) $snapshot->requirement_results, true) ?: [],
                    'snapshot_id' => $snapshot->id,
                    'source' => 'customer_app',
                ]),
                'requirement_version_id' => $this->publishedRequirementVersionId($next->id),
                'requested_by' => $userId,
                'reason' => 'Customer requested rank upgrade.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return ['id' => (int) $id, 'status' => 'pending_verification'];
        });

        return response()->json([
            'message' => 'Rank application submitted for review.',
            'application' => array_merge($application, [
                'target_rank_key' => $next->rank_key,
                'target_rank_name' => $this->decodeLocalized($next->name),
            ]),
        ], 201);
    }

    private static function isPending(?object $application): bool
    {
        return $application !== null && in_array($application->status ?? null, self::PENDING_STATUSES, true);
    }

    private function verifiedCountryId(int $userId): ?int
    {
        if (! Schema::hasTable('customer_kyc_profiles')) {
            return null;
        }
        $row = DB::table('customer_kyc_profiles')->where('user_id', $userId)->where('status', 'verified')->first(['home_country_id']);
        return ($row && $row->home_country_id) ? (int) $row->home_country_id : null;
    }

    private function currentRank(int $userId, ?int $countryId): ?object
    {
        if (Schema::hasTable('am_rank_history')) {
            $current = DB::table('am_rank_history as h')
                ->join('am_rank_definitions as r', 'r.id', '=', 'h.to_rank_id')
                ->where('h.subject_type', 'customer')->where('h.subject_id', $userId)
                ->where('h.status', 'approved')->where('r.rank_group', 'customer')
                ->where('r.status', 'published')->where('r.is_enabled', 1)
                ->where(function ($query) use ($countryId) {
                    $query->whereNull('r.country_id');
                    if ($countryId !== null) {
                        $query->orWhere('r.country_id', $countryId);
                    }
                })
                ->orderByDesc('h.effective_at')->orderByDesc('h.id')
                ->first(['r.id', 'r.rank_key', 'r.rank_order', 'r.name']);
            if ($current) {
                return $current;
            }
        }

        return DB::table('am_rank_definitions')
            ->where('rank_group', 'customer')->where('rank_key', 'guest')
            ->where('status', 'published')->where('is_enabled', 1)
            ->where(function ($query) use ($countryId) {
                $query->whereNull('country_id');
                if ($countryId !== null) {
                    $query->orWhere('country_id', $countryId);
                }
            })
            ->orderByRaw('country_id IS NULL ASC')->orderByDesc('version')
            ->first(['id', 'rank_key', 'rank_order', 'name']);
    }

    private function pendingApplication(int $userId): ?object
    {
        if (! Schema::hasTable('am_rank_history')) {
            return null;
        }
        return DB::table('am_rank_history')->where('subject_type', 'customer')->where('subject_id', $userId)
            ->whereIn('status', self::PENDING_STATUSES)->orderByDesc('id')->first(['id', 'to_rank_id', 'status', 'created_at']);
    }

    private function nextOrder(array $ladderDefs, int $currentOrder): ?int
    {
        foreach (array_keys($ladderDefs) as $order) {
            if ($order > $currentOrder) {
                return $order;
            }
        }
        return null;
    }

    private function publishedRequirementVersionId(int $rankDefinitionId): ?int
    {
        if (! Schema::hasTable('am_rank_requirement_versions')) {
            return null;
        }
        $id = DB::table('am_rank_requirement_versions')
            ->where('rank_definition_id', $rankDefinitionId)->where('status', 'published')
            ->orderByDesc('version')->value('id');
        return $id ? (int) $id : null;
    }

    /** Raw rules shown before the customer has a snapshot (all marked incomplete). */
    private function rulePreview(int $rankDefinitionId): array
    {
        if (! Schema::hasTable('am_rank_requirement_versions')) {
            return [];
        }
        $row = DB::table('am_rank_requirement_versions')
            ->where('rank_definition_id', $rankDefinitionId)->where('status', 'published')
            ->orderByDesc('version')->first(['requirements']);
        $out = [];
        foreach ($this->decodeArray($row->requirements ?? null) as $rule) {
            if (! is_array($rule)) {
                continue;
            }
            $out[] = [
                'metric' => (string) ($rule['metric'] ?? ''),
                'operator' => (string) ($rule['operator'] ?? '>='),
                'target' => (float) ($rule['target'] ?? 0),
                'actual' => 0.0,
                'passed' => false,
                'weight' => max(0, (float) ($rule['weight'] ?? 1)),
            ];
        }
        return $out;
    }

    private function benefits(object $definition): array
    {
        $raw = $definition->benefits ?? null;
        $decoded = $this->decodeArray($raw);
        if ($decoded !== []) {
            return array_values(array_filter(array_map(static fn ($item) => is_string($item) ? $item : ($item['label'] ?? null), $decoded)));
        }
        $badge = $this->decodeArray($definition->badge_config ?? null);
        return array_values(array_filter(array_map(static fn ($item) => is_string($item) ? $item : null, $badge)));
    }

    private function decodeArray($value): array
    {
        if (is_array($value)) {
            return $value;
        }
        $decoded = json_decode((string) $value, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function decodeLocalized($value): array
    {
        if (is_array($value)) {
            return $value;
        }
        $decoded = json_decode((string) $value, true);
        return is_array($decoded) ? $decoded : ['en' => (string) $value];
    }
}
