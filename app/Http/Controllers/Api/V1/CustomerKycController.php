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

        $status = $profile ? (string) $profile->status : 'not_submitted';
        $missing = $profile ? [] : ['current_country_id', 'current_address', 'home_country_id', 'permanent_address'];

        $reviews = [];
        $resubmissionCount = 0;
        if ($profile && \Illuminate\Support\Facades\Schema::hasTable('customer_kyc_reviews')) {
            $rows = DB::table('customer_kyc_reviews')->where('customer_kyc_profile_id', $profile->id)
                ->orderByDesc('created_at')->orderByDesc('id')->limit(50)->get();
            $resubmissionCount = $rows->where('from_status', 'rejected')->count();
            $reviews = $rows->map(static fn ($r): array => [
                'id' => (int) $r->id,
                'from_status' => $r->from_status,
                'to_status' => $r->to_status,
                'review_note' => $r->review_note,
                'reviewed_at' => $r->created_at,
            ])->values()->all();
        }

        $documents = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('customer_kyc_documents')) {
            $documents = DB::table('customer_kyc_documents')->where('user_id', $request->user()->id)
                ->orderByDesc('id')->limit(50)->get()
                ->map(static fn ($d): array => [
                    'id' => (int) $d->id,
                    'document_type' => $d->document_type,
                    'document_number' => $d->document_number,
                    'file_url' => $d->file_url,
                    'status' => $d->status,
                    'review_note' => $d->review_note ?? null,
                    'reviewed_at' => $d->reviewed_at,
                    'uploaded_at' => $d->created_at,
                ])->values()->all();
        }

        return response()->json([
            'kyc' => $profile,
            'required' => ['current_country_id', 'current_address', 'home_country_id', 'permanent_address'],
            'lifecycle' => [
                'status' => $status,
                'label' => match ($status) {
                    'verified' => 'Verified',
                    'pending' => 'Under review',
                    'rejected' => 'Rejected — resubmission required',
                    default => 'Not submitted',
                },
                'submitted_at' => $profile->submitted_at ?? null,
                'reviewed_at' => $profile->reviewed_at ?? $profile->updated_at ?? null,
                'verified_at' => $profile->verified_at ?? null,
                'review_note' => $profile->review_note ?? null,
                'can_submit' => ! $profile || in_array($status, ['rejected', 'pending'], true),
                'can_resubmit' => $status === 'rejected' || $status === 'not_submitted',
                'resubmission_count' => $resubmissionCount,
                'missing_fields' => $missing,
            ],
            'documents' => $documents,
            'reviews' => $reviews,
        ]);
    }

    /**
     * Upload or resubmit KYC identity documents (images/PDF only, private disk).
     */
    public function submitDocuments(Request $request)
    {
        abort_unless(\Illuminate\Support\Facades\Schema::hasTable('customer_kyc_documents'), 503, 'KYC document storage is not installed.');

        $allowedTypes = ['national_id', 'passport', 'driving_license', 'utility_bill', 'selfie', 'other'];
        $validator = Validator::make($request->all(), [
            'document_types' => ['required', 'array', 'min:1', 'max:5'],
            'document_types.*' => ['string', Rule::in($allowedTypes)],
            'document_numbers' => ['nullable', 'array', 'max:5'],
            'document_numbers.*' => ['nullable', 'string', 'max:96'],
            'documents' => ['required', 'array', 'min:1', 'max:5'],
            'documents.*' => ['file', 'mimetypes:image/jpeg,image/png,application/pdf', 'max:5120'],
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        abort_if(count($request->file('documents', [])) !== count($request->input('document_types', [])), 422, 'Each document needs a matching document type.');

        $user = $request->user();
        $profile = CustomerKycProfile::where('user_id', $user->id)->first();
        abort_if($profile === null, 422, 'Submit your KYC address details before uploading documents.');
        abort_if($profile->status === 'verified', 422, 'Your KYC is already verified.');

        foreach ($request->file('documents') as $index => $file) {
            $type = (string) $request->input("document_types.$index");
            $extension = strtolower((string) $file->guessExtension());
            abort_unless(in_array($extension, ['jpg', 'jpeg', 'png', 'pdf'], true), 422, 'Unsupported document format.');
            $path = $file->storeAs('kyc/' . $user->id, $type . '_' . bin2hex(random_bytes(8)) . '.' . $extension, 'local');
            DB::table('customer_kyc_documents')->insert([
                'user_id' => $user->id,
                'customer_kyc_profile_id' => $profile->id,
                'document_type' => $type,
                'document_number' => $request->input("document_numbers.$index"),
                'file_path' => $path,
                'file_url' => null,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('customer_kyc_documents')->where('customer_kyc_profile_id', $profile->id)->where('status', 'rejected')->update(['status' => 'superseded', 'updated_at' => now()]);
        $profile->forceFill(['status' => 'pending', 'review_note' => null, 'submitted_at' => now(), 'verified_at' => null, 'verified_by' => null])->save();

        return $this->show($request);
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
        $policyResponse = $this->featurePolicy($request, app(\App\Services\CustomerFeaturePolicyResolver::class));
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
