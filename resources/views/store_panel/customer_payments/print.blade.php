<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - {{ $customerPayment->payment_no }}</title>
    <style>
        :root {
            --ink: #111827;
            --muted: #6B7280;
            --line: #E5E7EB;
            --paper: #fff;
            --soft: #F9FAFB;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial;
            color: var(--ink);
            background: #F3F4F6;
        }

        .wrap {
            max-width: 880px;
            margin: 24px auto;
            padding: 0 16px;
        }

        .no-print {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 12px;
        }

        .btn {
            height: 40px;
            padding: 0 14px;
            border: 1px solid var(--line);
            background: var(--paper);
            cursor: pointer;
        }

        .btn.primary {
            background: var(--ink);
            border-color: var(--ink);
            color: #fff;
        }

        .card {
            background: var(--paper);
            border: 1px solid var(--line);
        }

        .head {
            padding: 22px;
            border-bottom: 1px solid var(--line);
            text-align: center;
        }

        .head .logo {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            object-fit: cover;
            border: 1px solid var(--line);
            background: #fff;
            display: inline-block;
            margin-bottom: 10px;
        }

        .head .name {
            font-size: 20px;
            font-weight: 900;
            margin: 0;
        }

        .head .addr,
        .head .contact {
            font-size: 13px;
            color: var(--muted);
            margin-top: 6px;
        }

        .sep {
            width: 120px;
            height: 2px;
            background: var(--line);
            margin: 14px auto 0;
        }

        .info {
            padding: 16px 22px;
            border-bottom: 1px solid var(--line);
            text-align: center;
        }

        .info .t1 {
            font-size: 18px;
            font-weight: 900;
            margin: 0;
        }

        .info .t2,
        .info .t3 {
            margin-top: 6px;
            font-size: 13px;
            color: var(--muted);
        }

        .grid {
            padding: 18px 22px;
            border-bottom: 1px solid var(--line);
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .box h4 {
            margin: 0 0 10px;
            font-size: 12px;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: var(--muted);
        }

        .line {
            font-size: 13px;
            color: var(--muted);
            margin: 4px 0;
        }

        .line b {
            color: var(--ink);
        }

        .summary {
            display: grid;
            justify-content: end;
            gap: 8px;
        }

        .sumrow {
            min-width: 280px;
            display: flex;
            justify-content: space-between;
            gap: 16px;
            font-size: 13px;
            color: var(--muted);
        }

        .sumrow b {
            color: var(--ink);
            font-weight: 900;
        }

        .sumrow.total {
            padding-top: 10px;
            border-top: 1px dashed var(--line);
            margin-top: 6px;
            font-size: 14px;
        }

        .footer {
            padding: 16px 22px;
            display: flex;
            justify-content: space-between;
            gap: 14px;
            font-size: 12px;
            color: var(--muted);
        }

        .mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
        }

        .alloc-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .alloc-table th,
        .alloc-table td {
            border: 1px solid var(--line);
            padding: 8px 10px;
            text-align: left;
        }

        .alloc-table th {
            background: var(--soft);
        }

        .text-right {
            text-align: right;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                background: #fff;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .wrap {
                max-width: 100%;
                margin: 0;
                padding: 0;
            }

            .card {
                border: 0;
            }

            @page {
                margin: 10mm;
            }
        }
    </style>
</head>

