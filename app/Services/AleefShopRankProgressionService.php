<?php

declare(strict_types=1);

namespace App\\Services;

use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Validation\\ValidationException;
use RuntimeException;

class AleefShopRankProgressionService
{
    /**
     * Evaluate an explicit, versioned requirements document against a trusted
     * business snapshot. The caller must collect metrics from authoritative
     * order, store, team and ledger sources; client-submitted totals are never
     * accepted as evidence.
     */
    public function evaluate(string $subjectType, int $subjectId, array $metrics, ?string $sourceEventKey = null): object
    {
        if (! in_array($subjectType, ['customer', 'seller', 'vendor', 'store'], true) || $subjectId < 1) {
            throw new RuntimeException('Invalid Rank subject.');
        }

        $rankGroup = in_array($subjectType, ['seller', 'vendor', 'store'], true) ? 'seller' : 'customer';
        $current = DB::table('am_rank_history as h')
            ->join('am_rank_definitions as r', 'r.id', '=', 'h.to_rank_id')
            ->where('h.subject_type', $subjectType)->where('h.subject_id', $subjectId)
            ->where('h.status', 'approved')->where('r.rank_group', $rankGroup)
            ->orderByDesc('h.id')->select('h.to_rank_id')->first();
        $currentRankId = $current?->to_rank_id;

        $nextRank = DB::table('am_rank_definitions')
            ->where('rank_group', $rankGroup)
            ->where('is_enabled', 1)->where('status', 'published')
            ->when($currentRankId, fn ($q) => $q->where('rank_order', '>', function ($sub) use ($currentRankId) {
                $sub->select('rank_order')->from('am_rank_definitions')->where('id', $currentRankId)->limit(1);
            }))
            ->orderBy('rank_order')->first();

        if (! $nextRank) {
            return $this->snapshot($subjectType, $subjectId, $currentRankId, null, 100, [], 'max_rank', $sourceEventKey);
        }

        $requirement = DB::table('am_rank_requirement_versions')
            ->where('rank_definition_id', $nextRank->id)->where('status', 'published')
            ->whereNotNull('effective_at')->where('effective_at', '<=', now())
            ->orderByDesc('version')->first();

        if (! $requirement) {
            return $this->snapshot($subjectType, $subjectId, $currentRankId, $nextRank->id, 0, [
                ['key' => 'requirements_published', 'required' => true, 'actual' => false, 'passed' => false],
            ], 'requirements_not_published', $sourceEventKey);
        }

        $rules = json_decode((string) $requirement->requirements, true) ?: [];
        $results = [];
        $passedCount = 0;
        foreach ($rules as $rule) {
            $key = (string) ($rule['metric'] ?? '');
            $operator = (string) ($rule['operator'] ?? '>=');
            $target = (float) ($rule['target'] ?? 0);
            $actual = (float) ($metrics[$key] ?? 0);
            $passed = match ($operator) {
                '>=' => $actual >= $target,
                '>' => $actual > $target,
                '=' , '==' => $actual == $target,
                '<=' => $actual <= $target,
                '<' => $actual < $target,
                default => false,
            };
            if ($passed) {
                $passedCount++;
            }
            $results[] = [
                'metric' => $key, 'operator' => $operator, 'target' => $target,
                'actual' => $actual, 'passed' => $passed,
                'weight' => max(0, (float) ($rule['weight'] ?? 1)),
            ];
        }

        $totalWeight = array_sum(array_column($results, 'weight'));
        $passedWeight = array_sum(array_map(fn ($r) => $r['passed'] ? $r['weight'] : 0, $results));
        $progress = $totalWeight > 0 ? round(($passedWeight / $totalWeight) * 100, 3) : 0;
        $allRequired = count($results) > 0 && $passedCount === count($results);
        $anyRequired = $passedCount > 0;
        $eligible = ($requirement->evaluation_mode ?? 'all_required') === 'any_required' ? $anyRequired : $allRequired;

        $snapshot = $this->snapshot(
            $subjectType, $subjectId, $currentRankId, $nextRank->id, $progress,
            $results, $eligible ? 'eligible_for_verification' : 'in_progress', $sourceEventKey
        );

        if ($eligible) {
            DB::transaction(function () use ($subjectType, $subjectId, $currentRankId, $nextRank, $requirement, $results, $metrics) {
                $exists = DB::table('am_rank_history')
                    ->where('subject_type', $subjectType)->where('subject_id', $subjectId)
                    ->where('to_rank_id', $nextRank->id)
                    ->whereIn('status', ['pending_verification', 'verified', 'pending_approval', 'approved'])
                    ->exists();
                if ($exists) {
                    return;
                }
                DB::table('am_rank_history')->insert([
                    'subject_type' => $subjectType, 'subject_id' => $subjectId,
                    'from_rank_id' => $currentRankId, 'to_rank_id' => $nextRank->id,
                    'change_type' => 'automatic', 'status' => 'pending_verification',
                    'qualification_snapshot' => json_encode(['metrics' => $metrics, 'requirements' => $results], JSON_THROW_ON_ERROR),
                    'requirement_version_id' => $requirement->id,
                    'requested_by' => null, 'reason' => 'Automatic requirement evaluation',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            });
        }

        return $snapshot;
    }

    public function verify(int $historyId, int $adminId, string $reason): object
    {
        return $this->transition($historyId, $adminId, 'pending_verification', 'verified', 'verified', $reason, true);
    }

    public function approve(int $historyId, int $adminId, string $reason): object
    {
        return DB::transaction(function () use ($historyId, $adminId, $reason) {
            $history = DB::table('am_rank_history')->where('id', $historyId)->lockForUpdate()->first();
            if (! $history || $history->status !== 'verified') {
                throw new RuntimeException('Only verified Rank requests can be approved.');
            }
            if ((int) $history->requested_by === $adminId || (int) $history->verified_by === $adminId) {
                throw new RuntimeException('Rank requester/verifier cannot approve the same Rank increment.');
            }
            $now = now();
            DB::table('am_rank_history')->where('id', $historyId)->update([
                'status' => 'approved', 'approved_by' => $adminId, 'approved_at' => $now,
                'effective_at' => $now, 'updated_at' => $now,
            ]);
            $this->approval($historyId, 'approved', $adminId, $reason);
            DB::table('am_reward_audit_logs')->insert([
                'actor_type' => 'admin', 'actor_id' => $adminId, 'action' => 'rank.increment.approved',
                'subject_type' => 'rank_history', 'subject_id' => $historyId,
                'after_snapshot' => json_encode(['status' => 'approved', 'rank_id' => $history->to_rank_id]),
                'reason' => $reason, 'created_at' => $now,
            ]);
            return DB::table('am_rank_history')->where('id', $historyId)->first();
        });
    }

    private function transition(int $id, int $adminId, string $from, string $to, string $action, string $reason, bool $differentRequester): object
    {
        return DB::transaction(function () use ($id, $adminId, $from, $to, $action, $reason, $differentRequester) {
            $history = DB::table('am_rank_history')->where('id', $id)->lockForUpdate()->first();
            if (! $history || $history->status !== $from) {
                throw new RuntimeException('Rank request is not in the expected workflow state.');
            }
            if ($differentRequester && (int) $history->requested_by === $adminId) {
                throw new RuntimeException('The requester cannot verify their own Rank increment.');
            }
            $now = now();
            DB::table('am_rank_history')->where('id', $id)->update([
                'status' => $to, 'verified_by' => $adminId, 'verified_at' => $now, 'updated_at' => $now,
            ]);
            $this->approval($id, $action, $adminId, $reason);
            return DB::table('am_rank_history')->where('id', $id)->first();
        });
    }

    private function approval(int $historyId, string $action, int $adminId, string $reason): void
    {
        DB::table('am_rank_approvals')->insert([
            'rank_history_id' => $historyId, 'action' => $action,
            'actor_id' => $adminId, 'reason' => trim($reason), 'acted_at' => now(),
        ]);
    }

    private function snapshot(string $type, int $id, ?int $current, ?int $target, float $progress, array $results, string $status, ?string $event): object
    {
        $snapshotId = DB::table('am_rank_progress_snapshots')->insertGetId([
            'subject_type' => $type, 'subject_id' => $id,
            'current_rank_id' => $current, 'target_rank_id' => $target,
            'progress_percent' => $progress,
            'requirement_results' => json_encode($results, JSON_THROW_ON_ERROR),
            'evaluation_status' => $status, 'source_event_key' => $event,
            'evaluated_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        return DB::table('am_rank_progress_snapshots')->where('id', $snapshotId)->first();
    }
}
