@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div class="mx-auto space-y-6">
            @if (session('success'))
                <div class="border border-emerald-200 bg-emerald-50 text-emerald-700 px-4 py-3">{{ session('success') }}</div>
            @endif

            <div class="flex flex-col lg:flex-row justify-between items-start gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">{{ $grn->grn_no }}</h1>
                    <p class="text-gray-500">
                        Purchase {{ $grn->purchase?->po_number ?? '-' }}
                        · {{ $grn->supplier?->name ?? '-' }}
                        · {{ optional($grn->grn_date)->format('Y-m-d') }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('store-panel.grn.print', $grn) }}" target="_blank" rel="noopener"
                        class="h-10 px-4 inline-flex items-center gap-2 rounded-lg bg-[#107980] text-white font-bold hover:bg-[#0d696f]">
                        <i data-lucide="printer" class="h-4 w-4"></i>
                        Print GRN
                    </a>
                    <a href="{{ route('store-panel.grn.expiry-products') }}" class="h-10 px-4 inline-flex items-center border border-rose-300 text-rose-700 font-semibold">Expiry Products</a>
                    <a href="{{ route('store-panel.grn.index') }}" class="h-10 px-4 inline-flex items-center border font-semibold">Back</a>
                </div>
            </div>

            <div class="bg-white border border-gray-200 overflow-x-auto">
                <table class="min-w-[1050px] w-full text-sm" data-no-auto-sl="1">
                    <thead class="bg-gray-50 text-left">
                        <tr>
                            <th class="px-3 py-3">Product</th>
                            <th class="px-3 py-3">Qty</th>
                            <th class="px-3 py-3">Batch No</th>
                            <th class="px-3 py-3">Lot No</th>
                            <th class="px-3 py-3">Production Date</th>
                            <th class="px-3 py-3">Expiry Date</th>
                            <th class="px-3 py-3">Expiry Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($grn->items as $item)
                            @php
                                $expiry = $item->expiry_date?->copy()->startOfDay();
                                $isExpired = $expiry && $expiry->lt(today());
                                $isSoon = $expiry && ! $isExpired && $expiry->lte(today()->addDays(30));
                            @endphp
                            <tr class="border-t">
                                <td class="px-3 py-3">
                                    <div class="font-semibold">{{ $item->product?->name ?? 'Product' }}</div>
                                    @if ($item->variant?->name)
                                        <div class="text-xs text-teal-700 font-semibold">Variation: {{ $item->variant->name }}</div>
                                    @endif
                                    @if ($item->variant?->sku || $item->product?->sku)
                                        <div class="text-xs text-gray-500 font-mono">{{ $item->variant?->sku ?: $item->product?->sku }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-3 font-mono">{{ number_format((float) $item->qty, 3) }}</td>
                                <td class="px-3 py-3 font-mono">{{ $item->batch_no ?: '-' }}</td>
                                <td class="px-3 py-3 font-mono">{{ $item->lot_no ?: '-' }}</td>
                                <td class="px-3 py-3">{{ optional($item->mfg_date)->format('Y-m-d') ?: '-' }}</td>
                                <td class="px-3 py-3 font-semibold">{{ optional($item->expiry_date)->format('Y-m-d') ?: '-' }}</td>
                                <td class="px-3 py-3">
                                    @if (! $expiry)
                                        <span class="px-2 py-1 text-xs font-bold bg-gray-100 text-gray-600">No Expiry</span>
                                    @elseif ($isExpired)
                                        <span class="px-2 py-1 text-xs font-bold bg-rose-100 text-rose-700">Expired</span>
                                    @elseif ($isSoon)
                                        <span class="px-2 py-1 text-xs font-bold bg-amber-100 text-amber-700">Expiring Soon</span>
                                    @else
                                        <span class="px-2 py-1 text-xs font-bold bg-emerald-100 text-emerald-700">Valid</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($grn->notes)
                <div class="border border-gray-200 bg-white px-4 py-3">
                    <div class="text-xs uppercase tracking-wide font-bold text-gray-500">Notes</div>
                    <div class="mt-1 text-gray-800">{{ $grn->notes }}</div>
                </div>
            @endif
        </div>
    </div>
@endsection
