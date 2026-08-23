@forelse($items as $i => $order)
    @php
        $sl = ($items->currentPage() - 1) * $items->perPage() + ($i + 1);
        $date = $order->created_at ? $order->created_at->format('Y-m-d') : '-';
        $time = $order->created_at ? $order->created_at->format('h:i A') : '';
        $customer = $order->customer_name ?: 'Walk-in';
        $phone = $order->customer_phone ?: '';
        $table = $order->table?->name ?? '-';
        $waiter = $order->waiter?->full_name ?: '-';
        $due = max(0, (float) $order->due_amount);

        $statusClass = match ($order->status) {
            'paid' => 'bg-green-100 text-green-800',
            'cancelled' => 'bg-red-100 text-red-800',
            'ready' => 'bg-blue-100 text-blue-800',
            'preparing' => 'bg-yellow-100 text-yellow-800',
            'served' => 'bg-purple-100 text-purple-800',
            default => 'bg-gray-100 text-gray-800',
        };
    @endphp

    <tr class="hover:bg-gray-50 align-top">
        <td class="px-4 py-3 font-mono font-bold">{{ $sl }}</td>

        <td class="px-4 py-3">
            <a href="{{ route('store-panel.restaurant.orders.print', $order) }}" target="_blank"
                class="font-mono font-bold hover:underline">
                {{ $order->order_no }}
            </a>
            <div class="text-xs text-gray-500 mt-1">
                Date: {{ $date }}
                @if ($time)
                    • Time: {{ $time }}
                @endif
                • Items: {{ $order->items->count() }}
            </div>
        </td>

        <td class="px-4 py-3">
            <div class="font-semibold">{{ $customer }}</div>
            @if ($phone)
                <div class="text-xs text-gray-500 font-mono">{{ $phone }}</div>
            @endif
        </td>

        <td class="px-4 py-3 font-semibold">{{ $table }}</td>
        <td class="px-4 py-3">{{ $waiter }}</td>

        <td class="px-4 py-3">
            <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-bold {{ $statusClass }}">
                {{ strtoupper(str_replace('_', ' ', $order->status)) }}
            </span>
        </td>

        <td class="px-4 py-3 text-right font-mono font-bold">
            {{ number_format((float) $order->total, 2) }}
        </td>

        <td class="px-4 py-3 text-right font-mono font-bold text-green-700">
            {{ number_format((float) $order->paid_amount, 2) }}
            @if((float)($order->prepaid_amount ?? 0) > 0)<div class="text-[10px] text-teal-700 uppercase tracking-wide">Online prepaid</div>@endif
        </td>

        <td class="px-4 py-3 text-right font-mono font-bold">
            <span class="{{ $due > 0 ? 'text-red-700' : 'text-green-700' }}">
                {{ number_format($due, 2) }}
            </span>
        </td>

        <td class="px-4 py-3">
            <div class="flex justify-end gap-2">
                <a href="{{ route('store-panel.restaurant.orders.print', $order) }}" target="_blank"
                    class="p-2 hover:bg-gray-100 rounded border border-gray-200" title="Print">
                    🖨
                </a>

                @if ($order->status !== 'paid')
                    <button class="p-2 text-red-700 hover:bg-red-50 rounded border border-red-200" title="Cancel"
                        data-delete-order data-id="{{ $order->id }}" data-order="{{ e($order->order_no) }}">
                        🗑
                    </button>
                @else
                    <button class="p-2 rounded border border-gray-200 bg-gray-50 text-gray-400 cursor-not-allowed"
                        title="Paid order cannot be deleted" disabled>
                        🔒
                    </button>
                @endif
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="10" class="px-4 py-10 text-center text-gray-500">
            No restaurant orders found.
        </td>
    </tr>
@endforelse
