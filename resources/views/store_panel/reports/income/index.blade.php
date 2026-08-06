@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div class="mx-auto space-y-8">

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-4xl font-bold tracking-tight text-gray-900">Income Report</h1>
                    <p class="text-gray-500 mt-1">
                        Daily cash-in summary (Sale Payments + Customer Payments) grouped by payment date.
                    </p>
                </div>
                <div class="flex gap-2 no-print">
                    <a target="_blank" href="{{ route('store-panel.income-report.print', request()->query()) }}"
                        class="inline-flex items-center justify-center h-10 px-6 font-medium text-gray-900 bg-white border-2 border-gray-900 hover:bg-gray-50 transition-colors">
                        Print
                    </a>
                    <a href="{{ route('store-panel.income-report.export', request()->query()) }}"
                        class="inline-flex items-center justify-center h-10 px-6 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                        Export (CSV)
                    </a>
                </div>
            </div>

            <form method="GET" class="border-2 border-gray-200 p-4 bg-white no-print">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-2">From Date</label>
                        <input type="date" name="from_date"
                            value="{{ request('from_date', $fromDate->format('Y-m-d')) }}"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2">To Date</label>
                        <input type="date" name="to_date"
                            value="{{ request('to_date', $toDate->format('Y-m-d')) }}"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                    </div>

                    <div class="hidden md:block"></div>

                    <div class="flex items-end">
                        <button
                            class="w-full h-10 px-6 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                            Generate Report
                        </button>
                    </div>
                </div>
            </form>

            {{-- Summary --}}
            <div class="grid gap-4 md:grid-cols-3">
                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="text-sm font-medium text-gray-500">Total Income</div>
                    <div class="text-3xl font-bold mt-2">{{ number_format((float)$totalIncome, 2) }}</div>
                    <p class="text-xs text-gray-500 mt-1">
                        {{ $fromDate->format('M d, Y') }} - {{ $toDate->format('M d, Y') }}
                    </p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="text-sm font-medium text-gray-500">Total Days</div>
                    <div class="text-3xl font-bold mt-2">{{ number_format((int)$totalDays) }}</div>
                    <p class="text-xs text-gray-500 mt-1">Days with at least 1 payment received</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="text-sm font-medium text-gray-500">Avg Daily Income</div>
                    <div class="text-3xl font-bold mt-2">{{ number_format((float)$avgDaily, 2) }}</div>
                    <p class="text-xs text-gray-500 mt-1">Total ÷ days</p>
                </div>
            </div>

            {{-- Table --}}
            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200 flex items-center justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-bold">Daily Income</h3>
                        <p class="text-sm text-gray-500 mt-1">
                            Showing daily cash-in totals grouped by payment date.
                        </p>
                    </div>

                    <div class="text-xs text-gray-500 font-mono">
                        {{ $fromDate->format('Y-m-d') }} → {{ $toDate->format('Y-m-d') }}
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b-2 border-gray-200">
                            <tr>
                                <th class="text-left py-3 px-4 font-bold text-sm">Date</th>
                                <th class="text-right py-3 px-4 font-bold text-sm">Invoices</th>
                                <th class="text-right py-3 px-4 font-bold text-sm">Income</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rows as $r)
                                <tr class="border-b border-gray-200 hover:bg-gray-50">
                                    <td class="py-3 px-4 font-medium">
                                        {{-- ✅ Updated: report_date --}}
                                        {{ \Illuminate\Support\Carbon::parse($r->report_date)->format('Y-m-d') }}
                                    </td>

                                    <td class="py-3 px-4 text-right font-mono font-bold">
                                        {{ (int)($r->invoices_count ?? 0) }}
                                    </td>

                                    <td class="py-3 px-4 text-right font-mono font-bold">
                                        {{ number_format((float)$r->total_amount, 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-10 text-center text-gray-500">No data found</td>
                                </tr>
                            @endforelse
                        </tbody>

                        @if ($rows->count())
                            <tfoot class="bg-gray-50 border-t-2 border-gray-200">
                                <tr>
                                    <td class="py-3 px-4 font-bold">Total</td>
                                    <td class="py-3 px-4"></td>
                                    <td class="py-3 px-4 text-right font-mono font-bold">
                                        {{ number_format((float)$totalIncome, 2) }}
                                    </td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>

                <div class="p-4">
                    {{ $rows->links() }}
                </div>
            </div>

        </div>
    </div>
@endsection
