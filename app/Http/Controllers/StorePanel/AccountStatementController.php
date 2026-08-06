<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Account;
use App\Models\StorePanel\AccountTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AccountStatementController extends Controller
{
    private function filters(Request $request): array
    {
        $accountId = $request->get('account_id');
        $accountId = $accountId ? (int) $accountId : null;

        $from = $request->get('from_date');
        $to   = $request->get('to_date');

        $fromDate = $from ? Carbon::parse($from)->startOfDay() : now()->startOfMonth()->startOfDay();
        $toDate   = $to ? Carbon::parse($to)->endOfDay() : now()->endOfDay();

        $type = trim((string) $request->get('type', '')); // optional filter
        $dc   = trim((string) $request->get('dc', ''));   // optional filter: debit/credit

        return [$accountId, $fromDate, $toDate, $type, $dc];
    }

    private function build(Request $request): array
    {
        [$accountId, $fromDate, $toDate, $type, $dc] = $this->filters($request);

        // Accounts list with current balance
        $accounts = Account::query()
            ->orderBy('name')
            ->get(['id','name','account_no','provider','opening_balance'])
            ->map(function ($a) {
                $opening = (float) ($a->opening_balance ?? 0);

                $credit = (float) AccountTransaction::where('account_id', $a->id)
                    ->where('dc', 'credit')
                    ->sum('amount');

                $debit = (float) AccountTransaction::where('account_id', $a->id)
                    ->where('dc', 'debit')
                    ->sum('amount');

                $a->current_balance = $opening + $credit - $debit;
                return $a;
            });

        $account = $accountId ? Account::find($accountId) : null;

        $rows = collect();

        // Empty state if no account selected
        if (!$account) {
            return compact('accounts','account','accountId','fromDate','toDate','rows')
                + [
                    'openingBeforePeriod' => 0,
                    'openingShown' => 0,
                    'totalDebit' => 0,
                    'totalCredit' => 0,
                    'endingBalance' => 0,
                ];
        }

        $accountOpening = (float) ($account->opening_balance ?? 0);

        // ✅ Opening balance BEFORE from_date:
        // opening_balance + credits(before) - debits(before)
        $creditBefore = (float) AccountTransaction::query()
            ->where('account_id', $account->id)
            ->where('dc', 'credit')
            ->whereDate('tx_date', '<', $fromDate->toDateString())
            ->sum('amount');

        $debitBefore = (float) AccountTransaction::query()
            ->where('account_id', $account->id)
            ->where('dc', 'debit')
            ->whereDate('tx_date', '<', $fromDate->toDateString())
            ->sum('amount');

        $openingBeforePeriod = $accountOpening + $creditBefore - $debitBefore;

        // ✅ Push opening row (for the selected period)
        $rows->push((object) [
            'date' => $fromDate->toDateString(),
            'ref'  => 'OPENING',
            'type' => 'opening',
            'dc'   => '',
            'description' => 'Opening balance before selected period',
            'debit'  => 0,
            'credit' => 0,
            'balance' => $openingBeforePeriod,
        ]);

        // ✅ Transactions within period
        $tx = AccountTransaction::query()
            ->where('account_id', $account->id)
            ->whereBetween('tx_date', [$fromDate->toDateString(), $toDate->toDateString()])
            ->when($type !== '', fn($q) => $q->where('type', $type))
            ->when(in_array($dc, ['debit','credit'], true), fn($q) => $q->where('dc', $dc))
            ->orderBy('tx_date')
            ->orderBy('id')
            ->get([
                'id','dc','amount','type','reference_no','reference_id','reference_table','tx_date','remark','group_uuid',
            ])
            ->map(function ($t) {
                $ref = $t->reference_no ?: strtoupper($t->type) . '-' . $t->id;

                $desc = ucfirst(str_replace('_',' ', (string)$t->type));
                if (!empty($t->remark)) $desc .= ' — ' . $t->remark;

                return (object) [
                    'date' => $t->tx_date,
                    'ref'  => $ref,
                    'type' => (string) $t->type,
                    'dc'   => (string) $t->dc,
                    'description' => $desc,
                    'debit'  => $t->dc === 'debit' ? (float)$t->amount : 0,
                    'credit' => $t->dc === 'credit' ? (float)$t->amount : 0,
                ];
            });

        $rows = $rows->merge($tx)->values();

        // ✅ Running balance: opening + credit - debit
        $balance = $openingBeforePeriod;
        $totalDebit = 0;
        $totalCredit = 0;

        $rows = $rows->map(function ($r) use (&$balance, &$totalDebit, &$totalCredit) {
            $d = (float) ($r->debit ?? 0);
            $c = (float) ($r->credit ?? 0);

            $totalDebit += $d;
            $totalCredit += $c;

            if (($r->type ?? '') !== 'opening') {
                $balance = $balance + $c - $d;
                $r->balance = $balance;
            }

            return $r;
        });

        $endingBalance = $balance;

        return compact(
            'accounts','account','accountId','fromDate','toDate','rows',
            'openingBeforePeriod','totalDebit','totalCredit','endingBalance'
        );
    }

    public function index(Request $request)
    {
        $data = $this->build($request);
        return view('store-panel::reports.account_statement.index', $data);
    }

    public function print(Request $request)
    {
        $data = $this->build($request);
        $data['isPrint'] = true;
        return view('store-panel::reports.account_statement.print', $data);
    }
}
