@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div class="mx-auto space-y-8">

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-4xl font-bold tracking-tight text-gray-900">Production Report</h1>
                    <p class="text-gray-500 mt-1">Monitor production amount by date.</p>
                </div>
                <div class="flex gap-2 no-print">
                    <a target="_blank" href="{{ route('store-panel.production.print', request()->query()) }}"
                       class="inline-flex items-center justify-center h-10 px-6 font-medium text-gray-900 bg-white border-2 border-gray-900 hover:bg-gray-50 transition-colors">
                        Print
                    </a>
                    <a href="{{ route('store-panel.production.export', request()->query()) }}"
                       class="inline-flex items-center justify-center h-10 px-6 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                        Export
                    </a>
                </div>
            </div>

            <form method="GET" action="{{ route('store-panel.production.report') }}"
                  class="border-2 border-gray-200 p-4 bg-white no-print">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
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
                    <div class="flex items-end">
                        <button class="w-full h-10 px-6 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                            Generate Report
                        </button>
                    </div>
                </div>
            </form>

            {{-- ✅ Summary Cards --}}
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                <div class="border-2 border-gray-200 p-6 bg-white">
                    <h3 class="text-sm font-medium text-gray-500">Total Production Amount</h3>
                    <div class="text-3xl font-bold mt-2">{{ number_format($totalAmount, 2) }}</div>
                    <p class="text-xs text-gray-500 mt-1">{{ $fromDate->format('M d, Y') }} - {{ $toDate->format('M d, Y') }}</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <h3 class="text-sm font-medium text-gray-500">Total Entries</h3>
                    <div class="text-3xl font-bold mt-2">{{ number_format($totalRows) }}</div>
                    <p class="text-xs text-gray-500 mt-1">Production logs recorded</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <h3 class="text-sm font-medium text-gray-500">Average Amount per Entry</h3>
                    <div class="text-3xl font-bold mt-2">
                        {{ number_format($totalRows > 0 ? ($totalAmount / $totalRows) : 0, 2) }}
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Total Amount ÷ Entries</p>
                </div>
            </div>

            {{-- ✅ Daily Production Log --}}
            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-bold">Daily Production Log</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b-2 border-gray-200">
                            <tr>
                                <th class="text-left py-3 px-4 font-bold text-sm">SL</th>
                                <th class="text-left py-3 px-4 font-bold text-sm">Date</th>
                                <th class="text-right py-3 px-4 font-bold text-sm">Total Amount</th>
                                <th class="text-right py-3 px-4 font-bold text-sm">Entries</th>
                                <th class="text-right py-3 px-4 font-bold text-sm">Avg / Entry</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($daily as $d)
                                <tr class="border-b border-gray-200 hover:bg-gray-50">
                                    <td class="py-3 px-4 font-mono font-bold">{{ $loop->iteration }}</td>
                                    <td class="py-3 px-4 font-medium">
                                        {{ \Illuminate\Support\Carbon::parse($d->production_date)->format('M d, Y') }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono font-bold">
                                        {{ number_format((float)$d->amount, 2) }}
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        {{ number_format((int)$d->entries) }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono">
                                        {{ number_format(((int)$d->entries) > 0 ? ((float)$d->amount / (int)$d->entries) : 0, 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-gray-500">No daily data</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-gray-50 border-t-2 border-gray-200">
                            <tr>
                                <td colspan="2" class="py-3 px-4 font-bold">Total</td>
                                <td class="py-3 px-4 text-right font-mono font-bold">{{ number_format($totalAmount, 2) }}</td>
                                <td class="py-3 px-4 text-right font-mono font-bold">{{ number_format($totalRows) }}</td>
                                <td class="py-3 px-4 text-right font-mono font-bold">
                                    {{ number_format($totalRows > 0 ? ($totalAmount / $totalRows) : 0, 2) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- ✅ Recent Entries (optional but useful) --}}
            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-bold">Recent Entries</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b-2 border-gray-200">
                            <tr>
                                <th class="text-left py-3 px-4 font-bold text-sm">SL</th>
                                <th class="text-left py-3 px-4 font-bold text-sm">Date</th>
                                <th class="text-right py-3 px-4 font-bold text-sm">Amount</th>
                                <th class="text-left py-3 px-4 font-bold text-sm">Status</th>
                                <th class="text-left py-3 px-4 font-bold text-sm">Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recent as $r)
                                <tr class="border-b border-gray-200 hover:bg-gray-50">
                                    <td class="py-3 px-4 font-mono font-bold">{{ $loop->iteration }}</td>
                                    <td class="py-3 px-4 font-medium">{{ $r->production_date?->format('M d, Y') }}</td>
                                    <td class="py-3 px-4 text-right font-mono font-bold">{{ number_format((float)$r->amount, 2) }}</td>
                                    <td class="py-3 px-4">
                                        @if($r->status === 'completed')
                                            <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-green-100 text-green-800">
                                                Completed
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-blue-100 text-blue-800">
                                                In Progress
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-gray-700">{{ $r->notes ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-gray-500">No entries found</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
@endsection
