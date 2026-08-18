@forelse($items as $o)
<tr class="border-b hover:bg-slate-50">
    <td class="p-3">
        <a href="{{ route('store-panel.ecommerce.orders.show', $o) }}" class="font-mono font-black text-[#00645f] underline">{{ $o->order_no }}</a>
        <div class="text-xs font-semibold text-slate-500">{{ $o->order_date ? \Carbon\Carbon::parse($o->order_date)->format('Y-m-d') : '-' }} • {{ $o->order_source ?? $o->order_channel ?? 'admin' }}</div>
    </td>
    <td class="p-3">
        <div class="font-black text-slate-900">{{ $o->customer_name }}</div>
        <div class="text-xs text-slate-500">{{ $o->customer_phone }}</div>
    </td>
    <td class="p-3 text-right font-mono font-black">{{ number_format($o->total, 2) }}</td>
    <td class="p-3 text-right font-mono">{{ number_format($o->paid_amount, 2) }}</td>
    <td class="p-3 text-right font-mono font-black {{ $o->due_amount > 0 ? 'text-red-600' : 'text-emerald-600' }}">{{ number_format($o->due_amount, 2) }}</td>
    <td class="p-3 text-center">
        <span class="rounded-full bg-slate-100 px-2 py-1 text-xs font-black uppercase">{{ $o->order_status }}</span>
        <div class="mt-1 text-xs text-slate-500">Pay: {{ $o->payment_status }}</div>
    </td>
    <td class="p-3 text-center">
        <span class="rounded-full bg-cyan-50 px-2 py-1 text-xs font-black uppercase text-cyan-700">{{ $o->delivery_status ?? 'pending' }}</span>
        @if(!empty($o->delivery_man_id))
            <div class="mt-1 text-xs text-slate-500">DM #{{ $o->delivery_man_id }}</div>
        @endif
    </td>
    <td class="p-3 text-right whitespace-nowrap">
        @if(empty($o->sale_id) && !in_array($o->order_status,['cancelled','returned']))
        <a class="inline-flex h-9 items-center rounded-lg bg-emerald-600 px-3 text-xs font-black text-white hover:bg-emerald-700" href="{{ route('store-panel.pos.index', ['ecommerce_order'=>$o->id]) }}">Sale</a>
        @elseif(!empty($o->sale_id))
        <a class="inline-flex h-9 items-center rounded-lg bg-slate-900 px-3 text-xs font-black text-white" href="{{ route('store-panel.sales.show',$o->sale_id) }}">Sold</a>
        @endif
        <a class="inline-flex h-9 items-center rounded-lg border px-3 text-xs font-black hover:bg-slate-50" href="{{ route('store-panel.ecommerce.orders.show', $o) }}">View</a>
        <a target="_blank" class="inline-flex h-9 items-center rounded-lg border px-3 text-xs font-black hover:bg-slate-50" href="{{ route('store-panel.ecommerce.orders.print', $o) }}">Print</a>
        <a class="inline-flex h-9 items-center rounded-lg border px-3 text-xs font-black text-[#00645f] hover:bg-slate-50" href="{{ route('store-panel.ecommerce.delivery_assignments.index', ['q' => $o->order_no]) }}">Assign</a>
    </td>
</tr>
@empty
<tr><td colspan="8" class="p-6 text-center text-slate-500">No order found.</td></tr>
@endforelse
