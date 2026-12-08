@extends('store-panel::layouts.app')

@push('style')
<style>
    .register-report table{width:100%;border-collapse:collapse}.register-report th,.register-report td{border:1px solid #dbe3e8;padding:7px 9px;font-size:12px}.register-report th{background:#eef5f5;text-align:left;font-weight:900}.register-report .num{text-align:right;font-variant-numeric:tabular-nums}.register-report .card{border:1px solid #dbe3e8;background:#fff;border-radius:12px}.register-report .stat{border:1px solid #dbe3e8;background:#f8fafc;border-radius:10px;padding:12px}.register-report .stat span{display:block;color:#64748b;font-size:11px;font-weight:800}.register-report .stat b{display:block;margin-top:4px;font-size:17px}
    @media print{body{background:#fff!important}.app-sidebar,.app-topbar,.mobile-sidebar,.mobile-overlay,footer,.no-print{display:none!important}.app-main{overflow:visible!important}.register-report{padding:0!important}.register-report .card{break-inside:avoid;border-radius:0;box-shadow:none}.register-report table{break-inside:auto}.register-report tr{break-inside:avoid}.register-report th,.register-report td{padding:5px 6px;font-size:10px}@page{size:A4;margin:10mm}}
</style>
@endpush

@section('content')
@php
    $fmt = fn($value) => \App\StorePanel\Helpers\storeConfigHelper::formatAmount($value);
    $openKey = ($session->opened_by_type ?? 'unknown').':'.$session->opened_by;
    $closeKey = ($session->closed_by_type ?? 'unknown').':'.$session->closed_by;
    $saleTotal = (float)$sales->sum('total') + (float)$restaurantOrders->sum('total');
    $paidTotal = (float)$sales->sum('paid_amount') + (float)$restaurantOrders->sum('paid_amount');
    $dueTotal = (float)$sales->sum('due_amount') + (float)$restaurantOrders->sum('due_amount');
    $collectionTotal = (float)collect($accountTotals)->sum('received');
    $reportStore = \App\StorePanel\Helpers\storeConfigHelper::store();
@endphp
<div class="register-report flex-1 overflow-auto bg-slate-100 p-4 lg:p-6">
    <div class="mx-auto max-w-[1500px] space-y-4">
        <div class="card p-5">
            <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                <div>
                    <div class="text-xs font-black uppercase tracking-[.18em] text-teal-700">POS Register Reconciliation</div>
                    <h1 class="mt-1 text-2xl font-black">Session #{{ $session->id }} · {{ $session->register?->name ?? ('Register #'.$session->pos_register_id) }}</h1>
                    <div class="mt-2 text-sm text-slate-500">
                        {{ $reportStore?->name ?: 'Store' }} · {{ $session->register?->location ?: 'No location' }} ·
                        Cashier {{ $actorMaps[$openKey] ?? ('User #'.$session->opened_by) }}
                    </div>
                    <div class="mt-1 text-xs text-slate-400">Report generated {{ now()->format('d M Y, h:i A') }}</div>
                </div>
                <div class="no-print flex flex-wrap gap-2">
                    <a href="{{ route('store-panel.pos-register-flow.start', ['manage'=>1]) }}" class="inline-flex h-10 items-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-black">Register</a>
                    <a href="{{ route('store-panel.pos-registers.sessions') }}" class="inline-flex h-10 items-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-black">All Sessions</a>
                    <a href="{{ route('store-panel.pos-register-flow.report.print', $session) }}" target="_blank" class="inline-flex h-10 items-center rounded-lg bg-teal-700 px-4 text-sm font-black text-white">Print View</a>
                    <button type="button" onclick="window.print()" class="h-10 rounded-lg bg-slate-900 px-4 text-sm font-black text-white">Print</button>
                </div>
            </div>
            <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <div class="stat"><span>Opened</span><b>{{ optional($session->opened_at)->format('d M Y h:i A') ?: '-' }}</b></div>
                <div class="stat"><span>Closed</span><b>{{ optional($session->closed_at)->format('d M Y h:i A') ?: 'Still Open' }}</b></div>
                <div class="stat"><span>Total Sales / Orders</span><b>{{ $sales->count() + $restaurantOrders->count() }}</b></div>
                @if($canViewFinance)
                    <div class="stat border-teal-200 bg-teal-50"><span>Total Collection</span><b class="text-teal-800">{{ $fmt($collectionTotal) }}</b></div>
                @else
                    <div class="stat"><span>Finance Reconciliation</span><b class="text-amber-700">Awaiting review</b></div>
                @endif
                <div class="stat"><span>Session Status</span><b class="{{ $session->status === 'open' ? 'text-emerald-700' : 'text-slate-700' }}">{{ strtoupper($session->status) }}</b></div>
            </div>
        </div>

        @if($canViewFinance)
        <div class="card overflow-hidden">
            <div class="border-b border-slate-200 p-4"><h2 class="font-black">1. Payment Account Collection & Account Balance</h2><p class="mt-1 text-xs text-slate-500">Money received during this register session, grouped by account.</p></div>
            <div class="overflow-x-auto">
                <table>
                    <thead><tr><th>Account</th><th>Type</th><th class="num">Session Collection</th><th class="num">Current Account Balance</th></tr></thead>
                    <tbody>
                    @forelse($accountTotals as $row)
                        <tr><td class="font-bold">{{ $row['name'] }}</td><td>{{ ucfirst($row['type']) }}</td><td class="num font-black">{{ $fmt($row['received']) }}</td><td class="num">{{ $fmt($row['current_balance']) }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-slate-500">No account collection posted in this session.</td></tr>
                    @endforelse
                    </tbody>
                    <tfoot><tr><th colspan="2">Total Account Collection</th><th class="num">{{ $fmt($collectionTotal) }}</th><th></th></tr></tfoot>
                </table>
            </div>
        </div>

        @endif

        @if($canViewFinance && $accountTransactions->isNotEmpty())
        <div class="card overflow-hidden">
            <div class="border-b border-slate-200 p-4"><h2 class="font-black">Account Transactions</h2></div>
            <div class="overflow-x-auto"><table>
                <thead><tr><th>Time</th><th>Account</th><th>Reference</th><th>Particulars</th><th>Direction</th><th class="num">Amount</th></tr></thead>
                <tbody>@foreach($accountTransactions as $transaction)<tr>
                    <td>{{ optional($transaction->created_at)->format('d M H:i') ?: ($transaction->tx_date ?: '-') }}</td>
                    <td>{{ $transaction->account?->name ?? ('Account #'.$transaction->account_id) }}</td>
                    <td>{{ $transaction->reference_no ?: '-' }}</td>
                    <td>{{ $transaction->remark ?: ($transaction->notes ?: $transaction->type) }}</td>
                    <td>{{ strtoupper($transaction->dc ?? $transaction->direction ?? '-') }}</td>
                    <td class="num">{{ $fmt($transaction->amount) }}</td>
                </tr>@endforeach</tbody>
            </table></div>
        </div>
        @endif

        @endif

        <div class="card overflow-hidden">
            <div class="border-b border-slate-200 p-4"><h2 class="font-black">2. Complete Sale List</h2></div>
            <div class="overflow-x-auto"><table>
                <thead><tr><th>SL</th><th>Date / Time</th><th>Source</th><th>Invoice / Order</th><th>Customer</th><th>Payment</th><th class="num">Total</th><th class="num">Paid</th><th class="num">Due</th></tr></thead>
                <tbody>
                @foreach($sales as $sale)
                    <tr><td>{{ $loop->iteration }}</td><td>{{ optional($sale->sold_at ?? $sale->created_at)->format('d M Y H:i') }}</td><td>POS Sale</td><td class="font-bold">{{ $sale->invoice_no }}</td><td>{{ trim(($sale->customer?->f_name??'').' '.($sale->customer?->l_name??'')) ?: ($sale->customer?->name??'Walk-in') }}</td><td>{{ ucfirst($sale->payment_type ?: 'cash') }}</td><td class="num">{{ $fmt($sale->total) }}</td><td class="num">{{ $fmt($sale->paid_amount) }}</td><td class="num">{{ $fmt($sale->due_amount) }}</td></tr>
                @endforeach
                @foreach($restaurantOrders as $order)
                    <tr><td>{{ $sales->count()+$loop->iteration }}</td><td>{{ optional($order->created_at)->format('d M Y H:i') }}</td><td>Restaurant</td><td class="font-bold">{{ $order->order_no }}</td><td>{{ $order->customer_name ?: ($order->customer?->name ?: 'Walk-in') }}</td><td>{{ $order->payment_method ?: '-' }}</td><td class="num">{{ $fmt($order->total) }}</td><td class="num">{{ $fmt($order->paid_amount) }}</td><td class="num">{{ $fmt($order->due_amount) }}</td></tr>
                @endforeach
                @if($sales->isEmpty() && $restaurantOrders->isEmpty())<tr><td colspan="9" class="text-center text-slate-500">No sales linked to this session.</td></tr>@endif
                </tbody>
                <tfoot><tr><th colspan="6">Totals</th><th class="num">{{ $fmt($saleTotal) }}</th><th class="num">{{ $fmt($paidTotal) }}</th><th class="num">{{ $fmt($dueTotal) }}</th></tr></tfoot>
            </table></div>
        </div>

        <div class="card p-5">
            <h2 class="font-black">3. Closing Balance & Cash Reconciliation</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="stat"><span>Opening Cash</span><b>{{ $fmt($session->opening_cash) }}</b></div>
                @if($canViewFinance)
                <div class="stat"><span>Cash Sales</span><b>{{ $fmt($session->cash_sales_total) }}</b></div>
                <div class="stat"><span>Cash In / Out</span><b>{{ $fmt($session->cash_in) }} / {{ $fmt($session->cash_out) }}</b></div>
                <div class="stat"><span>Refund</span><b>{{ $fmt($session->refund_total) }}</b></div>
                @if($canViewFinance)
                    <div class="stat border-teal-200 bg-teal-50"><span>Expected Closing Balance</span><b class="text-teal-800">{{ $fmt($session->expected_cash) }}</b></div>
                    <div class="stat"><span>Counted Closing Balance</span><b>{{ $fmt($session->closing_cash) }}</b></div>
                    <div class="stat {{ (float)$session->cash_difference == 0 ? 'border-emerald-200 bg-emerald-50' : 'border-red-200 bg-red-50' }}"><span>Difference</span><b>{{ $fmt($session->cash_difference) }}</b></div>
                @else
                    <div class="stat"><span>Cash Count</span><b>{{ $fmt($session->cashier_declared_cash ?? $session->closing_cash) }}</b></div>
                    <div class="stat col-span-2"><span>Finance Reconciliation</span><b class="text-amber-700">Awaiting independent review</b></div>
                @endif
                @else
                    <div class="stat"><span>Finance Reconciliation</span><b class="text-amber-700">Awaiting independent review</b></div>
                    <div class="stat"><span>Cash Count</span><b>{{ $fmt($session->cashier_declared_cash ?? $session->closing_cash) }}</b></div>
                @endif
                <div class="stat"><span>Closed By</span><b>{{ $session->closed_by ? ($actorMaps[$closeKey] ?? ('User #'.$session->closed_by)) : '-' }}</b></div>
            </div>
            @if($session->closing_note)<div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm"><b>Closing Note:</b> {{ $session->closing_note }}</div>@endif
            <div class="mt-8 grid grid-cols-2 gap-12 pt-8 text-center text-sm">
                <div class="border-t border-slate-500 pt-2">Cashier Signature</div><div class="border-t border-slate-500 pt-2">Supervisor Signature</div>
            </div>
        </div>
    </div>
</div>
@endsection

@if($printMode)
@push('script')<script>window.addEventListener('load',()=>setTimeout(()=>window.print(),250));</script>@endpush
@endif
