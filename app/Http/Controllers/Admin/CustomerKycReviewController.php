<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerKycProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerKycReviewController extends Controller
{
    private function authorizeReviewer(): int
    {
        $admin = auth('admin')->user();
        abort_unless($admin && (int) $admin->role_id === 1, 403, 'Only Global Super Admin can review customer KYC.');
        return (int) $admin->id;
    }

    public function index(Request $request)
    {
        $this->authorizeReviewer();

        $request->validate(['status' => ['nullable', 'in:incomplete,pending,verified,rejected']]);
        $query = CustomerKycProfile::query()
            ->with(['user:id,f_name,l_name,email,phone', 'currentCountry:id,name,iso2', 'homeCountry:id,name,iso2'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('submitted_at');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $profiles = $query->paginate(20)->withQueryString();
        $counts = CustomerKycProfile::query()
            ->selectRaw("status, COUNT(*) as total")
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin-views.customer-kyc.index', compact('profiles', 'counts'));
    }

    public function verify(Request $request, int $profile)
    {
        return $this->review($request, $profile, 'verified');
    }

    public function reject(Request $request, int $profile)
    {
        return $this->review($request, $profile, 'rejected');
    }

    private function review(Request $request, int $profileId, string $nextStatus)
    {
        $adminId = $this->authorizeReviewer();
        $data = $request->validate([
            'review_note' => [$nextStatus === 'rejected' ? 'required' : 'nullable', 'string', 'min:5', 'max:2000'],
        ]);

        $profile = DB::transaction(function () use ($profileId, $nextStatus, $data, $adminId) {
            $profile = CustomerKycProfile::query()->lockForUpdate()->findOrFail($profileId);
            if ($profile->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Only a pending KYC submission can be reviewed.',
                ]);
            }

            $previousStatus = $profile->status;
            $profile->status = $nextStatus;
            $profile->review_note = $data['review_note'] ?? null;
            $profile->verified_at = $nextStatus === 'verified' ? now() : null;
            // verified_by references customer users; admin reviewer identity is audited separately.
            $profile->verified_by = null;
            $profile->save();

            DB::table('customer_kyc_reviews')->insert([
                'customer_kyc_profile_id' => $profile->id,
                'reviewer_admin_id' => $adminId,
                'from_status' => $previousStatus,
                'to_status' => $nextStatus,
                'review_note' => $data['review_note'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $profile->load(['currentCountry:id,name,iso2', 'homeCountry:id,name,iso2']);
        });

        return response()->json([
            'message' => $nextStatus === 'verified' ? 'Customer KYC verified.' : 'Customer KYC returned for correction.',
            'kyc' => $profile,
        ]);
    }
}
