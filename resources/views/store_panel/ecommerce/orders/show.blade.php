@extends('store-panel::layouts.app')

@section('content')
@php
$fmt=fn($v)=>number_format((float)($v??0),2);
$status=\App\StorePanel\Services\EcommerceOrderWorkflowService::normalizeOrderStatus($order->order_status);
$delivery=\App\StorePanel\Services\EcommerceOrderWorkflowService::normalizeDeliveryStatus($order->delivery_status);
$driver=$order->deliveryMan ?: $order->assignedDeliveryMan;
$refundableCash=max(0,(float)$order->paid_amount-(float)$order->point_discount_amount);
$needsReason=['canceled','returned','refunded','failed','refund_request_canceled'];
@endphp
<div class="flex-1 overflow-auto bg-slate-50 p-4 lg:p-8">
@include('store-panel::ecommerce.partials.toast')
<div class="mx-auto max-w-[1600px] space-y-5">
    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
            <div>
                <div class="text-xs font-black uppercase tracking-[.2em] text-teal-600">E-commerce Order Management</div>
                <h1 class="mt-2 text-3xl font-black text-slate-950">{{ $order->order_no }}</h1>
                <div class="mt-3 flex flex-wrap gap-2 text-xs font-bold text-slate-600">
                    <span class="rounded-xl border bg-white px-3 py-2">{{ optional($order->order_date)->format('d M Y') }}</span>
                    <span class="rounded-xl border bg-white px-3 py-2">Channel: {{ ucfirst($order->order_source ?? 'website') }}</span>
                    <span class="rounded-xl border bg-white px-3 py-2">Order: {{ $order->display_order_status }}</span>
                    <span class="rounded-xl border bg-white px-3 py-2">Payment: {{ ucfirst($order->payment_status ?: 'unpaid') }}</span>
                    <span class="rounded-xl border bg-white px-3 py-2">Delivery: {{ $order->display_delivery_status }}</span>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a target="_blank" href="{{ route('store-panel.ecommerce.orders.print',$order) }}" class="inline-flex h-10 items-center rounded-xl bg-[#107980] px-4 text-sm font-black text-white">Print</a>
                <a href="{{ route('store-panel.ecommerce.orders.index') }}" class="inline-flex h-10 items-center rounded-xl border bg-white px-4 text-sm font-black text-slate-700">← Orders</a>
            </div>
        </div>
    </div>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        @foreach([['Grand Total',$order->total,'text-slate-950'],['Cash/Online Paid',$refundableCash,'text-emerald-700'],['Point Discount',$order->point_discount_amount,'text-teal-700'],['Due',$order->due_amount,$order->due_amount>.009?'text-red-600':'text-emerald-700'],['Refunded',$order->ecommerce_refund_amount,'text-rose-700']] as [$label,$value,$tone])
        <div class="rounded-2xl border bg-white p-4 shadow-sm"><div class="text-[11px] font-black uppercase tracking-wide text-slate-500">{{ $label }}</div><div class="mt-1 font-mono text-2xl font-black {{ $tone }}">{{ $fmt($value) }}</div></div>
        @endforeach
    </div>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_430px]">
        <div class="space-y-5">
            <div class="overflow-hidden rounded-2xl border bg-white shadow-sm">
                <div class="border-b p-4 font-black text-slate-900">Order Items</div>
                <div class="overflow-x-auto"><table class="w-full min-w-[900px] text-sm">
                    <thead class="bg-slate-50 text-slate-600"><tr><th class="p-3 text-left">SL</th><th class="p-3 text-left">Product / Variation</th><th class="p-3 text-left">Batch / Expiry</th><th class="p-3 text-right">Qty</th><th class="p-3 text-right">Price</th><th class="p-3 text-right">Discount</th><th class="p-3 text-right">Total</th></tr></thead>
                    <tbody>
                    @foreach($order->items as $item)
                    <tr class="border-t"><td class="p-3 font-mono font-black">{{ $loop->iteration }}</td><td class="p-3"><div class="font-black">{{ $item->product_name }}</div>@if($item->variant_name)<div class="text-xs text-teal-700">{{ $item->variant_name }}</div>@endif<div class="text-xs text-slate-500">{{ $item->sku ?: '-' }}</div></td><td class="p-3 text-xs"><div><b>Batch:</b> {{ $item->batch_no ?: '-' }} · <b>Lot:</b> {{ $item->lot_no ?: '-' }}</div><div class="mt-1 text-slate-500"><b>MFG:</b> {{ optional($item->mfg_date)->format('d-m-Y') ?: '-' }} · <b>EXP:</b> {{ optional($item->expiry_date)->format('d-m-Y') ?: '-' }}</div></td><td class="p-3 text-right font-mono">{{ number_format($item->qty,3) }}</td><td class="p-3 text-right font-mono">{{ $fmt($item->unit_price) }}</td><td class="p-3 text-right font-mono">{{ $fmt($item->discount) }}</td><td class="p-3 text-right font-mono font-black">{{ $fmt($item->line_total) }}</td></tr>
                    @endforeach
                    </tbody>
                </table></div>
                <div class="border-t bg-slate-50 p-4"><div class="ml-auto max-w-sm space-y-2 text-sm"><div class="flex justify-between"><span>Subtotal</span><b>{{ $fmt($order->subtotal) }}</b></div><div class="flex justify-between"><span>Discount</span><b>-{{ $fmt($order->discount) }}</b></div><div class="flex justify-between"><span>VAT/Tax</span><b>{{ $fmt($order->vat) }}</b></div><div class="flex justify-between"><span>Delivery Charge</span><b>{{ $fmt($order->shipping_charge) }}</b></div><div class="flex justify-between border-t pt-2 text-lg"><b>Total</b><b>{{ $fmt($order->total) }}</b></div></div></div>
            </div>

            <div class="grid gap-5 lg:grid-cols-2">
                <div class="rounded-2xl border bg-white p-5 shadow-sm"><h2 class="font-black text-slate-900">Customer & Shipping</h2><div class="mt-4 space-y-2 text-sm"><div><b>{{ $order->customer_name ?: 'Guest' }}</b></div><div>{{ $order->customer_phone ?: '-' }}</div><div>{{ $order->customer_email ?: '-' }}</div><div class="mt-3 rounded-xl bg-slate-50 p-3"><div class="text-xs font-black uppercase text-slate-500">Shipping Address</div><div class="mt-1 font-semibold">{{ $order->shipping_address ?: '-' }}</div><div class="text-slate-500">{{ implode(', ', array_filter([$order->shipping_area,$order->shipping_city])) }}</div></div>@if($order->admin_note)<div class="rounded-xl bg-amber-50 p-3"><b>Initial Note:</b> {{ $order->admin_note }}</div>@endif</div></div>
                <div class="rounded-2xl border bg-white p-5 shadow-sm"><h2 class="font-black text-slate-900">Shipment & Delivery</h2><div class="mt-4 space-y-2 text-sm"><div><b>Delivery Man:</b> {{ $driver?->full_name ?: 'Unassigned' }}</div><div><b>Phone:</b> {{ $driver?->phone ?: '-' }}</div><div><b>Tracking:</b> {{ $order->tracking_no ?: $order->shipment?->tracking_no ?: '-' }}</div><div><b>Shipment:</b> {{ $order->shipment?->shipment_no ?: '-' }}</div><div><b>Courier:</b> {{ $order->shipment?->courier_name ?: '-' }}</div><div><b>Ready:</b> {{ optional($order->ready_at)->format('d M Y h:i A') ?: '-' }}</div><div><b>Out for delivery:</b> {{ optional($order->out_for_delivery_at)->format('d M Y h:i A') ?: '-' }}</div><div><b>Delivered:</b> {{ optional($order->delivered_at)->format('d M Y h:i A') ?: '-' }}</div></div></div>
            </div>

            <div class="rounded-2xl border bg-white shadow-sm">
                <div class="border-b p-4 font-black">Payment History</div>
                <div class="overflow-x-auto"><table class="w-full min-w-[700px] text-sm"><thead class="bg-slate-50"><tr><th class="p-3 text-left">Date</th><th class="p-3 text-left">Method</th><th class="p-3 text-left">Account</th><th class="p-3 text-left">Reference</th><th class="p-3 text-right">Amount</th><th class="p-3 text-right">Refunded</th></tr></thead><tbody>
                @forelse($order->payments as $payment)<tr class="border-t"><td class="p-3">{{ optional($payment->created_at)->format('d M Y h:i A') }}</td><td class="p-3">{{ ucfirst($payment->payment_method ?: '-') }}</td><td class="p-3">{{ $payment->account?->name ?: '-' }}</td><td class="p-3 font-mono text-xs">{{ $payment->transaction_ref ?: '-' }}</td><td class="p-3 text-right font-mono">{{ $fmt($payment->amount) }}</td><td class="p-3 text-right font-mono text-rose-600">{{ $fmt($payment->refunded_amount) }}</td></tr>@empty<tr><td colspan="6" class="p-5 text-center text-slate-500">No cash/bank payment recorded.</td></tr>@endforelse
                </tbody></table></div>
                @if($order->refunds->isNotEmpty())<div class="border-t p-4"><div class="text-xs font-black uppercase text-slate-500">Refunds</div>@foreach($order->refunds as $refund)<div class="mt-2 flex flex-wrap justify-between gap-2 rounded-xl bg-rose-50 p-3 text-sm"><span>{{ optional($refund->created_at)->format('d M Y h:i A') }} · {{ $refund->account?->name ?: $refund->payment_method }}</span><b class="text-rose-700">{{ $fmt($refund->amount) }}</b></div>@endforeach</div>@endif
            </div>

            <div class="rounded-2xl border bg-white shadow-sm">
                <div class="border-b p-4 font-black">Order Timeline / Immutable Notes</div>
                <div class="divide-y">
                @forelse($order->statusHistories as $h)
                    <div class="p-4"><div class="flex flex-wrap justify-between gap-2"><div class="font-black text-slate-900">{{ ucwords(str_replace('_',' ',$h->event)) }}</div><div class="text-xs text-slate-500">{{ optional($h->created_at)->format('d M Y h:i A') }}</div></div><div class="mt-1 text-xs font-semibold text-slate-500">{{ $h->old_order_status ? \App\StorePanel\Services\EcommerceOrderWorkflowService::orderLabel($h->old_order_status).' → ' : '' }}{{ $h->new_order_status ? \App\StorePanel\Services\EcommerceOrderWorkflowService::orderLabel($h->new_order_status) : '' }} @if($h->actor_id) · User #{{ $h->actor_id }}@endif</div>@if($h->reason)<div class="mt-2 text-sm"><b>Reason:</b> {{ $h->reason }}</div>@endif @if($h->note)<div class="mt-1 rounded-lg bg-slate-50 p-2 text-sm">{{ $h->note }}</div>@endif</div>
                @empty<div class="p-5 text-center text-slate-500">No timeline entries yet.</div>@endforelse
                </div>
            </div>
        </div>

        <aside class="space-y-5">
            <div class="rounded-2xl border bg-white p-5 shadow-sm">
                <h2 class="font-black text-slate-900">Order Workflow</h2>
                @if(count($allowedNextStatuses))
                <form id="statusForm" class="mt-4 space-y-3">
                    <div><label class="text-xs font-black text-slate-600">Next Status</label><select name="order_status" id="nextStatus" class="mt-1 h-10 w-full rounded-xl border px-3 text-sm font-bold">@foreach($allowedNextStatuses as $s)<option value="{{ $s }}">{{ \App\StorePanel\Services\EcommerceOrderWorkflowService::orderLabel($s) }}</option>@endforeach</select></div>
                    <div id="reasonWrap"><label class="text-xs font-black text-slate-600">Reason / Audit Note</label><textarea name="reason" id="statusReason" class="mt-1 min-h-20 w-full rounded-xl border p-3 text-sm" placeholder="Required for cancel, failed, return or refund"></textarea></div>
                    <div><label class="text-xs font-black text-slate-600">Internal Note</label><textarea name="note" class="mt-1 min-h-16 w-full rounded-xl border p-3 text-sm"></textarea></div>
                    <div id="codWrap" class="hidden"><label class="text-xs font-black text-slate-600">COD Collection Account</label><select name="cod_account_id" class="mt-1 h-10 w-full rounded-xl border px-3 text-sm"><option value="">Select account</option>@foreach($paymentAccounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></div>
                    <div id="refundWrap" class="hidden"><label class="text-xs font-black text-slate-600">Refund From Account</label><select name="refund_account_id" class="mt-1 h-10 w-full rounded-xl border px-3 text-sm"><option value="">Auto/use original payment account</option>@foreach($paymentAccounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select><input name="refund_reference" class="mt-2 h-10 w-full rounded-xl border px-3 text-sm" placeholder="Refund reference"></div>
                    <button class="h-11 w-full rounded-xl bg-[#107980] text-sm font-black text-white">Apply Status Safely</button>
                </form>
                @else<div class="mt-4 rounded-xl bg-slate-50 p-4 text-sm font-semibold text-slate-600">This order is at a terminal workflow state. Use the recorded return/refund path shown in the timeline.</div>@endif
            </div>

            @if($order->due_amount > .009 && !in_array($status,['failed','canceled','returned','refunded','refund_requested','refund_request_canceled']))
            <div class="rounded-2xl border bg-white p-5 shadow-sm"><h2 class="font-black">Receive Payment</h2><form id="paymentForm" class="mt-4 space-y-3"><div><label class="text-xs font-black">Amount</label><input name="paid_amount" type="number" step="0.01" max="{{ $order->due_amount }}" value="{{ $order->due_amount }}" class="mt-1 h-10 w-full rounded-xl border px-3"></div><div><label class="text-xs font-black">Account</label><select name="account_id" class="mt-1 h-10 w-full rounded-xl border px-3" required><option value="">Select account</option>@foreach($paymentAccounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></div><div class="grid grid-cols-2 gap-2"><input name="payment_method" class="h-10 rounded-xl border px-3" placeholder="Method e.g. cash"><input name="transaction_no" class="h-10 rounded-xl border px-3" placeholder="Reference"></div><textarea name="note" class="min-h-16 w-full rounded-xl border p-3" placeholder="Payment note"></textarea><input type="hidden" name="idempotency_key" value="pay-{{ $order->id }}-{{ \Illuminate\Support\Str::uuid() }}"><button class="h-11 w-full rounded-xl bg-emerald-600 font-black text-white">Receive Payment</button></form></div>
            @endif

            @if(!in_array($status,['canceled','returned','refunded','delivered']))
            <div class="rounded-2xl border bg-white p-5 shadow-sm"><h2 class="font-black">Delivery Assignment</h2><form id="deliveryForm" class="mt-4 space-y-3"><select name="delivery_man_id" class="h-10 w-full rounded-xl border px-3"><option value="">Unassigned</option>@foreach($deliveryMen as $dm)<option value="{{ $dm->id }}" @selected((int)($order->delivery_man_id ?: $order->assigned_delivery_man_id)===(int)$dm->id)>{{ $dm->full_name }}{{ $dm->phone ? ' · '.$dm->phone : '' }}</option>@endforeach</select><select name="delivery_status" class="h-10 w-full rounded-xl border px-3"><option value="pending" @selected($delivery==='pending')>Pending</option><option value="assigned" @selected($delivery==='assigned')>Assigned</option><option value="ready" @selected($delivery==='ready')>Ready</option><option value="out_for_delivery" @selected($delivery==='out_for_delivery')>Out for Delivery</option></select><input name="tracking_no" value="{{ $order->tracking_no ?: $order->shipment?->tracking_no }}" class="h-10 w-full rounded-xl border px-3" placeholder="Tracking no"><textarea name="note" class="min-h-16 w-full rounded-xl border p-3" placeholder="Delivery note"></textarea><button class="h-11 w-full rounded-xl bg-blue-600 font-black text-white">Save Delivery</button></form></div>
            @endif

            <div class="rounded-2xl border bg-white p-5 shadow-sm"><h2 class="font-black">Add Timeline Note</h2><form id="noteForm" class="mt-4"><textarea name="note" required class="min-h-24 w-full rounded-xl border p-3" placeholder="Add an immutable internal note..."></textarea><button class="mt-2 h-10 w-full rounded-xl border bg-slate-900 font-black text-white">Add Note</button></form></div>
        </aside>
    </div>
</div></div>
<script>
(() => {
 const csrf=@json(csrf_token()); const due=Number(@json($order->due_amount)); const cashPaid=Number(@json($refundableCash));
 async function submitJson(form,url,extra={}){const btn=form.querySelector('button');if(btn)btn.disabled=true;const data=Object.fromEntries(new FormData(form).entries());Object.assign(data,extra);try{const r=await fetch(url,{method:'POST',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify(data)});const b=await r.json();if(!r.ok||!b.ok){const msg=b.message||Object.values(b.errors||{}).flat().join('\n')||'Request failed';throw new Error(msg)}location.reload()}catch(e){alert(e.message)}finally{if(btn)btn.disabled=false}}
 const statusForm=document.getElementById('statusForm'); if(statusForm){const sel=document.getElementById('nextStatus'),cod=document.getElementById('codWrap'),refund=document.getElementById('refundWrap');function toggle(){const s=sel.value;cod.classList.toggle('hidden',!(s==='delivered'&&due>.009));refund.classList.toggle('hidden',!(['canceled','returned','refunded'].includes(s)&&cashPaid>.009));}sel.onchange=toggle;toggle();statusForm.onsubmit=e=>{e.preventDefault();if(['canceled','returned','refunded','failed','refund_request_canceled'].includes(sel.value)&&!document.getElementById('statusReason').value.trim())return alert('Reason is required for this status.');submitJson(statusForm,@json(route('store-panel.ecommerce.orders.status',$order)),{idempotency_key:'status-{{ $order->id }}-'+sel.value+'-'+Date.now()});};}
 const paymentForm=document.getElementById('paymentForm');if(paymentForm)paymentForm.onsubmit=e=>{e.preventDefault();submitJson(paymentForm,@json(route('store-panel.ecommerce.orders.payment',$order)))};
 const deliveryForm=document.getElementById('deliveryForm');if(deliveryForm)deliveryForm.onsubmit=e=>{e.preventDefault();submitJson(deliveryForm,@json(route('store-panel.ecommerce.orders.assign_delivery_man',$order)))};
 const noteForm=document.getElementById('noteForm');noteForm.onsubmit=e=>{e.preventDefault();submitJson(noteForm,@json(route('store-panel.ecommerce.orders.note',$order)))};
})();
</script>
@endsection
