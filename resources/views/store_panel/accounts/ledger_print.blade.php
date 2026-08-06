<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Ledger</title>
    <style>
        :root {
            --ink: #111827;
            --muted: #6b7280;
            --line: #e5e7eb;
            --soft: #f3f4f6;
            --soft2: #f9fafb;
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
            line-height: 1.4;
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

        .badge {
            display: inline-block;
            padding: 2px 8px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: #fff;
            color: var(--ink);
            font-size: 11px;
            font-weight: 900;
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

        .v {
            margin-top: 6px;
            font-size: 16px;
            font-weight: 900;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border: 2px solid var(--line);
        }

        thead th {
            background: var(--soft);
            border: 1px solid var(--line);
            text-align: left;
            padding: 10px 12px;
            font-size: 12px;
            font-weight: 900;
            white-space: nowrap;
        }

        tbody td {
            border: 1px solid var(--line);
            padding: 9px 12px;
            font-size: 12px;
        }

        .right {
            text-align: right
        }

        .center {
            text-align: center
        }

        .foot {
            margin-top: 10px;
            color: var(--muted);
            font-size: 11px;
            display: flex;
            justify-content: space-between;
            gap: 12px;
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
            <div class="sep"></div>
        </div>

        <div class="head">
            <div>
                <h2>ACCOUNT LEDGER</h2>
                <div class="sub">
                    Period:
                    <span class="mono"
                        style="font-weight:900;color:var(--ink)">{{ $fromDate->format('Y-m-d') }}</span>
                    to
                    <span class="mono" style="font-weight:900;color:var(--ink)">{{ $toDate->format('Y-m-d') }}</span>
                    <span style="margin-left:8px;">•</span>
                    <span class="badge">{{ $account->name }}</span>
                </div>
                <div class="sub">
                    Method: <span class="mono"
                        style="font-weight:900;color:var(--ink)">{{ $account->paymentMethod?->name ?? '-' }}</span>
                    • Account No: <span class="mono"
                        style="font-weight:900;color:var(--ink)">{{ $account->account_no ?? '-' }}</span>
                    • Provider: <span class="mono"
                        style="font-weight:900;color:var(--ink)">{{ $account->provider ?? '-' }}</span>
                </div>
            </div>

            <div class="sub" style="text-align:right">
                Generated:<br>
                <span class="mono" style="font-weight:900;color:var(--ink)">{{ now()->format('Y-m-d h:i A') }}</span>
            </div>
        </div>

        <div class="cards">
            <div class="card">
                <div class="k">Opening Balance</div>
                <div class="v mono">{{ number_format($openingBalance, 2) }}</div>
            </div>
            <div class="card">
                <div class="k">Closing Balance</div>
                <div class="v mono">{{ number_format($closingBalance, 2) }}</div>
            </div>
            <div class="card">
                <div class="k">Transactions</div>
                <div class="v">{{ number_format(count(($rows) ?? [])) }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width:110px;">Date</th>
                    <th style="width:140px;">Type</th>
                    <th style="width:140px;">Reference</th>
                    <th>Remark</th>
                    <th class="right" style="width:120px;">Debit</th>
                    <th class="right" style="width:120px;">Credit</th>
                    <th class="right" style="width:140px;">Balance</th>
                </tr>
            </thead>
            <tbody>
                <tr style="background:var(--soft2); font-weight:900;">
                    <td class="mono">{{ $fromDate->format('Y-m-d') }}</td>
                    <td>Opening</td>
                    <td class="mono">—</td>
                    <td style="color:var(--muted); font-weight:700;">Balance brought forward</td>
                    <td class="right mono">0.00</td>
                    <td class="right mono">0.00</td>
                    <td class="right mono">{{ number_format($openingBalance, 2) }}</td>
                </tr>

                @forelse($rows as $t)
                    <tr>
                        <td class="mono">{{ \Carbon\Carbon::parse($t->tx_date)->format('Y-m-d') }}</td>
                        <td>{{ str_replace('_', ' ', ucfirst($t->type ?? 'other')) }}</td>
                        <td class="mono">{{ $t->reference_no ?? '-' }}</td>
                        <td>{{ $t->remark ?? '-' }}</td>
                        <td class="right mono">{{ $t->debit > 0 ? number_format($t->debit, 2) : '0.00' }}</td>
                        <td class="right mono">{{ $t->credit > 0 ? number_format($t->credit, 2) : '0.00' }}</td>
                        <td class="right mono" style="font-weight:900;">{{ number_format($t->running_balance, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="padding:18px; text-align:center; color:var(--muted);">No data</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="foot">
            <div>Generated at: <span class="mono"
                    style="color:var(--ink);font-weight:900;">{{ now()->format('Y-m-d H:i') }}</span></div>
            <div>{{ $rs?->name ?? config('app.name') }}</div>
        </div>

    </div>
</body>

</html>
