@forelse($items as $p)
    <tr class="hover:bg-gray-50">
        <td class="px-4 py-3 font-mono font-bold">{{ $items->firstItem() + $loop->index }}</td>
        <td class="px-4 py-3 font-mono">
            {{ $p->payment_date ? $p->payment_date->format('Y-m-d') : '-' }}
            <div class="text-xs text-gray-500 font-mono">{{ $p->payment_no }}</div>
        </td>

        <td class="px-4 py-3">
            <div class="font-semibold">{{ $p->sender?->name ?? '-' }}</div>
            <div class="text-xs text-gray-500">{{ $p->sender?->phone ?? '' }}</div>
        </td>

        <td class="px-4 py-3 font-mono">
            @if ($p->apply_mode === 'shipment' && $p->courier_shipment_id && $p->shipment)
                <a class="underline" target="_blank" href="{{ route('store-panel.courier.shipments.print', $p->shipment) }}">
                    {{ $p->shipment->tracking_no }}
                </a>
                <div class="text-xs text-gray-500">
                    {{ $p->shipment->booking_date ? $p->shipment->booking_date->format('Y-m-d') : '' }}
                </div>
            @else
                <div class="font-semibold text-gray-900">FIFO / Multiple</div>
                <div class="text-xs text-gray-500">Oldest due shipments first</div>
            @endif
        </td>

        <td class="px-4 py-3">
            <div class="font-semibold">{{ $p->account?->name ?? $p->payment_method ?? '-' }}</div>
            @if ($p->reference)
                <div class="text-xs text-gray-500">Ref: {{ $p->reference }}</div>
            @endif
            <div class="text-xs text-gray-500 uppercase">{{ $p->apply_mode ?? 'shipment' }}</div>
        </td>

        <td class="px-4 py-3 text-right font-mono font-bold">
            {{ number_format((float) $p->amount, 2) }}
        </td>

        <td class="px-4 py-3 text-right font-mono font-bold">
            {{ number_format((float) $p->discount, 2) }}
        </td>

        <td class="px-4 py-3 text-right">
            <div class="flex justify-end gap-2">
                <button class="p-2 hover:bg-gray-100 rounded border border-gray-200" data-print
                    data-print="{{ route('store-panel.courier.payments.print', $p) }}" title="Print">🖨</button>

                <button class="p-2 hover:bg-gray-100 rounded border border-gray-200"
                    title="Edit"
                    data-edit
                    data-id="{{ $p->id }}"
                    data-sender_id="{{ $p->sender_id }}"
                    data-courier_shipment_id="{{ $p->courier_shipment_id }}"
                    data-apply_mode="{{ $p->apply_mode }}"
                    data-date="{{ $p->payment_date ? $p->payment_date->format('Y-m-d') : '' }}"
                    data-amount="{{ $p->amount }}"
                    data-discount="{{ $p->discount }}"
                    data-account_id="{{ $p->account_id }}"
                    data-reference="{{ e($p->reference) }}"
                    data-notes="{{ e($p->notes) }}">✎</button>

                <button class="p-2 text-red-600 hover:bg-red-50 rounded border border-red-200"
                    title="Delete"
                    data-delete
                    data-id="{{ $p->id }}"
                    data-no="{{ e($p->payment_no) }}">🗑</button>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="8" class="px-4 py-6 text-center text-gray-500">No courier payments found.</td>
    </tr>
@endforelse
