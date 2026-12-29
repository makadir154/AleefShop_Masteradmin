<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\CustomerKycProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CustomerKycController extends Controller
{
    public function featurePolicy(Request $request, \App\Services\CustomerFeaturePolicyResolver $resolver)
    {
        $user = $request->user();
        $countryId = null;

        $verifiedCountryId = DB::table('customer_kyc_profiles')
            ->where('user_id', $user->id)->where('status', 'verified')->value('home_country_id');
        if ($verifiedCountryId) {
            $countryId = (int) $verifiedCountryId;
        } elseif (! empty($user->country_code)) {
            $countryId = (int) Country::query()->where('iso2', strtoupper((string) $user->country_code))->value('id');
        } elseif (! empty($user->zone_id) && \Illuminate\Support\Facades\Schema::hasTable('zones')) {
            $countryId = (int) DB::table('zones')->where('id', $user->zone_id)->value('country');
        }

        $rankKey = null;
        if (DB::getSchemaBuilder()->hasTable('am_rank_history')) {
            $rankKey = DB::table('am_rank_history as h')
                ->join('am_rank_definitions as r', 'r.id', '=', 'h.to_rank_id')
                ->where('h.subject_type', 'customer')->where('h.subject_id', $user->id)
                ->where('h.status', 'approved')->orderByDesc('h.effective_at')->orderByDesc('h.id')
                ->value('r.rank_key');
        }

        return response()->json([
            'kyc' => $resolver->resolve('customer.kyc', $user, $countryId ?: null, $rankKey),
        ]);
    }

    public function show(Request $request)
    {
        $profile = CustomerKycProfile::with(['currentCountry:id,name,iso2', 'homeCountry:id,name,iso2'])
            ->where('user_id', $request->user()->id)
            ->first();

        return response()->json([
            'kyc' => $profile,
            'required' => ['current_country_id', 'current_address', 'home_country_id', 'permanent_address'],
        ]);
    }

    public function history(Request $request)
    {
        $profile = CustomerKycProfile::query()
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $profile) {
            return response()->json(['history' => []]);
        }

        $history = DB::table('customer_kyc_reviews')
            ->where('customer_kyc_profile_id', $profile->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get(['from_status', 'to_status', 'review_note', 'created_at']);

        return response()->json(['history' => $history]);
    }

    public function countries()
    {
        return response()->json([
            'countries' => Country::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'iso2', 'phone_code', 'flag_url']),
        ]);
    }

    public function submit(Request $request)
    {
        $policyResponse = $this->featurePolicy($request, app(\\App\\Services\\CustomerFeaturePolicyResolver::class));
        $kycPolicy = $policyResponse->getData(true)['kyc'] ?? [];
        abort_unless(($kycPolicy['enabled'] ?? true) === true, 403, 'KYC is disabled for this customer by the active feature policy.');

        $validator = Validator::make($request->all(), [
            'mobile_country_iso2' => ['nullable', 'string', 'size:2', Rule::exists('countries', 'iso2')->where(fn ($query) => $query->where('is_active', true))],
            'current_country_id' => ['required', 'integer', 'exists:countries,id'],
            'current_address' => ['required', 'string', 'min:5', 'max:2000'],
            'home_country_id' => ['required', 'integer', 'exists:countries,id'],
            'permanent_address' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $activeCountries = Country::query()->where('is_active', true)
            ->whereIn('id', [$request->current_country_id, $request->home_country_id])
            ->count();

        if ($activeCountries !== count(array_unique([(int) $request->current_country_id, (int) $request->home_country_id]))) {
            return response()->json(['message' => 'Selected country is inactive.'], 422);
        }

        $profile = DB::transaction(function () use ($request) {
            $profile = CustomerKycProfile::firstOrNew(['user_id' => $request->user()->id]);
            $identityChanged = $profile->exists && (
                (int) $profile->home_country_id !== (int) $request->home_country_id ||
                (int) $profile->current_country_id !== (int) $request->current_country_id ||
                trim((string) $profile->permanent_address) !== trim((string) $request->permanent_address) ||
                trim((string) $profile->current_address) !== trim((string) $request->current_address) ||
                strtoupper((string) $profile->mobile_country_iso2) !== strtoupper((string) $request->mobile_country_iso2)
            );

            $profile->fill([
                'mobile_country_iso2' => $request->mobile_country_iso2 ? strtoupper($request->mobile_country_iso2) : null,
                'current_country_id' => $request->current_country_id,
                'current_address' => trim($request->current_address),
                'home_country_id' => $request->home_country_id,
                'permanent_address' => trim($request->permanent_address),
                'status' => ($profile->status === 'verified' && ! $identityChanged) ? 'verified' : 'pending',
                'review_note' => null,
                'submitted_at' => now(),
                'verified_at' => ($profile->status === 'verified' && ! $identityChanged) ? $profile->verified_at : null,
                'verified_by' => ($profile->status === 'verified' && ! $identityChanged) ? $profile->verified_by : null,
            ]);
            $profile->save();

            return $profile->load(['currentCountry:id,name,iso2', 'homeCountry:id,name,iso2']);
        });

        return response()->json(['message' => 'KYC submitted for review.', 'kyc' => $profile], 200);
    }
}
