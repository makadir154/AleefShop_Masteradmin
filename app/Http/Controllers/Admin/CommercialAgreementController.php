<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MasterCapabilityRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CommercialAgreementController extends Controller
{
    private function authorizeMasterAdmin(): void
    {
        abort_unless(
            auth('admin')->check() && (int) auth('admin')->user()->role_id === 1,
            403,
            'Only the Global Super Admin can manage commercial agreements.'
        );
    }

    public function index()
    {
        $this->authorizeMasterAdmin();
        $this->assertSchema();

        $agreements = DB::table('aleefshop_commercial_agreements as a')
            ->leftJoin('vendors as v', 'v.id', '=', 'a.vendor_id')
            ->leftJoin('stores as s', 's.id', '=', 'a.store_id')
            ->select([
                'a.*',
                'v.f_name as vendor_first_name',
                'v.l_name as vendor_last_name',
                's.name as store_name',
            ])
            ->orderByDesc('a.id')
            ->limit(250)
            ->get();

        $vendors = Schema::hasTable('vendors')
            ? DB::table('vendors')->orderBy('f_name')->orderBy('l_name')->get(['id', 'f_name', 'l_name', 'email'])
            : collect();

        $agreementIds = $agreements->pluck('id')->map(fn ($id) => (int) $id)->all();
        $chargeCounts = $agreementIds === [] ? collect() : DB::table('aleefshop_commercial_agreement_charges')
            ->selectRaw('agreement_id, COUNT(*) as aggregate')->whereIn('agreement_id', $agreementIds)
            ->groupBy('agreement_id')->pluck('aggregate', 'agreement_id');
        $entitlementCounts = $agreementIds === [] ? collect() : DB::table('aleefshop_commercial_agreement_entitlements')
            ->selectRaw('agreement_id, COUNT(*) as aggregate')->whereIn('agreement_id', $agreementIds)
            ->groupBy('agreement_id')->pluck('aggregate', 'agreement_id');

        $stores = DB::table('stores as s')
            ->leftJoin('modules as m', 'm.id', '=', 's.module_id')
            ->select('s.id', 's.name', 's.vendor_id', 's.country_code', 'm.module_name', 'm.module_type')
            ->orderBy('s.name')->get();

        $packages = DB::table('subscription_packages')->where('status', 1)->orderBy('package_name')->get(['id', 'package_name', 'price', 'validity']);
        $chargeTypes = DB::table('aleefshop_commercial_charge_types')->where('is_active', 1)->orderBy('sort_order')->orderBy('label')->get();
        $currencies = Schema::hasTable('currencies')
            ? DB::table('currencies')->where('is_active', 1)->orderBy('currency_code')->get(['currency_code'])
            : collect();
        $modules = DB::table('modules')->where('status', 1)->orderBy('module_name')->get(['id', 'module_name', 'module_type']);
        $capacities = DB::table('aleefshop_capacity_resource_registry')->where('is_active', 1)->orderBy('sort_order')->get();

        $registry = collect(app(MasterCapabilityRegistry::class)->all())
            ->filter(fn ($item) => ! empty($item['registered']) && ! empty($item['is_active']))
            ->values();

        return view('admin-views.commercial-agreements.index', compact(
            'agreements', 'vendors', 'stores', 'packages', 'chargeTypes', 'currencies', 'modules', 'capacities', 'registry', 'chargeCounts', 'entitlementCounts'
        ));
    }

    public function store(Request $request)
    {
        $this->authorizeMasterAdmin();
        $this->assertSchema();

        $data = $request->validate([
            'agreement_name' => ['required', 'string', 'max:191'],
            'party_type' => ['required', 'in:vendor,store'],
            'party_id' => ['required', 'integer', 'min:1'],
            'applies_to_all_stores' => ['nullable', 'boolean'],
            'subscription_package_id' => ['nullable', 'integer', 'exists:subscription_packages,id'],
            'currency_code' => ['nullable', 'string', 'size:3', 'exists:currencies,currency_code'],
            'term_value' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'term_unit' => ['required', 'in:day,week,month,year'],
            'billing_interval_value' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'billing_interval_unit' => ['required', 'in:day,week,month,year'],
            'trial_duration_value' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'trial_duration_unit' => ['required', 'in:day,week,month,year'],
            'waive_recurring_during_trial' => ['nullable', 'boolean'],
            'grace_period_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'allow_auto_renew' => ['nullable', 'boolean'],
            'auto_downgrade_enabled' => ['nullable', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'change_reason' => ['required', 'string', 'max:2000'],
            'charges' => ['nullable', 'array', 'max:40'],
            'trial_waived_charge_keys' => ['nullable', 'array', 'max:40'],
            'trial_waived_charge_keys.*' => ['string', 'max:80'],
            'allow_auto_renew' => ['nullable', 'boolean'],
            'auto_downgrade_enabled' => ['nullable', 'boolean'],
            'charges.*.charge_key' => ['required', 'string', 'max:80'],
            'charges.*.calculation_type' => ['required', 'in:percentage,flat,credits'],
            'charges.*.amount' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'charges.*.currency_code' => ['nullable', 'string', 'size:3', 'exists:currencies,currency_code'],
            'charges.*.charge_basis' => ['required', 'string', 'max:32'],
            'charges.*.charge_trigger' => ['nullable', 'string', 'max:40'],
            'charges.*.calculation_base_key' => ['nullable', 'string', 'max:60'],
            'charges.*.target_type' => ['required', 'in:global,country,store,product,category,brand,seller_type'],
            'charges.*.target_id' => ['nullable', 'integer', 'min:0'],
            'charges.*.priority' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'charges.*.stackable' => ['nullable', 'boolean'],
            'charges.*.waive_during_trial' => ['nullable', 'boolean'],
            'charges.*.waive_during_trial' => ['nullable', 'boolean'],
            'charges.*.minimum_amount' => ['nullable', 'numeric', 'min:0'],
            'charges.*.maximum_amount' => ['nullable', 'numeric', 'min:0'],
            'charges.*.maximum_total' => ['nullable', 'numeric', 'min:0'],
            'charges.*.conditions' => ['nullable', 'array'],
            'entitlements' => ['nullable', 'array', 'max:200'],
            'entitlements.*.entitlement_type' => ['required', 'in:module,feature,capability,button,capacity,service_mode'],
            'entitlements.*.entitlement_key' => ['required', 'string', 'max:120'],
            'entitlements.*.is_enabled' => ['nullable', 'boolean'],
            'entitlements.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'entitlements.*.quantity_unit' => ['nullable', 'string', 'max:32'],
        ]);

        $vendorId = null;
        $storeId = null;
        $appliesToAllStores = $data['party_type'] === 'vendor' && $request->boolean('applies_to_all_stores');

        if ($data['party_type'] === 'vendor') {
            $vendor = DB::table('vendors')->where('id', (int) $data['party_id'])->first();
            abort_unless($vendor, 422, 'Selected Vendor/Seller account does not exist.');
            $vendorId = (int) $vendor->id;

            if (! $appliesToAllStores) {
                throw ValidationException::withMessages([
                    'applies_to_all_stores' => 'A Vendor-wide agreement must explicitly apply to all current and future Stores. For one Store only, choose Store-specific agreement.',
                ]);
            }
        } else {
            $store = DB::table('stores')->where('id', (int) $data['party_id'])->first();
            abort_unless($store, 422, 'Selected Store / Service Provider business does not exist.');
            $storeId = (int) $store->id;
            $vendorId = (int) $store->vendor_id;
        }

        $charges = array_values($data['charges'] ?? []);
        $entitlements = array_values($data['entitlements'] ?? []);
        if (count($charges) === 0 && count($entitlements) === 0 && empty($data['subscription_package_id'])) {
            throw ValidationException::withMessages([
                'charges' => 'Add at least one commercial charge or one subscription entitlement before saving the agreement.',
            ]);
        }

        $chargeRegistry = DB::table('aleefshop_commercial_charge_types')->where('is_active', 1)->get()->keyBy('charge_key');
        $chargeKeys = [];

        foreach ($charges as $index => $charge) {
            $registry = $chargeRegistry->get($charge['charge_key']);
            if (! $registry) {
                throw ValidationException::withMessages([
                    "charges.$index.charge_key" => 'This charge type is not active in the Master Admin charge registry.',
                ]);
            }

            $allowedCalculations = json_decode((string) $registry->allowed_calculation_types, true) ?: [];
            $allowedBases = json_decode((string) $registry->allowed_charge_bases, true) ?: [];
            if (! in_array($charge['calculation_type'], $allowedCalculations, true)) {
                throw ValidationException::withMessages([
                    "charges.$index.calculation_type" => 'The selected calculation type is not allowed for this charge type.',
                ]);
            }
            if (! in_array($charge['charge_basis'], $allowedBases, true)) {
                throw ValidationException::withMessages([
                    "charges.$index.charge_basis" => 'The selected charge basis is not allowed for this charge type.',
                ]);
            }
            if ($charge['calculation_type'] === 'percentage' && (float) $charge['amount'] > 100) {
                throw ValidationException::withMessages([
                    "charges.$index.amount" => 'Percentage rate cannot exceed 100%.',
                ]);
            }
            if ($charge['calculation_type'] === 'flat' && empty($charge['currency_code']) && empty($data['currency_code'])) {
                throw ValidationException::withMessages([
                    "charges.$index.currency_code" => 'Flat monetary charges require a currency code.',
                ]);
            }
            if ($charge['target_type'] === 'global' && (int) ($charge['target_id'] ?? 0) !== 0) {
                throw ValidationException::withMessages([
                    "charges.$index.target_id" => 'Global target ID must be zero.',
                ]);
            }
            $chargeKeys[] = $charge['charge_key'];
        }

        $registry = collect(app(MasterCapabilityRegistry::class)->all())->keyBy('key');
        $uniqueEntitlements = [];
        foreach ($entitlements as $index => $entitlement) {
            $type = $entitlement['entitlement_type'];
            $key = $entitlement['entitlement_key'];
            $uniqueKey = $type.':'.$key;
            if (isset($uniqueEntitlements[$uniqueKey])) {
                throw ValidationException::withMessages([
                    "entitlements.$index.entitlement_key" => 'Duplicate entitlement key in the same agreement.',
                ]);
            }
            $uniqueEntitlements[$uniqueKey] = true;

            if ($type === 'capacity') {
                $capacityExists = DB::table('aleefshop_capacity_resource_registry')
                    ->where('resource_key', $key)->where('is_active', 1)->exists();
                if (! $capacityExists) {
                    throw ValidationException::withMessages([
                        "entitlements.$index.entitlement_key" => 'Unknown or inactive capacity resource. Select an active Master Admin registry item.',
                    ]);
                }
                continue;
            }
            if ($type === 'service_mode') {
                if (! in_array($key, ['zone', 'nearby', 'global'], true)) {
                    throw ValidationException::withMessages([
                        "entitlements.$index.entitlement_key" => 'Unknown service mode.',
                    ]);
                }
                continue;
            }
            $capability = $registry->get($key);
            if (! $capability || empty($capability['registered']) || empty($capability['is_active'])) {
                throw ValidationException::withMessages([
                    "entitlements.$index.entitlement_key" => 'Only active, registered module/feature/button capabilities can be granted.',
                ]);
            }
            if ($type === 'button' && ! str_starts_with($key, 'button.')) {
                throw ValidationException::withMessages([
                    "entitlements.$index.entitlement_key" => 'Button entitlements must use a registered button.* key.',
                ]);
            }
            if ($type === 'module' && ! (str_starts_with($key, 'module.available.') || str_starts_with($key, 'module.'))) {
                throw ValidationException::withMessages([
                    "entitlements.$index.entitlement_key" => 'Module entitlements must use a registered module key.',
                ]);
            }
        }

        $trialDuration = (int) ($data['trial_duration_value'] ?? 0);
        $defaultRecurringWaivers = ! empty($data['waive_recurring_during_trial'])
            ? collect($charges)->filter(fn ($charge) =>
                in_array($charge['charge_key'], ['store_subscription', 'platform_usage_fee'], true)
                && in_array($charge['charge_basis'], ['per_billing_period', 'per_month', 'per_year'], true)
            )->pluck('charge_key')->all()
            : [];
        $trialWaivers = array_values(array_unique(array_filter(array_merge(
            $defaultRecurringWaivers,
            $request->input('trial_waived_charge_keys', []),
            collect($charges)->filter(fn ($charge) => ! empty($charge['waive_during_trial']))->pluck('charge_key')->all()
        ))));
        foreach ($trialWaivers as $waivedKey) {
            if (! in_array($waivedKey, $chargeKeys, true)) {
                throw ValidationException::withMessages([
                    'trial_waived_charge_keys' => 'A trial waiver can only apply to a charge line in this agreement.',
                ]);
            }
        }
        if ($trialDuration === 0 && count($trialWaivers) > 0) {
            throw ValidationException::withMessages([
                'trial_waived_charge_keys' => 'Set a Trial / Free Practice duration before selecting waived charge components.',
            ]);
        }

        if ($appliesToAllStores && $data['party_type'] !== 'vendor') {
            throw ValidationException::withMessages([
                'applies_to_all_stores' => 'Only a Vendor-wide agreement can apply to all Stores.',
            ]);
        }

        $startsAt = ! empty($data['starts_at']) ? Carbon::parse($data['starts_at']) : now();
        $trialEndsAt = $trialDuration > 0
            ? $startsAt->copy()->add($trialDuration, $data['trial_duration_unit'])
            : null;

        $agreementId = DB::transaction(function () use (
            $data, $charges, $entitlements, $vendorId, $storeId, $appliesToAllStores,
            $trialWaivers, $startsAt, $trialEndsAt
        ) {
            $code = 'AS-'.now()->format('ymd').'-'.Str::upper(Str::random(8));
            $agreementId = DB::table('aleefshop_commercial_agreements')->insertGetId([
                'agreement_code' => $code,
                'agreement_name' => $data['agreement_name'],
                'party_type' => $data['party_type'],
                'party_id' => (int) $data['party_id'],
                'vendor_id' => $vendorId,
                'store_id' => $storeId,
                'applies_to_all_stores' => $appliesToAllStores,
                'subscription_package_id' => $data['subscription_package_id'] ?? null,
                'version_no' => 1,
                'status' => 'draft',
                'currency_code' => isset($data['currency_code']) ? strtoupper($data['currency_code']) : null,
                'term_value' => $data['term_value'] ?? null,
                'term_unit' => $data['term_unit'],
                'billing_interval_value' => $data['billing_interval_value'] ?? $data['term_value'] ?? null,
                'billing_interval_unit' => $data['billing_interval_value'] ? $data['billing_interval_unit'] : $data['term_unit'],
                'trial_duration_value' => (int) ($data['trial_duration_value'] ?? 0),
                'trial_duration_unit' => $data['trial_duration_unit'],
                'trial_starts_at' => (int) ($data['trial_duration_value'] ?? 0) > 0 ? $startsAt : null,
                'trial_ends_at' => $trialEndsAt,
                'trial_waived_charge_keys' => json_encode($trialWaivers),
                'grace_period_days' => (int) ($data['grace_period_days'] ?? 0),
                'allow_auto_renew' => (bool) ($data['allow_auto_renew'] ?? false),
                'auto_downgrade_enabled' => (bool) ($data['auto_downgrade_enabled'] ?? false),
                'starts_at' => isset($data['starts_at']) ? $startsAt : null,
                'ends_at' => isset($data['ends_at']) ? Carbon::parse($data['ends_at']) : null,
                'created_by' => auth('admin')->id(),
                'change_reason' => $data['change_reason'],
                'terms_snapshot' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($charges as $charge) {
                DB::table('aleefshop_commercial_agreement_charges')->insert([
                    'agreement_id' => $agreementId,
                    'charge_key' => $charge['charge_key'],
                    'is_enabled' => true,
                    'calculation_type' => $charge['calculation_type'],
                    'amount' => $charge['amount'],
                    'currency_code' => isset($charge['currency_code']) ? strtoupper($charge['currency_code']) : ($data['currency_code'] ?? null),
                    'charge_basis' => $charge['charge_basis'],
                    'charge_trigger' => $charge['charge_trigger'] ?? null,
                    'calculation_base_key' => $charge['calculation_base_key'] ?? null,
                    'target_type' => $charge['target_type'],
                    'target_id' => (int) ($charge['target_id'] ?? 0),
                    'priority' => (int) ($charge['priority'] ?? 100),
                    'stackable' => (bool) ($charge['stackable'] ?? false),
                    'minimum_amount' => $charge['minimum_amount'] ?? null,
                    'maximum_amount' => $charge['maximum_amount'] ?? null,
                    'maximum_total' => $charge['maximum_total'] ?? null,
                    'waive_during_trial' => (bool) ($charge['waive_during_trial'] ?? false) || in_array($charge['charge_key'], $trialWaivers, true),
                    'effective_at' => $startsAt,
                    'expires_at' => isset($data['ends_at']) ? Carbon::parse($data['ends_at']) : null,
                    'conditions' => isset($charge['conditions']) ? json_encode($charge['conditions']) : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            foreach ($entitlements as $entitlement) {
                DB::table('aleefshop_commercial_agreement_entitlements')->insert([
                    'agreement_id' => $agreementId,
                    'entitlement_type' => $entitlement['entitlement_type'],
                    'entitlement_key' => $entitlement['entitlement_key'],
                    'is_enabled' => (bool) ($entitlement['is_enabled'] ?? false),
                    'quantity' => $entitlement['quantity'] ?? null,
                    'quantity_unit' => $entitlement['quantity_unit'] ?? null,
                    'configuration' => null,
                    'effective_at' => $startsAt,
                    'expires_at' => isset($data['ends_at']) ? Carbon::parse($data['ends_at']) : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $this->recordEvent($agreementId, 'created', null, 'draft', 'admin', (int) auth('admin')->id(), $data['change_reason'], [
                'charges' => $charges,
                'entitlements' => $entitlements,
                'party_type' => $data['party_type'],
                'party_id' => (int) $data['party_id'],
            ]);

            return $agreementId;
        });

        return redirect()->route('admin.business-settings.commercial-agreements.index')
            ->with('success', 'Draft commercial agreement created. Review it and send an offer when ready.');
    }

    public function offer(int $agreement)
    {
        $this->authorizeMasterAdmin();
        $this->assertSchema();

        DB::transaction(function () use ($agreement) {
            $record = DB::table('aleefshop_commercial_agreements')->where('id', $agreement)->lockForUpdate()->first();
            abort_unless($record, 404, 'Agreement not found.');
            abort_unless($record->status === 'draft', 409, 'Only a Draft agreement can be offered.');

            $charges = DB::table('aleefshop_commercial_agreement_charges')->where('agreement_id', $agreement)->orderBy('id')->get();
            $entitlements = DB::table('aleefshop_commercial_agreement_entitlements')->where('agreement_id', $agreement)->orderBy('id')->get();
            abort_if($charges->isEmpty() && $entitlements->isEmpty() && empty($record->subscription_package_id), 422, 'An agreement must contain a package, charges or entitlements before offering.');

            $snapshot = [
                'agreement' => $record,
                'charges' => $charges,
                'entitlements' => $entitlements,
                'offered_snapshot_at' => now()->toISOString(),
            ];
            DB::table('aleefshop_commercial_agreements')->where('id', $agreement)->update([
                'status' => 'offered',
                'offered_at' => now(),
                'terms_snapshot' => json_encode($snapshot),
                'updated_at' => now(),
            ]);
            $this->recordEvent($agreement, 'offered', 'draft', 'offered', 'admin', (int) auth('admin')->id(), 'Master Admin issued the commercial offer.', $snapshot);
        });

        return back()->with('success', 'Agreement offer sent. The Vendor can now review and accept or reject the exact terms.');
    }

    public function activate(int $agreement)
    {
        $this->authorizeMasterAdmin();
        DB::transaction(function () use ($agreement) {
            $record = DB::table('aleefshop_commercial_agreements')->where('id', $agreement)->lockForUpdate()->first();
            abort_unless($record, 404, 'Agreement not found.');
            abort_unless($record->status === 'accepted' && $record->accepted_by_type === 'vendor' && ! empty($record->accepted_by_id), 409, 'Only an agreement accepted by its Vendor can be activated.');
            abort_if($record->starts_at && Carbon::parse($record->starts_at)->isFuture(), 409, 'Agreement start date has not arrived.');

            DB::table('aleefshop_commercial_agreements')->where('id', $agreement)->update([
                'status' => 'active',
                'activated_at' => now(),
                'updated_at' => now(),
            ]);
            $this->recordEvent($agreement, 'activated', 'accepted', 'active', 'admin', (int) auth('admin')->id(), 'Agreement activated by Master Admin.', $record);
        });

        return back()->with('success', 'Accepted agreement activated.');
    }

    private function assertSchema(): void
    {
        foreach ([
            'aleefshop_commercial_agreements',
            'aleefshop_commercial_agreement_charges',
            'aleefshop_commercial_agreement_entitlements',
            'aleefshop_commercial_agreement_events',
            'aleefshop_commercial_charge_types',
            'aleefshop_capacity_resource_registry',
        ] as $table) {
            abort_unless(Schema::hasTable($table), 409, 'Run the commercial agreement migration first.');
        }
    }

    private function recordEvent(
        int $agreementId,
        string $event,
        ?string $from,
        ?string $to,
        string $actorType,
        ?int $actorId,
        ?string $reason,
        mixed $snapshot
    ): void {
        DB::table('aleefshop_commercial_agreement_events')->insert([
            'agreement_id' => $agreementId,
            'event_key' => $event,
            'status_from' => $from,
            'status_to' => $to,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'reason' => $reason,
            'event_snapshot' => json_encode($snapshot),
            'occurred_at' => now(),
        ]);

        if (Schema::hasTable('aleefshop_audit_events')) {
            DB::table('aleefshop_audit_events')->insert([
                'event_key' => 'commercial_agreement.'.$event,
                'subject_type' => 'aleefshop_commercial_agreements',
                'subject_id' => $agreementId,
                'actor_id' => $actorId,
                'actor_type' => $actorType,
                'before_data' => json_encode(['status' => $from]),
                'after_data' => json_encode($snapshot),
                'reason' => $reason,
                'occurred_at' => now(),
            ]);
        }
    }
}
