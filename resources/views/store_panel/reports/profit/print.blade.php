<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Profit Report</title>

    <style>
        :root {
            --ink: #111827;
            --muted: #6b7280;
            --line: #e5e7eb;
            --soft: #f3f4f6;
            --soft2: #f9fafb;
            --paper: #ffffff;

            --pos: #16a34a;
            --neg: #dc2626;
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

        .pos {
            color: var(--pos);
        }

        .neg {
            color: var(--neg);
        }

        .mini {
            margin-top: 6px;
            display: flex;
            justify-content: space-between;
            gap: 10px;
            font-size: 11px;
            color: var(--muted);
        }

        .mini b {
            color: var(--ink);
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
        }

        tfoot td {
            border: 1px solid var(--line);
            padding: 10px 12px;
            font-size: 12px;
            background: var(--soft2);
            font-weight: 900;
        }

        .right {
            text-align: right;
        }

        .net-row td {
            font-weight: 900;
            font-size: 14px;
            background: #fcfcfd;
        }

        .note {
            margin-top: 10px;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.5;
            border-top: 2px solid var(--line);
            padding-top: 10px;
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

        $grossClass = ($report['grossProfit'] ?? 0) >= 0 ? 'pos' : 'neg';
        $netClass = ($report['netProfit'] ?? 0) >= 0 ? 'pos' : 'neg';
        $marClass = ($report['netMargin'] ?? 0) >= 0 ? 'pos' : 'neg';
        $groClass = ($growth ?? 0) >= 0 ? 'pos' : 'neg';

        $oexpTotal = (float) ($report['totalOpExp'] ?? ($report['opExpExpense'] ?? 0) + ($report['opExpSalary'] ?? 0));
    @endphp

    <div class="bar no-print">
        <button class="btn primary" onclick="window.print()">Print</button>
    </div>

    <div class="wrap">

        {{-- Restaurant Header --}}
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

        {{-- Report Header --}}
        <div class="head">
            <div>
                <h2>PROFIT REPORT</h2>
                <div class="sub">
                    Period:
                    <span class="mono"
                        style="font-weight:900;color:var(--ink)">{{ $fromDate->format('Y-m-d') }}</span>
                    to
                    <span class="mono" style="font-weight:900;color:var(--ink)">{{ $toDate->format('Y-m-d') }}</span>

                    <br>
                    Revenue = <b>Sales (confirmed)</b>,
                    COGS = <b>Sold Items Cost</b> (<span class="mono"
                        style="font-weight:900;color:var(--ink)">sale_items.buy_total</span>),
                    OPEX = <b>Expense + Salary Paid</b> (<span class="mono"
                        style="font-weight:900;color:var(--ink)">salary_payments.total_amount</span>).
                </div>
            </div>

            <div class="sub" style="text-align:right">
                Generated:<br>
                <span class="mono" style="font-weight:900;color:var(--ink)">{{ now()->format('Y-m-d h:i A') }}</span>
            </div>
        </div>

        {{-- Summary Cards --}}
        <div class="cards">
            <div class="card">
                <div class="k">Gross Profit</div>
                <div class="v mono {{ $grossClass }}">{{ number_format((float) ($report['grossProfit'] ?? 0), 2) }}
                </div>
                <div class="mini">
                    <span>Gross Margin</span>
                    <b>{{ number_format((float) ($report['grossMargin'] ?? 0), 2) }}%</b>
                </div>
            </div>

            <div class="card">
                <div class="k">Net Profit</div>
                <div class="v mono {{ $netClass }}">{{ number_format((float) ($report['netProfit'] ?? 0), 2) }}
                </div>
                <div class="mini">
                    <span>Net Margin</span>
                    <b class="{{ $marClass }}">{{ number_format((float) ($report['netMargin'] ?? 0), 2) }}%</b>
                </div>
            </div>

            <div class="card">
                <div class="k">Total OPEX</div>
                <div class="v mono">{{ number_format((float) $oexpTotal, 2) }}</div>
                <div class="mini">
                    <span>Expense</span>
                    <b class="mono">{{ number_format((float) ($report['opExpExpense'] ?? 0), 2) }}</b>
                </div>
                <div class="mini">
                    <span>Salary Paid</span>
                    <b class="mono">{{ number_format((float) ($report['opExpSalary'] ?? 0), 2) }}</b>
                </div>
            </div>

            <div class="card">
                <div class="k">Growth</div>
                <div class="v {{ $groClass }}">
                    {{ (($growth ?? 0) >= 0 ? '+' : '') . number_format((float) ($growth ?? 0), 2) }}%</div>
                <div class="mini">
                    <span>vs previous period</span>
                    <b>Net Profit</b>
                </div>
            </div>
        </div>

        {{-- Details Table --}}
        <table>
            <thead>
                <tr>
                    <th>Metric</th>
                    <th class="right">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><b>Total Revenue (Sales)</b></td>
                    <td class="right mono" style="font-weight:900;">
                        {{ number_format((float) ($report['sales'] ?? 0), 2) }}</td>
                </tr>

                <tr>
                    <td><b>Cost of Goods Sold (Sold Items Cost)</b></td>
                    <td class="right mono" style="font-weight:900;">
                        {{ number_format((float) ($report['cogs'] ?? 0), 2) }}</td>
                </tr>

                <tr>
                    <td><b>Gross Profit</b></td>
                    <td class="right mono" style="font-weight:900;">
                        {{ number_format((float) ($report['grossProfit'] ?? 0), 2) }}</td>
                </tr>

                <tr>
                    <td><b>Operating Expenses (Expense)</b></td>
                    <td class="right mono" style="font-weight:900;">
                        {{ number_format((float) ($report['opExpExpense'] ?? 0), 2) }}</td>
                </tr>

                <tr>
                    <td><b>Operating Expenses (Salary Paid)</b></td>
                    <td class="right mono" style="font-weight:900;">
                        {{ number_format((float) ($report['opExpSalary'] ?? 0), 2) }}</td>
                </tr>

                <tr class="net-row">
                    <td>Net Profit</td>
                    <td class="right mono {{ $netClass }}">
                        {{ number_format((float) ($report['netProfit'] ?? 0), 2) }}</td>
                </tr>
            </tbody>

            <tfoot>
                <tr>
                    <td>Net Margin</td>
                    <td class="right mono">{{ number_format((float) ($report['netMargin'] ?? 0), 2) }}%</td>
                </tr>
            </tfoot>
        </table>

        {{-- Optional Note (keep if you want)
        <div class="note">
            <b>Note:</b>
            This report is system-generated.
            Revenue is calculated from <b>confirmed Sales total</b>.
            COGS is calculated from <b>sale_items.buy_total</b> for confirmed sales.
            Salary is calculated from <b>salary_payments.total_amount</b> within the date range.
        </div>
        --}}

    </div>
</body>

</html>
