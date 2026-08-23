@if (($q ?? collect())->count() === 0)
    <tr>
        <td colspan="9" class="px-4 py-10 text-center text-gray-500">
            No sale return found
        </td>
    </tr>
@else
    @foreach ($q as $r)
        @php
            $custName = $r->customer?->name ?: ($r->customer_id ? '#' . $r->customer_id : '-');
            $custPhone = $r->customer?->phone;
            $inv = $r->sale?->invoice_no ?: '-';
        @endphp

        <tr class="hover:bg-gray-50">
            <td class="px-4 py-3 font-mono font-bold">{{ $q->firstItem() + $loop->index }}</td>
            <td class="px-4 py-3">
                <div class="font-bold text-gray-900">{{ $r->return_no }}</div>
                <div class="text-xs text-gray-500">
                    {{ \Illuminate\Support\Carbon::parse($r->return_date)->format('Y-m-d') }}</div>
            </td>

            <td class="px-4 py-3">
                <div class="font-semibold text-gray-900">{{ $custName }}</div>
                @if ($custPhone)
                    <div class="text-xs text-gray-500">{{ $custPhone }}</div>
                @endif
            </td>

            <td class="px-4 py-3">
                <div class="font-semibold text-gray-900">{{ $inv }}</div>
            </td>

            <td class="px-4 py-3">
                <span class="inline-flex px-2 py-1 border border-gray-200 text-xs font-bold uppercase">
                    {{ $r->mode }}
                </span>
            </td>

            <td class="px-4 py-3">
                <span class="inline-flex px-2 py-1 border border-gray-200 text-xs font-bold uppercase">
                    {{ $r->status }}
                </span>
            </td>

            <td class="px-4 py-3 text-right">
                <div class="font-bold text-gray-900">{{ number_format((float) $r->total, 2) }}</div>
                @if ((float) $r->refund_amount > 0)
                    <div class="text-xs text-gray-500">Refund: {{ number_format((float) $r->refund_amount, 2) }}</div>
                @endif
                @if ((float) $r->adjustment_amount > 0)
                    <div class="text-xs text-gray-500">Adj: {{ number_format((float) $r->adjustment_amount, 2) }}</div>
                @endif
            </td>

            <td class="px-4 py-3">
                <div class="text-gray-900 font-semibold">{{ $r->user?->name ?? '-' }}</div>
            </td>

            <td class="px-4 py-3 text-right">
                <div class="flex justify-end gap-2">
                    <a target="_blank" href="{{ route('store-panel.sale_returns.print', $r->id) }}?autoprint=1"
                        class="inline-flex items-center justify-center h-9 px-3 border-2 border-gray-200 hover:bg-gray-50 font-medium">
                        Print
                    </a>

                    <button type="button" data-delete="1" data-id="{{ $r->id }}" data-no="{{ $r->return_no }}"
                        class="inline-flex items-center justify-center h-9 px-3 border-2 border-red-200 text-red-700 hover:bg-red-50 font-medium">
                        Delete
                    </button>
                </div>
            </td>
        </tr>
    @endforeach
@endif
