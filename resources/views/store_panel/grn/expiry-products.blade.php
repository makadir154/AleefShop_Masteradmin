@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-6 bg-slate-50/60">
        <div class="mx-auto space-y-5">
            <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-[0.18em] text-[#107980]">
                        <span class="h-2 w-2 rounded-full bg-[#107980]"></span>
                        Product Control
                    </div>
                    <h1 class="mt-1 text-2xl lg:text-3xl font-black tracking-tight text-slate-900">Batch & Expiry Products</h1>
                    <p class="mt-1 text-sm text-slate-500">Products are grouped here. Open a product to see every batch, lot, production date and expiry date.</p>
                </div>
                <a href="{{ route('store-panel.grn.index') }}"
                    class="inline-flex h-10 items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 text-sm font-bold text-slate-700 hover:border-[#107980] hover:text-[#107980]">
                    <i data-lucide="clipboard-list" class="h-4 w-4"></i>
                    GRN List
                </a>
            </div>

            <div class="grid grid-cols-2 xl:grid-cols-5 gap-3">
                <a href="{{ route('store-panel.batch-expiry-products.index') }}" class="rounded-xl border border-slate-200 bg-white p-4 hover:border-slate-300">
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Batch Products</p>
                    <p class="mt-1 text-2xl font-black text-slate-900">{{ number_format($totalBatchProducts) }}</p>
                </a>
                <a href="{{ route('store-panel.batch-expiry-products.index') }}" class="rounded-xl border border-slate-200 bg-white p-4 hover:border-slate-300">
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Tracked Batches</p>
                    <p class="mt-1 text-2xl font-black text-slate-900">{{ number_format($totalLiveBatches) }}</p>
                </a>
                <a href="{{ route('store-panel.batch-expiry-products.index', ['status' => 'expired', 'days' => $days]) }}" class="rounded-xl border border-rose-200 bg-white p-4 hover:border-rose-300">
                    <p class="text-xs font-bold uppercase tracking-wide text-rose-700">Expired</p>
                    <p class="mt-1 text-2xl font-black text-rose-900">{{ number_format($expirySummary['expired'] ?? 0) }}</p>
                </a>
                <a href="{{ route('store-panel.batch-expiry-products.index', ['status' => 'expiring', 'days' => $days]) }}" class="rounded-xl border border-amber-200 bg-white p-4 hover:border-amber-300">
                    <p class="text-xs font-bold uppercase tracking-wide text-amber-700">Expiring in {{ $days }} Days</p>
                    <p class="mt-1 text-2xl font-black text-amber-900">{{ number_format($expirySummary['expiring'] ?? 0) }}</p>
                </a>
                <a href="{{ route('store-panel.batch-expiry-products.index', ['status' => 'valid', 'days' => $days]) }}" class="rounded-xl border border-emerald-200 bg-white p-4 hover:border-emerald-300">
                    <p class="text-xs font-bold uppercase tracking-wide text-emerald-700">Valid</p>
                    <p class="mt-1 text-2xl font-black text-emerald-900">{{ number_format($expirySummary['valid'] ?? 0) }}</p>
                </a>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                <div class="border-b border-slate-200 p-4">
                    <form method="GET" action="{{ route('store-panel.batch-expiry-products.index') }}" class="grid grid-cols-1 lg:grid-cols-[1fr_190px_150px_auto] gap-2">
                        <div class="relative">
                            <i data-lucide="search" class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" name="q" value="{{ $search }}"
                                placeholder="Search product, SKU, barcode, batch or lot..."
                                class="h-10 w-full rounded-lg border border-slate-300 pl-9 pr-3 text-sm focus:border-[#107980] focus:outline-none">
                        </div>
                        <select name="status" class="h-10 rounded-lg border border-slate-300 px-3 text-sm focus:border-[#107980] focus:outline-none">
                            <option value="all" @selected($status === 'all')>All Status</option>
                            <option value="expired" @selected($status === 'expired')>Expired</option>
                            <option value="expiring" @selected($status === 'expiring')>Expiring Soon</option>
                            <option value="valid" @selected($status === 'valid')>Valid</option>
                            <option value="no_expiry" @selected($status === 'no_expiry')>No Expiry Date</option>
                        </select>
                        <select name="days" class="h-10 rounded-lg border border-slate-300 px-3 text-sm focus:border-[#107980] focus:outline-none">
                            @foreach ([7, 15, 30, 60, 90, 180] as $optionDays)
                                <option value="{{ $optionDays }}" @selected((int) $days === $optionDays)>{{ $optionDays }} days</option>
                            @endforeach
                        </select>
                        <button type="submit" class="h-10 rounded-lg bg-slate-900 px-5 text-sm font-bold text-white">Apply</button>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1000px] text-sm" data-no-auto-sl="1">
                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3 w-16 text-center">SL</th>
                                <th class="px-4 py-3">Product</th>
                                <th class="px-4 py-3">SKU / Barcode</th>
                                <th class="px-4 py-3 text-center">Batches</th>
                                <th class="px-4 py-3 text-right">Warehouse Stock</th>
                                <th class="px-4 py-3">Nearest Expiry</th>
                                <th class="px-4 py-3">Batch Status</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($products as $product)
                                @php
                                    $nearest = $product->nearest_expiry_date;
                                @endphp
                                <tr class="hover:bg-slate-50/60">
                                    <td class="px-4 py-4 text-center font-mono font-bold text-slate-500">{{ ($products->firstItem() ?? 1) + $loop->index }}</td>
                                    <td class="px-4 py-4 min-w-[260px]">
                                        <a href="{{ route('store-panel.batch-expiry-products.show', $product) }}" class="font-black text-slate-900 hover:text-[#107980]">
                                            {{ $product->name }}
                                        </a>
                                        @if ($product->product_code)
                                            <div class="mt-1 text-xs font-mono text-slate-400">{{ $product->product_code }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="font-mono text-xs font-bold text-slate-700">{{ $product->sku ?: '-' }}</div>
                                        <div class="mt-1 font-mono text-xs text-slate-400">{{ $product->barcode ?: '-' }}</div>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <span class="inline-flex min-w-8 justify-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-black text-slate-700">{{ $product->batch_count }}</span>
                                    </td>
                                    <td class="px-4 py-4 text-right font-mono font-black text-slate-800">{{ number_format((float) $product->warehouse_stock_qty, 3) }}</td>
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        @if ($nearest)
                                            <div class="font-bold text-slate-800">{{ $nearest->format('d M Y') }}</div>
                                            <div class="mt-1 text-xs text-slate-400">{{ $nearest->diffForHumans() }}</div>
                                        @else
                                            <span class="text-slate-400">No expiry date</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 min-w-[240px]">
                                        <div class="flex flex-wrap gap-1.5">
                                            @if ($product->expired_batch_count > 0)
                                                <span class="rounded-full bg-rose-100 px-2.5 py-1 text-xs font-bold text-rose-700">{{ $product->expired_batch_count }} expired</span>
                                            @endif
                                            @if ($product->expiring_batch_count > 0)
                                                <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-700">{{ $product->expiring_batch_count }} expiring</span>
                                            @endif
                                            @if ($product->valid_batch_count > 0)
                                                <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-700">{{ $product->valid_batch_count }} valid</span>
                                            @endif
                                            @if ($product->no_expiry_batch_count > 0)
                                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">{{ $product->no_expiry_batch_count }} no expiry</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-right whitespace-nowrap">
                                        <a href="{{ route('store-panel.batch-expiry-products.show', $product) }}"
                                            class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#107980] px-3 text-xs font-bold text-white hover:bg-[#0d696f]">
                                            View Batches
                                            <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-14 text-center">
                                        <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                            <i data-lucide="package-x" class="h-5 w-5"></i>
                                        </div>
                                        <p class="mt-3 font-bold text-slate-700">No batch products found</p>
                                        <p class="mt-1 text-sm text-slate-400">Create a GRN with batch information or change the filters.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($products->hasPages())
                    <div class="border-t border-slate-200 p-4">{{ $products->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
