<?php

declare(strict_types=1);

namespace App\\Services;

use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Validation\\ValidationException;
use RuntimeException;

class AleefShopRewardRuleService
{
    private const SCOPES = ['global', 'country', 'zone', 'module', 'store'];

    public function saveDraft(array $data, int $actorId): object
    {
        $program = DB::table('am_reward_programs')->where('program_key', $data['program_key'])->where('is_enabled', 1)->first();
        if (! $program) throw ValidationException::withMessages(['program_key' => 'Reward Program is disabled or unavailable.']);
        $scope = (string) ($data['scope_type'] ?? 'global');
        $scopeId = (int) ($data['scope_id'] ?? 0);
        if (! in_array($scope, self::SCOPES, true) || ($scope === 'global' ? $scopeId !== 0 : $scopeId < 1)) {
            throw ValidationException::withMessages(['scope_type' => 'Invalid Reward Rule scope.']);
        }
        $currency = isset($data['currency_code']) && $data['currency_code'] !== '' ? strtoupper($data['currency_code']) : null;
        $identityData = [$data['program_key'], $scope, $scopeId, $data['country_id'] ?? null, $data['zone_id'] ?? null, $data['module_id'] ?? null, $data['store_id'] ?? null, $currency];
        $identity = hash('sha256', json_encode($identityData, JSON_THROW_ON_ERROR));
        $payload = $data['rule_payload'] ?? [];
        if (! is_array($payload) || $payload === []) throw ValidationException::withMessages(['rule_payload' => 'At least one rule field is required.']);

        return DB::transaction(function () use ($data, $actorId, $scope, $scopeId, $currency, $identity, $payload) {
            $version = (int) DB::table('am_reward_rule_versions')->where('rule_identity', $identity)->lockForUpdate()->max('version') + 1;
            $id = DB::table('am_reward_rule_versions')->insertGetId([
                'rule_identity' => $identity, 'program_key' => $data['program_key'],
                'scope_type' => $scope, 'scope_id' => $scopeId,
                'country_id' => $data['country_id'] ?? null,
                'country_code' => isset($data['country_code']) ? strtoupper($data['country_code']) : null,
                'zone_id' => $data['zone_id'] ?? null, 'module_id' => $data['module_id'] ?? null,
                'store_id' => $data['store_id'] ?? null, 'currency_code' => $currency,
                'version' => $version, 'status' => 'draft',
                'rule_payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'change_reason' => trim($data['change_reason']), 'effective_at' => $data['effective_at'],
                'created_by' => $actorId, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->audit($actorId, $id, 'draft_saved', null, ['version' => $version, 'payload' => $payload], $data['change_reason']);
            return DB::table('am_reward_rule_versions')->where('id', $id)->first();
        });
    }

    public function transition(int $id, int $actorId, string $action, string $reason): object
    {
        if (! in_array($action, ['submit', 'review', 'approve', 'publish'], true)) throw new RuntimeException('Unsupported Rule action.');
        return DB::transaction(function () use ($id, $actorId, $action, $reason) {
            $rule = DB::table('am_reward_rule_versions')->where('id', $id)->lockForUpdate()->first();
            if (! $rule) throw new RuntimeException('Reward Rule version not found.');
            $from = ['submit' => 'draft', 'review' => 'submitted', 'approve' => 'reviewed', 'publish' => 'approved'][$action];
            $to = ['submit' => 'submitted', 'review' => 'reviewed', 'approve' => 'approved', 'publish' => 'published'][$action];
            if ($rule->status !== $from) throw new RuntimeException('Reward Rule must be '.$from.' before this action.');
            if ($action === 'review' && (int) $rule->created_by === $actorId) throw new RuntimeException('Rule maker cannot review own Rule.');
            if ($action === 'approve' && ((int) $rule->created_by === $actorId || (int) $rule->reviewed_by === $actorId)) throw new RuntimeException('Maker/reviewer cannot approve this Rule.');
            if ($action === 'publish' && (int) $rule->created_by === $actorId) throw new RuntimeException('Rule maker cannot publish own Rule.');
            $updates = ['status' => $to, 'updated_at' => now()];
            if ($action === 'submit') $updates += ['submitted_by' => $actorId, 'submitted_at' => now()];
            if ($action === 'review') $updates += ['reviewed_by' => $actorId, 'reviewed_at' => now()];
            if ($action === 'approve') $updates += ['approved_by' => $actorId, 'approved_at' => now()];
            if ($action === 'publish') $updates += ['published_by' => $actorId, 'published_at' => now()];
            DB::table('am_reward_rule_versions')->where('id', $id)->update($updates);
            DB::table('am_reward_approvals')->insert([
                'rule_version_id' => $id, 'action' => $action, 'actor_id' => $actorId,
                'reason' => trim($reason), 'snapshot' => json_encode(['from' => $from, 'to' => $to]),
                'acted_at' => now(),
            ]);
            $this->audit($actorId, $id, $action, ['status' => $from], ['status' => $to], $reason);
            return DB::table('am_reward_rule_versions')->where('id', $id)->first();
        });
    }

    public function resolve(string $programKey, array $scopeChain, ?string $currencyCode, ?\\DateTimeInterface $at = null): ?object
    {
        $priority = ['global' => 0, 'country' => 1, 'zone' => 2, 'module' => 3, 'store' => 4];
        usort($scopeChain, fn ($a, $b) => ($priority[$a['type']] ?? -1) <=> ($priority[$b['type']] ?? -1));
        foreach (array_reverse($scopeChain) as $scope) {
            if (!isset($priority[$scope['type']], $scope['id'])) continue;
            $query = DB::table('am_reward_rule_versions')
                ->where('program_key', $programKey)->where('scope_type', $scope['type'])
                ->where('scope_id', (int) $scope['id'])->where('status', 'published')
                ->where('effective_at', '<=', $at ?? now())
                ->where(function ($q) use ($currencyCode) {
                    $q->whereNull('currency_code');
                    if ($currencyCode) $q->orWhere('currency_code', strtoupper($currencyCode));
                });
            $rule = $query->orderByRaw('CASE WHEN currency_code = ? THEN 1 ELSE 0 END DESC', [strtoupper((string) $currencyCode)])
                ->orderByDesc('effective_at')->orderByDesc('version')->first();
            if ($rule) return $rule;
        }
        return null;
    }

    private function audit(int $actorId, int $id, string $action, ?array $before, ?array $after, string $reason): void
    {
        DB::table('am_reward_audit_logs')->insert([
            'actor_type' => 'admin', 'actor_id' => $actorId,
            'action' => 'reward.rule.'.$action, 'subject_type' => 'reward_rule_version', 'subject_id' => $id,
            'before_snapshot' => $before ? json_encode($before) : null,
            'after_snapshot' => $after ? json_encode($after, JSON_UNESCAPED_UNICODE) : null,
            'reason' => $reason, 'created_at' => now(),
        ]);
    }
}
