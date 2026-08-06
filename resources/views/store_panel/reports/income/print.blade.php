<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Income Report</title>

    <style>
        :root {
            --ink: #111827;
            --muted: #6b7280;
            --line: #e5e7eb;
            --soft: #f3f4f6;
            --paper: #ffffff;
        }

        * { box-sizing: border-box; }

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

        .btn.primary { background: var(--ink); color: #fff; }

        .wrap { margin: 0 auto; padding: 12mm; }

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

        .resto .contact b { color: var(--ink); font-weight: 900; }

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

        .cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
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

        .v { margin-top: 6px; font-size: 16px; font-weight: 900; }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            border: 2px solid var(--line);
        }

        thead th {
            background: var(--soft);
            border: 1px solid var(--line);
            padding: 10px 12px;
            font-size: 12px;
            font-weight: 900;
            text-align: left;
            white-space: nowrap;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: var(--muted);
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

        .mono { font-family: ui-monospace, Menlo, Consolas, "Courier New", monospace; }
        .right { text-align: right; }
        .center { text-align: center; }

        @page { size: A4; margin: 10mm; }

        @media print {
            .no-print { display: none !important; }
            .wrap { width: auto; padding: 0; }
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
                <h2>INCOME REPORT</h2>
                <div class="sub">
                    Based on received payments (Sale Payments + Customer Payments), grouped by payment date.<br>
                    Period:
                    <span class="mono" style="font-weight:900;color:var(--ink)">{{ $fromDate->format('Y-m-d') }}</span>
                    to
                    <span class="mono" style="font-weight:900;color:var(--ink)">{{ $toDate->format('Y-m-d') }}</span>
                </div>
            </div>

            <div class="sub" style="text-align:right">
                Generated:<br>
                <span class="mono" style="font-weight:900;color:var(--ink)">{{ now()->format('Y-m-d h:i A') }}</span>
            </div>
        </div>

        {{-- Summary --}}
        <div class="cards">
            <div class="card">
                <div class="k">Total Income</div>
                <div class="v mono">{{ number_format((float) $totalIncome, 2) }}</div>
            </div>

            <div class="card">
                <div class="k">Total Days</div>
                <div class="v">{{ number_format((int) $totalDays) }}</div>
            </div>

            <div class="card">
                <div class="k">Avg Daily Income</div>
                <div class="v mono">{{ number_format((float) $avgDaily, 2) }}</div>
            </div>
        </div>

        {{-- Table --}}
        <table>
            <thead>
                <tr>
                    <th class="center" style="width:50px;">#</th>
                    <th style="width:140px;">Date</th>
                    <th class="right" style="width:120px;">Invoices</th>
                    <th class="right" style="width:170px;">Income</th>
                </tr>
            </thead>

            <tbody>
                @forelse($rows as $i => $r)
                    <tr>
                        <td class="center mono">{{ $i + 1 }}</td>

                        <td class="mono" style="font-weight:900;">
                            {{-- ✅ Updated --}}
                            {{ \Illuminate\Support\Carbon::parse($r->report_date)->format('Y-m-d') }}
                        </td>

                        <td class="right mono" style="font-weight:900;">
                            {{ (int) ($r->invoices_count ?? 0) }}
                        </td>

                        <td class="right mono" style="font-weight:900;">
                            {{ number_format((float) $r->total_amount, 2) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="center" style="padding:18px;color:#6b7280;">
                            No data found
                        </td>
                    </tr>
                @endforelse
            </tbody>

            <tfoot>
                <tr>
                    <td colspan="3">Total</td>
                    <td class="right mono">{{ number_format((float) $totalIncome, 2) }}</td>
                </tr>
            </tfoot>
        </table>

        <div class="sub" style="margin-top:10px;">
            This report is system-generated from received payments (Sale Payments + Customer Payments).
        </div>

    </div>
</body>

</html>
