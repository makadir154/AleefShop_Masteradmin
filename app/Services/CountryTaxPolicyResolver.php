<?php

namespace App\Services;

use App\Models\StorePanel\StoreConfig;
use App\Models\BusinessSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CountryTaxPolicyResolver
{
    /**
     * Return the latest effective published VAT policy for the Store's
     * Country. The Country is resolved from the existing Store country_code,
     * with the existing Zone->Country relation as a legacy fallback.
     */
    public function policyForStore(int $storeId): ?array
    {
        if ($storeId < 1 || ! Schema::hasTable('stores') || ! Schema::hasTable('country_governance_revisions')) {
            return null;
        }

        $store = DB::table('stores')->where('id', $storeId)->first(['id', 'country_code', 'zone_id']);
        if (! $store) {
            return null;
        }

        $countryId = null;
        if (! empty($store->country_code) && Schema::hasTable('countries')) {
            $countryId = DB::table('countries')
                ->where('iso2', strtoupper((string) $store->country_code))
                ->value('id');
        }

        if (! $countryId && ! empty($store->zone_id) && Schema::hasTable('zones')) {
            $countryId = DB::table('zones')->where('id', $store->zone_id)->value('country');
        }

        if (! $countryId) {
            return null;
        }

        $revision = DB::table('country_governance_revisions')
            ->where('country_id', (int) $countryId)
            ->where('section', 'tax_profile')
            ->where('status', 'published')
            ->where(function ($query) {
                $query->whereNull('effective_at')->orWhere('effective_at', '<=', now());
            })
            ->orderByDesc('version')
            ->orderByDesc('id')
            ->first();

        if (! $revision) {
            return null;
        }

        $config = $this->decode($revision->configuration);
        return [
            'country_id' => (int) $countryId,
            'revision_id' => (int) $revision->id,
            'version' => (int) $revision->version,
            'effective_at' => $revision->effective_at,
            'vat_enabled' => (bool) ($config['vat_enabled'] ?? false),
            'vat_mandatory' => (bool) ($config['vat_mandatory'] ?? false),
            'vat_name' => (string) ($config['vat_name'] ?? 'VAT'),
            'registration_required' => (bool) ($config['registration_required'] ?? false),
            'vat_rate' => (float) ($config['vat_rate'] ?? 0),
            'vat_price_mode' => in_array(($config['vat_price_mode'] ?? 'exclusive'), ['inclusive', 'exclusive'], true)
                ? $config['vat_price_mode']
                : 'exclusive',
            'vat_rounding' => min(4, max(0, (int) ($config['vat_rounding'] ?? 2))),
            'store_override_allowed' => (bool) ($config['store_override_allowed'] ?? false),
            'store_max_rate' => (float) ($config['store_max_rate'] ?? ($config['vat_rate'] ?? 0)),
        ];
    }

    /**
     * Resolve the VAT profile that Store transactions must use. Without a
     * published Country tax profile, legacy Store VAT behaviour is preserved.
     */
    public function effectiveForStore(int $storeId, ?StoreConfig $storeConfig = null, ?object $store = null): array
    {
        if ($store === null && Schema::hasTable('stores')) {
            $store = DB::table('stores')->where('id', $storeId)->first();
        }

        if ($storeConfig === null && Schema::hasTable('store_configs')) {
            $storeConfig = StoreConfig::query()->where('store_id', $storeId)->first();
        }

        $countryPolicy = $this->policyForStore($storeId);

        if ($countryPolicy === null) {
            $enabled = $storeConfig
                ? (bool) $storeConfig->vat_enabled
                : ((float) ($store->tax ?? 0) > 0);
            $legacyTaxIncluded = ! $storeConfig
                && Schema::hasTable('business_settings')
                && (string) BusinessSetting::query()->where('key', 'tax_included')->value('value') === '1';
            $legacyPriceMode = $storeConfig
                ? (string) ($storeConfig->vat_price_mode ?? 'exclusive')
                : ($legacyTaxIncluded ? 'inclusive' : 'exclusive');

            return [
                'country_policy_configured' => false,
                'country_policy' => null,
                'country_tax_revision_id' => null,
                'country_tax_policy_version' => null,
                'vat_enabled' => $enabled,
                'vat_mandatory' => false,
                'vat_name' => (string) ($storeConfig->vat_name ?? 'VAT'),
                'vat_registration_no' => $registrationNumber,
                'registration_required' => false,
                'vat_rate' => $enabled
                    ? (float) ($storeConfig->vat_rate ?? $store->tax ?? 0)
                    : 0.0,
                'vat_price_mode' => in_array($legacyPriceMode, ['inclusive', 'exclusive'], true)
                    ? $legacyPriceMode
                    : 'exclusive',
                'vat_rounding' => min(4, max(0, (int) ($storeConfig->vat_rounding ?? 2))),
                'store_override_allowed' => true,
                'store_rate_locked' => false,
                'store_enabled_locked' => false,
            ];
        }

        $countryEnabled = (bool) $countryPolicy['vat_enabled'];
        $mandatory = (bool) $countryPolicy['vat_mandatory'];
        // Existing Stores may predate store_configs. Preserve their legacy
        // stores.tax preference when the Country policy is optional.
        $storeEnabled = $storeConfig
            ? (bool) $storeConfig->vat_enabled
            : ((float) ($store->tax ?? 0) > 0);
        $enabled = $countryEnabled && ($mandatory || $storeEnabled);

        $overrideAllowed = (bool) $countryPolicy['store_override_allowed'];
        $storeRate = $storeConfig && $storeConfig->vat_rate !== null
            ? (float) $storeConfig->vat_rate
            : ($store !== null && isset($store->tax)
                ? (float) $store->tax
                : (float) $countryPolicy['vat_rate']);

        $legacyGst = $store !== null
            ? (json_decode((string) ($store->gst ?? ''), true) ?: [])
            : [];
        $registrationNumber = $storeConfig->vat_registration_no
            ?? ($legacyGst['code'] ?? null);

        if ($enabled && $mandatory && $overrideAllowed
            && $storeRate < (float) $countryPolicy['vat_rate']) {
            // Mandatory Country VAT cannot be reduced below its published
            // standard rate by a Store-level preference.
            $storeRate = (float) $countryPolicy['vat_rate'];
        }

        $rate = $enabled
            ? ($overrideAllowed ? min($storeRate, (float) $countryPolicy['store_max_rate']) : (float) $countryPolicy['vat_rate'])
            : 0.0;

        $mode = $overrideAllowed
            ? ($storeConfig->vat_price_mode ?? $countryPolicy['vat_price_mode'])
            : $countryPolicy['vat_price_mode'];

        $rounding = $overrideAllowed
            ? (int) ($storeConfig->vat_rounding ?? $countryPolicy['vat_rounding'])
            : (int) $countryPolicy['vat_rounding'];

        return [
            'country_policy_configured' => true,
            'country_policy' => $countryPolicy,
            'country_tax_revision_id' => (int) $countryPolicy['revision_id'],
            'country_tax_policy_version' => (int) $countryPolicy['version'],
            'vat_enabled' => $enabled,
            'vat_mandatory' => $mandatory,
            'vat_name' => $overrideAllowed
                ? (string) ($storeConfig->vat_name ?? $countryPolicy['vat_name'])
                : $countryPolicy['vat_name'],
            'vat_registration_no' => $storeConfig->vat_registration_no ?? null,
            'registration_required' => (bool) $countryPolicy['registration_required'],
            'vat_rate' => $rate,
            'vat_price_mode' => in_array($mode, ['inclusive', 'exclusive'], true) ? $mode : 'exclusive',
            'vat_rounding' => min(4, max(0, $rounding)),
            'store_override_allowed' => $overrideAllowed,
            'store_rate_locked' => ! $overrideAllowed,
            'store_enabled_locked' => ! $countryEnabled || $mandatory,
        ];
    }

    /**
     * Calculate tax centrally. The frontend submits no authoritative tax
     * amount; the backend derives it from the resolved Store/Country profile.
     */
    public function calculateForStore(int $storeId, float $grossBase, float $discount = 0, ?StoreConfig $storeConfig = null): array
    {
        $profile = $this->effectiveForStore($storeId, $storeConfig);
        if (
            ($profile['vat_enabled'] ?? false)
            && ($profile['registration_required'] ?? false)
            && trim((string) ($profile['vat_registration_no'] ?? '')) === ''
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'vat_registration_no' => 'A VAT registration number is required by the published Country VAT Policy before processing taxable sales.',
            ]);
        }

        $amounts = $this->calculateAmounts(
            $grossBase,
            $discount,
            (bool) $profile['vat_enabled'] ? (float) $profile['vat_rate'] : 0.0,
            (string) $profile['vat_price_mode'],
            (int) $profile['vat_rounding']
        );

        return $profile + $amounts;
    }


    /**
     * Pure VAT arithmetic shared by the Store policy resolver and unit tests.
     * Inclusive rates are extracted from a VAT-inclusive base; exclusive rates
     * are added to the post-discount taxable base.
     */
    public function calculateAmounts(
        float $grossBase,
        float $discount,
        float $rate,
        string $priceMode,
        int $rounding
    ): array {
        $taxableBase = round(max(0, $grossBase - max(0, $discount)), 2);
        $rate = max(0, min(100, $rate));
        $rounding = min(4, max(0, $rounding));
        $priceMode = in_array($priceMode, ['inclusive', 'exclusive'], true)
            ? $priceMode
            : 'exclusive';

        if ($rate <= 0 || $taxableBase <= 0) {
            return [
                'taxable_base' => $taxableBase,
                'vat_amount' => 0.0,
                'vat_addition' => 0.0,
            ];
        }

        $rawVat = $priceMode === 'inclusive'
            ? $taxableBase * $rate / (100 + $rate)
            : $taxableBase * $rate / 100;
        $vatAmount = round($rawVat, $rounding);

        return [
            'taxable_base' => $taxableBase,
            'vat_amount' => $vatAmount,
            'vat_addition' => $priceMode === 'exclusive' ? $vatAmount : 0.0,
        ];
    }

    private function decode(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if (! is_string($value) || trim($value) === '') {
            return [];
        }

        $decoded = json_decode($value, true);
        return is_array($decoded) ? $decoded : [];
    }
}
