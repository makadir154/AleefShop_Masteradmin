<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerWalletLedgerController extends Controller
{
    private const STATUSES = ['all', 'pending', 'hold', 'released', 'reversed'];

    /**
     * Monetary wallet sub-ledger: wallet transactions plus hold/pending/released/reversed
     * records (customer_wallet_holds). Read-only and scoped to the authenticated customer.
     */
    public function index(Request $request)
    {
        app(\App\Services\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.wallet');

        $user = $request->user();
        $userId = (int) $user->id;
        $status = strtolower((string) $request->input('status', 'all'));
        if (! in_array($status, self::STATUSES, true)) {
            $status = 'all';
        }

        $entries = [];
        $summary = [
            'pending' => ['count' => 0, 'amount' => 0.0],
            'hold' => ['count' => 0, 'amount' => 0.0],
            'released' => ['count' => 0, 'amount' => 0.0],
            'reversed' => ['count' => 0, 'amount' => 0.0],
        ];

        if (Schema::hasTable('wallet_transactions') && in_array($status, ['all', 'released'], true)) {
            $rows = DB::table('wallet_transactions')
                ->where('user_id', $userId)
                ->orderByDesc('created_at')->orderByDesc('id')
                ->limit(1000)
                ->get();
            foreach ($rows as $row) {
                $credit = (float) $row->credit;
                $debit = (float) $row->debit;
                $amount = $credit > 0 ? $credit : $debit;
                $summary['released']['count']++;
                $summary['released']['amount'] += $amount;
                $entries[] = [
                    'id' => 'wallet-' . $row->id,
                    'source' => 'wallet',
                    'reference' => $row->transaction_id,
                    'transaction_type' => $row->transaction_type,
                    'direction' => $credit > 0 ? 'credit' : 'debit',
                    'amount' => $amount,
                    'balance' => (float) $row->balance,
                    'status' => 'released',
                    'note' => $row->reference,
                    'created_at' => $row->created_at,
                ];
            }
        }

        if (Schema::hasTable('customer_wallet_holds')) {
            $query = DB::table('customer_wallet_holds')->where('user_id', $userId);
            if ($status === 'all') {
                $query->whereIn('status', ['pending', 'hold', 'released', 'reversed']);
            } else {
                $query->where('status', $status);
            }
            foreach ($query->orderByDesc('created_at')->orderByDesc('id')->limit(500)->get() as $row) {
                $rowStatus = isset($summary[$row->status]) ? $row->status : 'pending';
                $summary[$rowStatus]['count']++;
                $summary[$rowStatus]['amount'] += (float) $row->amount;
                $entries[] = [
                    'id' => 'hold-' . $row->id,
                    'source' => 'hold',
                    'reference' => $row->reference,
                    'transaction_type' => 'wallet_' . $rowStatus,
                    'direction' => $rowStatus === 'released' ? 'credit' : 'debit',
                    'amount' => (float) $row->amount,
                    'balance' => null,
                    'status' => $rowStatus,
                    'note' => $row->reason,
                    'created_at' => $row->released_at ?? $row->reversed_at ?? $row->held_at ?? $row->created_at,
                ];
            }
        }

        usort($entries, static fn ($a, $b) => strcmp((string) $b['created_at'], (string) $a['created_at']));

        $perPage = min(max((int) $request->input('per_page', 10), 1), 100);
        $page = max((int) $request->input('page', 1), 1);
        $total = count($entries);

        return response()->json([
            'available' => true,
            'balance' => (float) ($user->wallet_balance ?? 0),
            'status' => $status,
            'summary' => $summary,
            'entries' => array_slice($entries, ($page - 1) * $perPage, $perPage),
            'total_size' => $total,
            'page' => $page,
            'per_page' => $perPage,
        ], 200);
    }
}
