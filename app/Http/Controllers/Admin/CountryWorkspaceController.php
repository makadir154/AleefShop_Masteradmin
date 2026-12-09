<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Currency;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CountryWorkspaceController extends Controller
{
    private function authorizeMasterAdmin(): void
    {
        abort_unless(
            auth('admin')->check() && (int) auth('admin')->user()->role_id === 1,
            403,
            'Country governance changes are restricted to the Global Super Admin.'
        );
    }

    public function index(Request $request)
    {
        $this->authorizeMasterAdmin();

        $countryId = (int) $request->query('country_id', 0);
        $country = $countryId
            ? Country::query()->findOrFail($countryId)
            : (
                Country::query()->where('iso2', strtoupper((string) session('selected_country', 'AE')))->first()
                ?: Country::query()->where('is_default', true)->first()
            );

        abort_unless($country, 404, 'Select a valid Country workspace.');

        $currencies = Currency::query()->active()->orderBy('currency_code')->get()
            ->unique('currency_code')->values();
        $revisions = DB::table('country_governance_revisions')
            ->where('country_id', $country->id)
            ->where('section', 'profile')
            ->orderByDesc('version')
            ->limit(20)
            ->get();
        $draft = $revisions->firstWhere('status', 'draft');
        $latestPublished = $revisions->firstWhere('status', 'published');
        $latestSubmitted = $revisions->firstWhere('status', 'submitted');
        $latestApproved = $revisions->firstWhere('status', 'approved');
        $taxRevisions = DB::table('country_governance_revisions')
            ->where('country_id', $country->id)
            ->where('section', 'tax_profile')
            ->orderByDesc('version')
            ->limit(20)
            ->get();
        $taxDraft = $taxRevisions->firstWhere('status', 'draft');

        return view('admin-views.country-workspaces.index', compact(
            'country', 'currencies', 'revisions', 'draft', 'latestPublished',
            'latestSubmitted', 'latestApproved', 'taxRevisions', 'taxDraft'
        ));
    }

    public function saveDraft(Request $request)
    {
        $this->authorizeMasterAdmin();

        $data = $request->validate([
            'country_id' => ['required', 'integer', 'exists:countries,id'],
            'name' => ['required', 'string', 'max:120'],
            'phone_code' => ['nullable', 'string', 'max:12'],
            'region' => ['nullable', 'string', 'max:120'],
            'subregion' => ['nullable', 'string', 'max:120'],
            'currency_code' => ['required', 'string', 'size:3', Rule::exists('currencies', 'currency_code')->where(fn ($q) => $q->where('is_active', true))],
            'is_active' => ['required', 'boolean'],
            'is_default' => ['required', 'boolean'],
            'change_reason' => ['required', 'string', 'max:1000'],
        ]);

        if ($data['is_default'] && ! $data['is_active']) {
            throw ValidationException::withMessages([
                'is_default' => 'An inactive country cannot be the default country.',
            ]);
        }

        $currency = Currency::query()->active()
            ->where('currency_code', strtoupper($data['currency_code']))
            ->orderByDesc('is_default')
            ->firstOrFail();

        $country = Country::query()->findOrFail((int) $data['country_id']);
        $configuration = [
            'name' => $data['name'],
            'phone_code' => $data['phone_code'] ?? null,
            'region' => $data['region'] ?? null,
            'subregion' => $data['subregion'] ?? null,
            'currency_code' => strtoupper($currency->currency_code),
            'currency_symbol' => $currency->currency_symbol,
            'is_active' => (bool) $data['is_active'],
            'is_default' => (bool) $data['is_default'],
        ];

        DB::transaction(function () use ($country, $configuration, $data) {
            DB::table('countries')->where('id', $country->id)->lockForUpdate()->first();

            $version = (int) DB::table('country_governance_revisions')
                ->where('country_id', $country->id)
                ->where('section', 'profile')
                ->max('version') + 1;

            $revisionId = DB::table('country_governance_revisions')->insertGetId([
                'country_id' => $country->id,
                'section' => 'profile',
                'status' => 'draft',
                'version' => $version,
                'configuration' => json_encode($configuration),
                'created_by' => auth('admin')->id(),
                'change_reason' => $data['change_reason'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->audit('country.profile.draft_saved', $country->id, [
                'revision_id' => $revisionId,
                'version' => $version,
                'configuration' => $configuration,
            ], $data['change_reason']);
        });

        return redirect()->route('admin.business-settings.country-workspaces.index', [
            'country_id' => $country->id,
        ])->with('success', 'Country profile draft saved. Live Country Master values have not changed.');
    }

    public function saveTaxDraft(Request $request)
    {
        $this->authorizeMasterAdmin();

        $data = $request->validate([
            'country_id' => ['required', 'integer', 'exists:countries,id'],
            'vat_enabled' => ['required', 'boolean'],
            'vat_mandatory' => ['required', 'boolean'],
            'vat_name' => ['required', 'string', 'max:60'],
            'registration_required' => ['required', 'boolean'],
            'vat_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'vat_price_mode' => ['required', 'in:exclusive,inclusive'],
            'vat_rounding' => ['required', 'integer', 'min:0', 'max:4'],
            'store_override_allowed' => ['required', 'boolean'],
            'store_max_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'change_reason' => ['required', 'string', 'max:1000'],
        ]);

        $enabled = (bool) $data['vat_enabled'];
        $mandatory = (bool) $data['vat_mandatory'];
        $defaultRate = (float) $data['vat_rate'];
        $overrideAllowed = (bool) $data['store_override_allowed'];
        $maximumRate = $overrideAllowed ? (float) $data['store_max_rate'] : $defaultRate;

        if ($mandatory && ! $enabled) {
            throw ValidationException::withMessages([
                'vat_mandatory' => 'A mandatory VAT policy must also be enabled in the Country.',
            ]);
        }
        if ($overrideAllowed && $maximumRate < $defaultRate) {
            throw ValidationException::withMessages([
                'store_max_rate' => 'The maximum Store VAT rate cannot be lower than the Country default VAT rate.',
            ]);
        }

        $country = Country::query()->findOrFail((int) $data['country_id']);
        $configuration = [
            'vat_enabled' => $enabled,
            'vat_mandatory' => $mandatory,
            'vat_name' => $data['vat_name'],
            'registration_required' => (bool) $data['registration_required'],
            'vat_rate' => $defaultRate,
            'vat_price_mode' => $data['vat_price_mode'],
            'vat_rounding' => (int) $data['vat_rounding'],
            'store_override_allowed' => $overrideAllowed,
            'store_max_rate' => $maximumRate,
        ];

        DB::transaction(function () use ($country, $configuration, $data) {
            DB::table('countries')->where('id', $country->id)->lockForUpdate()->first();

            $version = (int) DB::table('country_governance_revisions')
                ->where('country_id', $country->id)
                ->where('section', 'tax_profile')
                ->max('version') + 1;

            $revisionId = DB::table('country_governance_revisions')->insertGetId([
                'country_id' => $country->id,
                'section' => 'tax_profile',
                'status' => 'draft',
                'version' => $version,
                'configuration' => json_encode($configuration),
                'created_by' => auth('admin')->id(),
                'change_reason' => $data['change_reason'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->audit('country.tax_profile.draft_saved', $country->id, [
                'revision_id' => $revisionId,
                'version' => $version,
                'configuration' => $configuration,
            ], $data['change_reason']);
        });

        return redirect()->route('admin.business-settings.country-workspaces.index', [
            'country_id' => $country->id,
        ])->with('success', 'Country VAT policy draft saved. It does not affect Store VAT or POS until approved and published.');
    }

    public function submit(Request $request, int $revision)
    {
        $this->authorizeMasterAdmin();
        $row = $this->revision($revision);
        abort_unless($row->status === 'draft', 422, 'Only a draft can be submitted for review.');

        DB::table('country_governance_revisions')->where('id', $revision)->update([
            'status' => 'submitted',
            'submitted_by' => auth('admin')->id(),
            'submitted_at' => now(),
            'updated_at' => now(),
        ]);
        $this->audit('country.'.$row->section.'.submitted', (int) $row->country_id, ['revision_id' => $revision], 'Country '.$row->section.' submitted for review.');

        return $this->backToCountry((int) $row->country_id, 'Country '.$row->section.' submitted for approval.');
    }

    public function approve(Request $request, int $revision)
    {
        $this->authorizeMasterAdmin();
        $row = $this->revision($revision);
        abort_unless($row->status === 'submitted', 422, 'Only a submitted country profile can be approved.');
        abort_if((int) $row->submitted_by === (int) auth('admin')->id(), 403, 'Maker-checker rule: the submitter cannot approve their own country change.');

        DB::table('country_governance_revisions')->where('id', $revision)->update([
            'status' => 'approved',
            'approved_by' => auth('admin')->id(),
            'approved_at' => now(),
            'updated_at' => now(),
        ]);
        $this->audit('country.'.$row->section.'.approved', (int) $row->country_id, ['revision_id' => $revision], 'Country '.$row->section.' approved by a different Super Admin.');

        return $this->backToCountry((int) $row->country_id, 'Country '.$row->section.' approved. It is not live until published.');
    }

    public function publish(Request $request, int $revision)
    {
        $this->authorizeMasterAdmin();
        $row = $this->revision($revision);
        abort_unless($row->status === 'approved', 422, 'Only an approved country profile can be published.');
        $configuration = json_decode($row->configuration, true) ?: [];

        if ($row->section === 'tax_profile') {
            $country = Country::query()->findOrFail((int) $row->country_id);
            $this->validateTaxConfiguration($configuration);

            DB::transaction(function () use ($row, $revision, $country, $configuration) {
                DB::table('countries')->where('id', $country->id)->lockForUpdate()->first();
                DB::table('country_governance_revisions')->where('id', $revision)->update([
                    'status' => 'published',
                    'published_by' => auth('admin')->id(),
                    'published_at' => now(),
                    'effective_at' => now(),
                    'updated_at' => now(),
                ]);

                $this->audit('country.tax_profile.published', (int) $country->id, [
                    'revision_id' => $revision,
                    'configuration' => $configuration,
                ], $row->change_reason ?: 'Approved Country VAT policy published.');
            });

            return $this->backToCountry((int) $row->country_id, 'Approved Country VAT policy published. Store VAT and POS will use this version.');
        }

        abort_unless($row->section === 'profile', 422, 'Unsupported Country governance section.');

        $currency = Currency::query()->active()
            ->where('currency_code', strtoupper((string) ($configuration['currency_code'] ?? '')))
            ->orderByDesc('is_default')
            ->firstOrFail();

        DB::transaction(function () use ($row, $configuration, $currency, $revision) {
            $country = Country::query()->lockForUpdate()->findOrFail((int) $row->country_id);
            $before = $country->only([
                'name', 'phone_code', 'region', 'subregion', 'currency_code',
                'currency_symbol', 'is_active', 'status', 'is_default',
            ]);

            if (! empty($configuration['is_default'])) {
                DB::table('countries')->where('id', '!=', $country->id)->update(['is_default' => false]);
            }

            $country->forceFill([
                'name' => $configuration['name'],
                'phone_code' => $configuration['phone_code'] ?? null,
                'region' => $configuration['region'] ?? null,
                'subregion' => $configuration['subregion'] ?? null,
                'currency_code' => strtoupper($currency->currency_code),
                'currency_symbol' => $currency->currency_symbol,
                'is_active' => (bool) $configuration['is_active'],
                'status' => (bool) $configuration['is_active'],
                'is_default' => (bool) $configuration['is_default'],
            ])->save();

            DB::table('country_governance_revisions')->where('id', $revision)->update([
                'status' => 'published',
                'published_by' => auth('admin')->id(),
                'published_at' => now(),
                'effective_at' => now(),
                'updated_at' => now(),
            ]);

            $this->audit('country.profile.published', (int) $country->id, [
                'revision_id' => $revision,
                'before' => $before,
                'after' => $country->only(array_keys($before)),
            ], $row->change_reason ?: 'Approved country profile published.');
        });

        return $this->backToCountry((int) $row->country_id, 'Approved country profile published to the existing Country Master.');
    }

    private function validateTaxConfiguration(array $configuration): void
    {
        $enabled = (bool) ($configuration['vat_enabled'] ?? false);
        $mandatory = (bool) ($configuration['vat_mandatory'] ?? false);
        $rate = (float) ($configuration['vat_rate'] ?? 0);
        $overrideAllowed = (bool) ($configuration['store_override_allowed'] ?? false);
        $maximumRate = (float) ($configuration['store_max_rate'] ?? $rate);

        abort_if($mandatory && ! $enabled, 422, 'A mandatory Country VAT policy must be enabled.');
        abort_if($rate < 0 || $rate > 100, 422, 'Country VAT rate is outside the supported range.');
        abort_if($overrideAllowed && ($maximumRate < $rate || $maximumRate > 100), 422, 'Store VAT override ceiling must be between the Country default rate and 100%.');
    }

    private function revision(int $id): object
    {
        $row = DB::table('country_governance_revisions')
            ->where('id', $id)
            ->whereIn('section', ['profile', 'tax_profile'])
            ->first();

        abort_unless($row, 404, 'Country profile revision not found.');

        return $row;
    }

    private function backToCountry(int $countryId, string $message)
    {
        return redirect()->route('admin.business-settings.country-workspaces.index', [
            'country_id' => $countryId,
        ])->with('success', $message);
    }

    private function audit(string $event, int $countryId, array $after, string $reason): void
    {
        if (! Schema::hasTable('aleefshop_audit_events')) {
            return;
        }

        DB::table('aleefshop_audit_events')->insert([
            'event_key' => $event,
            'subject_type' => Country::class,
            'subject_id' => $countryId,
            'actor_id' => auth('admin')->id(),
            'actor_type' => 'admin',
            'country_id' => $countryId,
            'after_data' => json_encode($after),
            'reason' => $reason,
            'occurred_at' => now(),
        ]);
    }
}
