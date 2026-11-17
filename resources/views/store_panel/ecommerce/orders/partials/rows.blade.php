@php
    $statusTone = fn($s) => match(\App\StorePanel\Services\EcommerceOrderWorkflowService::normalizeOrderStatus($s)) {
        'delivered' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'canceled','returned','refunded','failed' => 'bg-red-50 text-red-700 border-red-200',
        'picked_up' => 'bg-blue-50 text-blue-700 border-blue-200', 'handover' => 'bg-amber-50 text-amber-700 border-amber-200', default => 'bg-slate-50 text-slate-700 border-slate-200'
    };
@endphp
@forelse($items as $o)
@php
    $status = \App\StorePanel\Services\EcommerceOrderWorkflowService::normalizeOrderStatus($o->order_status);
    $driver = $o->deliveryMan ?: $o->assignedDeliveryMan;
    $next = match($status){'pending'=>'confirmed','confirmed'=>'processing','processing'=>'handover','handover'=>'picked_up',default=>null};
@endphp
<tr class="ec-order-row">

    <td class="ec-sl-cell p-3 font-mono font-black">{{ ($items->firstItem() ?? 1) + $loop->index }}</td>
    <td class="ec-order-col p-3">
        <a href="{{ route('store-panel.ecommerce.orders.show',$o) }}" class="ec-order-link font-mono font-black text-[#107980]">{{ $o->order_no }}</a>
        <div class="mt-1 text-xs font-semibold text-slate-500">{{ optional($o->order_date)->format('d M Y') }} · {{ ucfirst($o->order_source ?? 'website') }}</div>
        @if($o->tracking_no)<div class="text-[11px] text-slate-400">TRK: {{ $o->tracking_no }}</div>@endif
    </td>
    <td class="ec-customer-col p-3"><div class="font-black text-slate-900">{{ $o->customer_name ?: 'Guest' }}</div><div class="text-xs text-slate-500">{{ $o->customer_phone ?: '-' }}</div></td>
    <td class="p-3 text-right font-mono font-black">{{ number_format($o->total,2) }}</td>
    <td class="p-3 text-right font-mono text-emerald-700">{{ number_format($o->paid_amount,2) }}</td>
    <td class="p-3 text-right font-mono font-black {{ $o->due_amount > .009 ? 'text-red-600' : 'text-emerald-600' }}">{{ number_format($o->due_amount,2) }}</td>
    <td class="ec-status-col p-3 text-center"><span class="inline-flex rounded-full border px-2 py-1 text-[11px] font-black {{ $statusTone($status) }}">{{ $o->display_order_status }}</span><div class="mt-1 text-[11px] font-bold text-slate-500">Pay: {{ ucfirst($o->payment_status ?: 'unpaid') }}</div></td>
    <td class="ec-delivery-col p-3 text-center"><span class="inline-flex rounded-full border border-cyan-200 bg-cyan-50 px-2 py-1 text-[11px] font-black text-cyan-700">{{ $o->display_delivery_status }}</span><div class="mt-1 text-[11px] text-slate-500">{{ $driver?->full_name ?: 'Unassigned' }}</div></td>
    <td class="ec-actions-cell p-3">
        <div class="ec-order-actions">
            <a href="{{ route('store-panel.ecommerce.orders.show',$o) }}" class="ec-action-manage" title="Open order management">Manage</a>
            @if($next)
                <button type="button" data-quick-status data-order="{{ $o->id }}" data-status="{{ $next }}" data-label="{{ \App\StorePanel\Services\EcommerceOrderWorkflowService::orderLabel($next) }}" data-url="{{ route('store-panel.ecommerce.orders.status',$o) }}" class="ec-action-next" title="Move to next status">{{ \App\StorePanel\Services\EcommerceOrderWorkflowService::orderLabel($next) }}</button>
            @elseif($status==='picked_up' && $o->due_amount <= .009)
                <button type="button" data-quick-status data-order="{{ $o->id }}" data-status="delivered" data-label="Delivered" data-url="{{ route('store-panel.ecommerce.orders.status',$o) }}" class="ec-action-delivered" title="Mark delivered">Delivered</button>
            @endif
            <a target="_blank" href="{{ route('store-panel.ecommerce.orders.print',$o) }}" class="ec-action-print" title="Print order">Print</a>
        </div>
    </td>
</tr>
@empty
<tr><td colspan="9" class="p-10 text-center font-semibold text-slate-500">No e-commerce orders match these filters.</td></tr>
@endforelse
