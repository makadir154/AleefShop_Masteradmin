@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-6 bg-slate-50/60">
        <div class="mx-auto space-y-5">
            <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
                <div>
                    <a href="{{ route('store-panel.batch-expiry-products.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#107980] hover:underline">
                        <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
                        Batch & Expiry Products
                    </a>
                    <h1 class="mt-2 text-2xl lg:text-3xl font-black tracking-tight text-slate-900">{{ $product->name }}</h1>
                    <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-500">
                        <span>SKU: <strong class="font-mono text-slate-700">{{ $product->sku ?: '-' }}</strong></span>
                        <span>Barcode: <strong class="font-mono text-slate-700">{{ $product->barcode ?: '-' }}</strong></span>
                        @if ($product->product_code)
                            <span>Code: <strong class="font-mono text-slate-700">{{ $product->product_code }}</strong></span>
                        @endif
                    </div>
                </div>
                <a href="{{ route('store-panel.grn.index', ['q' => $product->sku ?: $product->name]) }}"
                    class="inline-flex h-10 items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 text-sm font-bold text-slate-700 hover:border-[#107980] hover:text-[#107980]">
                    <i data-lucide="clipboard-list" class="h-4 w-4"></i>
                    Related GRNs
                </a>
            </div>

            <div class="grid grid-cols-2 xl:grid-cols-5 gap-3">
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Current Stock</p>
                    <p class="mt-1 text-2xl font-black text-slate-900">{{ number_format($warehouseStock, 3) }}</p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Total Batches</p>
                    <p class="mt-1 text-2xl font-black text-slate-900">{{ number_format($summary['total']) }}</p>
                </div>
                <div class="rounded-xl border border-rose-200 bg-rose-50/70 p-4">
                    <p class="text-xs font-bold uppercase tracking-wide text-rose-700">Expired</p>
                    <p class="mt-1 text-2xl font-black text-rose-900">{{ number_format($summary['expired']) }}</p>
                </div>
                <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-4">
                    <p class="text-xs font-bold uppercase tracking-wide text-amber-700">Expiring in {{ $days }} Days</p>
                    <p class="mt-1 text-2xl font-black text-amber-900">{{ number_format($summary['expiring']) }}</p>
                </div>
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4">
                    <p class="text-xs font-bold uppercase tracking-wide text-emerald-700">Valid</p>
                    <p class="mt-1 text-2xl font-black text-emerald-900">{{ number_format($summary['valid']) }}</p>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                <div class="border-b border-slate-200 p-4">
                    <h2 class="font-black text-slate-900">Batch Details</h2>
                    <p class="mt-1 text-xs text-slate-500">Batch number, lot number, production date and expiry date for this product.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1200px] text-sm" data-no-auto-sl="1">
                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Warehouse</th>
                                <th class="px-4 py-3">Variant</th>
                                <th class="px-4 py-3">Batch No</th>
                                <th class="px-4 py-3">Lot No</th>
                                <th class="px-4 py-3">Production Date</th>
                                <th class="px-4 py-3">Expiry Date</th>
                                <th class="px-4 py-3">Expiry Status</th>
                                <th class="px-4 py-3 text-right">Batch Qty</th>
                                <th class="px-4 py-3 text-right">Warehouse Stock</th>
                                <th class="px-4 py-3 text-right">Available Stock</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($batches as $batch)
                                @php
                                    $expiry = $batch->expiry_date?->copy()->startOfDay();
                                    $daysDifference = $expiry ? today()->diffInDays($expiry, false) : null;
                                @endphp
                                <tr class="hover:bg-slate-50/60">
                                    <td class="px-4 py-4 font-semibold text-slate-800">{{ $batch->warehouse?->name ?? '-' }}</td>
                                    <td class="px-4 py-4">
                                        @if ($batch->variant)
                                            <div class="font-semibold text-slate-800">{{ $batch->variant->name }}</div>
                                            <div class="mt-1 text-xs font-mono text-slate-400">{{ $batch->variant->sku ?: '-' }}</div>
                                        @else
                                            <span class="text-slate-400">Default</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 font-mono font-bold text-slate-800">{{ $batch->batch_no ?: '-' }}</td>
                                    <td class="px-4 py-4 font-mono text-slate-700">{{ $batch->lot_no ?: '-' }}</td>
                                    <td class="px-4 py-4 whitespace-nowrap font-medium text-slate-700">{{ optional($batch->mfg_date)->format('d M Y') ?: '-' }}</td>
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <div class="font-bold text-slate-800">{{ optional($batch->expiry_date)->format('d M Y') ?: '-' }}</div>
                                        @if ($daysDifference !== null)
                                            <div class="mt-1 text-xs {{ $daysDifference < 0 ? 'text-rose-600' : ($daysDifference <= $days ? 'text-amber-600' : 'text-slate-400') }}">
                                                @if ($daysDifference < 0)
                                                    {{ abs($daysDifference) }} day{{ abs($daysDifference) === 1 ? '' : 's' }} overdue
                                                @elseif ($daysDifference === 0)
                                                    Expires today
                                                @else
                                                    {{ $daysDifference }} day{{ $daysDifference === 1 ? '' : 's' }} left
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        @if ($batch->expiry_status_label === 'Expired')
                                            <span class="rounded-full bg-rose-100 px-2.5 py-1 text-xs font-bold text-rose-700">Expired</span>
                                        @elseif ($batch->expiry_status_label === 'Expiring Soon')
                                            <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-700">Expiring Soon</span>
                                        @elseif ($batch->expiry_status_label === 'Valid')
                                            <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-700">Valid</span>
                                        @else
                                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">No Expiry</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-right font-mono font-bold text-slate-800">{{ number_format((float) $batch->qty, 3) }}</td>
                                    <td class="px-4 py-4 text-right font-mono font-bold text-slate-800">{{ number_format((float) $batch->warehouse_stock_qty, 3) }}</td>
                                    <td class="px-4 py-4 text-right font-mono font-bold text-[#107980]">{{ number_format((float) $batch->warehouse_available_qty, 3) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="px-4 py-14 text-center">
                                        <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                            <i data-lucide="package-x" class="h-5 w-5"></i>
                                        </div>
                                        <p class="mt-3 font-bold text-slate-700">No batch details found</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($batches->hasPages())
                    <div class="border-t border-slate-200 p-4">{{ $batches->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
