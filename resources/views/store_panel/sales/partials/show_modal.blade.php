@php
    $cust = $sale->customer?->name ?? 'Walk-in';
@endphp

<div class="grid grid-cols-12 gap-3">
    <div class="col-span-12 md:col-span-5 border-2 border-gray-200 bg-gray-50 p-4">
        <div class="text-sm text-gray-500">Invoice</div>
        <div class="font-mono font-black text-xl">{{ $sale->invoice_no }}</div>

        <div class="mt-3 text-sm text-gray-500">Date</div>
        <div class="font-semibold">{{ optional($sale->sale_date)->format('Y-m-d') ?? $sale->sale_date }}</div>

        <div class="mt-3 text-sm text-gray-500">Customer</div>
        <div class="font-semibold">{{ $cust }}</div>
        @if ($sale->customer?->phone)
            <div class="text-xs text-gray-500 font-mono mt-1">{{ $sale->customer->phone }}</div>
        @endif

        <div class="mt-3 text-sm text-gray-500">Payment</div>
        <div class="font-semibold uppercase">{{ $sale->payment_type }}</div>

        <div class="mt-3 text-sm text-gray-500">Status</div>
        <div class="font-semibold uppercase">{{ $sale->status }}</div>

        @if ($sale->remark)
            <div class="mt-3 text-sm text-gray-500">Remark</div>
            <div class="text-sm text-gray-900">{{ $sale->remark }}</div>
        @endif

        <div class="mt-4 flex gap-2">
            <a target="_blank" href="{{ route('store-panel.sales.print', $sale) }}"
                class="h-10 px-4 inline-flex items-center justify-center bg-green-900 text-white font-semibold hover:bg-gray-800">
                Print
            </a>
        </div>
    </div>

    <div class="col-span-12 md:col-span-7 border-2 border-gray-200 bg-white">
        <div class="p-4 border-b border-gray-200 flex items-center justify-between">
            <div class="font-bold">Items</div>
            <div class="text-xs text-gray-500">Total items: {{ $sale->items->count() }}</div>
        </div>

        <div class="p-4 overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="px-3 py-2 text-left font-bold">Product</th>
                        <th class="px-3 py-2 text-right font-bold">Qty</th>
                        <th class="px-3 py-2 text-right font-bold">Price</th>
                        <th class="px-3 py-2 text-right font-bold">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($sale->items as $it)
                        <tr>
                            <td class="px-3 py-2">
                                <div class="font-semibold text-gray-900">{{ $it->product?->name ?? 'Item' }}</div>
                                <div class="text-xs text-gray-500 font-mono">
                                    {{ $it->product?->sku ?? '-' }}
                                    @if ($it->unit?->short_name)
                                        • {{ $it->unit->short_name }}
                                    @endif
                                </div>
                            </td>
                            <td class="px-3 py-2 text-right font-mono">{{ number_format((float) $it->qty, 3) }}</td>
                            <td class="px-3 py-2 text-right font-mono">{{ number_format((float) $it->unit_price, 2) }}
                            </td>
                            <td class="px-3 py-2 text-right font-mono font-bold">
                                {{ number_format((float) $it->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="border-t border-gray-200 mt-4 pt-4 grid gap-1 text-sm">
                <div class="flex justify-between">
                    <span class="text-gray-600">Subtotal</span>
                    <span class="font-mono font-bold">{{ number_format((float) $sale->subtotal, 2) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Total</span>
                    <span class="font-mono font-black">{{ number_format((float) $sale->total, 2) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Paid</span>
                    <span class="font-mono font-bold">{{ number_format((float) $sale->paid_amount, 2) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Due</span>
                    <span class="font-mono font-bold">{{ number_format((float) $sale->due_amount, 2) }}</span>
                </div>
            </div>
        </div>
    </div>
</div>
