@extends('store-panel::layouts.app')

@section('content')
<div class="flex-1 overflow-auto bg-slate-50 p-4 lg:p-8">
    <div class="mx-auto max-w-7xl space-y-5">
        <div>
            <h1 class="text-2xl font-black text-slate-900">POS Cash Reconciliation</h1>
            <p class="mt-1 text-sm text-slate-500">Cashier submissions are hidden from expected totals until an independent Finance reviewer opens the reconciliation.</p>
        </div>
        @if(session('success'))<div class="border border-emerald-200 bg-emerald-50 p-3 text-sm font-bold text-emerald-800">{{ session('success') }}</div>@endif
        <div class="overflow-x-auto border border-slate-200 bg-white">
            <table class="w-full min-w-[850px] text-sm">
                <thead class="bg-slate-100 text-left"><tr>
                    <th class="p-3">Session</th><th class="p-3">Register</th><th class="p-3">Submitted</th><th class="p-3 text-right">Declared Cash</th><th class="p-3">Status</th><th class="p-3"></th>
                </tr></thead>
                <tbody>
                @forelse($items as $item)
                    <tr class="border-t border-slate-100">
                        <td class="p-3 font-bold">#{{ $item->pos_register_session_id }}</td>
                        <td class="p-3">#{{ $item->pos_register_id }}</td>
                        <td class="p-3">{{ $item->submitted_at ? \Illuminate\Support\Carbon::parse($item->submitted_at)->format('d M Y H:i') : '—' }}</td>
                        <td class="p-3 text-right">{{ number_format((float)$item->declared_cash, 2) }} {{ $item->currency_code }}</td>
                        <td class="p-3"><span class="rounded bg-slate-100 px-2 py-1 text-xs font-black uppercase">{{ $item->status }}</span></td>
                        <td class="p-3 text-right"><a class="font-bold text-teal-800 underline" href="{{ route('store-panel.pos-reconciliations.show', $item->id) }}">Review</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-10 text-center text-slate-500">No POS reconciliation records found.</td></tr>
                @endforelse
                </tbody>
            </table>
            <div class="border-t p-4">{{ $items->links() }}</div>
        </div>
    </div>
</div>
@endsection
