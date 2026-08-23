@extends('store-panel::layouts.app')

@section('content')
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
        }
    </style>

    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div class="mx-auto space-y-8">

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-4xl font-bold tracking-tight text-gray-900">Stock Report</h1>
                    {{-- ✅ Updated subtitle --}}
                    <p class="text-gray-500 mt-1">
                        Opening + Movements (Purchase, Sale, Sale Return, Purchase Return, Adjustment) = Closing.
                    </p>
                </div>

                <div class="flex gap-2 no-print">
                    <a target="_blank" href="{{ route('store-panel.stock-report.print', request()->query()) }}"
                        class="inline-flex items-center justify-center h-10 px-6 font-medium text-gray-900 bg-white border-2 border-gray-900 hover:bg-gray-50">
                        Print
                    </a>
                    <a href="{{ route('store-panel.stock-report.export', request()->query()) }}"
                        class="inline-flex items-center justify-center h-10 px-6 font-medium text-white bg-green-900 hover:bg-gray-800">
                        Export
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
                        <label class="block text-sm font-medium mb-2">Product</label>
                        <select name="product_id"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                            <option value="">All Products</option>
                            @foreach ($products as $p)
                                <option value="{{ $p->id }}" @selected((string) $productId === (string) $p->id)>
                                    {{ $p->name }} ({{ $p->sku }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button class="w-full h-10 px-6 font-medium text-white bg-green-900 hover:bg-gray-800">
                            Generate Report
                        </button>
                    </div>
                </div>
            </form>

            {{-- Summary --}}
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-5">
                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="text-sm text-gray-500">Total IN</div>
                    <div class="text-3xl font-bold mt-2">{{ number_format($summary['total_in'], 3) }}</div>
                </div>
                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="text-sm text-gray-500">Total OUT</div>
                    <div class="text-3xl font-bold mt-2">{{ number_format($summary['total_out'], 3) }}</div>
                </div>
                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="text-sm text-gray-500">Total Opening</div>
                    <div class="text-3xl font-bold mt-2">{{ number_format($summary['total_opening'], 3) }}</div>
                </div>
                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="text-sm text-gray-500">Total Closing</div>
                    <div class="text-3xl font-bold mt-2">{{ number_format($summary['total_closing'], 3) }}</div>
                </div>
                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="text-sm text-gray-500">Stock Value</div>
                    <div class="text-3xl font-bold mt-2">{{ number_format($summary['total_value'], 2) }}</div>
                </div>
            </div>

            {{-- Table --}}
            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-bold">Stock Movement Summary</h3>
                    <p class="text-sm text-gray-500 mt-1 no-print">
                        IN includes: Purchase, Sale Return, Adjustment(+), Transfer In (if any). OUT includes: Sale, Purchase Return, Adjustment(-), Transfer Out.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b-2 border-gray-200">
                            <tr>
                                <th class="text-left py-3 px-4 font-bold">SL</th>
                                <th class="text-left py-3 px-4 font-bold">SKU</th>
                                <th class="text-left py-3 px-4 font-bold">Product</th>
                                <th class="text-left py-3 px-4 font-bold">Unit</th>

                                <th class="text-right py-3 px-4 font-bold">Opening</th>

                                {{-- ✅ Updated labels (not only purchase/sale) --}}
                                <th class="text-right py-3 px-4 font-bold">IN</th>
                                <th class="text-right py-3 px-4 font-bold">OUT</th>

                                <th class="text-right py-3 px-4 font-bold">Closing</th>
                                <th class="text-right py-3 px-4 font-bold">Buy Price</th>
                                <th class="text-right py-3 px-4 font-bold">Value</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($rows as $r)
                                <tr class="border-b border-gray-200 hover:bg-gray-50">
                                    <td class="py-3 px-4 font-mono font-bold">{{ $loop->iteration }}</td>
                                    <td class="py-3 px-4 font-mono">{{ $r->sku }}</td>
                                    <td class="py-3 px-4 font-medium">{{ $r->name }}</td>
                                    <td class="py-3 px-4">
                                        {{ $r->unit_short ?? ($r->unit_name ?? '-') }}
                                    </td>

                                    <td class="py-3 px-4 text-right font-mono">
                                        {{ number_format((float)$r->opening_balance, 3) }}
                                    </td>

                                    <td class="py-3 px-4 text-right font-mono text-green-700">
                                        {{ number_format((float)$r->stock_in, 3) }}
                                    </td>

                                    <td class="py-3 px-4 text-right font-mono text-red-700">
                                        {{ number_format((float)$r->stock_out, 3) }}
                                    </td>

                                    <td class="py-3 px-4 text-right font-mono font-bold">
                                        {{ number_format((float)$r->closing_balance, 3) }}
                                    </td>

                                    <td class="py-3 px-4 text-right font-mono">
                                        {{ number_format((float)$r->buy_price, 2) }}
                                    </td>

                                    <td class="py-3 px-4 text-right font-mono font-bold">
                                        {{ number_format((float)$r->stock_value, 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="py-10 px-4 text-center text-gray-500">No data found</td>
                                </tr>
                            @endforelse
                        </tbody>

                        <tfoot class="bg-gray-50 border-t-2 border-gray-200">
                            <tr>
                                <td colspan="4" class="py-3 px-4 font-bold">Total</td>
                                <td class="py-3 px-4 text-right font-mono font-bold">
                                    {{ number_format($summary['total_opening'], 3) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold">
                                    {{ number_format($summary['total_in'], 3) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold">
                                    {{ number_format($summary['total_out'], 3) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold">
                                    {{ number_format($summary['total_closing'], 3) }}
                                </td>
                                <td class="py-3 px-4"></td>
                                <td class="py-3 px-4 text-right font-mono font-bold">
                                    {{ number_format($summary['total_value'], 2) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

            </div>
        </div>
    </div>
@endsection
