@extends('store-panel::layouts.app')
@section('content')
<div class="space-y-2">
    <div class="flex flex-wrap items-center justify-between gap-2"><div><h1 class="text-3xl font-black">{{ $title }}</h1><p class="sp-muted">Rapid Sale-style payment register with allocation and advance tracking.</p></div><a href="{{ route('store-panel.'.$kind.'_payments.create') }}" class="sp-action">+ New {{ $kind==='customer'?'Customer':'Supplier' }} Payment</a></div>
    @if(session('success'))<div class="border border-green-300 bg-green-50 p-2 font-semibold text-green-800">{{ session('success') }}</div>@endif

    <form method="GET" class="sp-compact-panel">
        <div class="sp-filter-row">
            <div><label class="block font-bold">Date Range</label><select id="date_mode" name="date_mode" class="w-full border" data-no-search><option value="today" @selected(request('date_mode')==='today')>Today</option><option value="monthly" @selected(request('date_mode','monthly')==='monthly')>Month</option><option value="yearly" @selected(request('date_mode')==='yearly')>Year</option><option value="custom" @selected(request('date_mode')==='custom')>Custom Date</option></select></div>
            <div class="mode-month"><label class="block font-bold">Month</label><input type="month" name="month" value="{{ request('month',now()->format('Y-m')) }}" class="w-full border"></div>
            <div class="mode-year"><label class="block font-bold">Year</label><select name="year" class="w-full border" data-no-search>@for($y=now()->year+1;$y>=now()->year-15;$y--)<option value="{{ $y }}" @selected((int)request('year',now()->year)===$y)>{{ $y }}</option>@endfor</select></div>
            <div class="mode-custom"><label class="block font-bold">From Date</label><input type="date" name="from" value="{{ request('from',now()->startOfMonth()->toDateString()) }}" class="w-full border"></div>
            <div class="mode-custom"><label class="block font-bold">To Date</label><input type="date" name="to" value="{{ request('to',now()->toDateString()) }}" class="w-full border"></div>
            <div><label class="block font-bold">{{ $partyLabel }}</label><select name="{{ $partyField }}" class="w-full border searchable" data-searchable data-placeholder="All {{ $partyLabel }}s"><option value="">All {{ $partyLabel }}s</option>@foreach($parties as $p)<option value="{{ $p->id }}" @selected((string)request($partyField)===(string)$p->id)>{{ $kind==='customer' ? ($p->display_name ?? $p->name ?? ('Customer #'.$p->id)) : ($p->name ?? ($p->company_name ?? ($partyLabel.' #'.$p->id))) }}{{ ($p->code??null)?' · '.$p->code:'' }}{{ ($p->phone??null)?' · '.$p->phone:'' }}</option>@endforeach</select></div>
            <div><label class="block font-bold">Payment / Slip / Transaction</label><input name="q" value="{{ request('q') }}" class="w-full border" placeholder="Search..."></div>
        </div>
        <div class="mt-2 flex items-center justify-between gap-2"><span class="sp-muted">{{ $rangeLabel }}</span><div class="flex gap-2"><a href="{{ url()->current() }}" class="sp-action-ghost">Reset</a><button type="submit">Filter</button></div></div>
    </form>

    <div class="sp-table-card"><div class="sp-table-scroll"><table class="w-full"><thead class="bg-gray-100"><tr><th class="text-left">SL</th><th class="text-left">Date</th><th class="text-left">Payment No</th><th class="text-left">{{ $partyLabel }}</th><th class="text-left">Method / Account</th><th class="text-left">Reference</th>@if($kind==='supplier')<th class="text-left">Attachment</th>@endif<th class="text-right">Amount</th><th class="text-right">Allocated</th><th class="text-right">Advance</th><th class="text-right">Action</th></tr></thead><tbody>
        @forelse($payments as $p)
            @php($allocated=(float)$p->amount-(float)$p->advance_amount)
            <tr class="border-t hover:bg-teal-50/30">
                <td class="font-mono font-bold">{{ $payments->firstItem() + $loop->index }}</td>
                <td class="whitespace-nowrap">{{ optional($p->payment_date)->format('d-m-Y') }}</td>
                <td class="font-bold whitespace-nowrap">{{ $p->payment_no }}</td>
                <td>{{ $kind==='customer'?($p->customer?->display_name??$p->customer?->name):$p->supplier?->name }}</td>
                <td>{{ $p->paymentMethod?->name }}<div class="sp-muted">{{ $p->account?->name }}</div></td>
                <td>{{ $p->reference ?: $p->transaction_no }}</td>
                @if($kind==='supplier')
                    <td class="min-w-[180px]">
                        @if($p->attachment_path)
                            @php($attachmentName=$p->attachment_original_name ?: basename($p->attachment_path))
                            <a href="{{ route('store-panel.supplier_payments.attachment',$p) }}" class="text-sm font-medium text-teal-700 underline decoration-teal-500 underline-offset-2 break-all hover:text-teal-900" title="Download {{ $attachmentName }}" download="{{ $attachmentName }}">{{ $attachmentName }}</a>
                        @else
                            <span class="text-xs text-gray-400">No attachment</span>
                        @endif
                    </td>
                @endif
                <td class="text-right font-semibold whitespace-nowrap">{{ number_format($p->amount,2) }}</td>
                <td class="text-right whitespace-nowrap">{{ number_format($allocated,2) }}</td>
                <td class="text-right font-semibold whitespace-nowrap">{{ number_format($p->advance_amount,2) }}</td>
                <td><div class="flex justify-end gap-1"><a target="_blank" href="{{ route('store-panel.'.$kind.'_payments.print',$p) }}" class="sp-action">Print</a><a href="{{ route('store-panel.'.$kind.'_payments.edit',$p) }}" class="sp-action">Edit</a><form method="POST" action="{{ route('store-panel.'.$kind.'_payments.destroy',$p) }}" onsubmit="return confirm('Delete this payment?')">@csrf @method('DELETE')<button type="submit">Delete</button></form></div></td>
            </tr>
        @empty<tr><td colspan="{{ $kind==='supplier'?11:10 }}" class="text-center text-gray-400">No payments found.</td></tr>@endforelse
    </tbody></table></div><div class="border-t p-2">{{ $payments->links() }}</div></div>
</div>
@endsection
@push('script')<script>(function(){const m=document.getElementById('date_mode');function sync(){document.querySelectorAll('.mode-month').forEach(x=>x.style.display=m.value==='monthly'?'block':'none');document.querySelectorAll('.mode-year').forEach(x=>x.style.display=m.value==='yearly'?'block':'none');document.querySelectorAll('.mode-custom').forEach(x=>x.style.display=m.value==='custom'?'block':'none');}m?.addEventListener('change',sync);sync();})();</script>@endpush
