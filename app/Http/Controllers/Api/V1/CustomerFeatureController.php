<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Services\CustomerFeaturePolicyResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerFeatureController extends Controller
{
    public function index(Request $request, CustomerFeaturePolicyResolver $resolver)
    {
        $user = $request->user();
        abort_unless(Schema::hasTable('customer_feature_catalog'), 503, 'Customer feature catalog migration is required.');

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

        $features = DB::table('customer_feature_catalog')->where('is_active', true)
            ->orderBy('group_key')->orderBy('display_order')->get();

        $resolved = [];
        foreach ($features as $feature) {
            $policy = $resolver->resolve($feature->feature_key, $user, $countryId ? (int) $countryId : null, $rankKey);
            if (($policy['source'] ?? null) === 'system_default') {
                $policy['enabled'] = (bool) $feature->default_enabled;
                $policy['required'] = (bool) $feature->default_required;
            }
            $resolved[$feature->feature_key] = [
                'key' => $feature->feature_key,
                'group' => $feature->group_key,
                'label' => $feature->label,
                'description' => $feature->description,
                'enabled' => (bool) $policy['enabled'],
                'required' => (bool) $policy['required'],
                'source' => $policy['source'],
                'scope_type' => $policy['scope_type'],
                'configuration' => $policy['configuration'] ?? [],
            ];
        }

        return response()->json([
            'features' => $resolved,
            'context' => ['country_id' => $countryId ? (int) $countryId : null, 'rank_key' => $rankKey],
        ]);
    }
}
