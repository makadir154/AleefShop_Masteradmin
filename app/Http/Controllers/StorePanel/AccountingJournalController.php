<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Account;
use App\Models\StorePanel\StoreJournal;
use App\StorePanel\Services\Accounting\AccountingJournalService;
use App\StorePanel\Services\Accounting\ChartOfAccountsService;
use App\StorePanel\Support\DateRangeFilter;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccountingJournalController extends Controller
{
    public function index(Request $request, ChartOfAccountsService $coa)
    {
        $range = DateRangeFilter::from($request);
        $q = trim((string) $request->get('q', ''));
        $journals = StoreJournal::query()->withCount('entries')
            ->whereBetween('journal_date', [$range['from_date'], $range['to_date']])
            ->when($q, fn ($qr) => $qr->where(fn ($w) => $w->where('journal_no', 'like', "%{$q}%")->orWhere('source_no', 'like', "%{$q}%")->orWhere('description', 'like', "%{$q}%")))
            ->latest('journal_date')->latest('id')->paginate(25)->appends($request->query());
        return view('store-panel::accounting.journals.index', [
            'journals' => $journals, 'range' => $range, 'dateModes' => DateRangeFilter::modes(), 'accounts' => $coa->leafAccounts(),
        ]);
    }

    public function store(Request $request, AccountingJournalService $journals)
    {
        $data = $request->validate([
            'journal_date' => ['required', 'date'],
            'journal_type' => ['required', Rule::in(['manual', 'receipt', 'payment', 'contra'])],
            'reference' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_id' => ['required', Account::existsRuleForCurrentStore()],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.narration' => ['nullable', 'string', 'max:255'],
        ]);
        $lines = collect($data['lines'])->map(fn ($line) => [
            'account_id' => (int) $line['account_id'],
            'debit' => round((float) ($line['debit'] ?? 0), 2),
            'credit' => round((float) ($line['credit'] ?? 0), 2),
            'narration' => $line['narration'] ?? $data['description'],
        ])->all();

        foreach ($lines as $index => $line) {
            if (($line['debit'] > 0 && $line['credit'] > 0) || ($line['debit'] <= 0 && $line['credit'] <= 0)) {
                return back()->withInput()->withErrors([
                    "lines.{$index}" => 'Each journal line must contain either a debit or a credit amount, not both.',
                ]);
            }
        }

        $postingIds = Account::query()->posting()->whereIn('id', collect($lines)->pluck('account_id')->unique())->pluck('id')->map(fn ($id) => (int) $id)->all();
        $requestedIds = collect($lines)->pluck('account_id')->unique()->map(fn ($id) => (int) $id)->all();
        if (array_diff($requestedIds, $postingIds)) {
            return back()->withInput()->withErrors(['lines' => 'One or more selected accounts are inactive or are Chart of Accounts group headings.']);
        }

        $debit = round(collect($lines)->sum('debit'), 2);
        $credit = round(collect($lines)->sum('credit'), 2);
        if ($debit <= 0 || abs($debit - $credit) > 0.01) {
            return back()->withInput()->withErrors(['lines' => 'Journal must have equal debit and credit totals greater than zero.']);
        }
        $journal = $journals->postManual($data['journal_date'], $data['description'], $lines, $data['journal_type'], $data['reference'] ?? null);
        return redirect()->route('store-panel.accounting.journals.show', $journal)->with('success', 'Journal posted successfully.');
    }

    public function show(StoreJournal $journal)
    {
        $journal->load('entries.account');
        return view('store-panel::accounting.journals.show', compact('journal'));
    }
}
