<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Production Report</title>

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
            font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial, "Noto Sans", "Helvetica Neue";
            color: var(--ink);
            background: #fff;
        }

        /* ===== SCREEN ACTIONS ===== */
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

        .btn:hover {
            background: var(--soft2);
        }

        .btn.primary:hover {
            filter: brightness(.95);
        }

        /* ===== PAGE ===== */
        .page {
          
            min-height: 297mm;
            padding: 12mm;
            margin: 0 auto;
        }

        /* ===== CENTER RESTAURANT HEADER ===== */
        .resto {
            text-align: center;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--line);
            margin-bottom: 14px;
        }

        .resto .logo {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            object-fit: cover;
            border: 1px solid var(--line);
            background: #fff;
            display: inline-block;
            margin-bottom: 10px;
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

        /* ===== REPORT HEAD ===== */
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
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
        }

        /* ===== BLOCKS ===== */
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
            grid-template-columns: 140px 1fr;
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

        .small-note {
            margin-top: 6px;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.4;
        }

        /* ===== SECTION + TABLE (FULL BORDER) ===== */
        .section {
            border: 2px solid var(--line);
            background: var(--paper);
            margin-bottom: 14px;
        }

        .section-h {
            padding: 10px 12px;
            border-bottom: 2px solid var(--line);
            background: var(--soft2);
            font-weight: 900;
            font-size: 13px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .badge {
            display: inline-block;
            padding: 2px 8px;
            border: 1px solid var(--line);
            border-radius: 999px;
            font-size: 11px;
            background: #fff;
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

        .center {
            text-align: center;
        }

        /* ===== SIGNATURES ===== */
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

        /* ===== PRINT ===== */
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
    @php
        $rs = restaurant();

        // Net totals from controller summary
        $netAmount = (float) ($totalAmount ?? 0);
        $netEntries = (int) ($totalRows ?? 0);
        $netAvg = $netEntries > 0 ? $netAmount / $netEntries : 0;

        // Daily footer totals
        $dailyTotalAmount = 0;
        $dailyTotalEntries = 0;
    @endphp

    <div class="actions no-print">
        <button class="btn primary" onclick="window.print()">Print</button>
    </div>

    <div class="page">

        {{-- RESTAURANT HEADER --}}
        <div class="resto">
            @if ($rs?->logo_path)
                {{-- ✅ fixed variable: $rs --}}
                <img class="logo" src="{{ asset($rs->logo_path) }}" alt="Logo">
            @endif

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

        {{-- REPORT HEADER --}}
        <div class="head">
            <div>
                <h2>PRODUCTION REPORT</h2>
                <div class="sub">
                    Period:
                    <span class="mono"
                        style="font-weight:900;color:var(--ink)">{{ $fromDate->format('Y-m-d') }}</span>
                    to
                    <span class="mono" style="font-weight:900;color:var(--ink)">{{ $toDate->format('Y-m-d') }}</span>
                </div>
            </div>

            <div class="sub" style="text-align:right">
                Generated:<br>
                <span class="mono" style="font-weight:900;color:var(--ink)">{{ now()->format('Y-m-d h:i A') }}</span>
            </div>
        </div>

        {{-- SUMMARY BLOCKS --}}
        <div class="grid">
            <div class="card">
                <h3>Net Summary</h3>
                <div class="kv">
                    <div class="k">Total Amount</div>
                    <div class="v mono">{{ number_format($netAmount, 2) }}</div>

                    <div class="k">Total Entries</div>
                    <div class="v mono">{{ number_format($netEntries) }}</div>

                    <div class="k">Avg / Entry</div>
                    <div class="v mono">{{ number_format($netAvg, 2) }}</div>
                </div>
                <div class="small-note">
                    Amount = SUM(amount). Avg = Total Amount ÷ Entries.
                </div>
            </div>

            <div class="card">
                <h3>Company</h3>
                <div class="kv">
                    <div class="k">Name</div>
                    <div class="v">{{ $rs?->name ?? config('app.name') }}</div>

                    <div class="k">Address</div>
                    <div class="v">{{ $rs?->address ?? '—' }}</div>

                    <div class="k">Phone</div>
                    <div class="v">{{ $rs?->mobile ?? '—' }}</div>

                    <div class="k">Prepared By</div>
                    <div class="v">{{ \App\StorePanel\Helpers\storeConfigHelper::actor()->name ?? 'System' }}</div>
                </div>
            </div>
        </div>

        {{-- DAILY --}}
        <div class="section">
            <div class="section-h">
                <div>Daily Production Log</div>
                <div class="badge">Days: {{ count(($daily) ?? []) }}</div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th class="center" style="width:60px;">#</th>
                        <th style="width:40%;">Date</th>
                        <th class="right" style="width:24%;">Amount</th>
                        <th class="right" style="width:16%;">Entries</th>
                        <th class="right" style="width:20%;">Avg/Entry</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($daily as $i => $d)
                        @php
                            $a = (float) ($d->amount ?? 0);
                            $e = (int) ($d->entries ?? 0);

                            $dailyTotalAmount += $a;
                            $dailyTotalEntries += $e;

                            $avg = $e > 0 ? $a / $e : 0;
                        @endphp
                        <tr>
                            <td class="center mono">{{ $i + 1 }}</td>
                            <td class="mono" style="font-weight:900">
                                {{ \Illuminate\Support\Carbon::parse($d->production_date)->format('Y-m-d') }}
                            </td>
                            <td class="right mono" style="font-weight:900;">{{ number_format($a, 2) }}</td>
                            <td class="right mono">{{ number_format($e) }}</td>
                            <td class="right mono">{{ number_format($avg, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="padding:14px; color:var(--muted); text-align:center;">
                                No daily logs found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

                @if (count(($daily) ?? []))
                    @php
                        $dailyAvgAll = $dailyTotalEntries > 0 ? $dailyTotalAmount / $dailyTotalEntries : 0;
                    @endphp
                    <tfoot>
                        <tr>
                            <td colspan="2">Total</td>
                            <td class="right mono">{{ number_format($dailyTotalAmount, 2) }}</td>
                            <td class="right mono">{{ number_format($dailyTotalEntries) }}</td>
                            <td class="right mono">{{ number_format($dailyAvgAll, 2) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        {{-- SIGNATURES --}}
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

        <div class="small-note">
            This report is system-generated. If any discrepancy occurs, verify production entries for the selected
            period.
        </div>

    </div>
</body>

</html>
