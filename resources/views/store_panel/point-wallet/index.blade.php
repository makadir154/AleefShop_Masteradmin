@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div class="mx-auto max-w-[1500px] space-y-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-3xl font-black tracking-tight text-slate-900">Store Point Wallet</h1>
                    <p class="mt-1 text-sm text-slate-500">Points purchased from admin and points issued to customers.</p>
                </div>
                <a href="{{ route('store-panel.home') }}" class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-bold text-slate-700 hover:bg-slate-50">Back to Dashboard</a>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                <div @class([
                    'rounded-2xl border p-5',
                    'border-rose-300 bg-rose-50' => $balance < 0,
                    'border-emerald-200 bg-emerald-50' => $balance >= 0,
                ])>
                    <div @class([
                        'text-xs font-black uppercase tracking-wider',
                        'text-rose-700' => $balance < 0,
                        'text-emerald-700' => $balance >= 0,
                    ])>Current Point Balance</div>
                    <div @class([
                        'mt-2 text-4xl font-black',
                        'text-rose-900' => $balance < 0,
                        'text-emerald-900' => $balance >= 0,
                    ])>{{ number_format($balance, 3) }}</div>
                    @if($balance < 0)
                        <div class="mt-1 text-xs font-bold text-rose-700">Outstanding points owed to admin</div>
                    @endif
                </div>
                <div class="rounded-2xl border border-blue-200 bg-blue-50 p-5">
                    <div class="text-xs font-black uppercase tracking-wider text-blue-700">Total Point Credit</div>
                    <div class="mt-2 text-3xl font-black text-blue-900">{{ number_format($totalCredit, 3) }}</div>
                </div>
                <div class="rounded-2xl border border-rose-200 bg-rose-50 p-5">
                    <div class="text-xs font-black uppercase tracking-wider text-rose-700">Total Point Debit</div>
                    <div class="mt-2 text-3xl font-black text-rose-900">{{ number_format($totalDebit, 3) }}</div>
                </div>
            </div>

            <div @class([
                'rounded-xl border px-4 py-3 text-sm font-bold',
                'border-amber-300 bg-amber-50 text-amber-900' => $allowNegativePointBalance,
                'border-slate-300 bg-slate-100 text-slate-700' => ! $allowNegativePointBalance,
            ])>
                @if($allowNegativePointBalance)
                    Negative reward wallet is enabled. Customer rewards may continue even when this wallet reaches zero.
                @else
                    Negative reward wallet is disabled. Customer rewards are issued up to the available wallet balance; add reward points to this wallet when the balance reaches zero.
                @endif
            </div>

            <form method="GET" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 md:grid-cols-5">
                <input name="search" value="{{ request('search') }}" placeholder="Search action or reference" class="h-10 rounded-lg border border-slate-300 px-3 text-sm">
                <input type="date" name="from_date" value="{{ request('from_date') }}" class="h-10 rounded-lg border border-slate-300 px-3 text-sm">
                <input type="date" name="to_date" value="{{ request('to_date') }}" class="h-10 rounded-lg border border-slate-300 px-3 text-sm">
                <select name="type" class="h-10 rounded-lg border border-slate-300 px-3 text-sm">
                    <option value="">All transactions</option>
                    <option value="credit" @selected(request('type') === 'credit')>Credit only</option>
                    <option value="debit" @selected(request('type') === 'debit')>Debit only</option>
                </select>
                <div class="flex gap-2">
                    <button class="h-10 flex-1 rounded-lg bg-emerald-800 px-4 text-sm font-bold text-white hover:bg-emerald-900">Filter</button>
                    <a href="{{ route('store-panel.point-wallet.index') }}" class="inline-flex h-10 items-center rounded-lg border border-slate-300 px-3 text-sm font-bold text-slate-600">Reset</a>
                </div>
            </form>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-lg font-black text-slate-900">Point Transaction History</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[900px] text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3 text-left">SL</th>
                                <th class="px-4 py-3 text-left">Date</th>
                                <th class="px-4 py-3 text-left">Action / Reference</th>
                                <th class="px-4 py-3 text-left">Customer</th>
                                <th class="px-4 py-3 text-right">Credit</th>
                                <th class="px-4 py-3 text-right">Debit</th>
                                <th class="px-4 py-3 text-right">Balance</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($transactions as $transaction)
                                @php
                                    $payload = is_array($transaction->payload) ? $transaction->payload : (json_decode((string) $transaction->payload, true) ?: []);
                                    $reference = $payload['invoice_no'] ?? $payload['reference'] ?? $payload['sale_id'] ?? null;
                                @endphp
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3">{{ $transactions->firstItem() + $loop->index }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="font-semibold text-slate-800">{{ optional($transaction->created_at)->format('Y-m-d') }}</div>
                                        <div class="text-xs text-slate-500">{{ optional($transaction->created_at)->format('h:i A') }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-slate-800">{{ ucwords(str_replace('_', ' ', (string) $transaction->action)) }}</div>
                                        @if($reference)<div class="text-xs text-slate-500">Ref: {{ $reference }}</div>@endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <div>{{ $payload['customer_name'] ?? '-' }}</div>
                                        @if(!empty($payload['customer_phone']))<div class="text-xs text-slate-500">{{ $payload['customer_phone'] }}</div>@endif
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono font-bold text-emerald-700">{{ (float) $transaction->credit > 0 ? number_format((float) $transaction->credit, 3) : '-' }}</td>
                                    <td class="px-4 py-3 text-right font-mono font-bold text-rose-700">{{ (float) $transaction->debit > 0 ? number_format((float) $transaction->debit, 3) : '-' }}</td>
                                    <td class="px-4 py-3 text-right font-mono font-black text-slate-900">{{ number_format((float) $transaction->current_coin, 3) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-4 py-12 text-center text-slate-500">No point transactions found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-200 p-4">{{ $transactions->links() }}</div>
            </div>
        </div>
    </div>
@endsection
