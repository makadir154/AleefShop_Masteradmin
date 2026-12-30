<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerProPortfolioController extends Controller
{
    /**
     * Pro membership overview for the authenticated customer: activation state, coin progress,
     * upgrade history and affiliate eligibility with the approved workspace link.
     */
    public function index(Request $request)
    {
        app(\App\Services\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.points');

        $user = $request->user();
        $userId = (int) $user->id;
        $frontend = rtrim((string) config('app.frontend_url', config('app.url')), '/');

        $isPro = ! empty($user->pro_activated_at)
            && (method_exists($user, 'isProAccount') ? (bool) $user->isProAccount() : true);

        $proPointSetting = Schema::hasTable('business_settings')
            ? (int) DB::table('business_settings')->where('key', 'pro_point')->value('value')
            : 0;
        $coin = (float) ($user->pro_account_coin ?? 0);

        $history = [];
        if (Schema::hasTable('loyalty_point_transactions')) {
            $history = DB::table('loyalty_point_transactions')
                ->where('user_id', $userId)->where('transaction_type', 'pro_account_convert')
                ->orderByDesc('created_at')->orderByDesc('id')->limit(20)
                ->get(['id', 'debit', 'credit', 'balance', 'transaction_type', 'reference', 'created_at'])
                ->map(static fn ($row): array => [
                    'id' => (int) $row->id,
                    'event' => 'pro_upgrade',
                    'coins_used' => (float) ($row->debit > 0 ? $row->debit : $row->credit),
                    'balance_after' => (float) $row->balance,
                    'reference' => $row->reference,
                    'created_at' => $row->created_at,
                ])->all();
        }

        $affiliateApproved = ! empty($user->affiliate_request_approved_at);
        $affiliateRequested = ! empty($user->affiliate_requested_at);
        $affiliateStatus = $affiliateApproved ? 'approved' : ($affiliateRequested ? 'pending' : 'not_requested');
        $affiliateEligible = $affiliateApproved && trim((string) ($user->ref_code ?? '')) !== '' && (int) ($user->status ?? 1) === 1;

        return response()->json([
            'available' => true,
            'pro' => [
                'is_pro' => $isPro,
                'activated_at' => $user->pro_activated_at ?? null,
                'pro_account_coin' => $coin,
                'coins_required' => $proPointSetting,
                'coins_remaining' => $proPointSetting > 0 ? ($coin - $proPointSetting) : 0,
                'can_upgrade' => ! $isPro && $proPointSetting > 0 && $coin >= $proPointSetting,
            ],
            'upgrade_history' => $history,
            'affiliate' => [
                'status' => $affiliateStatus,
                'requested_at' => $user->affiliate_requested_at ?? null,
                'approved_at' => $user->affiliate_request_approved_at ?? null,
                'eligible' => $affiliateEligible,
                'ref_code' => $user->ref_code ?? null,
                'workspace_link' => $affiliateApproved ? $frontend . '/affiliate' : null,
            ],
        ], 200);
    }
}
