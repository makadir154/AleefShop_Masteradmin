<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Account;
use App\Models\StorePanel\StoreJournal;
use App\Models\StorePanel\StoreJournalEntry;
use App\StorePanel\Services\Accounting\ChartOfAccountsService;
use App\StorePanel\Services\Accounting\AccountingRebuildService;
use App\StorePanel\Support\DateRangeFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AccountingReportController extends Controller
{
    public function index(Request $request, ChartOfAccountsService $coa)
    {
        $coa->ensureDefaults();
        $range = DateRangeFilter::from($request);
        $report = (string) $request->get('report', 'trial-balance');
        $allowed = ['journal-register','general-ledger','trial-balance','profit-loss','balance-sheet','cash-book'];
        if (! in_array($report, $allowed, true)) $report = 'trial-balance';

        $data = match ($report) {
            'journal-register' => $this->journalRegister($range),
            'general-ledger' => $this->generalLedger($request, $range),
            'profit-loss' => $this->profitLoss($range),
            'balance-sheet' => $this->balanceSheet($range),
            'cash-book' => $this->cashBook($range),
            default => $this->trialBalance($range),
        };

        return view('store-panel::accounting.reports.index', array_merge($data, [
            'report' => $report, 'range' => $range, 'dateModes' => DateRangeFilter::modes(),
            'accounts' => $coa->leafAccounts(false),
        ]));
    }

    private function periodTotals(array $range): Collection
    {
        return StoreJournalEntry::query()
            ->join('store_journals as j', 'j.id', '=', 'store_journal_entries.journal_id')
            ->where('j.status', 'posted')->whereBetween('j.journal_date', [$range['from_date'], $range['to_date']])
            ->groupBy('store_journal_entries.account_id')
            ->selectRaw('store_journal_entries.account_id, SUM(store_journal_entries.debit) debit, SUM(store_journal_entries.credit) credit')
            ->get()->keyBy('account_id');
    }

    private function balancesAt(string $date): Collection
    {
        $accounts = Account::query()->where('allow_posting', 1)->orderBy('code')->get();
        $totals = StoreJournalEntry::query()->join('store_journals as j', 'j.id', '=', 'store_journal_entries.journal_id')
            ->where('j.status', 'posted')->whereDate('j.journal_date', '<=', $date)
            ->groupBy('store_journal_entries.account_id')
            ->selectRaw('store_journal_entries.account_id, SUM(store_journal_entries.debit) debit, SUM(store_journal_entries.credit) credit')
            ->get()->keyBy('account_id');
        return $accounts->map(function ($a) use ($totals) {
            $t = $totals->get($a->id); $dr = (float) ($t->debit ?? 0); $cr = (float) ($t->credit ?? 0); $opening = (float) $a->journal_opening_balance;
            $a->report_debit = $dr; $a->report_credit = $cr;
            $a->report_balance = $a->normalSide() === 'debit' ? $opening + $dr - $cr : $opening + $cr - $dr;
            return $a;
        });
    }

    private function journalRegister(array $range): array
    {
        return ['journals' => StoreJournal::query()->with('entries.account')->whereBetween('journal_date', [$range['from_date'], $range['to_date']])->where('status','posted')->orderBy('journal_date')->orderBy('id')->get()];
    }

    private function generalLedger(Request $request, array $range): array
    {
        $accountId = (int) $request->get('account_id', 0);
        $account = $accountId ? Account::query()->find($accountId) : Account::query()->where('allow_posting',1)->orderBy('code')->first();
        if (! $account) return ['ledgerAccount' => null, 'ledgerRows' => collect(), 'ledgerOpening' => 0, 'ledgerClosing' => 0];
        $before = StoreJournalEntry::query()->join('store_journals as j','j.id','=','store_journal_entries.journal_id')->where('store_journal_entries.account_id',$account->id)->where('j.status','posted')->whereDate('j.journal_date','<',$range['from_date'])->selectRaw('COALESCE(SUM(debit),0) debit, COALESCE(SUM(credit),0) credit')->first();
        $opening = $account->normalSide()==='debit' ? (float)$account->journal_opening_balance+(float)$before->debit-(float)$before->credit : (float)$account->journal_opening_balance+(float)$before->credit-(float)$before->debit;
        $rows = StoreJournalEntry::query()->with('journal')->where('account_id',$account->id)->whereHas('journal', fn($q)=>$q->where('status','posted')->whereBetween('journal_date',[$range['from_date'],$range['to_date']]))->get()->sortBy(fn($e)=>[$e->journal->journal_date?->format('Y-m-d'),$e->id])->values();
        $running=$opening; foreach($rows as $row){ $delta=$account->normalSide()==='debit'?(float)$row->debit-(float)$row->credit:(float)$row->credit-(float)$row->debit; $running+=$delta; $row->running_balance=$running; }
        return ['ledgerAccount'=>$account,'ledgerRows'=>$rows,'ledgerOpening'=>$opening,'ledgerClosing'=>$running];
    }

    private function trialBalance(array $range): array
    {
        $period = $this->periodTotals($range); $closing = $this->balancesAt($range['to_date']);
        $rows = $closing->map(function($a) use($period){ $p=$period->get($a->id); $a->period_debit=(float)($p->debit??0); $a->period_credit=(float)($p->credit??0); return $a; });
        return ['trialRows'=>$rows,'trialDebit'=>$rows->sum('period_debit'),'trialCredit'=>$rows->sum('period_credit')];
    }

    private function profitLoss(array $range): array
    {
        $period=$this->periodTotals($range); $accounts=Account::query()->where('allow_posting',1)->whereIn('type',['income','expense'])->orderBy('code')->get();
        $income=$accounts->where('type','income')->map(function($a)use($period){$t=$period->get($a->id);$a->report_amount=(float)($t->credit??0)-(float)($t->debit??0);return $a;});
        $expense=$accounts->where('type','expense')->map(function($a)use($period){$t=$period->get($a->id);$a->report_amount=(float)($t->debit??0)-(float)($t->credit??0);return $a;});
        return ['incomeRows'=>$income,'expenseRows'=>$expense,'totalIncome'=>$income->sum('report_amount'),'totalExpense'=>$expense->sum('report_amount'),'netProfit'=>$income->sum('report_amount')-$expense->sum('report_amount')];
    }

    private function balanceSheet(array $range): array
    {
        $rows=$this->balancesAt($range['to_date']);
        $assets=$rows->filter(fn($a)=>in_array($a->type,['asset','cash','bank'],true));
        $liabilities=$rows->where('type','liability'); $equity=$rows->where('type','equity');
        $pl=$this->profitLoss(['from_date'=>'1900-01-01','to_date'=>$range['to_date']]); $currentEarnings=(float)$pl['netProfit'];
        return ['assetRows'=>$assets,'liabilityRows'=>$liabilities,'equityRows'=>$equity,'totalAssets'=>$assets->sum('report_balance'),'totalLiabilities'=>$liabilities->sum('report_balance'),'totalEquity'=>$equity->sum('report_balance'),'currentEarnings'=>$currentEarnings];
    }

    private function cashBook(array $range): array
    {
        $cashAccounts=Account::query()->where('allow_posting',1)->where(function($q){$q->whereIn('type',['cash','bank'])->orWhereNotNull('payment_method_id');})->orderBy('name')->get();
        $entries=StoreJournalEntry::query()->with(['journal','account'])->whereIn('account_id',$cashAccounts->pluck('id'))->whereHas('journal',fn($q)=>$q->where('status','posted')->whereBetween('journal_date',[$range['from_date'],$range['to_date']]))->get()->sortBy(fn($e)=>[$e->journal->journal_date?->format('Y-m-d'),$e->id])->values();
        return ['cashAccounts'=>$cashAccounts,'cashEntries'=>$entries,'cashDebit'=>$entries->sum('debit'),'cashCredit'=>$entries->sum('credit')];
    }
    public function rebuild(AccountingRebuildService $rebuild)
    {
        $counts = $rebuild->rebuild();
        return redirect()->route('store-panel.accounting.reports.index')->with('success', 'Accounting journals rebuilt: '.number_format((int)($counts['journals'] ?? 0)).' journals.');
    }

}
