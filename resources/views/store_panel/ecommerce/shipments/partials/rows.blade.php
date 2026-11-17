@forelse($items as $s)
    @php
        $displayStatus = \App\StorePanel\Services\EcommerceOrderWorkflowService::normalizeDeliveryStatus($s->delivery_status ?: $s->status);
        $badge = [
            'pending' => 'bg-gray-100 text-gray-700 border-gray-200',
            'assigned' => 'bg-cyan-50 text-cyan-700 border-cyan-200',
            'ready' => 'bg-blue-50 text-blue-700 border-blue-200',
            'out_for_delivery' => 'bg-amber-50 text-amber-700 border-amber-200',
            'delivered' => 'bg-green-50 text-green-700 border-green-200',
            'failed' => 'bg-red-50 text-red-700 border-red-200',
            'returned' => 'bg-purple-50 text-purple-700 border-purple-200',
        ][$displayStatus] ?? 'bg-gray-100 text-gray-700 border-gray-200';
    @endphp
    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3 font-mono font-bold">{{ $items->firstItem() + $loop->index }}</td>
        <td class="px-4 py-3 font-mono">
            <div class="font-bold">{{ $s->shipment_no }}</div>
            <div class="text-xs text-gray-500">
                {{ $s->created_at ? $s->created_at->format('Y-m-d') : '-' }}
            </div>
        </td>

        <td class="px-4 py-3">
            <div class="font-semibold font-mono">{{ $s->order_no ?? '-' }}</div>
            <div class="text-xs text-gray-500">{{ $s->customer_name ?? '-' }} {{ $s->customer_phone ? '• '.$s->customer_phone : '' }}</div>
            <div class="text-xs text-gray-500">Payment: {{ ucfirst($s->payment_status ?? '-') }}</div>
        </td>

        <td class="px-4 py-3">
            <div class="font-semibold">{{ $s->courier_name ?: '-' }}</div>
            @if ($s->tracking_no)
                <div class="text-xs text-gray-500 font-mono">Track: {{ $s->tracking_no }}</div>
            @endif
            @if ($s->shipped_date || $s->delivered_date)
                <div class="text-xs text-gray-500">
                    {{ $s->shipped_date ? 'Ship: '.\Carbon\Carbon::parse($s->shipped_date)->format('Y-m-d') : '' }}
                    {{ $s->delivered_date ? ' • Del: '.\Carbon\Carbon::parse($s->delivered_date)->format('Y-m-d') : '' }}
                </div>
            @endif
        </td>

        <td class="px-4 py-3">
            <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold border rounded-full {{ $badge }}">
                {{ \App\StorePanel\Services\EcommerceOrderWorkflowService::deliveryLabel($displayStatus) }}
            </span>
            <div class="text-xs text-gray-500 mt-1">Order: {{ ucfirst($s->order_delivery_status ?? '-') }}</div>
        </td>

        <td class="px-4 py-3 text-right font-mono font-bold">
            {{ number_format((float) $s->shipping_charge, 2) }}
        </td>

        <td class="px-4 py-3 text-right">
            <div class="flex justify-end gap-2">
                <button class="p-2 hover:bg-gray-100 rounded border border-gray-200"
                    data-print
                    data-print="{{ route('store-panel.ecommerce.shipments.print', $s->id) }}"
                    title="Print">🖨</button>

                <button class="p-2 hover:bg-gray-100 rounded border border-gray-200"
                    title="Edit"
                    data-edit
                    data-id="{{ $s->id }}"
                    data-order_id="{{ $s->order_id }}"
                    data-order_no="{{ e($s->order_no) }}"
                    data-customer_name="{{ e($s->customer_name) }}"
                    data-customer_phone="{{ e($s->customer_phone) }}"
                    data-order_total="{{ $s->order_total }}"
                    data-shipment_no="{{ e($s->shipment_no) }}"
                    data-courier_name="{{ e($s->courier_name) }}"
                    data-tracking_no="{{ e($s->tracking_no) }}"
                    data-shipping_charge="{{ $s->shipping_charge }}"
                    data-status="{{ $displayStatus }}"
                    data-shipped_date="{{ $s->shipped_date ? \Carbon\Carbon::parse($s->shipped_date)->format('Y-m-d') : '' }}"
                    data-delivered_date="{{ $s->delivered_date ? \Carbon\Carbon::parse($s->delivered_date)->format('Y-m-d') : '' }}"
                    data-note="{{ e($s->note) }}">✎</button>

                <button class="p-2 text-red-600 hover:bg-red-50 rounded border border-red-200"
                    title="Delete"
                    data-delete
                    data-id="{{ $s->id }}"
                    data-no="{{ e($s->shipment_no) }}">🗑</button>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="7" class="px-4 py-6 text-center text-gray-500">No shipments found.</td>
    </tr>
@endforelse
