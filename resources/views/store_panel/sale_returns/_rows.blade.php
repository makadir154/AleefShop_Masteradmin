@if (($q ?? collect())->count() === 0)
<tr><td colspan="9" class="px-3 py-10 text-center text-gray-500">No sale return found.</td></tr>
@else
@foreach($q as $r)
@php
    $returned = $r->items->map(function($i){
        $name = $i->product?->name ?: ('Product #'.$i->product_id);
        if($i->variant?->name) $name .= ' / '.$i->variant->name;
        return $name.' × '.number_format((float)$i->qty,3).' • '.ucfirst($i->disposition ?: 'restock');
    });
    $exchanged = $r->exchangeSale?->items?->map(function($i){
        $name = $i->product?->name ?: ($i->product_name ?: 'Product');
        if($i->variant?->name) $name .= ' / '.$i->variant->name;
        return $name.' × '.number_format((float)$i->qty,3).' • '.ucfirst($i->disposition ?: 'restock');
    }) ?? collect();
@endphp
<tr class="hover:bg-gray-50 align-top">
    <td class="px-3 py-3 font-mono font-bold">{{ $q->firstItem()+$loop->index }}</td>
    <td class="px-3 py-3"><div class="font-bold">{{ $r->return_no }}</div><div class="text-xs text-gray-500">{{ optional($r->return_date)->format('Y-m-d') }}</div>@if($r->warehouse)<div class="text-xs text-gray-500">{{ $r->warehouse->name }}</div>@endif</td>
    <td class="px-3 py-3"><div class="font-semibold">{{ $r->customer?->name ?: ($r->customer_id ? '#'.$r->customer_id : 'Walk-in') }}</div>@if($r->customer?->phone)<div class="text-xs text-gray-500">{{ $r->customer->phone }}</div>@endif</td>
    <td class="px-3 py-3"><div class="font-semibold">{{ $r->sale?->invoice_no ?: 'Direct Return' }}</div>@if($r->exchangeSale)<div class="text-xs text-teal-700">Exchange: {{ $r->exchangeSale->invoice_no }}</div>@endif</td>
    <td class="px-3 py-3 min-w-[240px]">
        @foreach($returned->take(3) as $line)<div class="text-xs">{{ $line }}</div>@endforeach
        @if($returned->count()>3)<div class="text-xs text-gray-500">+{{ $returned->count()-3 }} more returned</div>@endif
        @if($exchanged->isNotEmpty())<div class="mt-1 pt-1 border-t text-xs font-bold text-teal-700">Exchange</div>@endif
        @foreach($exchanged->take(2) as $line)<div class="text-xs text-teal-700">{{ $line }}</div>@endforeach
    </td>
    <td class="px-3 py-3 min-w-[190px]">
        <div class="text-xs"><b>{{ strtoupper($r->settlement_direction ?: 'none') }}</b> {{ number_format((float)$r->settlement_amount,2) }}</div>
        @if((float)$r->due_reduction_amount>0)<div class="text-xs text-amber-700">Due reduced {{ number_format((float)$r->due_reduction_amount,2) }}</div>@endif
        @if((float)$r->customer_credit_amount>0)<div class="text-xs text-emerald-700">Store credit {{ number_format((float)$r->customer_credit_amount,2) }}</div>@endif
        @foreach($r->payments as $p)<div class="text-xs text-gray-500">{{ strtoupper($p->direction ?: 'out') }} • {{ $p->account?->name ?: $p->method?->name }} {{ number_format((float)$p->amount,2) }}</div>@endforeach
    </td>
    <td class="px-3 py-3"><div class="inline-flex px-2 py-1 border text-xs font-bold uppercase">{{ $r->mode }}</div><div class="mt-1 inline-flex px-2 py-1 border text-xs font-bold uppercase {{ $r->status==='cancelled'?'text-red-700 border-red-200':'' }}">{{ $r->status }}</div>@if($r->reason)<div class="text-xs text-gray-600 mt-1 max-w-[190px]"><b>Reason:</b> {{ $r->reason }}</div>@endif @if($r->status==='cancelled' && $r->void_reason)<div class="text-xs text-red-700 mt-1 max-w-[190px]"><b>Void:</b> {{ $r->void_reason }}</div>@endif</td>
    <td class="px-3 py-3 text-right"><div class="font-bold">{{ number_format((float)$r->total,2) }}</div>@if((float)$r->exchange_sale_total>0)<div class="text-xs text-gray-500">Exchange {{ number_format((float)$r->exchange_sale_total,2) }}</div>@endif</td>
    <td class="px-3 py-3 text-right"><div class="flex justify-end gap-2 flex-wrap"><a target="_blank" href="{{ route('store-panel.sale_returns.print',$r->id) }}" class="h-9 px-3 border-2 border-gray-200 inline-flex items-center">Print</a>@if($r->status==='confirmed')<button type="button" data-void="1" data-id="{{ $r->id }}" data-no="{{ $r->return_no }}" class="h-9 px-3 border-2 border-red-200 text-red-700">Void</button>@elseif($r->status==='draft')<button type="button" data-delete="1" data-id="{{ $r->id }}" data-no="{{ $r->return_no }}" class="h-9 px-3 border-2 border-red-200 text-red-700">Delete</button>@endif</div></td>
</tr>
@endforeach
@endif
