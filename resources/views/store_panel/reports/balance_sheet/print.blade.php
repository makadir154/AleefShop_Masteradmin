<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Balance Sheet</title>

    <style>
        :root {
            --ink: #111827;
            --muted: #6b7280;
            --line: #e5e7eb;
            --soft: #f3f4f6;
            --soft2: #f9fafb;
            --paper: #ffffff;

            --ok: #166534;
            --danger: #b91c1c;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial;
            color: var(--ink);
            background: #fff;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Action bar */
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

        /* Page */
        .wrap {
            margin: 0 auto;
            padding: 12mm;
          
            min-height: 297mm;
        }

        /* Company header */
        .resto {
            text-align: center;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--line);
            margin-bottom: 14px;
        }

        .logo {
            width: 62px;
            height: 62px;
            object-fit: cover;
            border-radius: 16px;
            border: 1px solid var(--line);
            background: #fff;
            margin-bottom: 8px;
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
            line-height: 1.4;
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

        /* Report head */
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
            font-size: 16px;
            font-weight: 1000;
            letter-spacing: .10em;
        }

        .sub {
            margin-top: 6px;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.45;
        }

        .mono {
            font-family: ui-monospace, Menlo, Consolas, "Courier New", monospace;
        }

        /* Cards */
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

        .pos { color: var(--ok); }
        .neg { color: var(--danger); }

        /* Table */
        table {
            width: 100%;
            border-collapse: collapse;
            border: 2px solid var(--line);
            margin-top: 10px;
        }

        thead th {
            background: var(--soft);
            border: 1px solid var(--line);
            padding: 10px 12px;
            font-size: 11px;
            font-weight: 900;
            text-align: left;
            white-space: nowrap;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: .08em;
        }

        tbody td {
            border: 1px solid var(--line);
            padding: 9px 12px;
            font-size: 12px;
            vertical-align: top;
        }

        tfoot td {
            background: var(--soft2);
            border: 1px solid var(--line);
            padding: 10px 12px;
            font-size: 12px;
            font-weight: 900;
        }

        .right { text-align: right; }

        tr, td, th { page-break-inside: avoid; }

        /* Signatures */
        .footer {
            margin-top: 18px;
            border-top: 2px solid var(--line);
            padding-top: 10px;
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 14px;
            font-size: 12px;
        }

        .sig {
            border: 2px solid var(--line);
            padding: 12px;
            height: 72px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .sig .label {
            color: var(--muted);
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .08em;
            font-weight: 900;
        }

        .sig .line {
            border-top: 1px dashed var(--muted);
            margin-top: 10px;
        }

        .note {
            margin-top: 10px;
            font-size: 11px;
            color: var(--muted);
            line-height: 1.45;
        }

        @page { size: A4; margin: 10mm; }

        @media print {
            .no-print { display: none !important; }
            .wrap { width: auto; padding: 0; min-height: auto; }
        }
    </style>
</head>

<body>
    @php
        $rs = restaurant();

        $eqClass = ($balancingEquity ?? 0) >= 0 ? 'pos' : 'neg';
        $reClass = ($retained ?? 0) >= 0 ? 'pos' : 'neg';
    @endphp

    <div class="bar no-print">
        <button class="btn primary" onclick="window.print()">Print</button>
    </div>

    <div class="wrap">

        {{-- Company header --}}
        <div class="resto">
          {{--   @if ($rs?->logo_path)
                <img class="logo" src="{{ asset($rs->logo_path) }}" alt="Logo">
            @endif
 --}}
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

        {{-- Report header --}}
        <div class="head">
            <div>
                <h2>BALANCE SHEET</h2>
                <div class="sub">
                    As of:
                    <span class="mono" style="font-weight:900;color:var(--ink)">{{ $asOf->format('Y-m-d') }}</span><br>
                    Assets = Liabilities + Equity
                </div>
            </div>
            <div class="sub" style="text-align:right">
                Generated:<br>
                <span class="mono" style="font-weight:900;color:var(--ink)">{{ now()->format('Y-m-d h:i A') }}</span>
            </div>
        </div>

        {{-- Summary cards --}}
        <div class="cards">
            <div class="card">
                <div class="k">Total Assets</div>
                <div class="v mono">{{ number_format($totalAssets, 2) }}</div>
            </div>
            <div class="card">
                <div class="k">Total Liabilities</div>
                <div class="v mono">{{ number_format($totalLiabilities, 2) }}</div>
            </div>
            <div class="card">
                <div class="k">Equity (Assets − Liabilities)</div>
                <div class="v mono {{ $eqClass }}">{{ number_format($balancingEquity, 2) }}</div>
            </div>
            <div class="card">
                <div class="k">Retained Earnings</div>
                <div class="v mono {{ $reClass }}">{{ number_format($retained, 2) }}</div>
                <div class="sub" style="margin-top:6px;">
                    Sales − COGS − Expense − Salary
                </div>
            </div>
        </div>

        {{-- Details table --}}
        <table>
            <thead>
                <tr>
                    <th style="width:120px;">Section</th>
                    <th>Item</th>
                    <th class="right" style="width:160px;">Amount</th>
                </tr>
            </thead>
            <tbody>
                {{-- Assets --}}
                @foreach ($assets as $r)
                    <tr>
                        <td><b>Assets</b></td>
                        <td>{{ $r['key'] }}</td>
                        <td class="right mono" style="font-weight:900;">{{ number_format((float) $r['amount'], 2) }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="2"><b>Total Assets</b></td>
                    <td class="right mono" style="font-weight:900;">{{ number_format($totalAssets, 2) }}</td>
                </tr>

                {{-- Liabilities --}}
                @foreach ($liabilities as $r)
                    <tr>
                        <td><b>Liabilities</b></td>
                        <td>{{ $r['key'] }}</td>
                        <td class="right mono" style="font-weight:900;">{{ number_format((float) $r['amount'], 2) }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="2"><b>Total Liabilities</b></td>
                    <td class="right mono" style="font-weight:900;">{{ number_format($totalLiabilities, 2) }}</td>
                </tr>

                {{-- Equity --}}
                @foreach ($equity as $r)
                    <tr>
                        <td><b>Equity</b></td>
                        <td>{{ $r['key'] }}</td>
                        <td class="right mono" style="font-weight:900;">{{ number_format((float) $r['amount'], 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2">Assets − Liabilities</td>
                    <td class="right mono">{{ number_format($balancingEquity, 2) }}</td>
                </tr>
            </tfoot>
        </table>

        {{-- Signatures --}}
        <div class="footer">
            <div class="sig">
                <div class="label">Prepared By</div>
                <div class="line"></div>
            </div>
            <div class="sig">
                <div class="label">Checked By</div>
                <div class="line"></div>
            </div>
            <div class="sig">
                <div class="label">Approved By</div>
                <div class="line"></div>
            </div>
        </div>

        <div class="note">
            This report is system-generated. Values are calculated as of <b>{{ $asOf->toDateString() }}</b>.
            Inventory is based on current stock snapshot unless you maintain stock-history.
        </div>

    </div>
</body>

</html>
