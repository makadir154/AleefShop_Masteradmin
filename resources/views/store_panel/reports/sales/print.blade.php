<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Sales Report</title>

    <style>
        :root {
            --ink: #111827;
            --muted: #6b7280;
            --line: #e5e7eb;
            --soft: #f3f4f6;
            --paper: #fff;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial;
            color: var(--ink);
            background: #fff;
        }

        .bar {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin: 10px auto;
            padding: 0 12mm;
        }

        .btn {
            height: 38px;
            padding: 0 14px;
            border: 2px solid var(--ink);
            background: #fff;
            cursor: pointer;
            font-weight: 900;
            font-size: 12px;
        }

        .btn.primary {
            background: var(--ink);
            color: #fff;
        }

        .wrap {
            margin: 0 auto;
            padding: 12mm;
        }

        .resto {
            text-align: center;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--line);
            margin-bottom: 14px;
        }

        .resto h1 {
            margin: 0;
            font-size: 20px;
            font-weight: 900;
            letter-spacing: .3px;
        }

        .resto .addr {
            margin-top: 4px;
            font-size: 12px;
            color: var(--muted);
        }

        .resto .contact {
            margin-top: 6px;
            font-size: 12px;
            color: var(--muted);
            display: flex;
            justify-content: center;
            gap: 16px;
            flex-wrap: wrap;
        }

        .resto .contact b {
            color: var(--ink);
            font-weight: 900;
        }

        .sep {
            width: 140px;
            height: 2px;
            background: var(--line);
            margin: 12px auto 0;
        }

        .head {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--line);
            margin-bottom: 14px;
        }

        .head h2 {
            margin: 0;
            font-size: 18px;
            font-weight: 900;
            letter-spacing: .08em;
        }

        .sub {
            margin-top: 6px;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.4;
        }

        .mono {
            font-family: ui-monospace, Menlo, Consolas, "Courier New", monospace;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin: 14px 0;
        }

        .card {
            border: 2px solid var(--line);
            padding: 10px;
            background: var(--paper);
        }

        .k {
            color: var(--muted);
            font-size: 11px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: .08em;
        }

        .v {
            margin-top: 6px;
            font-size: 16px;
            font-weight: 900;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border: 2px solid var(--line);
            margin-top: 6px;
        }

        thead th {
            background: var(--soft);
            border: 1px solid var(--line);
            padding: 10px 12px;
            font-size: 12px;
            font-weight: 900;
            text-align: left;
            white-space: nowrap;
        }

        tbody td {
            border: 1px solid var(--line);
            padding: 9px 12px;
            font-size: 12px;
            vertical-align: top;
        }

        tfoot td {
            background: var(--soft);
            border: 1px solid var(--line);
            padding: 10px 12px;
            font-size: 12px;
            font-weight: 900;
        }

        .right {
            text-align: right;
        }

        .center {
            text-align: center;
        }

        @page {
            size: A4;
            margin: 10mm;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            .wrap {
                width: auto;
                padding: 0;
            }
        }
    </style>
</head>

<body>
    @php
        $rs = restaurant();
    @endphp

    <div class="bar no-print">
        <button class="btn primary" onclick="window.print()">Print</button>
    </div>

    <div class="wrap">

        <div class="resto">
            <h1>{{ $rs?->name ?? config('app.name') }}</h1>
            @if ($rs?->address)
                <div class="addr">{{ $rs->address }}</div>
            @endif
            <div class="contact">
                @if ($rs?->mobile)
                    <span><b>Mobile:</b> {{ $rs->mobile }}</span>
                @endif
                @if ($rs?->email)
                    <span><b>Email:</b> {{ $rs->email }}</span>
                @endif
            </div>
            <div class="sep"></div>
        </div>

        <div class="head">
            <div>
                <h2>SALES REPORT</h2>
                <div class="sub">
                    Period:
                    <span class="mono" style="font-weight:900;color:var(--ink)">{{ $fromDate->format('Y-m-d') }}</span>
                    to
                    <span class="mono" style="font-weight:900;color:var(--ink)">{{ $toDate->format('Y-m-d') }}</span>

                    @if (request('customer_id') || request('payment_type') || request('status') || request('q'))
                        <br>
                        Filters:
                        <span class="mono">
                            {{ request('customer_id') ? 'Customer#' . request('customer_id') : 'All Customers' }}
                        </span>,
                        <span class="mono">{{ request('payment_type') ?: 'All Types' }}</span>,
                        <span class="mono">{{ request('status') ?: 'All Status' }}</span>
                        @if (request('q'))
                            , <span class="mono">Search: {{ request('q') }}</span>
                        @endif
                    @endif
                </div>
            </div>

            <div class="sub" style="text-align:right">
                Generated:<br>
                <span class="mono" style="font-weight:900;color:var(--ink)">{{ now()->format('Y-m-d h:i A') }}</span>
            </div>
        </div>

        <div class="cards">
            <div class="card">
                <div class="k">Total Sales</div>
                <div class="v mono">{{ number_format($totalSales, 2) }}</div>
            </div>
            <div class="card">
                <div class="k">Total Paid</div>
                <div class="v mono">{{ number_format($totalPaid, 2) }}</div>
            </div>
            <div class="card">
                <div class="k">Total Due</div>
                <div class="v mono">{{ number_format($totalDue, 2) }}</div>
            </div>
            <div class="card">
                <div class="k">Invoices</div>
                <div class="v">{{ number_format($countSales) }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th class="center" style="width:50px;">#</th>
                    <th style="width:120px;">Date</th>
                    <th style="width:150px;">Invoice</th>
                    <th>Customer</th>
                    <th style="width:90px;">Type</th>
                    <th style="width:110px;">Status</th>
                    <th class="right" style="width:120px;">Total</th>
                    <th class="right" style="width:120px;">Paid</th>
                    <th class="right" style="width:120px;">Due</th>
                </tr>
            </thead>

            <tbody>
                @forelse($rows as $i => $r)
                    @php
                        $paid = (float) ($r->paid_calc ?? 0);
                        $due  = (float) ($r->due_calc ?? 0);
                    @endphp
                    <tr>
                        <td class="center mono">{{ $i + 1 }}</td>
                        <td class="mono" style="font-weight:900;">
                            {{ \Carbon\Carbon::parse($r->sale_date)->format('Y-m-d') }}
                        </td>
                        <td class="mono">{{ $r->invoice_no }}</td>
                        <td>
                            <div style="font-weight:900;">{{ $r->customer?->name ?? 'Walk-in' }}</div>
                            <div style="color:var(--muted);font-size:11px;">{{ $r->customer?->code ?? '—' }}</div>
                        </td>
                        <td class="mono">{{ strtoupper($r->payment_type) }}</td>
                        <td class="mono">{{ strtoupper($r->status) }}</td>

                        <td class="right mono" style="font-weight:900;">{{ number_format($r->total, 2) }}</td>

                        {{-- ✅ Updated --}}
                        <td class="right mono" style="font-weight:900;">{{ number_format($paid, 2) }}</td>

                        {{-- ✅ Updated --}}
                        <td class="right mono" style="font-weight:900;">{{ number_format($due, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="center" style="padding:18px;color:#6b7280;">No data found</td>
                    </tr>
                @endforelse
            </tbody>

            <tfoot>
                <tr>
                    <td colspan="6">Total</td>
                    <td class="right mono">{{ number_format($totalSales, 2) }}</td>
                    <td class="right mono">{{ number_format($totalPaid, 2) }}</td>
                    <td class="right mono">{{ number_format($totalDue, 2) }}</td>
                </tr>
            </tfoot>
        </table>

    </div>
</body>

</html>
