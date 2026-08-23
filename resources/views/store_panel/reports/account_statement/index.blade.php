@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div class="mx-auto space-y-8">

            {{-- Header --}}
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-4xl font-bold tracking-tight text-gray-900">Account Statement</h1>
                    <p class="text-gray-500 mt-1">
                        Ledger statement (Credit = money in, Debit = money out) with running balance.
                    </p>
                </div>

                <div class="flex gap-2 no-print">
                    <a target="_blank" href="{{ route('store-panel.reports.account_statement.print', request()->query()) }}"
                        class="inline-flex items-center justify-center h-10 px-6 font-medium text-gray-900 bg-white border-2 border-gray-900 hover:bg-gray-50 transition-colors">
                        Print
                    </a>
                </div>
            </div>

            {{-- Filters --}}
            <form method="GET" action="{{ route('store-panel.reports.account_statement.index') }}"
                class="border-2 border-gray-200 p-4 bg-white no-print">
                <div class="grid grid-cols-1 md:grid-cols-6 gap-4">

                    {{-- Account --}}
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium mb-2">Account</label>
                        <select name="account_id"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                            <option value="">Select Account</option>
                            @foreach ($accounts as $a)
                                @php
                                    $bal = (float) ($a->current_balance ?? 0);
                                    $isSelected = (string) request('account_id') === (string) $a->id;
                                @endphp
                                <option value="{{ $a->id }}" @selected($isSelected)>
                                    {{ $a->name }}
                                    @if ($a->provider)
                                        — {{ $a->provider }}
                                    @endif
                                    @if ($a->account_no)
                                        ({{ $a->account_no }})
                                    @endif
                                    — Bal: {{ number_format($bal, 2) }}
                                </option>
                            @endforeach
                        </select>

                        @if ($account)
                            <div class="mt-2 text-xs text-gray-600">
                                Selected:
                                <span class="font-semibold text-gray-900">{{ $account->name }}</span>
                                <span class="mx-2">•</span>
                                Closing:
                                <span
                                    class="font-mono font-bold {{ $endingBalance < 0 ? 'text-red-600' : 'text-green-600' }}">
                                    {{ number_format($endingBalance, 2) }}
                                </span>
                            </div>
                        @endif
                    </div>

                    {{-- From --}}
                    <div>
                        <label class="block text-sm font-medium mb-2">From Date</label>
                        <input type="date" name="from_date"
                            value="{{ request('from_date', $fromDate->toDateString()) }}"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                    </div>

                    {{-- To --}}
                    <div>
                        <label class="block text-sm font-medium mb-2">To Date</label>
                        <input type="date" name="to_date" value="{{ request('to_date', $toDate->toDateString()) }}"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                    </div>

                    {{-- Type --}}
                    <div>
                        <label class="block text-sm font-medium mb-2">Type</label>
                        <select name="type"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none bg-white">
                            <option value="">All Types</option>
                            @foreach (['sale', 'sale_return', 'supplier_payment', 'customer_payment', 'expense', 'staff_salary', 'staff_advance', 'transfer', 'cash_withdraw', 'cash_deposit', 'income', 'other'] as $t)
                                <option value="{{ $t }}" @selected(request('type') === $t)>
                                    {{ strtoupper(str_replace('_', ' ', $t)) }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- DC --}}
                    <div>
                        <label class="block text-sm font-medium mb-2">D/C</label>
                        <select name="dc"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none bg-white">
                            <option value="">All</option>
                            <option value="credit" @selected(request('dc') === 'credit')>Credit (IN)</option>
                            <option value="debit" @selected(request('dc') === 'debit')>Debit (OUT)</option>
                        </select>
                    </div>

                    {{-- Generate --}}
                    <div class="flex items-end">
                        <button
                            class="w-full h-10 px-6 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                            Generate
                        </button>
                    </div>
                </div>
            </form>

            {{-- Empty --}}
            @if (!$account)
                <div class="border-2 border-gray-200 p-8 bg-white text-center">
                    <div class="text-gray-900 font-semibold">No account selected</div>
                    <div class="text-gray-500 mt-1">Please select an account to view statement.</div>
                </div>
            @else
                {{-- Summary Cards --}}
                <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <div class="border-2 border-gray-200 p-6 bg-white">
                        <h3 class="text-sm font-medium text-gray-500">Account</h3>
                        <div class="text-xl font-bold mt-2 text-gray-900">{{ $account->name }}</div>
                        <div class="text-xs text-gray-500 font-mono mt-1">
                            {{ $account->provider ?? '' }} {{ $account->account_no ? ' • ' . $account->account_no : '' }}
                        </div>
                    </div>

                    <div class="border-2 border-gray-200 p-6 bg-white">
                        <h3 class="text-sm font-medium text-gray-500">Opening (Before Period)</h3>
                        <div class="text-3xl font-bold mt-2 text-gray-900">{{ number_format($openingBeforePeriod, 2) }}
                        </div>
                        <p class="text-xs text-gray-500 mt-1">Opening + credits(before) − debits(before)</p>
                    </div>

                    <div class="border-2 border-gray-200 p-6 bg-white">
                        <h3 class="text-sm font-medium text-gray-500">Total Credit (IN)</h3>
                        <div class="text-3xl font-bold mt-2 text-gray-900">{{ number_format($totalCredit, 2) }}</div>
                        <p class="text-xs text-gray-500 mt-1">Money received</p>
                    </div>

                    <div class="border-2 border-gray-200 p-6 bg-white">
                        <h3 class="text-sm font-medium text-gray-500">Ending Balance</h3>
                        <div class="text-3xl font-bold mt-2 {{ $endingBalance < 0 ? 'text-red-600' : 'text-green-600' }}">
                            {{ number_format($endingBalance, 2) }}
                        </div>
                        <p class="text-xs text-gray-500 mt-1">Balance = Opening + Credit − Debit</p>
                    </div>
                </div>

                {{-- Table --}}
                <div class="border-2 border-gray-200 bg-white">
                    <div class="p-6 border-b border-gray-200">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div>
                                <h3 class="text-lg font-bold text-gray-900">Statement</h3>
                                <p class="text-sm text-gray-500 mt-1">
                                    Period: {{ $fromDate->format('M d, Y') }} - {{ $toDate->format('M d, Y') }}
                                </p>
                            </div>
                            <div class="text-xs text-gray-500 font-mono">Rows: {{ $rows->count() }}</div>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50 border-b-2 border-gray-200">
                                <tr>
                                    <th class="text-left py-3 px-4 font-bold text-sm">SL</th>
                                    <th class="text-left py-3 px-4 font-bold text-sm">Date</th>
                                    <th class="text-left py-3 px-4 font-bold text-sm">Ref</th>
                                    <th class="text-left py-3 px-4 font-bold text-sm">Description</th>
                                    <th class="text-right py-3 px-4 font-bold text-sm">Debit (OUT)</th>
                                    <th class="text-right py-3 px-4 font-bold text-sm">Credit (IN)</th>
                                    <th class="text-right py-3 px-4 font-bold text-sm">Balance</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse($rows as $r)
                                    @php
                                        $bal = (float) ($r->balance ?? 0);
                                        $isOpening = ($r->type ?? '') === 'opening';
                                    @endphp
                                    <tr
                                        class="border-b border-gray-200 hover:bg-gray-50 {{ $isOpening ? 'bg-yellow-50/40' : '' }}">
                                        <td class="py-3 px-4 font-mono font-bold">{{ $loop->iteration }}</td>
                                        <td class="py-3 px-4 font-mono">
                                            {{ \Carbon\Carbon::parse($r->date)->format('Y-m-d') }}</td>
                                        <td class="py-3 px-4 font-mono text-sm">{{ $r->ref }}</td>
                                        <td class="py-3 px-4">
                                            <div class="text-gray-900">{{ $r->description }}</div>
                                            @if ($isOpening)
                                                <div class="text-xs text-gray-500 mt-0.5">Opening row</div>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 text-right font-mono font-bold">
                                            {{ number_format((float) $r->debit, 2) }}</td>
                                        <td class="py-3 px-4 text-right font-mono font-bold">
                                            {{ number_format((float) $r->credit, 2) }}</td>
                                        <td
                                            class="py-3 px-4 text-right font-mono font-bold {{ $bal < 0 ? 'text-red-600' : 'text-green-600' }}">
                                            {{ number_format($bal, 2) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="py-10 text-center text-gray-500">No entries found.</td>
                                    </tr>
                                @endforelse
                            </tbody>

                            <tfoot class="bg-gray-50 border-t-2 border-gray-200">
                                <tr>
                                    <td colspan="4" class="py-3 px-4 font-bold text-gray-900">Total</td>
                                    <td class="py-3 px-4 text-right font-mono font-bold text-gray-900">
                                        {{ number_format($totalDebit, 2) }}</td>
                                    <td class="py-3 px-4 text-right font-mono font-bold text-gray-900">
                                        {{ number_format($totalCredit, 2) }}</td>
                                    <td class="py-3 px-4 text-right font-mono font-bold text-gray-900">
                                        {{ number_format($endingBalance, 2) }}</td>
                                </tr>
                            </tfoot>

                        </table>
                    </div>
                </div>
            @endif

        </div>
    </div>
@endsection
