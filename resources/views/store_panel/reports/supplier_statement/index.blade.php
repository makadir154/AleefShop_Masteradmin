@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div class="max-w-7xl mx-auto space-y-8">

            {{-- Header --}}
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-4xl font-bold tracking-tight text-gray-900">Supplier Statement</h1>
                    <p class="text-gray-500 mt-1">
                        Ledger statement (Debit = Bill, Credit = Paid/Return) with running balance.
                    </p>
                </div>

                <div class="flex gap-2 no-print">
                    <a target="_blank" href="{{ route('store-panel.reports.supplier_statement.print', request()->query()) }}"
                        class="inline-flex items-center justify-center h-10 px-6 font-medium text-gray-900 bg-white border-2 border-gray-900 hover:bg-gray-50 transition-colors">
                        Print
                    </a>
                </div>
            </div>

            {{-- Filters --}}
            <form method="GET" action="{{ route('store-panel.reports.supplier_statement.index') }}"
                class="border-2 border-gray-200 p-4 bg-white no-print">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">

                    {{-- Supplier --}}
                    <div>
                        <label class="block text-sm font-medium mb-2">Supplier</label>
                        <select name="supplier_id"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                            <option value="">Select Supplier</option>

                            @foreach ($suppliers as $s)
                                @php
                                    $due = (float) ($s->due_amount ?? 0);
                                    $dueText = number_format($due, 2);
                                    $isSelected = (string) request('supplier_id') === (string) $s->id;
                                @endphp

                                <option value="{{ $s->id }}" @selected($isSelected)>
                                    {{ $s->name }} ({{ $s->code }}) — Due: {{ $dueText }}
                                </option>
                            @endforeach
                        </select>

                        @if ($supplier)
                            <div class="mt-2 text-xs text-gray-600">
                                Selected: <span class="font-semibold text-gray-900">{{ $supplier->name }}</span>
                                <span class="mx-2">•</span>
                                Closing Balance:
                                <span
                                    class="font-mono font-bold {{ $endingBalance > 0 ? 'text-red-600' : 'text-green-600' }}">
                                    {{ number_format($endingBalance, 2) }}
                                </span>
                            </div>
                        @endif
                    </div>

                    {{-- From --}}
                    <div>
                        <label class="block text-sm font-medium mb-2">From Date</label>
                        <input type="date" name="from_date" value="{{ request('from_date', $fromDate->toDateString()) }}"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                    </div>

                    {{-- To --}}
                    <div>
                        <label class="block text-sm font-medium mb-2">To Date</label>
                        <input type="date" name="to_date" value="{{ request('to_date', $toDate->toDateString()) }}"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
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

            {{-- Empty state --}}
            @if (!$supplier)
                <div class="border-2 border-gray-200 p-8 bg-white text-center">
                    <div class="text-gray-900 font-semibold">No supplier selected</div>
                    <div class="text-gray-500 mt-1">Please select a supplier to view statement.</div>
                </div>
            @else
                {{-- Summary Cards --}}
                <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <div class="border-2 border-gray-200 p-6 bg-white">
                        <h3 class="text-sm font-medium text-gray-500">Supplier</h3>
                        <div class="text-xl font-bold mt-2 text-gray-900">{{ $supplier->name }}</div>
                        <div class="text-xs text-gray-500 font-mono mt-1">{{ $supplier->code }}</div>
                    </div>

                    <div class="border-2 border-gray-200 p-6 bg-white">
                        <h3 class="text-sm font-medium text-gray-500">Total Debit (Bill)</h3>
                        <div class="text-3xl font-bold mt-2 text-gray-900">{{ number_format($totalDebit, 2) }}</div>
                        <p class="text-xs text-gray-500 mt-1">Opening + Purchases</p>
                    </div>

                    <div class="border-2 border-gray-200 p-6 bg-white">
                        <h3 class="text-sm font-medium text-gray-500">Total Credit (Paid/Return)</h3>
                        <div class="text-3xl font-bold mt-2 text-gray-900">{{ number_format($totalCredit, 2) }}</div>
                        <p class="text-xs text-gray-500 mt-1">Payments + Purchase Returns</p>
                    </div>

                    <div class="border-2 border-gray-200 p-6 bg-white">
                        <h3 class="text-sm font-medium text-gray-500">Closing Balance</h3>
                        <div class="text-3xl font-bold mt-2 {{ $endingBalance > 0 ? 'text-red-600' : 'text-green-600' }}">
                            {{ number_format($endingBalance, 2) }}
                        </div>
                        <p class="text-xs text-gray-500 mt-1">Debit − Credit</p>
                    </div>
                </div>

                {{-- Statement Table --}}
                <div class="border-2 border-gray-200 bg-white">
                    <div class="p-6 border-b border-gray-200">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div>
                                <h3 class="text-lg font-bold text-gray-900">Statement</h3>
                                <p class="text-sm text-gray-500 mt-1">
                                    Period: {{ $fromDate->format('M d, Y') }} - {{ $toDate->format('M d, Y') }}
                                </p>
                            </div>

                            <div class="text-xs text-gray-500 font-mono">
                                Rows: {{ $rows->count() }}
                            </div>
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
                                    <th class="text-right py-3 px-4 font-bold text-sm">Debit (Bill)</th>
                                    <th class="text-right py-3 px-4 font-bold text-sm">Credit (Paid/Return)</th>
                                    <th class="text-right py-3 px-4 font-bold text-sm">Balance</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse($rows as $r)
                                    @php
                                        $bal = (float) ($r->balance ?? 0);
                                        $type = (string) ($r->type ?? '');
                                        $isOpening = $type === 'opening';

                                        $typeLabel = strtoupper(str_replace('_', ' ', $type));
                                        $badgeCls = match ($type) {
                                            'opening' => 'bg-yellow-50 border-yellow-200 text-yellow-900',
                                            'purchase' => 'bg-blue-50 border-blue-200 text-blue-900',
                                            'purchase_return' => 'bg-purple-50 border-purple-200 text-purple-900',
                                            'payment' => 'bg-green-50 border-green-200 text-green-900',
                                            default => 'bg-gray-50 border-gray-200 text-gray-800',
                                        };
                                    @endphp

                                    <tr
                                        class="border-b border-gray-200 hover:bg-gray-50 {{ $isOpening ? 'bg-yellow-50/40' : '' }}">
                                        <td class="py-3 px-4 font-mono font-bold">{{ $loop->iteration }}</td>
                                        <td class="py-3 px-4 font-mono">
                                            {{ \Illuminate\Support\Carbon::parse($r->date)->format('Y-m-d') }}
                                        </td>

                                        <td class="py-3 px-4 font-mono text-sm">
                                            {{ $r->ref }}
                                        </td>

                                        <td class="py-3 px-4">
                                            <div class="flex items-center gap-2">
                                                <span class="inline-flex px-2 py-0.5 text-[11px] border {{ $badgeCls }}">
                                                    {{ $typeLabel }}
                                                </span>

                                                <div class="text-gray-900">{{ $r->description }}</div>
                                            </div>

                                            @if ($isOpening)
                                                <div class="text-xs text-gray-500 mt-0.5">Opening balance before period</div>
                                            @endif
                                        </td>

                                        <td class="py-3 px-4 text-right font-mono font-bold">
                                            {{ number_format((float) $r->debit, 2) }}
                                        </td>

                                        <td class="py-3 px-4 text-right font-mono font-bold">
                                            {{ number_format((float) $r->credit, 2) }}
                                        </td>

                                        <td
                                            class="py-3 px-4 text-right font-mono font-bold {{ $bal > 0 ? 'text-red-600' : 'text-green-600' }}">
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
                                        {{ number_format($totalDebit, 2) }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono font-bold text-gray-900">
                                        {{ number_format($totalCredit, 2) }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono font-bold text-gray-900">
                                        {{ number_format($endingBalance, 2) }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            @endif

        </div>
    </div>
@endsection
