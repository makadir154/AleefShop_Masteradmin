@php
    $fmt = fn($n) => number_format((float) ($n ?? 0), 2);
    $deliveryMenById = $deliveryMen->keyBy('id');
    $badge = function ($status) {
        return match ($status) {
            'pending' => 'bg-slate-100 text-slate-700 border-slate-200',
            'ready' => 'bg-blue-50 text-blue-700 border-blue-100',
            'out_for_delivery' => 'bg-indigo-50 text-indigo-700 border-indigo-100',
            'delivered' => 'bg-emerald-50 text-emerald-700 border-emerald-100',
            'failed' => 'bg-red-50 text-red-700 border-red-100',
            'returned' => 'bg-orange-50 text-orange-700 border-orange-100',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    };
@endphp

@forelse ($items as $order)
    @php
        $assignedId = $order->delivery_man_id ?? ($order->assigned_delivery_man_id ?? null);
        $dm = $assignedId ? $deliveryMenById->get($assignedId) : null;
        $dmName = $dm ? trim(($dm->f_name ?? '') . ' ' . ($dm->l_name ?? '')) : '';
        $dmName = $dmName !== '' ? $dmName : ($dm ? 'Delivery Man #' . $dm->id : 'Not assigned');
        $deliveryStatus = $order->delivery_status ?? 'pending';
        $trackingNo = $order->tracking_no ?? '';
        $note = $order->delivery_note ?? '';
    @endphp

    <tr class="border-b border-slate-100 hover:bg-slate-50">
        <td class="p-2 font-mono font-black">{{ $items->firstItem() + $loop->index }}</td>
        <td class="p-2 align-top">
            <div class="font-black text-slate-900">{{ $order->order_no ?? ('#' . $order->id) }}</div>
            <div class="mt-0.5 text-[11px] font-semibold text-slate-500">
                {{ optional($order->order_date)->format('Y-m-d') ?: ($order->created_at ? $order->created_at->format('Y-m-d') : '-') }}
            </div>
        </td>

        <td class="p-2 align-top">
            <div class="font-bold text-slate-900">{{ $order->customer_name ?? '-' }}</div>
            <div class="mt-0.5 text-[11px] font-semibold text-slate-500">{{ $order->customer_phone ?? '-' }}</div>
        </td>

        <td class="p-2 text-right align-top font-mono font-bold text-slate-900">
            {{ $fmt($order->total ?? 0) }}
            <div class="mt-0.5 text-[11px] font-sans font-semibold text-slate-500">
                Due: {{ $fmt($order->due_amount ?? 0) }}
            </div>
        </td>

        <td class="p-2 text-center align-top">
            <span class="inline-flex rounded-full border px-2 py-1 text-[11px] font-black {{ $badge($deliveryStatus) }}">
                {{ ucwords(str_replace('_', ' ', $deliveryStatus)) }}
            </span>
        </td>

        <td class="p-2 align-top">
            <div class="font-bold text-slate-900">{{ $dmName }}</div>
            <div class="mt-0.5 text-[11px] font-semibold text-slate-500">{{ $dm->phone ?? '' }}</div>
        </td>

        <td class="p-2 align-top">
            <div class="font-mono text-[11px] font-bold text-slate-800">{{ $trackingNo ?: '-' }}</div>
            @if ($note)
                <div class="mt-0.5 max-w-[220px] truncate text-[11px] font-semibold text-slate-500">{{ $note }}</div>
            @endif
        </td>

        <td class="p-2 text-right align-top">
            <button type="button"
                class="e-btn e-btn-p"
                data-assign-order="{{ $order->id }}"
                data-order-no="{{ $order->order_no ?? ('#' . $order->id) }}"
                data-delivery-man="{{ $assignedId }}"
                data-delivery-status="{{ $deliveryStatus }}"
                data-tracking="{{ $trackingNo }}"
                data-note="{{ $note }}">
                Assign
            </button>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="8" class="p-8 text-center text-sm font-bold text-slate-500">
            No orders found for delivery assignment.
        </td>
    </tr>
@endforelse
