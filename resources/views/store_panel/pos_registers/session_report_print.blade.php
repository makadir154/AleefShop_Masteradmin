<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>POS Register Session #{{ $session->id }}</title>
    <style>
        *{box-sizing:border-box}
        html,body{margin:0;padding:0;background:#eef2f5;color:#111827;font-family:Arial,Helvetica,sans-serif}
        body{padding:18px}
        .sheet{width:210mm;min-height:277mm;margin:0 auto;background:#fff;padding:12mm;box-shadow:0 8px 30px rgba(15,23,42,.12)}
        .toolbar{width:210mm;margin:0 auto 12px;display:flex;justify-content:flex-end;gap:8px}
        .btn{border:0;border-radius:6px;padding:9px 16px;background:#0f7f83;color:#fff;font-size:13px;font-weight:700;cursor:pointer}
        .btn.secondary{background:#334155}
        .header{display:flex;justify-content:space-between;gap:20px;padding-bottom:12px;border-bottom:3px solid #0f7f83}
        .eyebrow{font-size:10px;font-weight:800;letter-spacing:1.6px;text-transform:uppercase;color:#0f7f83}
        h1{margin:5px 0 4px;font-size:22px;line-height:1.2}
        .muted{color:#64748b;font-size:11px;line-height:1.5}
        .report-meta{text-align:right;font-size:10px;line-height:1.6;color:#475569;white-space:nowrap}
        .status{display:inline-block;margin-top:4px;border:1px solid #94a3b8;border-radius:99px;padding:2px 8px;font-weight:800;color:#334155}
        .summary{display:grid;grid-template-columns:repeat(4,1fr);gap:7px;margin:12px 0}
        .stat{border:1px solid #cbd5e1;border-radius:7px;padding:8px;background:#f8fafc;min-height:54px}
        .stat.highlight{border-color:#5eead4;background:#f0fdfa}
        .stat span{display:block;color:#64748b;font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.3px}
        .stat b{display:block;margin-top:5px;font-size:14px}
        .section{margin-top:14px;break-inside:auto}
        .section-title{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;margin-bottom:6px}
        h2{margin:0;font-size:13px}
        .section-note{font-size:9px;color:#64748b}
        table{width:100%;border-collapse:collapse;table-layout:auto}
        th,td{border:1px solid #cbd5e1;padding:5px 6px;font-size:9px;vertical-align:top}
        th{background:#e7f3f3;font-weight:800;text-align:left}
        tfoot th{background:#d9eeee}
        .num{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
        .center{text-align:center}
        .reconcile{display:grid;grid-template-columns:repeat(4,1fr);gap:7px}
        .note{margin-top:8px;border:1px solid #cbd5e1;border-radius:6px;padding:8px;font-size:10px;background:#f8fafc}
        .signatures{display:grid;grid-template-columns:1fr 1fr;gap:70px;margin-top:34px;padding:0 25px;text-align:center;font-size:10px}
        .signature{border-top:1px solid #334155;padding-top:5px}
        .footer{margin-top:16px;padding-top:6px;border-top:1px solid #cbd5e1;display:flex;justify-content:space-between;color:#64748b;font-size:8px}
        tr{break-inside:avoid}
        @media print{
            @page{size:A4 portrait;margin:8mm}
            html,body{background:#fff}
            body{padding:0}
            .toolbar{display:none!important}
            .sheet{width:auto;min-height:0;margin:0;padding:0;box-shadow:none}
            .section{break-inside:auto}
        }
        @media(max-width:900px){
            body{padding:8px}.toolbar,.sheet{width:100%}.sheet{padding:16px}
            .summary,.reconcile{grid-template-columns:repeat(2,1fr)}
        }
    </style>
</head>
@php
    $fmt = fn($value) => \App\StorePanel\Helpers\storeConfigHelper::formatAmount($value);
    $store = \App\StorePanel\Helpers\storeConfigHelper::store();
    $openKey = ($session->opened_by_type ?? 'unknown').':'.$session->opened_by;
    $closeKey = ($session->closed_by_type ?? 'unknown').':'.$session->closed_by;
    $saleTotal = (float)$sales->sum('total') + (float)$restaurantOrders->sum('total');
    $paidTotal = (float)$sales->sum('paid_amount') + (float)$restaurantOrders->sum('paid_amount');
    $dueTotal = (float)$sales->sum('due_amount') + (float)$restaurantOrders->sum('due_amount');
    $collectionTotal = (float)collect($accountTotals)->sum('received');
@endphp
<body>
    <div class="toolbar">
        <button class="btn secondary" type="button" onclick="window.close()">Close</button>
        <button class="btn" type="button" onclick="window.print()">Print Report</button>
    </div>

    <main class="sheet">
        <header class="header">
            <div>
                <div class="eyebrow">POS Register Closing Report</div>
                <h1>{{ $store?->name ?: 'Store' }}</h1>
                <div class="muted">
                    Session #{{ $session->id }} · {{ $session->register?->name ?? ('Register #'.$session->pos_register_id) }}<br>
                    {{ $session->register?->location ?: 'No counter location' }} ·
                    Cashier: {{ $actorMaps[$openKey] ?? ('User #'.$session->opened_by) }}
                </div>
            </div>
            <div class="report-meta">
                <b>REGISTER RECONCILIATION</b><br>
                Generated: {{ now()->format('d M Y, h:i A') }}<br>
                Opened: {{ optional($session->opened_at)->format('d M Y, h:i A') ?: '-' }}<br>
                Closed: {{ optional($session->closed_at)->format('d M Y, h:i A') ?: 'Still Open' }}<br>
                <span class="status">{{ strtoupper($session->status) }}</span>
            </div>
        </header>

        <section class="summary">
            <div class="stat"><span>Sales / Orders</span><b>{{ $sales->count() + $restaurantOrders->count() }}</b></div>
            <div class="stat"><span>Total Sales</span><b>{{ $fmt($saleTotal) }}</b></div>
            @if($canViewFinance)
                <div class="stat highlight"><span>Total Collection</span><b>{{ $fmt($collectionTotal) }}</b></div>
            @else
                <div class="stat"><span>Finance Reconciliation</span><b>Awaiting review</b></div>
            @endif
            <div class="stat"><span>Total Due</span><b>{{ $fmt($dueTotal) }}</b></div>
        </section>

        @if($canViewFinance)
        <section class="section">
            <div class="section-title">
                <h2>1. Payment Account Collection</h2>
                <span class="section-note">Collection received during this register session</span>
            </div>
            <table>
                <thead><tr><th>Account</th><th>Type</th><th class="num">Session Collection</th><th class="num">Current Account Balance</th></tr></thead>
                <tbody>
                @forelse($accountTotals as $row)
                    <tr>
                        <td><b>{{ $row['name'] }}</b></td>
                        <td>{{ ucfirst($row['type']) }}</td>
                        <td class="num"><b>{{ $fmt($row['received']) }}</b></td>
                        <td class="num">{{ $fmt($row['current_balance']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="center">No account collection posted in this session.</td></tr>
                @endforelse
                </tbody>
                <tfoot><tr><th colspan="2">Total Collection</th><th class="num">{{ $fmt($collectionTotal) }}</th><th></th></tr></tfoot>
            </table>
        </section>

        @endif

        @if($canViewFinance && $accountTransactions->isNotEmpty())
        <section class="section">
            <div class="section-title"><h2>2. Account Transactions</h2></div>
            <table>
                <thead><tr><th>Date / Time</th><th>Account</th><th>Reference</th><th>Particulars</th><th>Direction</th><th class="num">Amount</th></tr></thead>
                <tbody>
                @foreach($accountTransactions as $transaction)
                    <tr>
                        <td>{{ optional($transaction->created_at)->format('d M Y H:i') ?: ($transaction->tx_date ?: '-') }}</td>
                        <td>{{ $transaction->account?->name ?? ('Account #'.$transaction->account_id) }}</td>
                        <td>{{ $transaction->reference_no ?: '-' }}</td>
                        <td>{{ $transaction->remark ?: ($transaction->notes ?: $transaction->type) }}</td>
                        <td>{{ strtoupper($transaction->dc ?? $transaction->direction ?? '-') }}</td>
                        <td class="num">{{ $fmt($transaction->amount) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>
        @endif

        @endif

        <section class="section">
            <div class="section-title"><h2>{{ $accountTransactions->isNotEmpty() ? '3' : '2' }}. Complete Sale / Order List</h2></div>
            <table>
                <thead><tr><th>SL</th><th>Date / Time</th><th>Source</th><th>Invoice / Order</th><th>Customer</th><th>Payment</th><th class="num">Total</th><th class="num">Paid</th><th class="num">Due</th></tr></thead>
                <tbody>
                @foreach($sales as $sale)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ optional($sale->sold_at ?? $sale->created_at)->format('d M Y H:i') }}</td>
                        <td>POS Sale</td>
                        <td><b>{{ $sale->invoice_no }}</b></td>
                        <td>{{ trim(($sale->customer?->f_name??'').' '.($sale->customer?->l_name??'')) ?: ($sale->customer?->name??'Walk-in') }}</td>
                        <td>{{ ucfirst($sale->payment_type ?: 'cash') }}</td>
                        <td class="num">{{ $fmt($sale->total) }}</td>
                        <td class="num">{{ $fmt($sale->paid_amount) }}</td>
                        <td class="num">{{ $fmt($sale->due_amount) }}</td>
                    </tr>
                @endforeach
                @foreach($restaurantOrders as $order)
                    <tr>
                        <td>{{ $sales->count()+$loop->iteration }}</td>
                        <td>{{ optional($order->created_at)->format('d M Y H:i') }}</td>
                        <td>Restaurant</td>
                        <td><b>{{ $order->order_no }}</b></td>
                        <td>{{ $order->customer_name ?: ($order->customer?->name ?: 'Walk-in') }}</td>
                        <td>{{ $order->payment_method ?: '-' }}</td>
                        <td class="num">{{ $fmt($order->total) }}</td>
                        <td class="num">{{ $fmt($order->paid_amount) }}</td>
                        <td class="num">{{ $fmt($order->due_amount) }}</td>
                    </tr>
                @endforeach
                @if($sales->isEmpty() && $restaurantOrders->isEmpty())
                    <tr><td colspan="9" class="center">No sales linked to this session.</td></tr>
                @endif
                </tbody>
                <tfoot><tr><th colspan="6">Totals</th><th class="num">{{ $fmt($saleTotal) }}</th><th class="num">{{ $fmt($paidTotal) }}</th><th class="num">{{ $fmt($dueTotal) }}</th></tr></tfoot>
            </table>
        </section>

        <section class="section">
            <div class="section-title"><h2>{{ $accountTransactions->isNotEmpty() ? '4' : '3' }}. Closing Cash Reconciliation</h2></div>
            <div class="reconcile">
                <div class="stat"><span>Opening Cash</span><b>{{ $fmt($session->opening_cash) }}</b></div>
                @if($canViewFinance)
                <div class="stat"><span>Cash Sales</span><b>{{ $fmt($session->cash_sales_total) }}</b></div>
                <div class="stat"><span>Cash In</span><b>{{ $fmt($session->cash_in) }}</b></div>
                <div class="stat"><span>Cash Out</span><b>{{ $fmt($session->cash_out) }}</b></div>
                <div class="stat"><span>Refund</span><b>{{ $fmt($session->refund_total) }}</b></div>
                @if($canViewFinance)
                    <div class="stat highlight"><span>Expected Closing</span><b>{{ $fmt($session->expected_cash) }}</b></div>
                    <div class="stat"><span>Counted Closing</span><b>{{ $fmt($session->closing_cash) }}</b></div>
                    <div class="stat"><span>Cash Difference</span><b>{{ $fmt($session->cash_difference) }}</b></div>
                @else
                    <div class="stat"><span>Cash Count</span><b>{{ $fmt($session->cashier_declared_cash ?? $session->closing_cash) }}</b></div>
                    <div class="stat"><span>Finance Status</span><b>Awaiting independent review</b></div>
                @endif
                @else
                    <div class="stat"><span>Finance Status</span><b>Awaiting independent review</b></div>
                    <div class="stat"><span>Cash Count</span><b>{{ $fmt($session->cashier_declared_cash ?? $session->closing_cash) }}</b></div>
                @endif
            </div>
            @if($session->closing_note)
                <div class="note"><b>Closing Note:</b> {{ $session->closing_note }}</div>
            @endif
            <div class="note">
                <b>Closed By:</b>
                {{ $session->closed_by ? ($actorMaps[$closeKey] ?? ('User #'.$session->closed_by)) : '-' }}
            </div>
        </section>

        <div class="signatures">
            <div class="signature">Cashier Signature</div>
            <div class="signature">Supervisor Signature</div>
        </div>

        <footer class="footer">
            <span>{{ $store?->name ?: 'Store' }} · POS Register Session #{{ $session->id }}</span>
            <span>System generated closing report</span>
        </footer>
    </main>

    <script>
        window.addEventListener('load', function () {
            window.setTimeout(function () { window.print(); }, 300);
        });
    </script>
</body>
</html>
