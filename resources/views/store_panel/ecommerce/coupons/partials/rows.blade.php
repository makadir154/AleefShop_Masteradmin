@forelse($items as $item)
@php
    $owned = (int) ($item->store_id ?? 0) === (int) \App\StorePanel\Helpers\storeConfigHelper::storeId();
    $typeLabel = in_array(strtolower((string) $item->discount_type), ['percent','percentage'], true) ? 'Percent' : 'Flat';
@endphp
<tr class="hover:bg-gray-50">
    <td class="p-3 font-mono font-bold">{{ $items->firstItem() + $loop->index }}</td>
    <td class="p-3">
        <div class="font-bold">{{ $item->code }}</div>
        <div class="text-xs text-gray-500">{{ $item->title }}</div>
        @unless($owned)
            <span class="mt-1 inline-flex rounded border border-slate-200 bg-slate-50 px-2 py-0.5 text-[10px] font-bold text-slate-500">GLOBAL / READ ONLY</span>
        @endunless
    </td>
    <td class="p-3 text-center">{{ $typeLabel }}</td>
    <td class="p-3 text-right font-mono font-bold">
        {{ number_format((float) $item->discount, 2) }}{{ $typeLabel === 'Percent' ? '%' : '' }}
    </td>
    <td class="p-3 text-xs">
        {{ $item->start_date?->format('Y-m-d') ?? '-' }} to {{ $item->expire_date?->format('Y-m-d') ?? '-' }}
        <div>Used: {{ (int) ($item->total_uses ?? 0) }}/{{ $item->limit ?? '∞' }}</div>
    </td>
    <td class="p-3 text-right">
        @if($owned)
            <button class="inline-flex h-9 w-9 items-center justify-center rounded border hover:bg-slate-50"
                data-edit data-id="{{ $item->id }}"
                data-title="{{ e($item->title) }}"
                data-code="{{ e($item->code) }}"
                data-discount_type="{{ $item->discount_type }}"
                data-discount="{{ $item->discount }}"
                data-min_purchase="{{ $item->min_purchase }}"
                data-max_discount="{{ $item->max_discount }}"
                data-limit="{{ $item->limit }}"
                data-start_date="{{ $item->start_date?->format('Y-m-d') }}"
                data-expire_date="{{ $item->expire_date?->format('Y-m-d') }}"
                data-coupon_type="{{ e($item->coupon_type ?? 'default') }}"
                data-status="{{ $item->status ? 1 : 0 }}"
                aria-label="Edit coupon" title="Edit coupon">✎</button>
            <button class="inline-flex h-9 w-9 items-center justify-center rounded border border-red-200 text-red-600 hover:bg-red-50"
                data-delete data-id="{{ $item->id }}" aria-label="Delete coupon" title="Delete coupon">🗑</button>
        @else
            <span class="text-xs font-bold text-slate-400">Managed by admin</span>
        @endif
    </td>
</tr>
@empty
<tr><td colspan="6" class="p-6 text-center text-gray-500">No coupon found.</td></tr>
@endforelse
