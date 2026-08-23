@extends('store-panel::layouts.app')

@section('content')
<div class="flex-1 overflow-auto p-4 lg:p-8">
    <div class="mx-auto space-y-6">

        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">Customer Profit Report</h1>
                <p class="text-gray-500 mt-1">
                    Gross Profit = Sales − COGS (COGS from <span class="font-mono">sale_items.buy_total</span>)
                </p>
            </div>

            <div class="flex gap-2 no-print">
                <a target="_blank"
                   href="{{ route('store-panel.customer-profit.print', request()->query()) }}"
                   class="inline-flex items-center justify-center h-10 px-6 font-medium text-gray-900 bg-white border-2 border-gray-900 hover:bg-gray-50 transition-colors">
                    Print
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

                <div>
                    <label class="block text-sm font-medium mb-2">Customer</label>
                    <select name="customer_id"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                        <option value="">All Customers</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" @selected((string)request('customer_id') === (string)$c->id)>
                                {{ $c->name }}{{ $c->phone ? " • {$c->phone}" : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end">
                    <button class="w-full h-10 px-6 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                        Generate
                    </button>
                </div>
            </div>
        </form>

        {{-- KPI --}}
        <div class="grid gap-4 md:grid-cols-4">
            <div class="border-2 border-gray-200 p-6 bg-white">
                <div class="text-sm font-medium text-gray-500">Sales</div>
                <div class="text-3xl font-bold mt-2">{{ number_format($summary['sales'], 2) }}</div>
                <div class="text-xs text-gray-500 mt-1">Invoices: {{ number_format($summary['invoices'],0) }}</div>
            </div>

            <div class="border-2 border-gray-200 p-6 bg-white">
                <div class="text-sm font-medium text-gray-500">COGS</div>
                <div class="text-3xl font-bold mt-2">{{ number_format($summary['cogs'], 2) }}</div>
            </div>

            <div class="border-2 border-gray-200 p-6 bg-white">
                <div class="text-sm font-medium text-gray-500">Gross Profit</div>
                <div class="text-3xl font-bold mt-2 {{ $summary['grossProfit'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                    {{ number_format($summary['grossProfit'], 2) }}
                </div>
                <div class="text-xs text-gray-500 mt-1">Gross Margin: {{ number_format($summary['grossMargin'], 2) }}%</div>
            </div>

            <div class="border-2 border-gray-200 p-6 bg-white">
                <div class="text-sm font-medium text-gray-500">Growth</div>
                <div class="text-3xl font-bold mt-2 {{ $growth >= 0 ? 'text-green-600' : 'text-red-600' }}">
                    {{ ($growth >= 0 ? '+' : '') . number_format($growth, 2) }}%
                </div>
                <div class="text-xs text-gray-500 mt-1">vs previous period (gross profit)</div>
            </div>
        </div>

        {{-- Table --}}
        <div class="border-2 border-gray-200 bg-white">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-bold">Customer Wise Gross Profit</h3>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b-2 border-gray-200">
                        <tr>
                            <th class="text-left py-3 px-4 font-bold">SL</th>
                            <th class="text-left py-3 px-4 font-bold">Customer</th>
                            <th class="text-right py-3 px-4 font-bold">Invoices</th>
                            <th class="text-right py-3 px-4 font-bold">Sales</th>
                            <th class="text-right py-3 px-4 font-bold">COGS</th>
                            <th class="text-right py-3 px-4 font-bold">Gross Profit</th>
                            <th class="text-right py-3 px-4 font-bold">Margin</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $r)
                            <tr class="border-b border-gray-200 hover:bg-gray-50">
                                <td class="py-3 px-4 font-mono font-bold">{{ $loop->iteration }}</td>
                                <td class="py-3 px-4">
                                    <div class="font-semibold">{{ $r->name }}</div>
                                    <div class="text-xs text-gray-500 font-mono">{{ $r->phone ?: '-' }}</div>
                                </td>
                                <td class="py-3 px-4 text-right font-mono">{{ number_format((float)$r->invoices,0) }}</td>
                                <td class="py-3 px-4 text-right font-mono">{{ number_format((float)$r->sales,2) }}</td>
                                <td class="py-3 px-4 text-right font-mono">{{ number_format((float)$r->cogs,2) }}</td>
                                <td class="py-3 px-4 text-right font-mono {{ ((float)$r->gross_profit)>=0 ? 'text-green-600' : 'text-red-600' }}">
                                    {{ number_format((float)$r->gross_profit,2) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono">{{ number_format((float)$r->gross_margin,2) }}%</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 px-4 text-center text-gray-500">No data found.</td>
                            </tr>
                        @endforelse
                    </tbody>

                    @if($rows->count())
                        <tfoot class="bg-gray-50 border-t-2 border-gray-200">
                            <tr>
                                <td colspan="2" class="py-3 px-4 font-bold">Total</td>
                                <td class="py-3 px-4 text-right font-mono font-bold">{{ number_format($summary['invoices'],0) }}</td>
                                <td class="py-3 px-4 text-right font-mono font-bold">{{ number_format($summary['sales'],2) }}</td>
                                <td class="py-3 px-4 text-right font-mono font-bold">{{ number_format($summary['cogs'],2) }}</td>
                                <td class="py-3 px-4 text-right font-mono font-bold {{ $summary['grossProfit']>=0 ? 'text-green-600' : 'text-red-600' }}">
                                    {{ number_format($summary['grossProfit'],2) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold">{{ number_format($summary['grossMargin'],2) }}%</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

    </div>
</div>
@endsection
