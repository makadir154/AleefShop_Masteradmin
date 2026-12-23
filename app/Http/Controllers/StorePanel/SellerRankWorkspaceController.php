<?php

declare(strict_types=1);

namespace App\\Http\\Controllers\\StorePanel;

use App\\Http\\Controllers\\Controller;
use App\\StorePanel\\Helpers\\storeConfigHelper;
use Illuminate\\Support\\Facades\\DB;

class SellerRankWorkspaceController extends Controller
{
    public function index()
    {
        $storeId = (int) storeConfigHelper::storeId();
        abort_if($storeId <= 0, 403, 'No active Store context.');
        $store = DB::table('stores')->where('id', $storeId)->first();
        abort_unless($store, 403, 'Store workspace is unavailable.');

        $rank = DB::table('am_rank_history as h')
            ->join('am_rank_definitions as r', 'r.id', '=', 'h.to_rank_id')
            ->where('h.subject_type', 'seller')->where('h.subject_id', $storeId)
            ->where('h.status', 'approved')->orderByDesc('h.id')
            ->select('h.*', 'r.rank_key', 'r.name as rank_name', 'r.rank_order')->first();
        $progress = DB::table('am_rank_progress_snapshots')
            ->where('subject_type', 'seller')->where('subject_id', $storeId)->orderByDesc('id')->first();
        $commissions = DB::table('am_commission_ledger_entries')
            ->where('beneficiary_type', 'seller')->where('beneficiary_id', $storeId)
            ->selectRaw('commission_type, status, currency_code, COUNT(*) as entries, SUM(commission_amount) as total')
            ->groupBy('commission_type', 'status', 'currency_code')->orderBy('commission_type')->get();
        $referrals = DB::table('am_referral_attributions')
            ->where('referrer_type', 'vendor')->where('referrer_id', (int) ($store->vendor_id ?? 0))
            ->selectRaw('status, COUNT(*) as total')->groupBy('status')->get();
        $history = DB::table('am_rank_history')->where('subject_type', 'seller')
            ->where('subject_id', $storeId)->orderByDesc('id')->limit(20)->get();

        return view('vendor-views.rank-workspace.index', compact('store', 'rank', 'progress', 'commissions', 'referrals', 'history'));
    }
}