<body>
    @php
        $r = restaurant();
        $sale = $customerPayment->sale;
        $customer = $customerPayment->customer;
        $allocations = $customerPayment->allocations ?? collect();

        $opening = (float) ($opening ?? ($customer->opening_balance ?? 0));
        $bill = (float) ($bill ?? 0);
        $paidSum = (float) ($paidSum ?? 0);
        $discSum = (float) ($discSum ?? 0);
        $due = (float) ($due ?? 0);

        $methodName = $customerPayment->paymentMethod->name ?? '-';
        $accountName = $customerPayment->account->name ?? '-';
        $applyMode = $customerPayment->apply_mode ?? 'invoice';
    @endphp

    <div class="wrap">
        <div class="no-print">
            <button onclick="window.print()" class="btn primary">🖨 Print</button>
        </div>

        <div class="card">
            <div class="head">
                <p class="name">{{ $r?->name ?? 'Restaurant Name' }}</p>
                @if ($r?->address)
                    <div class="addr">{{ $r->address }}</div>
                @endif
                <div class="contact">
                    @if ($r?->mobile)
                        <span><b style="color:var(--ink);font-weight:700;">Mobile:</b> {{ $r->mobile }}</span>
                    @endif
                    @if ($r?->email)
                        <span><b style="color:var(--ink);font-weight:700;">Email:</b> {{ $r->email }}</span>
                    @endif
                </div>
                <div class="sep"></div>
            </div>

            <div class="info">
                <p class="t1">Money Receipt</p>
                <div class="t2">
                    Receipt No:
                    <span class="mono" style="color:var(--ink);font-weight:900;">{{ $customerPayment->payment_no }}</span>
                    &nbsp; • &nbsp;
                    Date:
                    <span style="color:var(--ink);font-weight:900;">
                        {{ $customerPayment->payment_date ? \Carbon\Carbon::parse($customerPayment->payment_date)->format('Y-m-d') : '-' }}
                    </span>
                </div>

                <div class="t3">
                    Apply Mode:
                    <span style="color:var(--ink);font-weight:900;">{{ strtoupper($applyMode) }}</span>

                    @if ($applyMode === 'invoice' && $sale)
                        &nbsp; • &nbsp;
                        Invoice:
                        <span class="mono" style="color:var(--ink);font-weight:900;">{{ $sale->invoice_no }}</span>
                        &nbsp; • &nbsp;
                        Sale Date:
                        <span style="color:var(--ink);font-weight:900;">
                            {{ $sale->sale_date ? \Carbon\Carbon::parse($sale->sale_date)->format('Y-m-d') : '-' }}
                        </span>
                    @else
                        &nbsp; • &nbsp;
                        <span style="color:var(--ink);font-weight:900;">Opening + FIFO invoice adjustment</span>
                    @endif
                </div>
            </div>

            <div class="grid">
                <div class="box">
                    <h4>Customer</h4>
                    <div class="line"><b>{{ $customer?->name ?? '-' }}</b></div>
                    @if ($customer?->phone)
                        <div class="line">Phone: {{ $customer->phone }}</div>
                    @endif
                    @if ($customer?->email)
                        <div class="line">Email: {{ $customer->email }}</div>
                    @endif
                    @if ($customer?->address)
                        <div class="line">{{ $customer->address }}</div>
                    @endif
                </div>

                <div class="box">
                    <h4>Summary</h4>
                    <div class="summary">
                        <div class="sumrow">
                            <span>Opening Balance</span>
                            <span class="mono"><b>{{ number_format($opening, 2) }}</b></span>
                        </div>
                        <div class="sumrow">
                            <span>Total Bill</span>
                            <span class="mono"><b>{{ number_format($bill, 2) }}</b></span>
                        </div>
                        <div class="sumrow">
                            <span>Paid (All)</span>
                            <span class="mono"><b>{{ number_format($paidSum, 2) }}</b></span>
                        </div>
                        <div class="sumrow">
                            <span>Discount (All)</span>
                            <span class="mono"><b>{{ number_format($discSum, 2) }}</b></span>
                        </div>
                        <div class="sumrow total">
                            <span><b>Due</b></span>
                            <span class="mono"><b>{{ number_format(max(0, $due), 2) }}</b></span>
                        </div>
                    </div>
                </div>
            </div>

            @if ($allocations->count())
                <div style="padding:18px 22px; border-bottom:1px solid var(--line);">
                    <div class="box">
                        <h4>Payment Allocation</h4>
                        <table class="alloc-table">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Invoice</th>
                                    <th>Date</th>
                                    <th class="text-right">Paid</th>
                                    <th class="text-right">Discount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($allocations as $a)
                                    <tr>
                                        <td>
                                            {{ $a->kind === 'opening' ? 'Opening Balance' : 'Sale Invoice' }}
                                        </td>
                                        <td>
                                            @if ($a->kind === 'sale' && $a->sale)
                                                {{ $a->sale->invoice_no }}
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>
                                            @if ($a->kind === 'sale' && $a->sale && $a->sale->sale_date)
                                                {{ \Carbon\Carbon::parse($a->sale->sale_date)->format('Y-m-d') }}
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td class="text-right mono">{{ number_format((float) $a->amount, 2) }}</td>
                                        <td class="text-right mono">{{ number_format((float) $a->discount, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <div class="grid" style="border-bottom:0;">
                <div class="box">
                    <h4>This Receipt</h4>
                    <div class="line">Method: <b>{{ $methodName }}</b></div>
                    <div class="line">Account: <b>{{ $accountName }}</b></div>
                    <div class="line">Paid Amount: <b class="mono">{{ number_format((float) $customerPayment->amount, 2) }}</b></div>
                    <div class="line">Flat Discount: <b class="mono">{{ number_format((float) $customerPayment->discount, 2) }}</b></div>

                    @if ($customerPayment->reference)
                        <div class="line">Ref: <b>{{ $customerPayment->reference }}</b></div>
                    @endif
                    @if ($customerPayment->notes)
                        <div class="line">Notes: <b>{{ $customerPayment->notes }}</b></div>
                    @endif
                </div>

                <div class="box">
                    <h4>Collected By</h4>
                    <div class="line"><b>{{ \App\StorePanel\Helpers\storeConfigHelper::actor()->name ?? '—' }}</b></div>
                    <div class="line">Generated: <span class="mono">{{ now()->format('Y-m-d H:i') }}</span></div>
                </div>
            </div>

            <div class="footer">
                <div>Thank you</div>
                <div><b style="color:var(--ink);">Powered by {{ $r?->name ?? 'System' }}</b></div>
            </div>
        </div>
    </div>

    <script>
        window.addEventListener('load', () => setTimeout(() => window.print(), 400));
    </script>
</body>

</html>