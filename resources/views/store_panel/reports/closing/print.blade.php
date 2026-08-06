<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Daily Closing Report</title>

    <style>
        :root {
            --ink: #111827;
            --muted: #6b7280;
            --line: #e5e7eb;
            --soft: #f3f4f6;
            --soft2: #f9fafb;
            --paper: #fff;
            --ok: #166534;
            --danger: #b91c1c;
        }

        * {
            box-sizing: border-box
        }

        body {
            margin: 0;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial;
            color: var(--ink);
            background: #fff;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .bar {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin: 10px auto;
            padding: 0 12mm
        }

        .btn {
            height: 38px;
            padding: 0 14px;
            border: 2px solid var(--ink);
            background: #fff;
            cursor: pointer;
            font-weight: 900;
            font-size: 12px
        }

        .btn.primary {
            background: var(--ink);
            color: #fff
        }

        .wrap {
            margin: 0 auto;
            padding: 12mm
        }

        .resto {
            text-align: center;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--line);
            margin-bottom: 14px
        }

        .resto h1 {
            margin: 0;
            font-size: 20px;
            font-weight: 900;
            letter-spacing: .3px
        }

        .resto .addr {
            margin-top: 4px;
            font-size: 12px;
            color: var(--muted)
        }

        .resto .contact {
            margin-top: 6px;
            font-size: 12px;
            color: var(--muted);
            display: flex;
            justify-content: center;
            gap: 16px;
            flex-wrap: wrap
        }

        .resto .contact b {
            color: var(--ink);
            font-weight: 900
        }

        .sep {
            width: 140px;
            height: 2px;
            background: var(--line);
            margin: 12px auto 0
        }

        .head {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--line);
            margin-bottom: 14px
        }

        .head h2 {
            margin: 0;
            font-size: 18px;
            font-weight: 1000;
            letter-spacing: .10em
        }

        .sub {
            margin-top: 6px;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.45
        }

        .mono {
            font-family: ui-monospace, Menlo, Consolas, "Courier New", monospace
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin: 14px 0
        }

        .card {
            border: 2px solid var(--line);
            padding: 10px;
            background: var(--paper)
        }

        .k {
            color: var(--muted);
            font-size: 11px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: .08em
        }

        .v {
            margin-top: 6px;
            font-size: 16px;
            font-weight: 900
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border: 2px solid var(--line);
            margin-top: 10px
        }

        thead th {
            background: var(--soft);
            border: 1px solid var(--line);
            padding: 10px 12px;
            font-size: 11px;
            font-weight: 900;
            text-align: left;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: .06em;
            white-space: nowrap
        }

        tbody td {
            border: 1px solid var(--line);
            padding: 9px 12px;
            font-size: 12px;
            vertical-align: top
        }

        tfoot td {
            border: 1px solid var(--line);
            padding: 10px 12px;
            font-size: 12px;
            background: var(--soft2);
            font-weight: 900
        }

        .right {
            text-align: right
        }

        .pos {
            color: var(--ok)
        }

        .neg {
            color: var(--danger)
        }

        .grid2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px
        }

        @page {
            size: A4;
            margin: 10mm
        }

        @media print {
            .no-print {
                display: none !important
            }

            .wrap {
                width: auto;
                padding: 0
            }
        }
    </style>
</head>

<body>
    @php $rs = restaurant(); @endphp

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
                <h2>DAILY CLOSING REPORT</h2>
                <div class="sub">
                    Date: <span class="mono"
                        style="font-weight:900;color:var(--ink)">{{ $date->format('Y-m-d') }}</span>
                </div>
            </div>
            <div class="sub" style="text-align:right">
                Generated:<br>
                <span class="mono" style="font-weight:900;color:var(--ink)">{{ now()->format('Y-m-d h:i A') }}</span>
            </div>
        </div>

        {{-- ✅ TOP: Opening --}}
        <div class="cards">
            <div class="card">
                <div class="k">Opening (All Accounts)</div>
                <div class="v mono">{{ number_format($totalOpening, 2) }}</div>
            </div>
            <div class="card">
                <div class="k">Total Receipt</div>
                <div class="v mono pos">{{ number_format($totalReceipts, 2) }}</div>
            </div>
            <div class="card">
                <div class="k">Total Payment</div>
                <div class="v mono neg">{{ number_format($totalPayments, 2) }}</div>
            </div>
        </div>

        <div class="grid2">
            <table>
                <thead>
                    <tr>
                        <th>Receipts (IN)</th>
                        <th class="right">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($receipts as $r)
                        <tr>
                            <td>{{ $r->type }} — {{ $r->account_name }}</td>
                            <td class="right mono" style="font-weight:900">{{ number_format($r->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" style="text-align:center;color:var(--muted);padding:14px">No receipts
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td>Total</td>
                        <td class="right mono">{{ number_format($totalReceipts, 2) }}</td>
                    </tr>
                </tfoot>
            </table>

            <table>
                <thead>
                    <tr>
                        <th>Payments (OUT)</th>
                        <th class="right">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $p)
                        <tr>
                            <td>{{ $p->type }} — {{ $p->account_name }}</td>
                            <td class="right mono" style="font-weight:900">{{ number_format($p->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" style="text-align:center;color:var(--muted);padding:14px">No payments
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td>Total</td>
                        <td class="right mono">{{ number_format($totalPayments, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Account Breakdown</th>
                    <th class="right">Opening</th>
                    <th class="right">In</th>
                    <th class="right">Out</th>
                    <th class="right">Closing</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $r)
                    <tr>
                        <td><b>{{ $r->name }}</b> <span
                                style="color:var(--muted)">({{ $r->payment_method }})</span></td>
                        <td class="right mono" style="font-weight:900">{{ number_format($r->opening, 2) }}</td>
                        <td class="right mono" style="font-weight:900">{{ number_format($r->in, 2) }}</td>
                        <td class="right mono" style="font-weight:900">{{ number_format($r->out, 2) }}</td>
                        <td class="right mono" style="font-weight:900"><span
                                class="{{ $r->closing < 0 ? 'neg' : 'pos' }}">{{ number_format($r->closing, 2) }}</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td>Total</td>
                    <td class="right mono">{{ number_format($totalOpening, 2) }}</td>
                    <td class="right mono">{{ number_format($totalIn, 2) }}</td>
                    <td class="right mono">{{ number_format($totalOut, 2) }}</td>
                    <td class="right mono">{{ number_format($totalClosing, 2) }}</td>
                </tr>
            </tfoot>
        </table>

        {{-- ✅ BOTTOM LAST: Receivable/Payable then Closing --}}
        <div class="cards" style="margin-top:12px">
            <div class="card">
                <div class="k">Account Receivable (Total)</div>
                <div class="v mono pos">{{ number_format($netReceivable, 2) }}</div>
            </div>
            <div class="card">
                <div class="k">Account Payable (Total)</div>
                <div class="v mono neg">{{ number_format($netPayable, 2) }}</div>
            </div>
            <div class="card">
                <div class="k">Closing (All Accounts)</div>
                <div class="v mono">{{ number_format($totalClosing, 2) }}</div>
                <div class="sub">Next day opening = this closing</div>
            </div>
        </div>

    </div>
</body>

</html>
