@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div class="mx-auto space-y-8">

            {{-- Header --}}
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-4xl font-bold tracking-tight text-gray-900">Purchase Report</h1>
                    <p class="text-gray-500 mt-1">Track inventory purchases and supplier transactions.</p>
                </div>

                <div class="flex gap-2 no-print">
                    <a target="_blank" href="{{ route('store-panel.purchase-report.print', request()->query()) }}"
                        class="inline-flex items-center justify-center h-10 px-6 font-medium text-gray-900 bg-white border-2 border-gray-900 hover:bg-gray-50 transition-colors">
                        <i data-lucide="printer" class="h-4 w-4 mr-2"></i> Print
                    </a>

                    <a href="{{ route('store-panel.purchase-report.export', request()->query()) }}"
                        class="inline-flex items-center justify-center h-10 px-6 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                        <i data-lucide="download" class="h-4 w-4 mr-2"></i> Export
                    </a>
                </div>
            </div>

            {{-- Filters --}}
            <form method="GET" class="border-2 border-gray-200 p-4 bg-white no-print">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-2">From Date</label>
                        <input type="date" name="from_date" value="{{ $fromDate->format('Y-m-d') }}"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2">To Date</label>
                        <input type="date" name="to_date" value="{{ $toDate->format('Y-m-d') }}"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2">Supplier</label>
                        <select name="supplier_id"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                            <option value="">All Suppliers</option>
                            @foreach ($suppliers as $sp)
                                <option value="{{ $sp->id }}" @selected((string) $supplierId === (string) $sp->id)>{{ $sp->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button
                            class="w-full h-10 px-6 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                            Generate Report
                        </button>
                    </div>
                </div>
            </form>

            {{-- Summary --}}
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="flex items-center justify-between pb-2">
                        <h3 class="text-sm font-medium text-gray-500">Total Purchases</h3>
                        <i data-lucide="shopping-cart" class="h-4 w-4 text-gray-500"></i>
                    </div>
                    <div class="text-3xl font-bold mt-2 font-mono">{{ number_format($totalPurchases, 2) }}</div>
                    <p class="text-xs text-gray-500 mt-1">{{ $fromDate->format('M d, Y') }} -
                        {{ $toDate->format('M d, Y') }}</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="flex items-center justify-between pb-2">
                        <h3 class="text-sm font-medium text-gray-500">Total Orders</h3>
                        <i data-lucide="receipt" class="h-4 w-4 text-gray-500"></i>
                    </div>
                    <div class="text-3xl font-bold mt-2">{{ number_format($totalOrders) }}</div>
                    <p class="text-xs text-gray-500 mt-1">Selected period</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="flex items-center justify-between pb-2">
                        <h3 class="text-sm font-medium text-gray-500">Average Order</h3>
                        <i data-lucide="trending-up" class="h-4 w-4 text-gray-500"></i>
                    </div>
                    <div class="text-3xl font-bold mt-2 font-mono">{{ number_format($avgOrder, 2) }}</div>
                    <p class="text-xs text-gray-500 mt-1">Per transaction</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="flex items-center justify-between pb-2">
                        <h3 class="text-sm font-medium text-gray-500">Active Suppliers</h3>
                        <i data-lucide="truck" class="h-4 w-4 text-gray-500"></i>
                    </div>
                    <div class="text-3xl font-bold mt-2">{{ number_format($activeSuppliers) }}</div>
                    <p class="text-xs text-gray-500 mt-1">This period</p>
                </div>
            </div>

            {{-- Purchases by Supplier --}}
            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-bold">Purchases by Supplier</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b-2 border-gray-200">
                            <tr>
                                <th class="text-left py-3 px-4 font-bold text-sm">Supplier</th>
                                <th class="text-left py-3 px-4 font-bold text-sm">Orders</th>
                                <th class="text-left py-3 px-4 font-bold text-sm">Total Amount</th>
                                <th class="text-left py-3 px-4 font-bold text-sm">Avg Order</th>
                                <th class="text-left py-3 px-4 font-bold text-sm">Percentage</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($bySupplier as $r)
                                <tr class="border-b border-gray-200 hover:bg-gray-50">
                                    <td class="py-3 px-4 font-medium">{{ $r->supplier_name }}</td>
                                    <td class="py-3 px-4">{{ $r->orders_count }}</td>
                                    <td class="py-3 px-4 font-mono font-bold">{{ number_format($r->total_amount, 2) }}</td>
                                    <td class="py-3 px-4 font-mono">{{ number_format($r->avg_order, 2) }}</td>
                                    <td class="py-3 px-4">
                                        <div class="flex items-center gap-2">
                                            <div class="flex-1 h-2 bg-gray-200">
                                                <div class="h-2 bg-green-900"
                                                    style="width: {{ min(100, round($r->percent, 2)) }}%"></div>
                                            </div>
                                            <span class="text-sm font-medium">{{ number_format($r->percent, 2) }}%</span>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-8 px-4 text-center text-gray-500">No data</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($bySupplier->count())
                            <tfoot class="bg-gray-50 border-t-2 border-gray-200">
                                <tr>
                                    <td class="py-3 px-4 font-bold">Total</td>
                                    <td class="py-3 px-4 font-bold">{{ number_format($totalOrders) }}</td>
                                    <td class="py-3 px-4 font-mono font-bold">{{ number_format($totalPurchases, 2) }}</td>
                                    <td class="py-3 px-4 font-mono">{{ number_format($avgOrder, 2) }}</td>
                                    <td class="py-3 px-4 font-bold">100%</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>

            {{-- Recent Purchase Orders --}}
            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-bold">Recent Purchase Orders</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b-2 border-gray-200">
                            <tr>
                                <th class="text-left py-3 px-4 font-bold text-sm">PO Number</th>
                                <th class="text-left py-3 px-4 font-bold text-sm">Date</th>
                                <th class="text-left py-3 px-4 font-bold text-sm">Supplier</th>
                                <th class="text-left py-3 px-4 font-bold text-sm">Items</th>
                                <th class="text-left py-3 px-4 font-bold text-sm">Total Amount</th>
                                <th class="text-left py-3 px-4 font-bold text-sm">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recent as $p)
                                <tr class="border-b border-gray-200 hover:bg-gray-50">
                                    <td class="py-3 px-4 font-mono text-sm">{{ $p->po_number }}</td>
                                    <td class="py-3 px-4 text-sm">
                                        {{ \Carbon\Carbon::parse($p->purchase_date)->format('M d, Y') }}</td>
                                    <td class="py-3 px-4 font-medium">{{ $p->supplier?->name }}</td>
                                    <td class="py-3 px-4">{{ $p->items_count }}</td>
                                    <td class="py-3 px-4 font-mono font-bold">{{ number_format($p->total_amount, 2) }}
                                    </td>
                                    <td class="py-3 px-4">
                                        @php
                                            $st = strtolower((string) $p->status);
                                            $cls = match (true) {
                                                in_array($st, ['received', 'delivered'])
                                                    => 'bg-green-100 text-green-800 border border-green-200',
                                                in_array($st, ['pending'])
                                                    => 'bg-yellow-100 text-yellow-800 border border-yellow-200',
                                                default => 'bg-gray-100 text-gray-700 border border-gray-200',
                                            };
                                        @endphp
                                        <span
                                            class="inline-flex items-center px-2 py-1 text-xs font-medium {{ $cls }}">
                                            {{ ucfirst($p->status) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-8 px-4 text-center text-gray-500">No orders</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
@endsection
