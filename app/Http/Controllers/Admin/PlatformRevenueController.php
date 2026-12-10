<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlatformRevenueController extends Controller
{
    private const REVENUE_STREAMS = [
        'order_commission',
        'product_boost',
        'store_feature_boost',
        'ads_boost',
        'social_boost',
        'pro_account_reversal',
        'b2b_platform_fee',
        'b2b_commission',
        'stock_partner_platform_fee',
        'stock_partner_commission',
        'affiliate_reach_boost',
    ];

    private const TARGET_TYPES = [
        'global', 'country', 'seller_type', 'store', 'product', 'category', 'brand',
    ];

    private function authorizeSuperAdmin(): void
    {
        abort_unless(
            auth('admin')->check() && (int) auth('admin')->user()->role_id === 1,
            403,
            'Only the Global Super Admin can manage AleefShop subscriptions and revenue rules.'
        );
    }

    public function index()
    {
        $this->authorizeSuperAdmin();

        abort_unless(
            Schema::hasTable('aleefshop_subscription_plan_terms')
                && Schema::hasTable('aleefshop_platform_revenue_rules'),
            409,
            'Run the AleefShop platform revenue migration first.'
        );

        $packages = DB::table('subscription_packages')
            ->orderBy('price')->orderBy('id')
            ->get();

        $terms = DB::table('aleefshop_subscription_plan_terms')->get()->keyBy('subscription_package_id');
        $modeGrants = DB::table('aleefshop_subscription_service_mode_entitlements')
            ->where(function ($query) {
                $query->whereNull('effective_at')->orWhere('effective_at', '<=', now());
            })->get()->groupBy('subscription_package_id');
        $components = DB::table('aleefshop_subscription_plan_components')
            ->where('is_active', 1)->orderBy('component_type')->orderBy('component_key')
            ->get()->groupBy('plan_term_id');
        $currencies = DB::table('currencies')->where('is_active', 1)->orderBy('currency_code')->get();
        $modules = DB::table('modules')->where('status', 1)->orderBy('module_name')->get(['id', 'module_name', 'module_type']);
        $rules = DB::table('aleefshop_platform_revenue_rules')->orderByDesc('priority')->orderByDesc('id')->limit(200)->get();

        return view('admin-views.platform-revenue.index', compact(
            'packages', 'terms', 'modeGrants', 'components', 'currencies', 'modules', 'rules'
        ));
    }

    public function savePlanTerm(Request $request, int $package)
    {
        $this->authorizeSuperAdmin();
        $data = $request->validate([
            'tier' => ['required', 'in:basic,business,enterprise'],
            'billing_period_months' => ['required', 'integer', Rule::in([1, 3, 6, 12])],
            'base_store_price' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'currency_code' => ['required', 'string', 'size:3', Rule::exists('currencies', 'currency_code')->where('is_active', 1)],
            'free_period_months' => ['required', 'integer', Rule::in([0, 3, 6])],
            'is_active' => ['required', 'boolean'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        abort_unless(DB::table('subscription_packages')->where('id', $package)->exists(), 404, 'Subscription package not found.');

        DB::transaction(function () use ($package, $data) {
            $before = DB::table('aleefshop_subscription_plan_terms')->where('subscription_package_id', $package)->first();
            $now = now();
            DB::table('aleefshop_subscription_plan_terms')->updateOrInsert(
                ['subscription_package_id' => $package],
                [
                    'tier' => $data['tier'],
                    'billing_period_months' => (int) $data['billing_period_months'],
                    'base_store_price' => $data['base_store_price'],
                    'currency_code' => strtoupper($data['currency_code']),
                    'free_period_months' => (int) $data['free_period_months'],
                    'is_active' => (bool) $data['is_active'],
                    'changed_by' => auth('admin')->id(),
                    'change_reason' => $data['reason'],
                    'updated_at' => $now,
                    'created_at' => $before->created_at ?? $now,
                ]
            );
            $this->audit('subscription.plan_term.saved', 'subscription_packages', $package, $before, $data, $data['reason']);
        });

        return back()->with('success', 'Subscription plan pricing and billing term saved. Per-order commission remains independent from free subscription months.');
    }

    public function saveServiceModes(Request $request, int $package)
    {
        $this->authorizeSuperAdmin();
        $data = $request->validate([
            'service_modes' => ['required', 'array'],
            'service_modes.zone' => ['required', 'boolean'],
            'service_modes.nearby' => ['required', 'boolean'],
            'service_modes.global' => ['required', 'boolean'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        abort_unless(DB::table('subscription_packages')->where('id', $package)->exists(), 404, 'Subscription package not found.');

        DB::transaction(function () use ($package, $data) {
            foreach (['zone', 'nearby', 'global'] as $mode) {
                $before = DB::table('aleefshop_subscription_service_mode_entitlements')
                    ->where('subscription_package_id', $package)->where('service_mode', $mode)->first();
                $now = now();
                DB::table('aleefshop_subscription_service_mode_entitlements')->updateOrInsert(
                    ['subscription_package_id' => $package, 'service_mode' => $mode],
                    [
                        'is_enabled' => (bool) $data['service_modes'][$mode],
                        'effective_at' => null,
                        'changed_by' => auth('admin')->id(),
                        'reason' => $data['reason'],
                        'updated_at' => $now,
                        'created_at' => $before->created_at ?? $now,
                    ]
                );
                $this->audit('subscription.service_mode_entitlement.saved', 'aleefshop_subscription_service_mode_entitlements',
                    $before->id ?? null,
                    $before,
                    ['package_id' => $package, 'service_mode' => $mode, 'is_enabled' => (bool) $data['service_modes'][$mode]],
                    $data['reason']);
            }
        });

        return back()->with('success', 'Zone / Nearby Zones / Global entitlements updated for this subscription package.');
    }

    public function saveComponent(Request $request, int $package)
    {
        $this->authorizeSuperAdmin();
        $data = $request->validate([
            'component_type' => ['required', 'in:module_addon,feature_pack,capacity_upgrade'],
            'component_key' => ['required', 'string', 'max:120'],
            'module_id' => ['nullable', 'integer', 'exists:modules,id'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'included_quantity' => ['nullable', 'numeric', 'min:0'],
            'currency_code' => ['required', 'string', 'size:3', Rule::exists('currencies', 'currency_code')->where('is_active', 1)],
            'is_active' => ['required', 'boolean'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        abort_unless(DB::table('subscription_packages')->where('id', $package)->exists(), 404, 'Subscription package not found.');

        $term = DB::table('aleefshop_subscription_plan_terms')->where('subscription_package_id', $package)->first();
        abort_unless($term, 422, 'Save the Base Store Plan term before adding plan components.');

        DB::transaction(function () use ($term, $data) {
            $before = DB::table('aleefshop_subscription_plan_components')
                ->where('plan_term_id', $term->id)->where('component_key', $data['component_key'])->first();
            $now = now();
            DB::table('aleefshop_subscription_plan_components')->updateOrInsert(
                ['plan_term_id' => $term->id, 'component_key' => $data['component_key']],
                [
                    'component_type' => $data['component_type'],
                    'module_id' => $data['module_id'] ?? null,
                    'unit_price' => $data['unit_price'],
                    'included_quantity' => $data['included_quantity'] ?? null,
                    'currency_code' => strtoupper($data['currency_code']),
                    'is_active' => (bool) $data['is_active'],
                    'updated_at' => $now,
                    'created_at' => $before->created_at ?? $now,
                ]
            );
            $this->audit('subscription.plan_component.saved', 'aleefshop_subscription_plan_components',
                $before->id ?? null, $before, $data, $data['reason']);
        });

        return back()->with('success', 'Module add-on / feature pack / capacity upgrade saved.');
    }

    public function saveRevenueRule(Request $request)
    {
        $this->authorizeSuperAdmin();
        $data = $request->validate([
            'revenue_stream' => ['required', Rule::in(self::REVENUE_STREAMS)],
            'target_type' => ['required', Rule::in(self::TARGET_TYPES)],
            'target_id' => ['required', 'integer', 'min:0'],
            'calculation_type' => ['required', 'in:percentage,flat,credits'],
            'amount' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'currency_code' => ['nullable', 'string', 'size:3', 'exists:currencies,currency_code'],
            'charge_basis' => ['required', 'in:per_order,per_item,per_month,per_campaign,per_event,per_reversal'],
            'priority' => ['required', 'integer', 'min:1', 'max:9999'],
            'conditions' => ['nullable', 'array'],
            'is_active' => ['required', 'boolean'],
            'effective_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:effective_at'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        if ($data['target_type'] === 'global' && (int) $data['target_id'] !== 0) {
            throw ValidationException::withMessages(['target_id' => 'Global target ID must be zero.']);
        }
        if ($data['target_type'] !== 'global' && (int) $data['target_id'] < 1) {
            throw ValidationException::withMessages(['target_id' => 'Select a valid target record ID.']);
        }
        if ($data['calculation_type'] === 'percentage' && (float) $data['amount'] > 100) {
            throw ValidationException::withMessages(['amount' => 'Percentage commission cannot exceed 100%.']);
        }

        DB::transaction(function () use ($data) {
            $now = now();
            $id = DB::table('aleefshop_platform_revenue_rules')->insertGetId([
                'revenue_stream' => $data['revenue_stream'],
                'target_type' => $data['target_type'],
                'target_id' => (int) $data['target_id'],
                'calculation_type' => $data['calculation_type'],
                'amount' => $data['amount'],
                'currency_code' => isset($data['currency_code']) ? strtoupper($data['currency_code']) : null,
                'charge_basis' => $data['charge_basis'],
                'priority' => (int) $data['priority'],
                'conditions' => isset($data['conditions']) ? json_encode($data['conditions']) : null,
                'is_active' => (bool) $data['is_active'],
                'effective_at' => $data['effective_at'] ?? null,
                'expires_at' => $data['expires_at'] ?? null,
                'created_by' => auth('admin')->id(),
                'reason' => $data['reason'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $this->audit('platform.revenue_rule.created', 'aleefshop_platform_revenue_rules', $id, null, $data, $data['reason']);
        });

        return back()->with('success', 'Revenue rule saved and audit logged. It is an assessment rule; finance posting remains a separate settlement step.');
    }

    private function audit(string $event, string $subjectType, ?int $subjectId, mixed $before, mixed $after, string $reason): void
    {
        if (! Schema::hasTable('aleefshop_audit_events')) {
            return;
        }

        DB::table('aleefshop_audit_events')->insert([
            'event_key' => $event,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'actor_id' => auth('admin')->id(),
            'actor_type' => 'admin',
            'before_data' => json_encode($before),
            'after_data' => json_encode($after),
            'reason' => $reason,
            'occurred_at' => now(),
        ]);
    }
}
