@forelse($orders as $order)
    @php
        $conversionRow = $converted->get($order->id);
        $customerName = trim(($order->customer?->f_name ?? '') . ' ' . ($order->customer?->l_name ?? '')) ?: ($order->customer?->name ?? 'Guest');
        $blocked = in_array($order->order_status, ['canceled','failed','refunded'], true);
    @endphp
    <tr class="border-b border-gray-100 hover:bg-gray-50">
        <td>{{ ($orders->currentPage()-1)*$orders->perPage()+$loop->iteration }}</td>
        <td class="px-4 py-3 font-black">#{{ $order->id }}</td>
        <td class="px-4 py-3">
            <div class="font-bold text-gray-900">{{ $customerName }}</div>
            <div class="text-xs text-gray-500">{{ $order->customer?->phone ?: '-' }}</div>
        </td>
        <td class="px-4 py-3">{{ $order->details_count }}</td>
        <td class="px-4 py-3 font-bold">{{ number_format((float)$order->order_amount, 2) }} {{ $order->currency_code }}</td>
        <td class="px-4 py-3">
            <span class="px-2 py-1 text-xs font-black border border-gray-200">{{ strtoupper($order->order_status) }}</span>
        </td>
        <td class="px-4 py-3">
            <div class="font-semibold">{{ strtoupper($order->payment_status) }}</div>
            <div class="text-xs text-gray-500">{{ $order->payment_method ?: '-' }}</div>
        </td>
        <td class="px-4 py-3 text-xs text-gray-500">{{ optional($order->created_at)->format('d M Y, h:i A') }}</td>
        <td class="px-4 py-3 text-right">
            @if($conversionRow)
                <a href="{{ $conversionRow['url'] }}" target="_blank"
                   class="inline-flex h-9 items-center px-3 border border-green-200 bg-green-50 text-green-800 font-bold">
                    {{ $conversionRow['label'] }}
                </a>
            @elseif($blocked)
                <span class="text-xs font-bold text-gray-400">Not convertible</span>
            @else
                <a href="{{ route($targetPosRoute ?? 'store-panel.pos.index', ['online_order_id' => $order->id]) }}"
                   class="inline-flex h-9 items-center px-3 bg-green-900 text-white font-black hover:bg-gray-900">
                    Convert to {{ $targetPosLabel ?? 'POS' }}
                </a>
            @endif
        </td>
    </tr>
@empty
    <tr><td colspan="9" class="px-4 py-10 text-center text-gray-500">No online orders found.</td></tr>
@endforelse
