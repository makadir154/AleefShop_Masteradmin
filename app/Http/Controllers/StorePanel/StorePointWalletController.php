<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StoreCoinTransaction;
use App\StorePanel\Helpers\storeConfigHelper;
use App\StorePanel\Services\LoyaltyPointService;
use Illuminate\Http\Request;

class StorePointWalletController extends Controller
{
    public function index(Request $request)
    {
        $store = storeConfigHelper::store();
        abort_if(! $store, 403, 'No store selected.');

        $from = trim((string) $request->query('from_date', ''));
        $to = trim((string) $request->query('to_date', ''));
        $type = trim((string) $request->query('type', ''));
        $search = trim((string) $request->query('search', ''));

        $transactions = StoreCoinTransaction::query()
            ->where('store_id', $store->id)
            ->when($from, fn ($query) => $query->whereDate('created_at', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('created_at', '<=', $to))
            ->when($type === 'credit', fn ($query) => $query->where('credit', '>', 0))
            ->when($type === 'debit', fn ($query) => $query->where('debit', '>', 0))
            ->when($search, function ($query) use ($search) {
                $query->where(function ($nested) use ($search) {
                    $nested->where('action', 'like', "%{$search}%")
                        ->orWhere('payload', 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $summary = StoreCoinTransaction::query()
            ->where('store_id', $store->id)
            ->selectRaw('COALESCE(SUM(credit), 0) as total_credit, COALESCE(SUM(debit), 0) as total_debit')
            ->first();

        $pointConfig = LoyaltyPointService::config((int) $store->id);

        return view('store-panel::point-wallet.index', [
            'store' => $store,
            'transactions' => $transactions,
            'balance' => (float) ($store->coin ?? 0),
            'totalCredit' => (float) ($summary->total_credit ?? 0),
            'totalDebit' => (float) ($summary->total_debit ?? 0),
            'allowNegativePointBalance' => (bool) ($pointConfig['allow_negative_point_balance'] ?? false),
        ]);
    }
}
