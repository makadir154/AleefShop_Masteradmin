<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerReferralController extends Controller
{
    /**
     * Return only the authenticated customer's referral code and invitees.
     * Attribution records are created by the registration transaction.
     * Normal referrals stay separate from the affiliate programme.
     */
    public function index(Request $request)
    {
        app(\App\Services\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.referrals');

        $user = $request->user();
        abort_unless(Schema::hasTable('am_referral_attributions'), 503, 'Referral attribution storage is not installed.');

        $query = DB::table('am_referral_attributions')
            ->where('referrer_type', 'customer')
            ->where('referrer_id', $user->id);

        $counts = (clone $query)->selectRaw(
            "COUNT(*) as total, SUM(CASE WHEN status = 'registered' THEN 1 ELSE 0 END) as registered, SUM(CASE WHEN status = 'qualified' THEN 1 ELSE 0 END) as qualified"
        )->first();

        $status = strtolower((string) $request->input('status', 'all'));
        $listQuery = (clone $query);
        if (in_array($status, ['registered', 'qualified', 'pending'], true)) {
            $status === 'pending' ? $listQuery->whereNotIn('status', ['registered', 'qualified']) : $listQuery->where('status', $status);
        }

        $hasUsers = Schema::hasTable('users');
        if ($hasUsers) {
            $listQuery->leftJoin('users as invitee', 'invitee.id', '=', 'am_referral_attributions.invitee_id')
                ->select([
                    'am_referral_attributions.*',
                    'invitee.f_name as invitee_f_name',
                    'invitee.l_name as invitee_l_name',
                    'invitee.email as invitee_email',
                    'invitee.phone as invitee_phone',
                    'invitee.created_at as invitee_joined_at',
                ]);
        } else {
            $listQuery->select('am_referral_attributions.*');
        }

        $invites = $listQuery->orderByDesc('am_referral_attributions.id')
            ->paginate(min(max((int) $request->input('per_page', 15), 1), 50));

        $invites->setCollection(collect($invites->items())->map(static function ($row): array {
            $row = (array) $row;
            $name = trim(((string) ($row['invitee_f_name'] ?? '')) . ' ' . ((string) ($row['invitee_l_name'] ?? '')));
            $row['invitee'] = [
                'name' => $name !== '' ? $name : null,
                'email' => self::maskEmail($row['invitee_email'] ?? null),
                'phone' => self::maskPhone($row['invitee_phone'] ?? null),
                'joined_at' => $row['invitee_joined_at'] ?? $row['registered_at'] ?? null,
            ];
            $row['eligible_status'] = match ((string) $row['status']) {
                'qualified' => 'rewarded',
                'registered' => 'pending_qualification',
                default => 'pending',
            };
            unset($row['invitee_f_name'], $row['invitee_l_name'], $row['invitee_email'], $row['invitee_phone'], $row['invitee_joined_at']);
            return $row;
        })->all());

        $total = (int) ($counts->total ?? 0);
        $qualified = (int) ($counts->qualified ?? 0);
        $eligible = trim((string) ($user->ref_code ?? '')) !== '' && (int) ($user->status ?? 1) === 1;

        return response()->json([
            'referral_code' => $user->ref_code,
            'referral_link' => rtrim((string) config('app.frontend_url', config('app.url')), '/') . '/register?ref=' . urlencode((string) $user->ref_code),
            'eligible_referral' => $eligible,
            'eligibility_reason' => $eligible ? null : 'Referral sharing is disabled for this account.',
            'summary' => [
                'total' => $total,
                'registered' => (int) ($counts->registered ?? 0),
                'qualified' => $qualified,
                'pending_qualification' => max($total - $qualified, 0),
            ],
            'invites' => $invites,
        ]);
    }

    private static function maskEmail($email): ?string
    {
        $email = (string) $email;
        if ($email === '' || ! str_contains($email, '@')) {
            return null;
        }
        [$local, $domain] = explode('@', $email, 2);
        return substr($local, 0, 1) . str_repeat('*', max(strlen($local) - 1, 2)) . '@' . $domain;
    }

    private static function maskPhone($phone): ?string
    {
        $phone = (string) $phone;
        if ($phone === '') {
            return null;
        }
        $visible = substr($phone, -3);
        return str_repeat('*', max(strlen($phone) - 3, 0)) . $visible;
    }
}
