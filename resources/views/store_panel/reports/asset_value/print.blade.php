<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Asset Value Report</title>

    <style>
        :root {
            --ink: #111827;
            --muted: #6b7280;
            --line: #e5e7eb;
            --soft: #f3f4f6;
            --soft2: #f9fafb;
            --paper: #ffffff;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial;
            color: var(--ink);
            background: #fff;
        }

        .actions {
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

        .page {
          
            min-height: 297mm;
            padding: 12mm;
            margin: 0 auto;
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

        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 14px;
        }

        .card {
            border: 2px solid var(--line);
            padding: 12px;
            background: var(--paper);
        }

        .card h3 {
            margin: 0 0 8px 0;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: var(--muted);
            font-weight: 900;
        }

        .kv {
            display: grid;
            grid-template-columns: 160px 1fr;
            gap: 6px 10px;
            font-size: 12px;
        }

        .kv .k {
            color: var(--muted);
        }

        .kv .v {
            font-weight: 900;
            color: var(--ink);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border: 2px solid var(--line);
        }

        thead th {
            background: var(--soft);
            border: 1px solid var(--line);
            font-size: 12px;
            text-align: left;
            padding: 10px 12px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: var(--muted);
            white-space: nowrap;
        }

        tbody td {
            border: 1px solid var(--line);
            padding: 9px 12px;
            font-size: 12px;
            vertical-align: top;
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

        @page {
            size: A4;
            margin: 10mm;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            .page {
                padding: 0;
                width: auto;
                min-height: auto;
            }
        }
    </style>
</head>

<body>
    @php $rs = restaurant(); @endphp

    <div class="actions no-print">
        <button class="btn primary" onclick="window.print()">Print</button>
    </div>

    <div class="page">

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
                <h2>ASSET VALUE REPORT</h2>
                <div class="sub">
                    Period:
                    <span class="mono"
                        style="font-weight:900;color:var(--ink)">{{ $fromDate->format('Y-m-d') }}</span>
                    to
                    <span class="mono" style="font-weight:900;color:var(--ink)">{{ $toDate->format('Y-m-d') }}</span>
                    <br>
                    Opening:
                    <span class="mono"
                        style="font-weight:900;color:var(--ink)">{{ number_format((float) $openingBalance, 2) }}</span>
                </div>
            </div>
            <div class="sub" style="text-align:right">
                Generated:<br>
                <span class="mono" style="font-weight:900;color:var(--ink)">{{ now()->format('Y-m-d h:i A') }}</span>
            </div>
        </div>

        <div class="grid">
            <div class="card">
                <h3>Summary</h3>
                <div class="kv">
                    <div class="k">Total Debit (+)</div>
                    <div class="v mono">{{ number_format((float) $totalDebit, 2) }}</div>

                    <div class="k">Total Credit (-)</div>
                    <div class="v mono">{{ number_format((float) $totalCredit, 2) }}</div>

                    <div class="k">Current Asset Value</div>
                    <div class="v mono">{{ number_format((float) $currentAssetValue, 2) }}</div>

                    <div class="k">Prepared By</div>
                    <div class="v">{{ \App\StorePanel\Helpers\storeConfigHelper::actor()->name ?? 'System' }}</div>
                </div>
            </div>

            <div class="card">
                <h3>Rules</h3>
                <div class="sub">
                    Debit = Opening + Purchases (asset increases).<br>
                    Credit = Productions amount (asset decreases).<br>
                    Running Balance = Previous + Debit − Credit.
                </div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width:120px;">Date</th>
                    <th style="width:160px;">Ref</th>
                    <th>Description</th>
                    <th class="right" style="width:130px;">Debit (+)</th>
                    <th class="right" style="width:130px;">Credit (-)</th>
                    <th class="right" style="width:140px;">Balance</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $r)
                    <tr>
                        <td class="mono">{{ \Illuminate\Support\Carbon::parse($r->date)->format('Y-m-d') }}</td>
                        <td class="mono">{{ $r->ref }}</td>
                        <td>{{ $r->description }}</td>
                        <td class="right mono" style="font-weight:900;">{{ number_format((float) $r->debit, 2) }}</td>
                        <td class="right mono" style="font-weight:900;">{{ number_format((float) $r->credit, 2) }}</td>
                        <td class="right mono" style="font-weight:900;">{{ number_format((float) $r->balance, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="padding:14px;color:var(--muted);text-align:center;">No records found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3">Total</td>
                    <td class="right mono">{{ number_format((float) $totalDebit, 2) }}</td>
                    <td class="right mono">{{ number_format((float) $totalCredit, 2) }}</td>
                    <td class="right mono">{{ number_format((float) $currentAssetValue, 2) }}</td>
                </tr>
            </tfoot>
        </table>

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

        <div class="sub" style="margin-top:10px;">
            This report is system-generated. Verify purchase bills and production amounts if any mismatch occurs.
        </div>

    </div>
</body>

</html>
