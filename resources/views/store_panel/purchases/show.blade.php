@extends('store-panel::layouts.app')

@section('content')
    @php
        $items = $purchase->items ?? collect();
        $status = strtolower((string) ($purchase->status ?? 'draft'));
        $statusLabel = $status === 'pending' ? 'Draft' : ucfirst($status);
        $statusClasses = match ($status) {
            'received' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'ordered' => 'bg-blue-50 text-blue-700 border-blue-200',
            'cancelled' => 'bg-rose-50 text-rose-700 border-rose-200',
            default => 'bg-amber-50 text-amber-700 border-amber-200',
        };
        $subtotal = (float) ($purchase->subtotal ?? 0);
        $discount = (float) ($purchase->discount ?? 0);
        $vat = (float) ($purchase->vat ?? 0);
        $shipping = (float) ($purchase->shipping_cost ?? 0);
        $other = (float) ($purchase->other_cost ?? 0);
        $grandTotal = (float) ($purchase->effective_total ?? $purchase->total ?? 0);
        $canEdit = $status !== 'cancelled';
        $grnEnabled = \App\StorePanel\Helpers\storeConfigHelper::grnEnabled();
    @endphp

    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <div class="mb-2 flex flex-wrap items-center gap-2 text-sm text-gray-500">
                        <a href="{{ route('store-panel.purchases.index') }}" class="hover:text-gray-900">Purchases</a>
                        <span>/</span>
                        <span class="text-gray-700">Purchase Details</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <h1 class="text-2xl font-bold tracking-tight text-gray-900 lg:text-3xl">{{ $purchase->po_number }}</h1>
                        <span class="inline-flex items-center border px-3 py-1 text-xs font-semibold {{ $statusClasses }}">{{ $statusLabel }}</span>
                    </div>
                    <p class="mt-1 text-sm text-gray-500">Purchase order details, supplier information and item breakdown.</p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('store-panel.purchases.index') }}"
                        class="inline-flex h-10 items-center justify-center border border-gray-300 bg-white px-4 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                        Back to Purchases
                    </a>
                    @if ($canEdit)
                        <a href="{{ route('store-panel.purchase.pos', ['po_number' => $purchase->po_number]) }}"
                            class="inline-flex h-10 items-center justify-center border border-blue-300 bg-white px-4 text-sm font-semibold text-blue-700 hover:bg-blue-50">
                            Edit Purchase
                        </a>
                    @endif
                    @if ($grnEnabled && !in_array($status, ['received', 'cancelled'], true))
                        <a href="{{ route('store-panel.grn.create', ['purchase_id' => $purchase->id]) }}"
                            class="inline-flex h-10 items-center justify-center border border-emerald-700 bg-emerald-700 px-4 text-sm font-semibold text-white hover:bg-emerald-800">
                            Create GRN
                        </a>
                    @endif
                    <a href="{{ route('store-panel.purchases.print', $purchase) }}" target="_blank"
                        class="inline-flex h-10 items-center justify-center border border-gray-900 bg-gray-900 px-4 text-sm font-semibold text-white hover:bg-gray-700">
                        <svg class="mr-2 h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
                        Print Invoice
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div class="border border-gray-200 bg-white p-4">
                    <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Purchase Date</div>
                    <div class="mt-2 text-lg font-semibold text-gray-900">{{ optional($purchase->purchase_date)->format('d M Y') ?? '—' }}</div>
                </div>
                <div class="border border-gray-200 bg-white p-4">
                    <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Supplier</div>
                    <div class="mt-2 truncate text-lg font-semibold text-gray-900">{{ $purchase->supplier?->name ?? '—' }}</div>
                    <div class="mt-1 text-xs text-gray-500">{{ $purchase->supplier?->phone ?? 'Supplier details unavailable' }}</div>
                </div>
                <div class="border border-gray-200 bg-white p-4">
                    <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Warehouse</div>
                    <div class="mt-2 text-lg font-semibold text-gray-900">{{ $purchase->warehouse?->name ?? '—' }}</div>
                </div>
                <div class="border border-gray-200 bg-white p-4">
                    <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Grand Total</div>
                    <div class="mt-2 text-xl font-bold text-gray-900">@storeCurrency(){{ number_format($grandTotal, 2) }}</div>
                    <div class="mt-1 text-xs text-gray-500">{{ $items->count() }} line item(s)</div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
                <section class="overflow-hidden border border-gray-200 bg-white xl:col-span-2">
                    <div class="flex flex-col gap-1 border-b border-gray-200 px-4 py-4 sm:flex-row sm:items-center sm:justify-between lg:px-6">
                        <div>
                            <h2 class="font-semibold text-gray-900">Purchased Items</h2>
                            <p class="text-xs text-gray-500">Products and variation details included in this purchase.</p>
                        </div>
                        <div class="text-sm text-gray-500">{{ $items->count() }} item(s)</div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[760px] text-sm">
                            <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Product / Variation</th>
                                    <th class="px-4 py-3 font-semibold">Unit</th>
                                    <th class="px-4 py-3 text-right font-semibold">Quantity</th>
                                    <th class="px-4 py-3 text-right font-semibold">Unit Cost</th>
                                    <th class="px-4 py-3 text-right font-semibold">Line Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($items as $item)
                                    @php
                                        $variant = $item->variant ?? null;
                                        $product = $item->product;
                                        $sku = $variant?->sku ?: ($product?->sku ?? $product?->product_code ?? '');
                                        $lineTotal = $item->line_total !== null
                                            ? (float) $item->line_total
                                            : ((float) $item->qty * (float) $item->unit_cost);
                                        $unitLabel = $item->unit?->unit ?? $item->unit?->short_name ?? $item->unit?->name ?? '—';
                                    @endphp
                                    <tr class="align-top hover:bg-gray-50/70">
                                        <td class="px-4 py-4">
                                            <div class="font-medium text-gray-900">{{ $product?->name ?? 'Product unavailable' }}</div>
                                            @if ($variant?->name)
                                                <div class="mt-1 inline-flex border border-violet-200 bg-violet-50 px-2 py-0.5 text-xs font-medium text-violet-700">{{ $variant->name }}</div>
                                            @endif
                                            @if ($sku || $product?->barcode || $product?->product_code)
                                                <div class="mt-1 text-xs text-gray-500">
                                                    @if ($sku) SKU: {{ $sku }} @endif
                                                    @if ($product?->barcode) <span class="ml-2">Barcode: {{ $product->barcode }}</span> @endif
                                                    @if ($product?->product_code) <span class="ml-2">Code: {{ $product->product_code }}</span> @endif
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 text-gray-600">{{ $unitLabel }}</td>
                                        <td class="px-4 py-4 text-right font-mono text-gray-800">{{ number_format((float) $item->qty, 3) }}</td>
                                        <td class="px-4 py-4 text-right font-mono text-gray-800">@storeCurrency(){{ number_format((float) $item->unit_cost, 2) }}</td>
                                        <td class="px-4 py-4 text-right font-mono font-semibold text-gray-900">@storeCurrency(){{ number_format($lineTotal, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-4 py-10 text-center text-gray-500">No purchase items found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <aside class="space-y-6">
                    <section class="border border-gray-200 bg-white">
                        <div class="border-b border-gray-200 px-4 py-4">
                            <h2 class="font-semibold text-gray-900">Purchase Summary</h2>
                        </div>
                        <div class="space-y-3 p-4">
                            <div class="flex items-center justify-between gap-3 text-sm"><span class="text-gray-500">Subtotal</span><span class="font-mono text-gray-900">@storeCurrency(){{ number_format($subtotal, 2) }}</span></div>
                            <div class="flex items-center justify-between gap-3 text-sm"><span class="text-gray-500">Discount</span><span class="font-mono text-gray-900">− @storeCurrency(){{ number_format($discount, 2) }}</span></div>
                            <div class="flex items-center justify-between gap-3 text-sm"><span class="text-gray-500">VAT</span><span class="font-mono text-gray-900">@storeCurrency(){{ number_format($vat, 2) }}</span></div>
                            <div class="flex items-center justify-between gap-3 text-sm"><span class="text-gray-500">Shipping Cost</span><span class="font-mono text-gray-900">@storeCurrency(){{ number_format($shipping, 2) }}</span></div>
                            <div class="flex items-center justify-between gap-3 text-sm"><span class="text-gray-500">Other Cost</span><span class="font-mono text-gray-900">@storeCurrency(){{ number_format($other, 2) }}</span></div>
                            <div class="border-t border-gray-200 pt-3">
                                <div class="flex items-center justify-between gap-3"><span class="font-semibold text-gray-900">Grand Total</span><span class="font-mono text-lg font-bold text-gray-900">@storeCurrency(){{ number_format($grandTotal, 2) }}</span></div>
                            </div>
                        </div>
                    </section>

                    <section class="border border-gray-200 bg-white">
                        <div class="border-b border-gray-200 px-4 py-4"><h2 class="font-semibold text-gray-900">Supplier Details</h2></div>
                        <div class="space-y-2 p-4 text-sm">
                            <div class="font-semibold text-gray-900">{{ $purchase->supplier?->name ?? '—' }}</div>
                            @if ($purchase->supplier?->code)<div class="text-gray-500">Code: {{ $purchase->supplier->code }}</div>@endif
                            @if ($purchase->supplier?->phone)<div class="text-gray-500">Phone: {{ $purchase->supplier->phone }}</div>@endif
                            @if ($purchase->supplier?->email)<div class="break-all text-gray-500">Email: {{ $purchase->supplier->email }}</div>@endif
                            @if ($purchase->supplier?->address)<div class="text-gray-500">{{ $purchase->supplier->address }}</div>@endif
                        </div>
                    </section>

                    <section class="border border-gray-200 bg-white">
                        <div class="border-b border-gray-200 px-4 py-4"><h2 class="font-semibold text-gray-900">Purchase Information</h2></div>
                        <dl class="space-y-3 p-4 text-sm">
                            <div class="flex justify-between gap-3"><dt class="text-gray-500">PO Number</dt><dd class="font-mono font-medium text-gray-900">{{ $purchase->po_number }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-gray-500">Created By</dt><dd class="text-right font-medium text-gray-900">{{ $purchase->user?->name ?? '—' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-gray-500">Created At</dt><dd class="text-right text-gray-700">{{ optional($purchase->created_at)->format('d M Y, h:i A') ?? '—' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-gray-500">Received At</dt><dd class="text-right text-gray-700">{{ optional($purchase->received_at)->format('d M Y, h:i A') ?? '—' }}</dd></div>
                            @if ($purchase->reference_no)
                                <div class="flex justify-between gap-3"><dt class="text-gray-500">Reference</dt><dd class="text-right text-gray-700">{{ $purchase->reference_no }}</dd></div>
                            @endif
                        </dl>
                    </section>
                </aside>
            </div>

            @if ($purchase->notes)
                <section class="border border-gray-200 bg-white">
                    <div class="border-b border-gray-200 px-4 py-3"><h2 class="font-semibold text-gray-900">Purchase Notes</h2></div>
                    <div class="whitespace-pre-line px-4 py-4 text-sm text-gray-700">{{ $purchase->notes }}</div>
                </section>
            @endif
        </div>
    </div>
@endsection
