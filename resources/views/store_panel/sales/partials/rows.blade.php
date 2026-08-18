@forelse($items as $i => $s)
    @php
        $sl = ($items->currentPage() - 1) * $items->perPage() + ($i + 1);
        $date = $s->sale_date ? \Carbon\Carbon::parse($s->sale_date)->format('Y-m-d') : '-';
        $time = $s->created_at ? $s->created_at->format('h:i A') : '';
        $cust = $s->customer?->name ?? 'Walk-in';
        $mobile = $s->customer?->phone ?? '';

        $paid = round((float) ($s->paid_from_sale_payments ?? 0), 2);
        $allocatedDiscount = round((float) ($s->allocated_discount ?? 0), 2);
        $due  = max(0, round((float) $s->total - $paid - $allocatedDiscount, 2));
    @endphp

    <tr class="hover:bg-gray-50 align-top">
        <td class="px-4 py-3 font-mono font-bold text-gray-900">
            {{ $sl }}
        </td>

        <td class="px-4 py-3">
            <div class="font-mono font-bold text-gray-900">
                <a class="hover:underline" href="{{ route('store-panel.sales.print', $s) }}" target="_blank">
                    {{ $s->invoice_no }}
                </a>
            </div>
            <div class="text-xs text-gray-500 mt-1">
                <span class="font-semibold">Date:</span> {{ $date }}
                @if ($time)
                    <span class="mx-1">•</span>
                    <span class="font-semibold">Time:</span> {{ $time }}
                @endif
                <span class="mx-1">•</span>
                <span class="font-semibold">Items:</span> {{ $s->items->count() }}
            </div>
        </td>

        <td class="px-4 py-3">
            <div class="font-semibold text-gray-900">{{ $cust }}</div>
            @if ($mobile)
                <div class="text-xs text-gray-500 font-mono mt-1">{{ $mobile }}</div>
            @endif
        </td>

        <td class="px-4 py-3">
            @if ($s->payment_type === 'credit')
                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-bold bg-orange-100 text-orange-800">
                    Credit
                </span>
            @elseif($s->payment_type === 'mixed')
                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-bold bg-yellow-100 text-yellow-800">
                    Mixed
                </span>
            @else
                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-bold bg-green-100 text-green-800">
                    Cash
                </span>
            @endif
        </td>

        <td class="px-4 py-3">
            @if ($s->status === 'confirmed')
                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-bold bg-blue-100 text-blue-800">
                    Confirmed
                </span>
            @elseif($s->status === 'cancelled')
                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-bold bg-red-100 text-red-800">
                    Cancelled
                </span>
            @else
                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-bold bg-gray-100 text-gray-800">
                    Draft
                </span>
            @endif
        </td>

        {{-- Total --}}
        <td class="px-4 py-3 text-right font-mono font-bold">
            {{ number_format((float) $s->total, 2) }}
        </td>

        {{-- Paid from sale_payments --}}
        <td class="px-4 py-3 text-right font-mono font-bold text-green-700">
            {{ number_format($paid, 2) }}
        </td>

        {{-- Due = total - cash payments - allocated settlement discounts --}}
        <td class="px-4 py-3 text-right font-mono font-bold">
            <span class="{{ $due > 0 ? 'text-red-700' : 'text-green-700' }}">
                {{ number_format($due, 2) }}
            </span>
        </td>

        <td class="px-4 py-3">
            <div class="flex justify-end gap-2">
                <button
                    class="p-2 hover:bg-gray-100 rounded border border-gray-200"
                    title="View"
                    data-view
                    data-id="{{ $s->id }}">
                    👁
                </button>

                <a
                    class="p-2 hover:bg-gray-100 rounded border border-gray-200"
                    title="Print"
                    target="_blank"
                    href="{{ route('store-panel.sales.print', $s) }}">
                    🖨
                </a>

                @php
                    $canEdit = $s->payment_type === 'credit';
                @endphp

                @if ($canEdit)
                    <a
                        class="p-2 hover:bg-gray-100 rounded border border-gray-200"
                        title="Edit"
                        href="{{ route('store-panel.sales.edit', $s) }}">
                        ✎
                    </a>
                @else
                    <button
                        type="button"
                        class="p-2 rounded border border-gray-200 bg-gray-50 text-gray-400 cursor-not-allowed"
                        title="Only credit sales are editable"
                        disabled>
                        🔒
                    </button>
                @endif

                <button
                    class="p-2 text-red-700 hover:bg-red-50 rounded border border-red-200"
                    title="Delete"
                    data-delete
                    data-id="{{ $s->id }}"
                    data-inv="{{ e($s->invoice_no) }}">
                    🗑
                </button>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="9" class="px-4 py-10 text-center text-gray-500">No sales found.</td>
    </tr>
@endforelse