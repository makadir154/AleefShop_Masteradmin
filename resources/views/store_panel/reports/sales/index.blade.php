@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div class="mx-auto space-y-8">

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-4xl font-bold tracking-tight text-gray-900">Sales Report</h1>
                    <p class="text-gray-500 mt-1">Filtered sales list with totals (Total, Paid, Due).</p>
                </div>

                <div class="flex gap-2 no-print">
                    <a target="_blank" href="{{ route('store-panel.reports.sales.print', request()->query()) }}"
                        class="inline-flex items-center justify-center h-10 px-6 font-medium text-gray-900 bg-white border-2 border-gray-900 hover:bg-gray-50 transition-colors">
                        Print
                    </a>
                </div>
            </div>

            <form method="GET" action="{{ route('store-panel.reports.sales.index') }}"
                class="border-2 border-gray-200 p-4 bg-white no-print">
                <div class="grid grid-cols-1 md:grid-cols-6 gap-4">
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
                        <label class="block text-sm font-medium mb-2">Customer</label>
                        <select name="customer_id"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                            <option value="">All</option>
                            @foreach ($customers as $c)
                                <option value="{{ $c->id }}" @selected((string) request('customer_id') === (string) $c->id)>
                                    {{ $c->name }} ({{ $c->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2">Payment Type</label>
                        <select name="payment_type"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                            <option value="">All</option>
                            <option value="cash" @selected(request('payment_type') === 'cash')>Cash</option>
                            <option value="credit" @selected(request('payment_type') === 'credit')>Credit</option>
                            <option value="mixed" @selected(request('payment_type') === 'mixed')>Mixed</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2">Status</label>
                        <select name="status"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                            <option value="">All</option>
                            <option value="confirmed" @selected(request('status') === 'confirmed')>Confirmed</option>
                            <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                            <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2">Search</label>
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Invoice / remark"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                    </div>

                    <div class="md:col-span-6 flex items-end">
                        <button class="h-10 px-6 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                            Generate
                        </button>
                    </div>
                </div>
            </form>

            {{-- Summary cards --}}
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-5">
                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="text-sm font-medium text-gray-500">Total Sales</div>
                    <div class="text-3xl font-bold mt-2 font-mono">{{ number_format($totalSales, 2) }}</div>
                    <p class="text-xs text-gray-500 mt-1">{{ number_format($countSales) }} invoices</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="text-sm font-medium text-gray-500">Subtotal</div>
                    <div class="text-3xl font-bold mt-2 font-mono">{{ number_format($totalSub, 2) }}</div>
                    <p class="text-xs text-gray-500 mt-1">Before adjustments</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="text-sm font-medium text-gray-500">Total Paid</div>
                    <div class="text-3xl font-bold mt-2 font-mono">{{ number_format($totalPaid, 2) }}</div>
                    <p class="text-xs text-gray-500 mt-1">Cash + collections</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="text-sm font-medium text-gray-500">Total Due</div>
                    <div class="text-3xl font-bold mt-2 font-mono text-red-600">{{ number_format($totalDue, 2) }}</div>
                    <p class="text-xs text-gray-500 mt-1">Receivable</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="text-sm font-medium text-gray-500">Period</div>
                    <div class="text-xl font-bold mt-2">
                        {{ $fromDate->format('M d') }} - {{ $toDate->format('M d, Y') }}
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Filter range</p>
                </div>
            </div>

            {{-- Table --}}
            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-bold">Sales List</h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b-2 border-gray-200">
                            <tr>
                                <th class="text-left py-3 px-4 font-bold text-sm">Date</th>
                                <th class="text-left py-3 px-4 font-bold text-sm">Invoice</th>
                                <th class="text-left py-3 px-4 font-bold text-sm">Customer</th>
                                <th class="text-left py-3 px-4 font-bold text-sm">Type</th>
                                <th class="text-left py-3 px-4 font-bold text-sm">Status</th>
                                <th class="text-right py-3 px-4 font-bold text-sm">Total</th>
                                <th class="text-right py-3 px-4 font-bold text-sm">Paid</th>
                                <th class="text-right py-3 px-4 font-bold text-sm">Due</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($rows as $r)
                                @php
                                    $paid = (float) ($r->paid_calc ?? 0);
                                    $due = (float) ($r->due_calc ?? 0);
                                @endphp

                                <tr class="border-b border-gray-200 hover:bg-gray-50">
                                    <td class="py-3 px-4 font-mono">
                                        {{ \Carbon\Carbon::parse($r->sale_date)->format('Y-m-d') }}</td>
                                    <td class="py-3 px-4 font-mono text-sm">{{ $r->invoice_no }}</td>
                                    <td class="py-3 px-4">
                                        <div class="font-semibold text-gray-900">{{ $r->customer?->name ?? 'Walk-in' }}
                                        </div>
                                        <div class="text-xs text-gray-500">{{ $r->customer?->code ?? '—' }}</div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="px-2 py-1 text-xs border border-gray-200">
                                            {{ strtoupper($r->payment_type) }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="px-2 py-1 text-xs border border-gray-200">
                                            {{ strtoupper($r->status) }}
                                        </span>
                                    </td>

                                    <td class="py-3 px-4 text-right font-mono font-bold">{{ number_format($r->total, 2) }}
                                    </td>

                                    {{-- ✅ Updated --}}
                                    <td class="py-3 px-4 text-right font-mono font-bold">{{ number_format($paid, 2) }}</td>

                                    {{-- ✅ Updated --}}
                                    <td
                                        class="py-3 px-4 text-right font-mono font-bold {{ $due > 0 ? 'text-red-600' : 'text-gray-900' }}">
                                        {{ number_format($due, 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-10 text-center text-gray-500">No sales found.</td>
                                </tr>
                            @endforelse
                        </tbody>

                        @if ($rows->count())
                            <tfoot class="bg-gray-50 border-t-2 border-gray-200">
                                <tr>
                                    <td colspan="5" class="py-3 px-4 font-bold">Total</td>
                                    <td class="py-3 px-4 text-right font-mono font-bold">
                                        {{ number_format($totalSales, 2) }}</td>
                                    <td class="py-3 px-4 text-right font-mono font-bold">
                                        {{ number_format($totalPaid, 2) }}</td>
                                    <td class="py-3 px-4 text-right font-mono font-bold">{{ number_format($totalDue, 2) }}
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
