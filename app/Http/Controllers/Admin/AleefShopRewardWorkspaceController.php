<?php

declare(strict_types=1);

namespace App\\Http\\Controllers\\Admin;

use App\\Http\\Controllers\\Controller;
use App\\Services\\AleefShopRankProgressionService;
use App\\Services\\AleefShopRewardRuleService;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Validation\\Rule;
use RuntimeException;

class AleefShopRewardWorkspaceController extends Controller
{
    private function authorizeMaster(): void
    {
        abort_unless(auth('admin')->check() && (int) auth('admin')->user()->role_id === 1, 403, 'Global Super Admin permission is required.');
    }

    public function index(Request $request)
    {
        $this->authorizeMaster();
        $countryCode = strtoupper((string) $request->query('country', 'all'));
        $country = $countryCode === 'ALL' ? null : DB::table('countries')->where('iso2', $countryCode)->first();
        if ($countryCode !== 'ALL' && ! $country) {
            abort(404, 'Country workspace not found.');
        }

        $ranks = DB::table('am_rank_definitions')
            ->when($country, fn ($q) => $q->where(function ($sub) use ($country) {
                $sub->whereNull('country_id')->orWhere('country_id', $country->id);
            }))
            ->orderBy('rank_order')->get();

        $requirements = DB::table('am_rank_requirement_versions as v')
            ->join('am_rank_definitions as r', 'r.id', '=', 'v.rank_definition_id')
            ->select('v.*', 'r.rank_key', 'r.name as rank_name', 'r.rank_order')
            ->when($country, fn ($q) => $q->where(function ($sub) use ($country) {
                $sub->whereNull('r.country_id')->orWhere('r.country_id', $country->id);
            }))
            ->orderByDesc('v.id')->paginate(20, ['*'], 'requirements_page');

        $rankQueue = DB::table('am_rank_history as h')
            ->join('am_rank_definitions as r', 'r.id', '=', 'h.to_rank_id')
            ->select('h.*', 'r.rank_key', 'r.name as rank_name', 'r.rank_order')
            ->whereIn('h.status', ['pending_verification', 'verified', 'pending_approval'])
            ->orderByRaw("CASE h.status WHEN 'pending_verification' THEN 0 WHEN 'verified' THEN 1 ELSE 2 END")
            ->orderBy('h.created_at')->paginate(30, ['*'], 'queue_page');

        $referralStats = [
            'total' => DB::table('am_referral_attributions')->count(),
            'pending' => DB::table('am_referral_attributions')->where('status', 'pending')->count(),
            'qualified' => DB::table('am_referral_attributions')->where('status', 'qualified')->count(),
            'rejected' => DB::table('am_referral_attributions')->where('status', 'rejected')->count(),
        ];
        $commissionStats = DB::table('am_commission_ledger_entries')
            ->selectRaw('commission_type, status, currency_code, COUNT(*) as entries, SUM(commission_amount) as total')
            ->groupBy('commission_type', 'status', 'currency_code')->orderBy('commission_type')->get();
        $rewardPrograms = DB::table('am_reward_programs')->where('is_enabled', 1)->orderBy('program_key')->get();
        $rewardRules = DB::table('am_reward_rule_versions')->when($country, fn ($q) => $q->where(function ($sub) use ($country) {
            $sub->whereNull('country_id')->orWhere('country_id', $country->id);
        }))->orderByDesc('id')->limit(40)->get();

        return view('admin-views.reward-workspace.index', compact(
            'countryCode', 'country', 'ranks', 'requirements', 'rankQueue', 'referralStats', 'commissionStats',
            'rewardPrograms', 'rewardRules'
        ));
    }

