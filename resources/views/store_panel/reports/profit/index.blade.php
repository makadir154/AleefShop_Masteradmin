@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div class="mx-auto space-y-8">

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-4xl font-bold tracking-tight text-gray-900">Profit Report</h1>
                    <p class="text-gray-500 mt-1">
                        Revenue = Sales (confirmed), COGS = Sold items cost (sale_items.buy_total), Operating Expenses = Expense + Salary Paid (salary_payments.total_amount).
                    </p>

                    <div class="mt-2 flex flex-wrap gap-2 text-xs">
                        <span class="px-2 py-1 border bg-white">
                            Period: {{ $fromDate->toDateString() }} → {{ $toDate->toDateString() }}
                        </span>
                        <span class="px-2 py-1 border bg-white">Sales Status: confirmed</span>
                        <span class="px-2 py-1 border bg-white">COGS Source: sale_items.buy_total</span>
                        <span class="px-2 py-1 border bg-white">Salary Source: salary_payments.total_amount</span>
                    </div>
                </div>

                <div class="flex gap-2 no-print">
                    <a target="_blank" href="{{ route('store-panel.profit-report.print', request()->query()) }}"
                        class="inline-flex items-center justify-center h-10 px-6 font-medium text-gray-900 bg-white border-2 border-gray-900 hover:bg-gray-50 transition-colors">
                        Print
                    </a>
                    <a href="{{ route('store-panel.profit-report.export', request()->query()) }}"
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
                        <input type="date" name="to_date" value="{{ request('to_date', $toDate->format('Y-m-d')) }}"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                    </div>
                    <div></div>
                    <div class="flex items-end">
                        <button class="w-full h-10 px-6 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                            Generate Report
                        </button>
                    </div>
                </div>
            </form>

            @if(($report['sales'] ?? 0) == 0 && ($report['cogs'] ?? 0) == 0 && ($report['totalOpExp'] ?? 0) == 0)
                <div class="border-2 border-gray-200 bg-white p-6 text-center text-gray-500">
                    No data found for this date range.
                </div>
            @endif

            {{-- KPI Cards --}}
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="text-sm font-medium text-gray-500">Revenue (Sales)</div>
                    <div class="text-3xl font-bold mt-2">{{ number_format((float)$report['sales'], 2) }}</div>
                    <p class="text-xs text-gray-500 mt-1">{{ $fromDate->format('M d, Y') }} - {{ $toDate->format('M d, Y') }}</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="text-sm font-medium text-gray-500">COGS (Sold Items Cost)</div>
                    <div class="text-3xl font-bold mt-2">{{ number_format((float)$report['cogs'], 2) }}</div>
                    <p class="text-xs text-gray-500 mt-1">From sale_items.buy_total (confirmed sales)</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="text-sm font-medium text-gray-500">Gross Profit</div>
                    <div class="text-3xl font-bold mt-2 {{ $report['grossProfit'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                        {{ number_format((float)$report['grossProfit'], 2) }}
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Gross Margin: {{ number_format((float)$report['grossMargin'], 2) }}%</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="text-sm font-medium text-gray-500">Growth</div>
                    <div class="text-3xl font-bold mt-2 {{ $growth >= 0 ? 'text-green-600' : 'text-red-600' }}">
                        {{ ($growth >= 0 ? '+' : '') . number_format((float)$growth, 2) }}%
                    </div>
                    <p class="text-xs text-gray-500 mt-1">vs previous period</p>
                </div>
            </div>

            {{-- Net & OPEX --}}
            <div class="grid gap-4 md:grid-cols-2">
                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="text-sm font-medium text-gray-500">Operating Expenses</div>
                    <div class="mt-2 space-y-2">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Expense</span>
                            <span class="font-mono font-bold">{{ number_format((float)$report['opExpExpense'], 2) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Salary Paid</span>
                            <span class="font-mono font-bold">{{ number_format((float)$report['opExpSalary'], 2) }}</span>
                        </div>
                        <div class="flex justify-between border-t pt-2">
                            <span class="font-bold">Total OPEX</span>
                            <span class="font-mono font-bold">{{ number_format((float)$report['totalOpExp'], 2) }}</span>
                        </div>
                    </div>
                    <p class="text-xs text-gray-500 mt-2">
                        Salary is calculated from salary_payments.total_amount within date range.
                    </p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="text-sm font-medium text-gray-500">Net Profit</div>
                    <div class="text-4xl font-bold mt-2 {{ $report['netProfit'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                        {{ number_format((float)$report['netProfit'], 2) }}
                    </div>
                    <p class="text-xs text-gray-500 mt-2">Net Margin: {{ number_format((float)$report['netMargin'], 2) }}%</p>
                </div>
            </div>

            {{-- Profit Calculation Table --}}
            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-bold">Profit Calculation</h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b-2 border-gray-200">
                            <tr>
                                <th class="text-left py-3 px-4 font-bold text-sm">Metric</th>
                                <th class="text-right py-3 px-4 font-bold text-sm">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="border-b border-gray-200">
                                <td class="py-3 px-4 font-semibold">Revenue (Sales)</td>
                                <td class="py-3 px-4 text-right font-mono font-bold">{{ number_format((float)$report['sales'], 2) }}</td>
                            </tr>

                            <tr class="border-b border-gray-200">
                                <td class="py-3 px-4 font-semibold">COGS (Sold Items Cost)</td>
                                <td class="py-3 px-4 text-right font-mono font-bold">{{ number_format((float)$report['cogs'], 2) }}</td>
                            </tr>

                            <tr class="border-b border-gray-200">
                                <td class="py-3 px-4 font-semibold">Gross Profit</td>
                                <td class="py-3 px-4 text-right font-mono font-bold">{{ number_format((float)$report['grossProfit'], 2) }}</td>
                            </tr>

                            <tr class="border-b border-gray-200">
                                <td class="py-3 px-4 font-semibold">Operating Expenses (Expense)</td>
                                <td class="py-3 px-4 text-right font-mono font-bold">{{ number_format((float)$report['opExpExpense'], 2) }}</td>
                            </tr>

                            <tr class="border-b border-gray-200">
                                <td class="py-3 px-4 font-semibold">Operating Expenses (Salary Paid)</td>
                                <td class="py-3 px-4 text-right font-mono font-bold">{{ number_format((float)$report['opExpSalary'], 2) }}</td>
                            </tr>

                            <tr class="border-t-2 border-gray-900 bg-gray-50">
                                <td class="py-4 px-4 font-bold text-lg">Net Profit</td>
                                <td class="py-4 px-4 text-right font-mono font-bold text-lg {{ $report['netProfit'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                    {{ number_format((float)$report['netProfit'], 2) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
@endsection
