<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class CustomerFeaturePolicyController extends Controller
{
    private function authorizeSuperAdmin(): void
    {
        abort_unless(auth('admin')->check() && (int) auth('admin')->user()->role_id === 1, 403,
            'Only Global Super Admin can change customer feature policies.');
    }

    public function index()
    {
        $this->authorizeSuperAdmin();
        abort_unless(Schema::hasTable('customer_feature_policies'), 503, 'Run customer feature policy migrations first.');

        $policies = DB::table('customer_feature_policies')->orderByDesc('created_at')->paginate(30);
        $countries = Country::query()->orderBy('name')->get(['id', 'name', 'iso2']);
        $ranks = Schema::hasTable('am_rank_definitions')
            ? DB::table('am_rank_definitions')->where('rank_group', 'customer')->orderBy('rank_order')->get(['rank_key', 'name'])
            : collect();

        $features = Schema::hasTable('customer_feature_catalog')
            ? DB::table('customer_feature_catalog')->where('is_active', true)
                ->orderBy('group_key')->orderBy('display_order')
                ->get(['feature_key as key', 'label', 'group_key'])
            : collect();

        return view('admin-views.customer-feature-policies.index', compact('policies', 'countries', 'ranks', 'features'));
    }

    public function searchCustomers(Request $request)
    {
        $this->authorizeSuperAdmin();

        $term = trim((string) $request->query('q', ''));
        if (mb_strlen($term) < 2) {
            return response()->json(['results' => []]);
        }

        $query = DB::table('users')->select(['id', 'f_name', 'l_name']);
        $hasEmail = Schema::hasColumn('users', 'email');
        $hasPhone = Schema::hasColumn('users', 'phone');
        if ($hasEmail) $query->addSelect('email');
        if ($hasPhone) $query->addSelect('phone');

        $query->where(function ($builder) use ($term, $hasEmail, $hasPhone) {
            if (ctype_digit($term)) $builder->orWhere('id', (int) $term);
            $builder->orWhere('f_name', 'like', '%' . $term . '%')
                ->orWhere('l_name', 'like', '%' . $term . '%');
            if ($hasEmail) $builder->orWhere('email', 'like', '%' . $term . '%');
            if ($hasPhone) $builder->orWhere('phone', 'like', '%' . $term . '%');
        })->orderBy('id')->limit(20);

        $results = $query->get()->map(function ($user) use ($hasEmail, $hasPhone) {
            $name = trim(($user->f_name ?? '') . ' ' . ($user->l_name ?? ''));
            $parts = ['#' . $user->id, $name ?: 'Customer'];
            if ($hasEmail && ! empty($user->email)) $parts[] = $user->email;
            if ($hasPhone && ! empty($user->phone)) $parts[] = $user->phone;
            return ['id' => (int) $user->id, 'text' => implode(' — ', $parts)];
        });

        return response()->json(['results' => $results]);
    }

    public function store(Request $request)
    {
        $this->authorizeSuperAdmin();
        abort_unless(Schema::hasTable('customer_feature_policies'), 503, 'Run customer feature policy migrations first.');

        $data = $request->validate([
            'feature_key' => ['required', 'string', 'max:140', Rule::exists('customer_feature_catalog', 'feature_key')->where(fn ($query) => $query->where('is_active', true))],
            'scope_type' => ['required', Rule::in(['global', 'country', 'rank', 'user'])],
            'scope_id' => ['nullable', 'integer', 'min:1'],
            'rank_key' => ['nullable', 'string', 'max:80'],
            'is_enabled' => ['required', 'boolean'],
            'is_required' => ['required', 'boolean'],
            'change_reason' => ['required', 'string', 'min:5', 'max:1000'],
            'effective_at' => ['nullable', 'date'],
        ]);

        $scopeId = match ($data['scope_type']) {
            'global' => 0,
            default => (int) ($data['scope_id'] ?? 0),
        };
        if (in_array($data['scope_type'], ['country', 'user'], true) && $scopeId < 1) {
            return back()->withErrors(['scope_id' => 'Select a valid country or customer ID.'])->withInput();
        }
        if ($data['scope_type'] === 'country' && ! Country::whereKey($scopeId)->exists()) {
            return back()->withErrors(['scope_id' => 'Selected country does not exist.'])->withInput();
        }
        if ($data['scope_type'] === 'user' && ! DB::table('users')->where('id', $scopeId)->exists()) {
            return back()->withErrors(['scope_id' => 'Selected customer does not exist.'])->withInput();
        }
        if ($data['scope_type'] === 'rank') {
            if (empty($data['rank_key'])) return back()->withErrors(['rank_key' => 'Select a customer rank.'])->withInput();
            $scopeId = (int) DB::table('am_rank_definitions')->where('rank_group', 'customer')->where('rank_key', $data['rank_key'])->value('id');
            if ($scopeId < 1) return back()->withErrors(['rank_key' => 'Selected rank does not exist.'])->withInput();
        }
        if ($data['scope_type'] !== 'rank') $data['rank_key'] = null;

        DB::transaction(function () use ($data, $scopeId) {
            $query = DB::table('customer_feature_policies')
                ->where('feature_key', $data['feature_key'])
                ->where('scope_type', $data['scope_type'])
                ->where('scope_id', $scopeId);
            if ($data['scope_type'] === 'rank') $query->where('rank_key', $data['rank_key']);
            $current = $query->orderByDesc('version')->lockForUpdate()->first();

            DB::table('customer_feature_policies')->insert([
                'feature_key' => $data['feature_key'],
                'scope_type' => $data['scope_type'],
                'scope_id' => $scopeId,
                'rank_key' => $data['rank_key'],
                'is_enabled' => (bool) $data['is_enabled'],
                'is_required' => (bool) $data['is_required'],
                'configuration' => null,
                'version' => (int) ($current->version ?? 0) + 1,
                'changed_by' => auth('admin')->id(),
                'change_reason' => $data['change_reason'],
                'effective_at' => $data['effective_at'] ?? now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if (Schema::hasTable('aleefshop_audit_events')) {
                DB::table('aleefshop_audit_events')->insert([
                    'event_key' => 'customer.feature_policy.changed',
                    'subject_type' => 'customer_feature_policies',
                    'subject_id' => null,
                    'actor_id' => auth('admin')->id(),
                    'actor_type' => 'admin',
                    'before_data' => json_encode(['version' => (int) ($current->version ?? 0), 'enabled' => $current ? (bool) $current->is_enabled : null, 'required' => $current ? (bool) $current->is_required : null]),
                    'after_data' => json_encode(['feature_key' => $data['feature_key'], 'scope_type' => $data['scope_type'], 'scope_id' => $scopeId, 'rank_key' => $data['rank_key'], 'enabled' => (bool) $data['is_enabled'], 'required' => (bool) $data['is_required'], 'version' => (int) ($current->version ?? 0) + 1]),
                    'reason' => $data['change_reason'],
                    'occurred_at' => now(),
                ]);
            }
        });

        return redirect()->route('admin.business-settings.customer-feature-policies.index')
            ->with('success', 'Customer feature policy saved with version history and audit record.');
    }
}
