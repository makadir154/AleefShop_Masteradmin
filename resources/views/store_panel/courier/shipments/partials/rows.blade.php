@forelse($items as $s)
    @php
        $status = $s->status ?? 'booked';

        $class = match ($status) {
            'delivered' => 'st-green',
            'cancelled', 'returned' => 'st-red',
            'in_transit', 'out_for_delivery', 'arrived', 'cargo_loaded', 'destination_received' => 'st-blue',
            default => 'st-warn',
        };

        $senderName = $s->sender_name ?? ($s->sender?->name ?? '-');
        $senderPhone = $s->sender_phone ?? ($s->sender?->phone ?? '-');

        $receiverName = $s->receiver_name ?? ($s->receiver?->name ?? '-');
        $receiverPhone = $s->receiver_phone ?? ($s->receiver?->phone ?? '-');

        $sl = ($items->currentPage() - 1) * $items->perPage() + $loop->iteration;
    @endphp

    <tr class="hover:bg-slate-50">
        <td class="px-4 py-3 text-center font-black">
            {{ $sl }}
        </td>

        <td class="px-4 py-3">
            <a href="{{ route('store-panel.courier.shipments.print', $s) }}"
               target="_blank"
               class="font-mono font-black text-[#107980] underline">
                {{ $s->tracking_no }}
            </a>

            <div class="text-xs text-slate-500 font-bold">
                {{ optional($s->booking_date)->format('Y-m-d') ?: '-' }}
                •
                {{ strtoupper($s->payment_type ?? '-') }}
            </div>
        </td>

        <td class="px-4 py-3">
            <div class="font-black">{{ $senderName }}</div>
            <div class="text-xs text-slate-500">{{ $senderPhone }}</div>
        </td>

        <td class="px-4 py-3">
            <div class="font-black">{{ $receiverName }}</div>
            <div class="text-xs text-slate-500">{{ $receiverPhone }}</div>
        </td>

        <td class="px-4 py-3">
            <div class="font-bold">
                {{ $s->pickupBranch?->code ?? '-' }}
                →
                {{ $s->destinationBranch?->code ?? '-' }}
            </div>

            <div class="text-xs text-slate-500">
                {{ $s->service?->name ?? '-' }}
            </div>
        </td>

        <td class="px-4 py-3">
            <span class="status {{ $class }}">
                {{ ucwords(str_replace('_', ' ', $status)) }}
            </span>

            <div class="text-xs text-slate-500 mt-1">
                Pay: {{ ucfirst($s->payment_status ?? 'unpaid') }}
            </div>
        </td>

        <td class="px-4 py-3 text-right font-mono font-black">
            {{ number_format((float) $s->total_charge, 2) }}
        </td>

        <td class="px-4 py-3 text-right font-mono font-black {{ (float) $s->due_amount > 0 ? 'text-red-600' : 'text-emerald-600' }}">
            {{ number_format((float) $s->due_amount, 2) }}
        </td>

        <td class="px-4 py-3 text-right">
            <div class="relative inline-block text-left" data-action-wrap>
                <button type="button"
                        class="c-btn !h-8"
                        data-action-toggle>
                    Actions ▼
                </button>

                <div class="action-menu" data-action-menu>
                    <a href="{{ route('store-panel.courier.shipments.edit', $s) }}"
                       class="block px-4 py-2 hover:bg-slate-50">
                        Edit Shipment
                    </a>

                    <button type="button"
                            class="block w-full text-left px-4 py-2 hover:bg-slate-50"
                            data-pay="{{ $s->id }}">
                        Receive Payment
                    </button>

                    <button type="button"
                            class="block w-full text-left px-4 py-2 hover:bg-slate-50"
                            data-status="{{ $s->id }}"
                            data-tracking="{{ $s->tracking_no }}"
                            data-current="{{ $status }}">
                        Change Status
                    </button>

                    @if (in_array($status, ['destination_received', 'arrived', 'out_for_delivery', 'receiver_hold']))
                        <a href="{{ route('store-panel.courier.delivery.complete.form', $s) }}"
                           class="block px-4 py-2 hover:bg-slate-50">
                            Customer Receive
                        </a>
                    @endif

                    @if ($status === 'delivered')
                        <a href="{{ route('store-panel.courier.delivery.receipt', $s) }}"
                           target="_blank"
                           class="block px-4 py-2 hover:bg-slate-50">
                            POD Receipt
                        </a>
                    @endif

                    <button type="button"
                            class="block w-full text-left px-4 py-2 hover:bg-slate-50"
                            data-inquiry="{{ $s->id }}"
                            data-tracking="{{ $s->tracking_no }}">
                        Inquiry
                    </button>

                    <a href="{{ route('store-panel.courier.shipments.print', $s) }}"
                       target="_blank"
                       class="block px-4 py-2 hover:bg-slate-50">
                        Print
                    </a>

                    <button type="button"
                            class="block w-full text-left px-4 py-2 text-red-600 hover:bg-red-50"
                            data-delete="{{ $s->id }}"
                            data-tracking="{{ $s->tracking_no }}">
                        Delete
                    </button>
                </div>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="9" class="px-4 py-8 text-center text-slate-500 font-bold">
            No shipments found.
        </td>
    </tr>
@endforelse