    public function saveRequirementDraft(Request $request)
    {
        $this->authorizeMaster();
        $data = $request->validate([
            'rank_definition_id' => ['required', 'integer', 'exists:am_rank_definitions,id'],
            'evaluation_mode' => ['required', Rule::in(['all_required', 'any_required'])],
            'requirements_json' => ['required', 'string', 'min:2', 'max:20000'],
            'change_reason' => ['required', 'string', 'min:5', 'max:1000'],
            'effective_at' => ['required', 'date'],
        ]);
        $requirements = json_decode($data['requirements_json'], true);
        if (! is_array($requirements) || $requirements === []) {
            return back()->withErrors(['requirements_json' => 'Requirements must be a non-empty JSON array.'])->withInput();
        }
        foreach ($requirements as $rule) {
            if (! is_array($rule) || empty($rule['metric']) || ! in_array($rule['operator'] ?? '', ['>=', '>', '=', '==', '<=', '<'], true) || ! is_numeric($rule['target'] ?? null)) {
                return back()->withErrors(['requirements_json' => 'Each requirement needs metric, supported operator and numeric target.'])->withInput();
            }
        }

        $latest = (int) DB::table('am_rank_requirement_versions')
            ->where('rank_definition_id', $data['rank_definition_id'])->max('version');
        DB::table('am_rank_requirement_versions')->insert([
            'rank_definition_id' => $data['rank_definition_id'],
            'version' => $latest + 1, 'status' => 'draft',
            'requirements' => json_encode($requirements, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'evaluation_mode' => $data['evaluation_mode'], 'allow_manual_override' => false,
            'effective_at' => $data['effective_at'], 'created_by' => (int) auth('admin')->id(),
            'change_reason' => $data['change_reason'], 'created_at' => now(), 'updated_at' => now(),
        ]);
        return back()->with('success', 'Rank requirement draft saved. It is not live until reviewed, approved and published.');
    }

    public function requirementAction(Request $request, int $version, string $action)
    {
        $this->authorizeMaster();
        abort_unless(in_array($action, ['submit', 'review', 'approve', 'publish'], true), 404);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);
        try {
            DB::transaction(function () use ($version, $action, $data) {
                $rule = DB::table('am_rank_requirement_versions')->where('id', $version)->lockForUpdate()->first();
                if (! $rule) {
                    throw new RuntimeException('Rank requirement version not found.');
                }
                $from = ['submit' => 'draft', 'review' => 'submitted', 'approve' => 'reviewed', 'publish' => 'approved'][$action];
                $to = ['submit' => 'submitted', 'review' => 'reviewed', 'approve' => 'approved', 'publish' => 'published'][$action];
                if ($rule->status !== $from) {
                    throw new RuntimeException('Requirement version must be '.$from.' before this action.');
                }
                $actor = (int) auth('admin')->id();
                if ($action === 'review' && (int) $rule->created_by === $actor) {
                    throw new RuntimeException('Rule maker cannot review their own requirement.');
                }
                if ($action === 'approve' && ((int) $rule->created_by === $actor || (int) $rule->reviewed_by === $actor)) {
                    throw new RuntimeException('Maker/reviewer cannot approve this requirement.');
                }
                if ($action === 'publish' && (int) $rule->created_by === $actor) {
                    throw new RuntimeException('Rule maker cannot publish their own requirement.');
                }
                $updates = ['status' => $to, 'updated_at' => now()];
                if ($action === 'review') $updates += ['reviewed_by' => $actor, 'reviewed_at' => now()];
                if ($action === 'approve') $updates += ['approved_by' => $actor, 'approved_at' => now()];
                if ($action === 'publish') $updates += ['published_at' => now()];
                DB::table('am_rank_requirement_versions')->where('id', $version)->update($updates);
                DB::table('am_reward_audit_logs')->insert([
                    'actor_type' => 'admin', 'actor_id' => $actor,
                    'action' => 'rank.requirement.'.$action, 'subject_type' => 'rank_requirement_version',
                    'subject_id' => $version, 'reason' => $data['reason'],
                    'before_snapshot' => json_encode(['status' => $from]),
                    'after_snapshot' => json_encode(['status' => $to]), 'created_at' => now(),
                ]);
            });
        } catch (RuntimeException $e) {
            return back()->withErrors(['rank_requirement' => $e->getMessage()]);
        }
        return back()->with('success', 'Rank requirement '.$action.' action recorded.');
    }


