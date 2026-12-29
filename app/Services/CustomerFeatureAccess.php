<?php

namespace App\Services;

use App\Models\Country;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerFeatureAccess
{
    public function policy(Request $request, string $featureKey): array
    {
        $user = $request->user();
        $countryId = null;
        if (Schema::hasTable('customer_kyc_profiles')) {
            $countryId = DB::table('customer_kyc_profiles')->where('user_id', $user->id)
                ->where('status', 'verified')->value('home_country_id');
        }
        if (! $countryId && ! empty($user->country_code)) {
            $countryId = Country::query()->where('iso2', strtoupper((string) $user->country_code))->value('id');
        }
        if (! $countryId && ! empty($user->zone_id) && Schema::hasTable('zones')) {
            $countryId = DB::table('zones')->where('id', $user->zone_id)->value('country');
        }

        $rankKey = null;
        if (Schema::hasTable('am_rank_history') && Schema::hasTable('am_rank_definitions')) {
            $rankKey = DB::table('am_rank_history as h')
                ->join('am_rank_definitions as r', 'r.id', '=', 'h.to_rank_id')
                ->where('h.subject_type', 'customer')->where('h.subject_id', $user->id)
                ->where('h.status', 'approved')->orderByDesc('h.effective_at')->orderByDesc('h.id')
                ->value('r.rank_key');
        }

        $policy = app(CustomerFeaturePolicyResolver::class)->resolve(
            $featureKey, $user, $countryId ? (int) $countryId : null, $rankKey
        );

        if (($policy['source'] ?? null) === 'system_default' && Schema::hasTable('customer_feature_catalog')) {
            $feature = DB::table('customer_feature_catalog')->where('feature_key', $featureKey)
                ->where('is_active', true)->first(['default_enabled', 'default_required']);
            if ($feature) {
                $policy['enabled'] = (bool) $feature->default_enabled;
                $policy['required'] = (bool) $feature->default_required;
            }
        }

        return $policy;
    }

    public function assertEnabled(Request $request, string $featureKey): array
    {
        $policy = $this->policy($request, $featureKey);
        abort_unless(($policy['enabled'] ?? true) === true, 403,
            'This customer feature is disabled by the active AleefShop policy.');
        return $policy;
    }
}
