@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div class="mx-auto space-y-8">

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-4xl font-bold tracking-tight text-gray-900">Asset Value Report</h1>
                    <p class="text-gray-500 mt-1">Purchases add asset value (Debit) and Productions reduce asset value
                        (Credit).</p>
                </div>
                <div class="flex gap-2 no-print">
                    <a target="_blank" href="{{ route('store-panel.reports.asset_value.print', request()->query()) }}"
                        class="inline-flex items-center justify-center h-10 px-6 font-medium text-gray-900 bg-white border-2 border-gray-900 hover:bg-gray-50 transition-colors">
                        Print
                    </a>
                </div>
            </div>

            <form method="GET" action="{{ route('store-panel.reports.asset_value.index') }}"
                class="border-2 border-gray-200 p-4 bg-white no-print">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-2">From Date</label>
                        <input type="date" name="from_date" value="{{ request('from_date', $fromDate->toDateString()) }}"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2">To Date</label>
                        <input type="date" name="to_date" value="{{ request('to_date', $toDate->toDateString()) }}"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2">Opening Asset Value</label>
                        <input type="number" step="0.01" name="opening_balance"
                            value="{{ request('opening_balance', (string) $openingBalance) }}"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none"
                            placeholder="0.00">
                        <p class="text-xs text-gray-500 mt-1">Optional manual opening for start date.</p>
                    </div>

                    <div class="flex items-end">
                        <button
                            class="w-full h-10 px-6 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                            Generate
                        </button>
                    </div>
                </div>
            </form>

            {{-- Summary Cards --}}
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <div class="border-2 border-gray-200 p-6 bg-white">
                    <h3 class="text-sm font-medium text-gray-500">Total Debit (Purchases + Opening)</h3>
                    <div class="text-3xl font-bold mt-2">{{ number_format($totalDebit, 2) }}</div>
                    <p class="text-xs text-gray-500 mt-1">Asset added</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <h3 class="text-sm font-medium text-gray-500">Total Credit (Productions)</h3>
                    <div class="text-3xl font-bold mt-2">{{ number_format($totalCredit, 2) }}</div>
                    <p class="text-xs text-gray-500 mt-1">Asset consumed</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <h3 class="text-sm font-medium text-gray-500">Current Asset Value</h3>
                    <div class="text-3xl font-bold mt-2 {{ $currentAssetValue >= 0 ? 'text-green-600' : 'text-red-600' }}">
                        {{ number_format($currentAssetValue, 2) }}
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Debit − Credit</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <h3 class="text-sm font-medium text-gray-500">Period</h3>
                    <div class="text-lg font-bold mt-2">{{ $fromDate->format('M d, Y') }}</div>
                    <div class="text-lg font-bold">{{ $toDate->format('M d, Y') }}</div>
                </div>
            </div>

            {{-- Ledger Table --}}
            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-bold">Asset Ledger</h3>
                    <p class="text-sm text-gray-500 mt-1">Running value after every transaction.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b-2 border-gray-200">
                            <tr>
                                <th class="text-left py-3 px-4 font-bold text-sm">SL</th>
                                <th class="text-left py-3 px-4 font-bold text-sm">Date</th>
                                <th class="text-left py-3 px-4 font-bold text-sm">Ref</th>
                                <th class="text-left py-3 px-4 font-bold text-sm">Description</th>
                                <th class="text-right py-3 px-4 font-bold text-sm">Debit (+)</th>
                                <th class="text-right py-3 px-4 font-bold text-sm">Credit (-)</th>
                                <th class="text-right py-3 px-4 font-bold text-sm">Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rows as $r)
                                <tr class="border-b border-gray-200 hover:bg-gray-50">
                                    <td class="py-3 px-4 font-mono font-bold">{{ $loop->iteration }}</td>
                                    <td class="py-3 px-4 font-mono">
                                        {{ \Illuminate\Support\Carbon::parse($r->date)->format('Y-m-d') }}</td>
                                    <td class="py-3 px-4 font-mono text-sm">{{ $r->ref }}</td>
                                    <td class="py-3 px-4">{{ $r->description }}</td>
                                    <td class="py-3 px-4 text-right font-mono font-bold">
                                        {{ number_format((float) $r->debit, 2) }}</td>
                                    <td class="py-3 px-4 text-right font-mono font-bold">
                                        {{ number_format((float) $r->credit, 2) }}</td>
                                    <td class="py-3 px-4 text-right font-mono font-bold">
                                        {{ number_format((float) $r->balance, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-10 text-center text-gray-500">No records found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-gray-50 border-t-2 border-gray-200">
                            <tr>
                                <td colspan="4" class="py-3 px-4 font-bold">Total</td>
                                <td class="py-3 px-4 text-right font-mono font-bold">{{ number_format($totalDebit, 2) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold">{{ number_format($totalCredit, 2) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold">
                                    {{ number_format($currentAssetValue, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

        </div>
    </div>
@endsection
