<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sale Invoice - {{ $sale->invoice_no }}</title>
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
            font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Inter, Helvetica, Arial;
            color: var(--ink);
            background: #F3F4F6;
        }

        .wrap {
            max-width: 980px;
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
            color: var(--ink);
            font-size: 14px;
            cursor: pointer;
        }

        .btn.primary {
            background: var(--ink);
            color: #fff;
            border-color: var(--ink);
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

        .head .name {
            font-size: 20px;
            font-weight: 900;
            margin: 0;
        }

        .head .addr {
            margin-top: 4px;
            font-size: 13px;
            color: var(--muted);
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

        .pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 4px 10px;
            border: 1px solid var(--line);
            border-radius: 999px;
            font-size: 12px;
            color: var(--ink);
        }

        .section {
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

        .box .line {
            font-size: 13px;
            color: var(--muted);
            margin: 4px 0;
        }

        .box .line b {
            color: var(--ink);
        }

        .summary {
            display: grid;
            justify-content: end;
            gap: 8px;
        }

        .sumrow {
            min-width: 260px;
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

        .table-wrap {
            padding: 18px 22px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid var(--line);
        }

        thead th {
            background: var(--soft);
            text-align: left;
            font-size: 12px;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: var(--muted);
            padding: 12px;
            border-bottom: 1px solid var(--line);
        }

        tbody td {
            padding: 12px;
            border-bottom: 1px solid var(--line);
            font-size: 13px;
            vertical-align: top;
        }

        tbody tr:last-child td {
            border-bottom: 0;
        }

        .mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Courier New", monospace;
        }

        .right {
            text-align: right;
        }

        .prod {
            font-weight: 800;
            color: var(--ink);
        }

        .sku {
            font-size: 12px;
            color: var(--muted);
            margin-top: 4px;
        }

        .sign {
            padding: 28px 22px;
            border-top: 1px dashed var(--line);
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 40px;
            text-align: center;
            font-size: 13px;
        }

        .sign .space {
            height: 48px;
        }

        .sign .line {
            border-top: 1px solid var(--ink);
            padding-top: 6px;
            font-weight: 700;
        }

        .footer {
            padding: 16px 22px;
            display: flex;
            justify-content: space-between;
            gap: 14px;
            font-size: 12px;
            color: var(--muted);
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
        $r = restaurant(); // your helper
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
                <div class="sep"></div>
            </div>

            <div class="info">
                <p class="t1">Sale Invoice</p>
                <div class="t2">
                    Invoice: <span class="mono"
                        style="color:var(--ink);font-weight:800;">{{ $sale->invoice_no }}</span>
                    &nbsp; • &nbsp;
                    Date: <span
                        style="color:var(--ink);font-weight:800;">{{ $sale->sale_date?->format('Y-m-d') }}</span>
                </div>
               {{--  <div class="t3">
                    Type:
                    <span class="pill"><b>{{ ucfirst($sale->payment_type) }}</b></span>
                    &nbsp; • &nbsp;
                    Status:
                    <span class="pill"><b>{{ ucfirst($sale->status) }}</b></span>
                </div> --}}
            </div>

            <div class="section">
                <div class="box">
                    <h4>Customer</h4>
                    @if ($sale->customer)
                        <div class="line"><b>{{ $sale->customer->name }}</b></div>
                        @if ($sale->customer->phone)
                            <div class="line">Phone: {{ $sale->customer->phone }}</div>
                        @endif
                        @if ($sale->customer->email)
                            <div class="line">Email: {{ $sale->customer->email }}</div>
                        @endif
                        @if ($sale->customer->address)
                            <div class="line">{{ $sale->customer->address }}</div>
                        @endif
                    @else
                        <div class="line"><b>Walk-in Customer</b></div>
                    @endif
                </div>

                <div class="box">
                    <h4>Summary</h4>
                    <div class="summary">
                        <div class="sumrow"><span>Subtotal</span><span
                                class="mono"><b>{{ number_format($sale->subtotal, 2) }}</b></span></div>
                        @if((float)($sale->shipping_charge ?? 0) > 0)
                            <div class="sumrow"><span>Shipping / Online Charge</span><span class="mono"><b>{{ number_format($sale->shipping_charge, 2) }}</b></span></div>
                        @endif
                        <div class="sumrow"><span>Paid</span><span
                                class="mono"><b>{{ number_format($sale->paid_amount, 2) }}</b></span></div>
                        <div class="sumrow"><span>Due</span><span
                                class="mono"><b>{{ number_format($sale->due_amount, 2) }}</b></span></div>
                        <div class="sumrow total"><span><b>Total</b></span><span
                                class="mono"><b>{{ number_format($sale->total, 2) }}</b></span></div>
                    </div>
                </div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th style="width:60px;">#</th>
                            <th>Product</th>
                            <th class="right" style="width:140px;">Unit Price</th>
                            <th class="right" style="width:140px;">Qty</th>
                            <th class="right" style="width:160px;">Line Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sale->items as $i => $it)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>
                                    <div class="prod">{{ $it->product->name }}</div>
                                    @if (!empty($it->product->sku))
                                        <div class="sku mono">{{ $it->product->sku }}</div>
                                    @endif
                                    @if ($it->unit)
                                        <div class="sku">Unit: {{ $it->unit->short_name ?? $it->unit->name }}</div>
                                    @endif
                                </td>
                                <td class="right mono">{{ number_format($it->unit_price, 2) }}</td>
                                <td class="right mono">{{ rtrim(rtrim(number_format((float) $it->qty, 3), '0'), '.') }}
                                </td>
                                <td class="right mono"><b>{{ number_format($it->line_total, 2) }}</b></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                @if ($sale->remark)
                    <div
                        style="margin-top:14px; border:1px solid var(--line); background:var(--soft); padding:14px; font-size:13px;">
                        <b
                            style="display:block; margin-bottom:6px; color:var(--muted); letter-spacing:.12em; text-transform:uppercase; font-size:12px;">Remark</b>
                        {{ $sale->remark }}
                    </div>
                @endif
            </div>

            <div class="sign">
                <div>
                    <div class="space"></div>
                    <div class="line">Prepared By</div>
                </div>
                <div>
                    <div class="space"></div>
                    <div class="line">Checked By</div>
                </div>
                <div>
                    <div class="space"></div>
                    <div class="line">Authorized Signature</div>
                </div>
            </div>

            <div class="footer">
                <div>Generated on {{ now()->format('Y-m-d H:i') }}</div>
                <div><b style="color:var(--ink);">Thank you</b></div>
            </div>
        </div>
    </div>

    <script>
        window.addEventListener('load', () => setTimeout(() => window.print(), 400));
    </script>
</body>

</html>
