<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerAccountOverviewController extends Controller
{
    private const CLOSED_ORDER_STATUSES = ['delivered', 'canceled', 'cancelled', 'refunded', 'returned', 'failed', 'payment_failed'];

    /**
     * Aggregated read-only summary for the My Account dashboard.
     * Every block degrades to null/zero when its table is not installed yet.
     */
    public function show(Request $request)
    {
        $user = $request->user();
        $userId = (int) $user->id;

        $kyc = Schema::hasTable('customer_kyc_profiles')
            ? DB::table('customer_kyc_profiles')->where('user_id', $userId)->first(['status', 'submitted_at', 'verified_at', 'review_note'])
            : null;

        $orders = ['total' => 0, 'active' => 0, 'completed' => 0];
        if (Schema::hasTable('orders')) {
            $orders['total'] = (int) DB::table('orders')->where('user_id', $userId)->count();
            $orders['active'] = (int) DB::table('orders')->where('user_id', $userId)->whereNotIn('order_status', self::CLOSED_ORDER_STATUSES)->count();
            $orders['completed'] = (int) DB::table('orders')->where('user_id', $userId)->where('order_status', 'delivered')->count();
        }

        $rewards = ['pending' => 0, 'released' => 0, 'reversed' => 0];
        if (Schema::hasTable('am_reward_ledger_entries')) {
            $rows = DB::table('am_reward_ledger_entries')
                ->where('beneficiary_type', 'customer')->where('beneficiary_id', $userId)
                ->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');
            foreach ($rows as $status => $count) {
                if (isset($rewards[$status])) {
                    $rewards[$status] = (int) $count;
                }
            }
        }

        $referrals = ['total' => 0, 'qualified' => 0];
        if (Schema::hasTable('am_referral_attributions')) {
            $referrals['total'] = (int) DB::table('am_referral_attributions')
                ->where('referrer_type', 'customer')->where('referrer_id', $userId)->count();
            $referrals['qualified'] = (int) DB::table('am_referral_attributions')
                ->where('referrer_type', 'customer')->where('referrer_id', $userId)->where('status', 'qualified')->count();
        }

        $returnsOpen = 0;
        if (Schema::hasTable('refunds')) {
            $returnsOpen = (int) DB::table('refunds')->where('user_id', $userId)
                ->whereNotIn('refund_status', ['refunded', 'rejected', 'canceled', 'cancelled'])->count();
        }

        $rank = $this->rankSummary($userId);

        $name = trim(((string) ($user->f_name ?? '')) . ' ' . ((string) ($user->l_name ?? '')));

        return response()->json([
            'customer' => [
                'id' => $userId,
                'name' => $name !== '' ? $name : (string) ($user->email ?? $user->phone ?? ''),
                'email' => $user->email ?? null,
                'phone' => $user->phone ?? null,
                'image' => $user->image_full_url ?? $user->image ?? null,
                'ref_code' => $user->ref_code ?? null,
                'language' => $user->current_language_key ?? null,
                'joined_at' => $user->created_at ?? null,
            ],
            'verification' => [
                'email_verified' => ! empty($user->email_verified_at) || (bool) ($user->is_email_verified ?? false),
                'phone_verified' => (bool) ($user->is_phone_verified ?? false),
                'kyc_status' => $kyc->status ?? 'not_started',
                'kyc_note' => $kyc->review_note ?? null,
                'kyc_verified' => ($kyc->status ?? null) === 'verified',
            ],
            'rank' => $rank,
            'summary' => [
                'orders_total' => $orders['total'],
                'orders_active' => $orders['active'],
                'orders_completed' => $orders['completed'],
                'wallet_balance' => (float) ($user->wallet_balance ?? 0),
                'loyalty_points' => (float) ($user->loyalty_point ?? 0),
                'rewards_pending' => $rewards['pending'],
                'rewards_released' => $rewards['released'],
                'rewards_reversed' => $rewards['reversed'],
                'referrals_total' => $referrals['total'],
                'referrals_qualified' => $referrals['qualified'],
                'returns_open' => $returnsOpen,
            ],
        ], 200);
    }

    private function rankSummary(int $userId): array
    {
        $out = ['current_rank' => null, 'next_rank' => null, 'progress_percent' => 0.0, 'pending_request' => null];
        if (! Schema::hasTable('am_rank_definitions') || ! Schema::hasTable('am_rank_history')) {
            return $out;
        }

        $decode = static function ($value): array {
            $decoded = json_decode((string) $value, true);
            return is_array($decoded) ? $decoded : ['en' => (string) $value];
        };

        $current = DB::table('am_rank_history as h')
            ->join('am_rank_definitions as r', 'r.id', '=', 'h.to_rank_id')
            ->where('h.subject_type', 'customer')->where('h.subject_id', $userId)
            ->where('h.status', 'approved')->where('r.rank_group', 'customer')
            ->orderByDesc('h.effective_at')->orderByDesc('h.id')
            ->select('r.id', 'r.rank_key', 'r.rank_order', 'r.name', 'h.effective_at')->first();

        if (! $current) {
            $current = DB::table('am_rank_definitions')
                ->where('rank_group', 'customer')->where('rank_key', 'guest')->whereNull('country_id')
                ->orderByDesc('version')
                ->select('id', 'rank_key', 'rank_order', 'name')->first();
            if ($current) {
                $current->effective_at = null;
            }
        }

        $currentOrder = (int) ($current->rank_order ?? -1);
        $next = DB::table('am_rank_definitions')
            ->where('rank_group', 'customer')->where('status', 'published')->where('is_enabled', 1)
            ->where('rank_order', '>', $currentOrder)
            ->orderBy('rank_order')->orderByRaw('country_id IS NULL ASC')->orderByDesc('version')
            ->first(['id', 'rank_key', 'rank_order', 'name']);

        $progress = Schema::hasTable('am_rank_progress_snapshots')
            ? DB::table('am_rank_progress_snapshots')->where('subject_type', 'customer')->where('subject_id', $userId)
                ->orderByDesc('evaluated_at')->orderByDesc('id')->value('progress_percent')
            : null;

        $pending = DB::table('am_rank_history as h')
            ->join('am_rank_definitions as r', 'r.id', '=', 'h.to_rank_id')
            ->where('h.subject_type', 'customer')->where('h.subject_id', $userId)
            ->whereIn('h.status', ['pending_verification', 'verified', 'pending_approval'])
            ->orderByDesc('h.id')
            ->select('h.id', 'h.status', 'h.created_at', 'r.rank_key', 'r.name')->first();

        $out['current_rank'] = $current ? [
            'id' => (int) $current->id, 'key' => $current->rank_key,
            'order' => (int) $current->rank_order, 'name' => $decode($current->name),
            'effective_at' => $current->effective_at ?? null,
        ] : null;
        $out['next_rank'] = $next ? [
            'id' => (int) $next->id, 'key' => $next->rank_key,
            'order' => (int) $next->rank_order, 'name' => $decode($next->name),
        ] : null;
        $out['progress_percent'] = (float) ($progress ?? 0);
        $out['pending_request'] = $pending ? [
            'id' => (int) $pending->id, 'status' => $pending->status, 'created_at' => $pending->created_at,
            'target_rank' => ['key' => $pending->rank_key, 'name' => $decode($pending->name)],
        ] : null;

        return $out;
    }
}
