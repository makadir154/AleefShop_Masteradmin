<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Supplier Statement</title>

    <style>
        :root {
            --ink: #111827;
            --muted: #6b7280;
            --line: #e5e7eb;
            --soft: #f3f4f6;
            --soft2: #f9fafb;
            --paper: #fff;
            --danger: #b91c1c;
            --ok: #166534;
            --warn: #9a3412;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial;
            color: var(--ink);
            background: #fff;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Top actions */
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
            letter-spacing: .02em;
        }

        .btn.primary {
            background: var(--ink);
            color: #fff;
        }

        /* Page */
        .page {
          
            min-height: 297mm;
            padding: 12mm;
            margin: 0 auto;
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

        /* Report header */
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

        .pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 1px solid var(--line);
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 11px;
            color: var(--ink);
            background: #fff;
            font-weight: 900;
            white-space: nowrap;
        }

        .dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--muted);
        }

        .dot.due {
            background: var(--danger);
        }

        .dot.ok {
            background: var(--ok);
        }

        /* Summary blocks */
        .grid {
            display: grid;
            grid-template-columns: 1.3fr .7fr;
            gap: 12px;
            margin-bottom: 14px;
        }

        .card {
            border: 2px solid var(--line);
            padding: 12px;
            background: var(--paper);
        }

        .card h3 {
            margin: 0 0 10px 0;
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

        .balanceDue {
            color: var(--danger);
        }

        .balanceOk {
            color: var(--ok);
        }

        /* Type badge inside rows */
        .type-badge {
            display: inline-flex;
            border: 1px solid var(--line);
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 900;
            letter-spacing: .08em;
            text-transform: uppercase;
            background: #fff;
            color: var(--ink);
            margin-right: 8px;
            white-space: nowrap;
        }

        .tb-opening {
            border-color: #f59e0b;
            color: #9a3412;
            background: #fff7ed;
        }

        .tb-purchase {
            border-color: #93c5fd;
            color: #1e3a8a;
            background: #eff6ff;
        }

        .tb-payment {
            border-color: #86efac;
            color: #14532d;
            background: #f0fdf4;
        }

        .tb-return {
            border-color: #d8b4fe;
            color: #5b21b6;
            background: #faf5ff;
        }

        /* Table */
        table {
            width: 100%;
            border-collapse: collapse;
            border: 2px solid var(--line);
        }

        thead th {
            background: var(--soft);
            border: 1px solid var(--line);
            font-size: 11px;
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

        .row-opening td {
            background: #fff7ed;
            font-weight: 900;
        }

        /* Prevent row split on print */
        tr,
        td,
        th {
            page-break-inside: avoid;
        }

        /* Signature footer */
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

        .note-bottom {
            margin-top: 10px;
            font-size: 11px;
            color: var(--muted);
            line-height: 1.45;
        }

        @page {
            size: A4;
            margin: 10mm;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            .actions {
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

        $supName = $supplier?->name ?? '—';
        $supCode = $supplier?->code ?? '—';
        $supPhone = $supplier?->phone ?? '';
        $supEmail = $supplier?->email ?? '';
        $supAddress = $supplier?->address ?? '';

        $ending = (float) ($endingBalance ?? 0);

        // > 0 = payable to supplier = DUE
        $isDue = $ending > 0;
        $statusText = $isDue ? 'DUE' : 'ADVANCE / CLEAR';
    @endphp

    <div class="actions no-print">
        <button class="btn primary" onclick="window.print()">Print</button>
    </div>

    <div class="page">

        {{-- Company header --}}
        <div class="resto">
          {{--   @if ($rs?->logo_path)
                <img class="logo" src="{{ asset($rs->logo_path) }}" alt="Logo">
            @endif --}}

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
                <h2>SUPPLIER STATEMENT</h2>

                <div class="sub">
                    Supplier:
                    <span class="mono" style="font-weight:900;color:var(--ink)">{{ $supName }}</span>
                    <span class="mono" style="color:var(--muted)">({{ $supCode }})</span>
                    &nbsp; • &nbsp;
                    <span class="pill">
                        <span class="dot {{ $isDue ? 'due' : 'ok' }}"></span>
                        {{ $statusText }}
                    </span>
                    <br>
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

        {{-- Summary blocks --}}
        <div class="grid">

            {{-- Supplier + totals --}}
            <div class="card">
                <h3>Supplier & Summary</h3>

                <div class="kv">
                    <div class="k">Supplier</div>
                    <div class="v">{{ $supName }} <span class="mono"
                            style="color:var(--muted)">({{ $supCode }})</span></div>

                    <div class="k">Phone</div>
                    <div class="v">{{ $supPhone ?: '—' }}</div>

                    <div class="k">Email</div>
                    <div class="v">{{ $supEmail ?: '—' }}</div>

                    <div class="k">Address</div>
                    <div class="v">{{ $supAddress ?: '—' }}</div>

                    <div class="k">Total Debit (Bill)</div>
                    <div class="v mono">{{ number_format((float) ($totalDebit ?? 0), 2) }}</div>

                    <div class="k">Total Credit (Paid/Return)</div>
                    <div class="v mono">{{ number_format((float) ($totalCredit ?? 0), 2) }}</div>

                    <div class="k">Closing Balance</div>
                    <div class="v mono {{ $isDue ? 'balanceDue' : 'balanceOk' }}">
                        {{ number_format($ending, 2) }}
                    </div>
                </div>
            </div>

            {{-- Legend --}}
            <div class="card">
                <h3>How to read</h3>
                <div class="sub">
                    <b style="color:var(--ink)">Debit</b> increases payable (Opening + Purchases).<br>
                    <b style="color:var(--ink)">Credit</b> reduces payable (Payments / Returns).<br>
                    Running Balance = Previous + Debit − Credit.<br>
                    <span class="mono" style="font-weight:900;color:var(--ink);">
                        Balance &gt; 0
                    </span>
                    means supplier due.
                </div>

                <div style="margin-top:10px; font-size:11px; color:var(--muted); line-height:1.45;">
                    Prepared By:
                    <span style="font-weight:900;color:var(--ink)">{{ \App\StorePanel\Helpers\storeConfigHelper::actor()->name ?? 'System' }}</span>
                </div>
            </div>
        </div>

        {{-- Table --}}
        <table>
            <thead>
                <tr>
                    <th style="width:115px;">Date</th>
                    <th style="width:150px;">Ref</th>
                    <th>Description</th>
                    <th class="right" style="width:120px;">Debit</th>
                    <th class="right" style="width:120px;">Credit</th>
                    <th class="right" style="width:135px;">Balance</th>
                </tr>
            </thead>

            <tbody>
                @forelse($rows as $r)
                    @php
                        $type = (string) ($r->type ?? '');
                        $isOpeningRow = $type === 'opening' || ($r->ref ?? '') === 'OPENING';

                        $badgeClass = match ($type) {
                            'opening' => 'tb-opening',
                            'purchase' => 'tb-purchase',
                            'payment' => 'tb-payment',
                            'purchase_return' => 'tb-return',
                            default => '',
                        };

                        $typeText = strtoupper(str_replace('_', ' ', $type ?: 'entry'));
                        $bal = (float) ($r->balance ?? 0);
                    @endphp

                    <tr class="{{ $isOpeningRow ? 'row-opening' : '' }}">
                        <td class="mono">{{ \Illuminate\Support\Carbon::parse($r->date)->format('Y-m-d') }}</td>
                        <td class="mono">{{ $r->ref }}</td>
                        <td>
                            <span class="type-badge {{ $badgeClass }}">{{ $typeText }}</span>
                            {{ $r->description }}
                            @if ($isOpeningRow)
                                <div style="margin-top:4px; font-size:11px; color:var(--muted);">
                                    Opening balance before selected period
                                </div>
                            @endif
                        </td>
                        <td class="right mono" style="font-weight:900;">{{ number_format((float) $r->debit, 2) }}</td>
                        <td class="right mono" style="font-weight:900;">{{ number_format((float) $r->credit, 2) }}</td>

                        <td class="right mono"
                            style="font-weight:900; color: {{ $bal > 0 ? 'var(--danger)' : 'var(--ok)' }};">
                            {{ number_format($bal, 2) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="padding:14px;color:var(--muted);text-align:center;">
                            No entries found.
                        </td>
                    </tr>
                @endforelse
            </tbody>

            <tfoot>
                <tr>
                    <td colspan="3">Total</td>
                    <td class="right mono">{{ number_format((float) ($totalDebit ?? 0), 2) }}</td>
                    <td class="right mono">{{ number_format((float) ($totalCredit ?? 0), 2) }}</td>
                    <td class="right mono">{{ number_format($ending, 2) }}</td>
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

        <div class="note-bottom">
            This statement is system-generated. Please verify against purchase invoices and payment vouchers if needed.
        </div>

    </div>
</body>

</html>
