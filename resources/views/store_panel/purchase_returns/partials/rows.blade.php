@forelse($items as $key => $r)
    @php
        $editable = $r->status === 'draft';
    @endphp
    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3">{{ $items->firstItem() + $key }}</td>

        <td class="px-4 py-3">
            <div class="font-mono font-semibold">
                <a href="{{ route('store-panel.purchase_returns.print', $r) }}" target="_blank" class="hover:underline">
                    {{ $r->return_no }}
                </a>
            </div>
            <div class="text-xs text-gray-500">
                ID: <span class="font-mono">{{ $r->id }}</span>
                @if (!empty($r->returned_at))
                    • Returned: <span
                        class="font-mono">{{ \Carbon\Carbon::parse($r->returned_at)->format('Y-m-d') }}</span>
                @endif
            </div>
            @if ($r->purchase_id)
                <div class="text-xs text-gray-500 mt-1">
                    PO: <span class="font-mono font-semibold">{{ $r->purchase?->po_number ?? '-' }}</span>
                </div>
            @endif
            @if (!$editable)
                <div
                    class="mt-1 text-[11px] inline-flex items-center px-2 py-0.5 border-2 border-gray-200 bg-gray-50 font-bold text-gray-700">
                    Locked ({{ strtoupper($r->status) }})
                </div>
            @endif
        </td>

        <td class="px-4 py-3">
            <div class="font-medium">{{ \Carbon\Carbon::parse($r->return_date)->format('Y-m-d') }}</div>
            <div class="text-xs text-gray-500">{{ $r->created_at?->format('h:i A') }}</div>
        </td>

        <td class="px-4 py-3">
            <div class="font-semibold text-gray-900">{{ $r->supplier?->name ?? '-' }}</div>
            <div class="text-xs text-gray-500 font-mono">{{ $r->supplier?->phone ?? '' }}</div>
        </td>

        <td class="px-4 py-3">
            @if ($r->return_type === 'by_purchase')
                <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold bg-indigo-100 text-indigo-800">By
                    Purchase</span>
            @else
                <span
                    class="inline-flex items-center px-2.5 py-1 text-xs font-bold bg-slate-100 text-slate-800">Direct</span>
            @endif
        </td>

        <td class="px-4 py-3">
            <span
                class="inline-flex items-center px-2.5 py-0.5 text-xs font-semibold border-2 border-gray-200 bg-white">
                {{ $r->items_count ?? $r->items()->count() }} item(s)
            </span>
        </td>

        <td class="px-4 py-3">
            @if ($r->status === 'returned')
                <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold bg-green-100 text-green-800">✅
                    Returned</span>
            @elseif($r->status === 'cancelled')
                <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold bg-red-100 text-red-800">⛔
                    Cancelled</span>
            @else
                <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold bg-yellow-100 text-yellow-800">⏳
                    Draft</span>
            @endif
        </td>

        <td class="px-4 py-3">
            <div class="text-xs text-gray-600">{{ \Illuminate\Support\Str::limit((string) $r->notes, 42) }}</div>
        </td>

        <td class="px-4 py-3 text-right font-mono font-extrabold">
            {{ number_format((float) $r->total, 2) }}
        </td>

        <td class="px-4 py-3 text-right">
            <div class="flex justify-end gap-2">
                <a target="_blank" href="{{ route('store-panel.purchase_returns.print', $r) }}"
                    class="p-2 hover:bg-gray-100 border-2 border-transparent hover:border-gray-200"
                    title="Print">👁</a>

                {{-- If later you add edit screen, show here only draft --}}
                {{-- @if ($editable) <a href="..." ...>✎</a> @endif --}}

                <button class="p-2 text-red-600 hover:bg-red-50 border-2 border-transparent hover:border-red-200"
                    data-delete data-id="{{ $r->id }}" data-no="{{ e($r->return_no) }}"
                    title="Delete">🗑</button>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="10" class="px-4 py-10 text-center text-gray-500">No returns found.</td>
    </tr>
@endforelse
