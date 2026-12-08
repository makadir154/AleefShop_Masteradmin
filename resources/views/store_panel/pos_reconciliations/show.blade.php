@extends('store-panel::layouts.app')

@section('content')
<div class="flex-1 overflow-auto bg-slate-50 p-4 lg:p-8">
    <div class="mx-auto max-w-6xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-black text-slate-900">POS Reconciliation · Session #{{ $session->id }}</h1>
                <p class="mt-1 text-sm text-slate-500">Independent review only. The cashier cannot approve or post their own session.</p>
            </div>
            <a href="{{ route('store-panel.pos-reconciliations.index') }}" class="border border-slate-300 bg-white px-4 py-2 text-sm font-bold">Back to queue</a>
        </div>
        @if(session('success'))<div class="border border-emerald-200 bg-emerald-50 p-3 text-sm font-bold text-emerald-800">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="border border-red-200 bg-red-50 p-3 text-sm text-red-800">{{ $errors->first() }}</div>@endif

        <div class="grid gap-3 md:grid-cols-4">
            <div class="border bg-white p-4"><div class="text-xs font-bold uppercase text-slate-500">Register</div><div class="mt-1 font-black">{{ $register->name ?? ('#'.$session->pos_register_id) }}</div></div>
            <div class="border bg-white p-4"><div class="text-xs font-bold uppercase text-slate-500">Cashier Declared</div><div class="mt-1 text-xl font-black">{{ number_format((float)$reconciliation->declared_cash, 2) }} {{ $reconciliation->currency_code }}</div></div>
            <div class="border bg-white p-4"><div class="text-xs font-bold uppercase text-slate-500">System Expected</div><div class="mt-1 text-xl font-black">{{ number_format((float)$reconciliation->expected_cash, 2) }} {{ $reconciliation->currency_code }}</div></div>
            <div class="border bg-white p-4"><div class="text-xs font-bold uppercase text-slate-500">Cash Variance</div><div class="mt-1 text-xl font-black {{ (float)$reconciliation->cash_variance < 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ number_format((float)$reconciliation->cash_variance, 2) }} {{ $reconciliation->currency_code }}</div></div>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <section class="border bg-white p-4">
                <h2 class="font-black">Tender comparison</h2>
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-100"><tr><th class="p-2 text-left">Tender</th><th class="p-2 text-right">Declared</th><th class="p-2 text-right">System</th><th class="p-2 text-right">Variance</th></tr></thead>
                        <tbody>
                        @foreach(array_unique(array_merge(array_keys($declaredTenders), array_keys($expectedTenders))) as $code)
                            @php($declared = (float)($declaredTenders[$code] ?? 0))
                            @php($expected = (float)($expectedTenders[$code] ?? 0))
                            <tr class="border-t"><td class="p-2 font-semibold">{{ $code }}</td><td class="p-2 text-right">{{ number_format($declared,2) }}</td><td class="p-2 text-right">{{ number_format($expected,2) }}</td><td class="p-2 text-right">{{ number_format($declared-$expected,2) }}</td></tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @if($reconciliation->review_note)<p class="mt-3 text-sm text-slate-600"><b>Review note:</b> {{ $reconciliation->review_note }}</p>@endif
            </section>

            <section class="border bg-white p-4">
                <h2 class="font-black">Finance decision</h2>
                <p class="mt-1 text-sm text-slate-500">Finance may approve the cashier count or adjust the approved count with a documented reason. Only approval can proceed to accounting.</p>
                @if($reconciliation->status === 'pending')
                    <form method="POST" action="{{ route('store-panel.pos-reconciliations.review', $reconciliation->id) }}" class="mt-4 space-y-3">
                        @csrf
                        <label class="block text-sm font-bold">Approved cash count ({{ $reconciliation->currency_code }})</label>
                        <input name="approved_cash" type="number" min="0" step="0.01" required value="{{ old('approved_cash', number_format((float)$reconciliation->declared_cash,2,'.','')) }}" class="h-11 w-full border border-slate-300 px-3">
                        <label class="block text-sm font-bold">Decision note / adjustment reason</label>
                        <textarea name="review_note" required rows="3" class="w-full border border-slate-300 p-3">{{ old('review_note') }}</textarea>
                        <div class="flex flex-wrap gap-2">
                            <button name="decision" value="approve" class="bg-emerald-700 px-4 py-2 font-bold text-white">Approve for Posting</button>
                            <button name="decision" value="reject" class="bg-red-700 px-4 py-2 font-bold text-white">Reject / Hold</button>
                        </div>
                    </form>
                @elseif($reconciliation->status === 'approved')
                    <div class="mt-4 border border-emerald-200 bg-emerald-50 p-3 text-sm"><b>Approved cash:</b> {{ number_format((float)$reconciliation->approved_cash,2) }} {{ $reconciliation->currency_code }}<br><b>Approved variance:</b> {{ number_format((float)$reconciliation->approved_variance,2) }} {{ $reconciliation->currency_code }}</div>
                    <form method="POST" action="{{ route('store-panel.pos-reconciliations.post', $reconciliation->id) }}" class="mt-4">
                        @csrf
                        <button class="bg-teal-800 px-4 py-2 font-bold text-white">Post Approved Variance to Accounting</button>
                    </form>
                @else
                    <div class="mt-4 border border-slate-200 bg-slate-50 p-3 text-sm">
                        <b>Final status:</b> {{ strtoupper($reconciliation->status) }}
                        @if($reconciliation->posted_at)<p class="mt-1">Posted at {{ \Illuminate\Support\Carbon::parse($reconciliation->posted_at)->format('d M Y H:i') }}</p>@endif
                        @if($reconciliation->adjustment_reason)<p class="mt-1">Adjustment reason: {{ $reconciliation->adjustment_reason }}</p>@endif
                    </div>
                @endif
            </section>
        </div>

        <section class="border bg-white p-4">
            <h2 class="font-black">Session sales</h2>
            <div class="mt-3 overflow-x-auto"><table class="w-full text-sm"><thead class="bg-slate-100"><tr><th class="p-2 text-left">Invoice</th><th class="p-2">Date</th><th class="p-2 text-right">Total</th><th class="p-2">Payment</th><th class="p-2">Status</th></tr></thead><tbody>
                @foreach($sales as $sale)
                    <tr class="border-t"><td class="p-2 font-semibold">{{ $sale->invoice_no }}</td><td class="p-2">{{ $sale->sale_date }}</td><td class="p-2 text-right">{{ number_format((float)$sale->total,2) }}</td><td class="p-2">{{ $sale->payment_type }}</td><td class="p-2">{{ $sale->status }}</td></tr>
                @endforeach
            </tbody></table></div>
        </section>
    </div>
</div>
@endsection
