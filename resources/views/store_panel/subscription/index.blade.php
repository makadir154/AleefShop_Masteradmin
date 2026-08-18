@extends('store-panel::layouts.app')
@section('title','My Subscription')
@section('content')
<div class="p-4 md:p-6 space-y-5">
    <div class="flex flex-col gap-2 md:flex-row md:items-end md:justify-between">
        <div>
            <h1 class="text-2xl font-black text-slate-900">My Subscription</h1>
            <p class="text-sm text-slate-500">View your current plan, usage limits, expiry and admin-controlled plan changes.</p>
        </div>
        <div class="text-sm text-slate-500">Store: <span class="font-bold text-slate-800">{{ $store->name }}</span></div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 font-bold text-emerald-700">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm font-semibold text-rose-700">{{ $errors->first() }}</div>
    @endif

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-1">
            <div class="text-xs font-black uppercase tracking-wide text-slate-500">Current Plan</div>
            <div class="mt-1 text-2xl font-black text-slate-900">{{ $current?->package?->package_name ?? 'No active subscription' }}</div>
            @if($current)
                <div class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between gap-4"><span class="text-slate-500">Expiry</span><b>{{ $current->expiry_date }}</b></div>
                    <div class="flex justify-between gap-4"><span class="text-slate-500">Order limit</span><b>{{ $current->max_order }}</b></div>
                    <div class="flex justify-between gap-4"><span class="text-slate-500">Product limit</span><b>{{ $current->max_product }}</b></div>
                    <div class="flex justify-between gap-4"><span class="text-slate-500">POS</span><b>{{ $current->pos ? 'Enabled' : 'Disabled' }}</b></div>
                    <div class="flex justify-between gap-4"><span class="text-slate-500">Mobile App</span><b>{{ $current->mobile_app ? 'Enabled' : 'Disabled' }}</b></div>
                </div>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-black text-slate-900">Available Plans</h2>
                @unless($canRequest)
                    <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-700">Owner approval required</span>
                @endunless
            </div>
            <div class="mt-3 grid gap-3 md:grid-cols-2">
                @foreach($packages as $pkg)
                    <form method="POST" action="{{ route('store-panel.subscription.request') }}" class="rounded-xl border border-slate-200 p-4">
                        @csrf
                        <input type="hidden" name="package_id" value="{{ $pkg->id }}">
                        <div class="flex justify-between gap-3">
                            <div>
                                <div class="text-lg font-black text-slate-900">{{ $pkg->package_name }}</div>
                                <div class="mt-1 text-sm text-slate-500">{{ $pkg->validity }} days • {{ $pkg->max_order }} orders • {{ $pkg->max_product }} products</div>
                            </div>
                            <div class="whitespace-nowrap font-black text-slate-900">{{ number_format($pkg->price,2) }}</div>
                        </div>
                        @if($canRequest)
                            <textarea name="note" class="mt-3 w-full rounded-lg border border-slate-200 p-2 text-sm focus:border-slate-400 focus:outline-none" placeholder="Optional note to admin"></textarea>
                        @endif
                        <button
                            @disabled(!$canRequest || ($current && $current->package_id==$pkg->id))
                            class="mt-3 w-full rounded-lg bg-slate-900 px-3 py-2 font-bold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-40">
                            {{ $current && $current->package_id==$pkg->id ? 'Current Plan' : ($canRequest ? 'Request Upgrade / Downgrade' : 'View Only') }}
                        </button>
                    </form>
                @endforeach
            </div>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="mb-3 font-black text-slate-900">Recent Change Requests</h2>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="p-3 text-left">Date</th><th class="p-3 text-left">Requested Plan</th><th class="p-3 text-left">Type</th><th class="p-3 text-left">Status</th><th class="p-3 text-left">Your Note</th><th class="p-3 text-left">Admin Note</th></tr></thead>
                <tbody>
                @forelse($requests as $r)
                    <tr class="border-t border-slate-100">
                        <td class="p-3">{{ $r->created_at }}</td>
                        <td class="p-3 font-bold">{{ $r->requestedPackage?->package_name ?? '#'.$r->requested_package_id }}</td>
                        <td class="p-3 uppercase font-bold">{{ $r->direction }}</td>
                        <td class="p-3"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-black uppercase">{{ $r->status }}</span></td>
                        <td class="p-3">{{ $r->note ?: '—' }}</td>
                        <td class="p-3">{{ $r->admin_note ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-slate-500">No subscription change requests yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="mb-3 font-black text-slate-900">Recent Subscription Transactions</h2>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="p-3 text-left">Date</th><th class="p-3 text-left">Reference</th><th class="p-3 text-left">Method</th><th class="p-3 text-right">Amount</th></tr></thead>
                <tbody>
                @forelse($transactions as $tx)
                    <tr class="border-t border-slate-100"><td class="p-3">{{ $tx->created_at }}</td><td class="p-3">{{ $tx->reference ?? $tx->id }}</td><td class="p-3">{{ $tx->payment_method ?? '—' }}</td><td class="p-3 text-right font-bold">{{ number_format((float)($tx->paid_amount ?? $tx->price ?? 0),2) }}</td></tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-slate-500">No transactions found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
