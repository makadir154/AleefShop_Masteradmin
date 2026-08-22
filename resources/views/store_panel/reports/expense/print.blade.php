<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expense Report</title>

    <style>
        :root {
            --ink: #111827;
            --muted: #6B7280;
            --line: #E5E7EB;
            --soft: #F9FAFB;
            --soft2: #F3F4F6;
            --paper: #FFFFFF;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Inter, Arial;
            color: var(--ink);
            background: #fff;
        }

        /* A4 page */
        .page {
            /*  */
            min-height: 297mm;
            padding: 14mm;
            margin: 0 auto;
        }

        .actions {
            /*   */
            margin: 12px auto;
            padding: 0 14mm;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }

        .btn {
            height: 38px;
            padding: 0 14px;
            border: 2px solid var(--ink);
            background: #fff;
            cursor: pointer;
            font-weight: 800;
            font-size: 12px;
        }

        .btn.primary {
            background: var(--ink);
            color: #fff;
        }

        .btn:hover {
            background: var(--soft);
        }

        .btn.primary:hover {
            filter: brightness(.95);
        }

        /* Center Restaurant Header */
        .resto-head {
            text-align: center;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--line);
            margin-bottom: 12px;
        }

        .resto-head .logo {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            object-fit: cover;
            border: 1px solid var(--line);
            background: #fff;
            display: inline-block;
            margin-bottom: 10px;
        }

        .resto-head .name {
            margin: 0;
            font-size: 20px;
            font-weight: 900;
            letter-spacing: .2px;
        }

        .resto-head .address {
            margin-top: 4px;
            font-size: 12px;
            color: var(--muted);
            line-height: 1.4;
        }

        .resto-head .contact {
            margin-top: 6px;
            font-size: 12px;
            color: var(--muted);
            display: inline-flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px 16px;
        }

        .resto-head .contact b {
            color: var(--ink);
            font-weight: 900;
        }

        .resto-head .sep {
            width: 130px;
            height: 2px;
            background: var(--line);
            margin: 12px auto 0;
        }

        /* Report Title / Meta */
        .report-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            padding: 10px 0 12px;
            border-bottom: 2px solid var(--line);
            margin-bottom: 14px;
        }

        .report-head .left .sub {
            margin: 0;
            color: var(--muted);
            font-size: 12px;
        }

        .report-head .right {
            text-align: right;
        }

        .report-head .right .title {
            margin: 0;
            font-size: 18px;
            font-weight: 900;
            letter-spacing: .08em;
        }

        .report-head .right .sub {
            margin-top: 6px;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.4;
        }

        .mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Courier New", monospace;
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
            margin: 0 0 8px;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .10em;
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

        .section {
            border: 2px solid var(--line);
            margin-bottom: 14px;
            background: var(--paper);
        }

        .section-h {
            padding: 10px 12px;
            border-bottom: 2px solid var(--line);
            background: var(--soft);
            font-weight: 900;
            font-size: 13px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .badge {
            display: inline-block;
            padding: 2px 8px;
            border: 1px solid var(--line);
            border-radius: 999px;
            font-size: 11px;
            background: #fff;
            color: var(--ink);
            font-weight: 800;
        }

        /* ===== FULL BORDER TABLES (ALL SIDES) ===== */
        table {
            width: 100%;
            border-collapse: collapse;
            border: 2px solid var(--line);
        }

        thead th {
            background: var(--soft2);
            border: 1px solid var(--line);
            font-size: 12px;
            text-align: left;
            padding: 10px 12px;
            font-weight: 900;
            letter-spacing: .02em;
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
            font-weight: 900;
        }

        .right {
            text-align: right;
        }

        /* Grouped rows */
        .group-row td {
            background: #111827;
            color: #fff;
            font-weight: 900;
        }

        .subtotal-row td {
            background: var(--soft);
            font-weight: 900;
        }

        .grand-row td {
            background: #EEF2FF;
            font-weight: 900;
        }

        .muted-line {
            margin-top: 3px;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.35;
        }

        /* Footer Signatures + Generated */
        .footer {
            margin-top: 18px;
            border-top: 2px solid var(--line);
            padding-top: 10px;
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 14px;
        }

        .sig {
            border: 2px solid var(--line);
            padding: 12px;
            height: 78px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .sig .label {
            color: var(--muted);
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .10em;
            font-weight: 900;
        }

        .sig .line {
            border-top: 1px dashed var(--muted);
            margin-top: 10px;
        }

        .gen {
            margin-top: 10px;
            color: var(--muted);
            font-size: 11px;
            display: flex;
            justify-content: space-between;
            gap: 12px;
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
    @php
        $rs = restaurant();
    @endphp

    <div class="actions no-print">
        <button class="btn primary" onclick="window.print()">Print</button>
    </div>

    <div class="page">

        {{-- CENTER RESTAURANT HEADER --}}
        <div class="resto-head">
            {{--   @if ($rs?->logo_path)
              <img class="logo" src="{{ asset($r->logo_path) }}" alt="Logo">
            @endif --}}

            <h1 class="name">{{ $rs?->name ?? config('app.name') }}</h1>

            @if ($rs?->address)
                <div class="address">{{ $rs->address }}</div>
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
        <div class="report-head">
            <div class="left">
                <p class="sub">Expense Report • Generated:
                    <span class="mono"
                        style="color:var(--ink);font-weight:900;">{{ now()->format('Y-m-d h:i A') }}</span>
                </p>
            </div>
            <div class="right">
                <p class="title">EXPENSE REPORT</p>
                <div class="sub">
                    Period:
                    <span class="mono"
                        style="color:var(--ink);font-weight:900;">{{ $fromDate->format('Y-m-d') }}</span>
                    to
                    <span class="mono" style="color:var(--ink);font-weight:900;">{{ $toDate->format('Y-m-d') }}</span>
                </div>
            </div>
        </div>

        {{-- SUMMARY + FILTER --}}
        <div class="grid">
            <div class="card">
                <h3>Summary</h3>
                <div class="kv">
                    <div class="k">Total Amount</div>
                    <div class="v mono">{{ number_format($totalAmount, 2) }}</div>

                    <div class="k">Total Entries</div>
                    <div class="v mono">{{ number_format($totalRows) }}</div>

                    <div class="k">Average</div>
                    <div class="v mono">{{ number_format($totalRows > 0 ? $totalAmount / $totalRows : 0, 2) }}</div>
                </div>
            </div>

            <div class="card">
                <h3>Filter</h3>
                <div class="kv">
                    <div class="k">Expense Account</div>
                    <div class="v">
                        @if ($typeId)
                            {{ optional($types->firstWhere('id', (int) $typeId))->name ?? 'Selected' }}
                        @else
                            All
                        @endif
                    </div>

                    <div class="k">Prepared By</div>
                    <div class="v">{{ \App\StorePanel\Helpers\storeConfigHelper::actor()->name ?? 'System' }}</div>
                </div>
            </div>
        </div>

        {{-- CATEGORY SUMMARY --}}
        <div class="section">
            <div class="section-h">
                <div>Expense Account Summary</div>
                <div class="badge">Accounts: {{ count($byTypeSimple ?? []) }}</div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Expense Account</th>
                        <th class="right" style="width:25%;">Amount</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse(($byTypeSimple ?? []) as $r)
                        <tr>
                            <td>{{ $r->type_name }}</td>
                            <td class="right mono" style="font-weight:900;">{{ number_format($r->total_amount, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" style="padding:14px; color:#6b7280; text-align:center;">No data found
                            </td>
                        </tr>
                    @endforelse
                </tbody>

                @if (!empty($byTypeSimple) && count(($byTypeSimple) ?? []))
                    <tfoot>
                        <tr class="grand-row">
                            <td>Total</td>
                            <td class="right mono">{{ number_format($totalAmount, 2) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        {{-- DETAILS (GROUPED) --}}
        <div class="section">
            <div class="section-h">
                <div>Expense Details</div>
                <div class="badge">Rows: {{ count($rows ?? []) }}</div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th style="width:55px;">SL</th>
                        <th style="width:170px;">Expense Account</th>
                        <th>Description</th>
                        <th style="width:150px;">Payment</th>
                        <th class="right" style="width:120px;">Amount</th>
                    </tr>
                </thead>

                <tbody>
                    @php $sl = 1; @endphp

                    @forelse(($grouped ?? []) as $g)
                        <tr>
                            <td colspan="5">{{ $g['type_name'] }}</td>
                        </tr>

                        @foreach ($g['items'] as $e)
                            <tr>
                                <td>{{ $sl++ }}</td>
                                <td>{{ $e->ledgerAccount?->name ?? '—' }}</td>
                                <td>
                                    <div style="font-weight:900;">{{ $e->description }}</div>
                                    <div class="muted-line">
                                        Date:
                                        <span class="mono" style="color:var(--ink);font-weight:900;">
                                            {{ \Carbon\Carbon::parse($e->expense_date)->format('Y-m-d') }}
                                        </span>
                                        @if ($e->paid_to)
                                            &nbsp; • &nbsp; Paid To:
                                            <span style="color:var(--ink);font-weight:900;">{{ $e->paid_to }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td>{{ ucwords(str_replace('_', ' ', $e->payment_method)) }}</td>
                                <td class="right mono" style="font-weight:900;">{{ number_format($e->amount, 2) }}</td>
                            </tr>
                        @endforeach

                        <tr class="subtotal-row">
                            <td colspan="4" class="right">Subtotal</td>
                            <td class="right mono">{{ number_format($g['subtotal'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="padding:14px; color:#6b7280; text-align:center;">No data found
                            </td>
                        </tr>
                    @endforelse
                </tbody>

                @if (!empty($grouped) && count(($grouped) ?? []))
                    <tfoot>
                        <tr class="grand-row">
                            <td colspan="4" class="right">Grand Total</td>
                            <td class="right mono">{{ number_format($totalAmount, 2) }}</td>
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

        <div class="gen">
            <div>Generated by:
                <span style="color:var(--ink);font-weight:900;">{{ \App\StorePanel\Helpers\storeConfigHelper::actor()->name ?? 'System' }}</span>
            </div>
            <div>{{ $rs?->name ?? config('app.name') }}</div>
        </div>

    </div>
</body>

</html>