    public function saveRewardRuleDraft(Request $request, AleefShopRewardRuleService $rules)
    {
        $this->authorizeMaster();
        $data = $request->validate([
            'program_key' => ['required', 'string', 'exists:am_reward_programs,program_key'],
            'scope_type' => ['required', Rule::in(['global', 'country', 'zone', 'module', 'store'])],
            'scope_id' => ['required', 'integer', 'min:0'],
            'country_id' => ['nullable', 'integer', 'exists:countries,id'],
            'country_code' => ['nullable', 'string', 'size:2'],
            'zone_id' => ['nullable', 'integer', 'min:1'],
            'module_id' => ['nullable', 'integer', 'min:1'],
            'store_id' => ['nullable', 'integer', 'min:1'],
            'currency_code' => ['nullable', 'string', 'size:3'],
            'rule_payload_json' => ['required', 'string', 'min:2', 'max:20000'],
            'effective_at' => ['required', 'date'],
            'change_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);
        if ($data['scope_type'] === 'global' && (int) $data['scope_id'] !== 0) {
            return back()->withErrors(['scope_id' => 'Global scope ID must be zero.'])->withInput();
        }
        if ($data['scope_type'] !== 'global' && (int) $data['scope_id'] < 1) {
            return back()->withErrors(['scope_id' => 'A non-global scope requires a valid scope ID.'])->withInput();
        }
        if ($data['scope_type'] === 'country') {
            if ((int) ($data['country_id'] ?? 0) !== (int) $data['scope_id']) {
                return back()->withErrors(['country_id' => 'Country ID must match the Country scope ID.'])->withInput();
            }
            $country = DB::table('countries')->where('id', $data['country_id'])->first();
            $data['country_code'] = strtoupper((string) ($country->iso2 ?? ''));
        }
        if (in_array($data['scope_type'], ['zone', 'module', 'store'], true) && empty($data['country_id'])) {
            return back()->withErrors(['country_id' => 'Zone, Module and Store overrides require a Country context.'])->withInput();
        }
        $payload = json_decode($data['rule_payload_json'], true);
        if (! is_array($payload) || $payload === []) {
            return back()->withErrors(['rule_payload_json' => 'Rule configuration must be a non-empty JSON object.'])->withInput();
        }
        $data['rule_payload'] = $payload;
        try {
            $rules->saveDraft($data, (int) auth('admin')->id());
        } catch (RuntimeException $exception) {
            return back()->withErrors(['reward_rule' => $exception->getMessage()])->withInput();
        }
        return back()->with('success', 'Reward Rule draft saved. No live reward calculation has changed.');
    }

    public function rewardRuleAction(Request $request, int $version, string $action, AleefShopRewardRuleService $rules)
    {
        $this->authorizeMaster();
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);
        try {
            $rules->transition($version, (int) auth('admin')->id(), $action, $data['reason']);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['reward_rule' => $exception->getMessage()]);
        }
        return back()->with('success', 'Reward Rule '.$action.' action recorded.');
    }

    public function verifyRank(Request $request, int $history, AleefShopRankProgressionService $ranks)
    {
        $this->authorizeMaster();
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);
        try {
            $ranks->verify($history, (int) auth('admin')->id(), $data['reason']);
        } catch (RuntimeException $e) {
            return back()->withErrors(['rank' => $e->getMessage()]);
        }
        return back()->with('success', 'Rank evidence verified. It still requires separate approval.');
    }

    public function approveRank(Request $request, int $history, AleefShopRankProgressionService $ranks)
    {
        $this->authorizeMaster();
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);
        try {
            $ranks->approve($history, (int) auth('admin')->id(), $data['reason']);
        } catch (RuntimeException $e) {
            return back()->withErrors(['rank' => $e->getMessage()]);
        }
        return back()->with('success', 'Rank increment approved and added to immutable rank history.');
    }
}
