<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Store;
use App\Models\StorePanel\StoreConfig;
use App\Services\CountryTaxPolicyResolver;
use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VatSettingController extends Controller
{
    public function edit(CountryTaxPolicyResolver $taxPolicies): View
    {
        $storeId = (int) storeConfigHelper::storeId();
        abort_if($storeId <= 0, 403, 'No store selected.');

        $store = Store::query()->whereKey($storeId)->firstOrFail();
        $config = StoreConfig::query()->where('store_id', $storeId)->first();
        if (! $config) {
            // Preserve the legacy Store.tax setting as the initial Store VAT
            // preference without creating a new configuration record on GET.
            $legacyRate = (float) ($store->tax ?? 0);
            $config = new StoreConfig([
                'store_id' => $storeId,
                'vat_enabled' => $legacyRate > 0,
                'vat_rate' => $legacyRate,
                'vat_name' => 'VAT',
                'vat_price_mode' => 'exclusive',
                'vat_rounding' => 2,
            ]);
        }
        $vatProfile = $taxPolicies->effectiveForStore($storeId, $config, $store);
        $countryPolicy = $vatProfile['country_policy'];

        return view('store-panel::vat-settings.edit', compact(
            'store',
            'config',
            'vatProfile',
            'countryPolicy'
        ));
    }

    public function update(Request $request, CountryTaxPolicyResolver $taxPolicies)
    {
        $data = $request->validate([
            'vat_enabled' => ['required', 'boolean'],
            'vat_name' => ['required', 'string', 'max:60'],
            'vat_registration_no' => ['nullable', 'string', 'max:120'],
            'vat_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'vat_price_mode' => ['required', 'in:exclusive,inclusive'],
            'vat_rounding' => ['required', 'integer', 'min:0', 'max:4'],
        ]);

        $storeId = (int) storeConfigHelper::storeId();
        abort_if($storeId <= 0, 403, 'No store selected.');

        $store = Store::query()->whereKey($storeId)->firstOrFail();
        $countryPolicy = $taxPolicies->policyForStore($storeId);
        $enabled = (bool) $data['vat_enabled'];
        $rate = (float) $data['vat_rate'];
        $name = $data['vat_name'];
        $mode = $data['vat_price_mode'];
        $rounding = (int) $data['vat_rounding'];
        $registrationNo = $data['vat_registration_no'] ?? null;

        if ($countryPolicy !== null) {
            if (! $countryPolicy['vat_enabled'] && $enabled) {
                throw ValidationException::withMessages([
                    'vat_enabled' => 'VAT is not enabled for this Country by the Global Country VAT Policy.',
                ]);
            }
            if ($countryPolicy['vat_mandatory'] && ! $enabled) {
                throw ValidationException::withMessages([
                    'vat_enabled' => 'VAT is mandatory for this Store under the published Country VAT Policy.',
                ]);
            }
            if ($enabled && $countryPolicy['registration_required'] && trim((string) $registrationNo) === '') {
                throw ValidationException::withMessages([
                    'vat_registration_no' => 'A VAT registration number is required by this Country VAT Policy.',
                ]);
            }

            if (
                $countryPolicy['vat_mandatory']
                && $countryPolicy['store_override_allowed']
                && $rate < (float) $countryPolicy['vat_rate']
            ) {
                throw ValidationException::withMessages([
                    'vat_rate' => 'Mandatory Country VAT cannot be reduced below the published Country standard rate ('
                        .number_format((float) $countryPolicy['vat_rate'], 3).'%).',
                ]);
            }

            if (! $countryPolicy['store_override_allowed']) {
                $rate = (float) $countryPolicy['vat_rate'];
                $name = (string) $countryPolicy['vat_name'];
                $mode = (string) $countryPolicy['vat_price_mode'];
                $rounding = (int) $countryPolicy['vat_rounding'];
            } elseif ($rate > (float) $countryPolicy['store_max_rate']) {
                throw ValidationException::withMessages([
                    'vat_rate' => 'The entered VAT rate exceeds the maximum permitted by the Country VAT Policy ('
                        .number_format((float) $countryPolicy['store_max_rate'], 3).'%).',
                ]);
            }
        }

        if (! $enabled) {
            // Preserve a Store's entered rate in its settings only where the
            // Country has not prohibited VAT; financial Store.tax is zero
            // while the feature is disabled.
            $effectiveTax = 0;
        } else {
            $effectiveTax = $rate;
        }

        DB::transaction(function () use (
            $storeId,
            $store,
            $data,
            $enabled,
            $rate,
            $name,
            $mode,
            $rounding,
            $registrationNo,
            $effectiveTax
        ) {
            DB::table('stores')->where('id', $storeId)->lockForUpdate()->first();
            $beforeConfig = StoreConfig::query()->where('store_id', $storeId)->lockForUpdate()->first();
            $before = [
                'vat_enabled' => (bool) ($beforeConfig->vat_enabled ?? false),
                'vat_name' => $beforeConfig->vat_name ?? null,
                'vat_registration_no' => $beforeConfig->vat_registration_no ?? null,
                'vat_rate' => $beforeConfig->vat_rate ?? null,
                'vat_price_mode' => $beforeConfig->vat_price_mode ?? null,
                'vat_rounding' => $beforeConfig->vat_rounding ?? null,
                'store_tax' => (float) ($store->fresh()->tax ?? 0),
            ];

            StoreConfig::query()->updateOrCreate(['store_id' => $storeId], [
                'vat_enabled' => $enabled,
                'vat_name' => $name,
                'vat_registration_no' => $registrationNo,
                'vat_rate' => $rate,
                'vat_price_mode' => $mode,
                'vat_rounding' => $rounding,
            ]);

            $lockedStore = Store::query()->whereKey($storeId)->lockForUpdate()->firstOrFail();
            $gst = json_decode((string) $lockedStore->gst, true) ?: [];
            $gst['status'] = $enabled ? '1' : '0';
            $gst['code'] = $registrationNo ?? ($gst['code'] ?? null);
            $lockedStore->update([
                'tax' => $effectiveTax,
                'gst' => json_encode($gst),
            ]);

            if (Schema::hasTable('aleefshop_audit_events')) {
                DB::table('aleefshop_audit_events')->insert([
                    'event_key' => 'store.vat_profile.updated',
                    'subject_type' => StoreConfig::class,
                    'subject_id' => $beforeConfig?->id,
                    'actor_id' => storeConfigHelper::actorId(),
                    'actor_type' => 'store_user',
                    'country_id' => $this->countryIdForStore($storeId),
                    'store_id' => $storeId,
                    'before_data' => json_encode($before),
                    'after_data' => json_encode([
                        'vat_enabled' => $enabled,
                        'vat_name' => $name,
                        'vat_registration_no' => $registrationNo,
                        'vat_rate' => $rate,
                        'vat_price_mode' => $mode,
                        'vat_rounding' => $rounding,
                        'store_tax' => $effectiveTax,
                    ]),
                    'reason' => 'Store VAT configuration changed within the published Country VAT Policy.',
                    'occurred_at' => now(),
                ]);
            }
        });

        return back()->with('success', 'VAT configuration updated within the published Country VAT policy.');
    }

    private function countryIdForStore(int $storeId): ?int
    {
        $store = DB::table('stores')->where('id', $storeId)->first(['country_code', 'zone_id']);
        if (! $store) {
            return null;
        }

        $countryId = $store->country_code
            ? DB::table('countries')->where('iso2', strtoupper($store->country_code))->value('id')
            : null;

        if (! $countryId && $store->zone_id) {
            $countryId = DB::table('zones')->where('id', $store->zone_id)->value('country');
        }

        return $countryId ? (int) $countryId : null;
    }
}
