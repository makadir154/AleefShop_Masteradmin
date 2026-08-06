<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Salary Report</title>

    <style>
        :root {
            --ink: #111827;
            --muted: #6b7280;
            --line: #e5e7eb;
            --soft: #f3f4f6;
            --soft2: #f9fafb;
            --paper: #ffffff;

            --ok: #16a34a;
            --bad: #dc2626;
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

        /* Action bar */
        .bar {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin: 10px auto;
            /* width: 210mm; */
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
            /* width: 210mm; */
            margin: 0 auto;
            padding: 12mm;
        }

        /* Restaurant header */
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
            font-size: 18px;
            font-weight: 900;
            letter-spacing: .08em;
        }

        .sub {
            margin-top: 6px;
            color: var(--muted);
            font-size: 12px;
        }

        .mono {
            font-family: ui-monospace, Menlo, Consolas, "Courier New", monospace;
        }

        /* Summary cards */
        .cards {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 10px;
            margin: 14px 0;
        }

        .card {
            border: 2px solid var(--line);
            padding: 10px;
        }

        .k {
            color: var(--muted);
            font-size: 11px;
            font-weight: 900;
            text-transform: uppercase;
        }

        .v {
            margin-top: 6px;
            font-size: 15px;
            font-weight: 900;
        }

        /* ===== TABLE (FULL BORDER PROFESSIONAL) ===== */
        table {
            width: 100%;
            border-collapse: collapse;
            border: 2px solid var(--line);
            margin-top: 8px;
        }

        thead th {
            background: var(--soft);
            border: 1px solid var(--line);
            padding: 9px 10px;
            font-size: 11px;
            font-weight: 900;
            text-align: left;
            white-space: nowrap;
        }

        tbody td {
            border: 1px solid var(--line);
            padding: 8px 10px;
            font-size: 11px;
            vertical-align: top;
        }

        .right {
            text-align: right;
        }

        .center {
            text-align: center;
        }

        .emp-name {
            font-weight: 900;
        }

        .emp-code {
            margin-top: 2px;
            font-size: 10px;
            color: var(--muted);
        }

        .pos {
            color: var(--ok);
            font-weight: 900;
        }

        .neg {
            color: var(--bad);
            font-weight: 900;
        }

        /* Footer */
        .foot {
            margin-top: 12px;
            color: var(--muted);
            font-size: 11px;
            display: flex;
            justify-content: space-between;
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
                <h2>SALARY REPORT</h2>
                <div class="sub">
                    Period:
                    <span class="mono">{{ $fromDate->format('Y-m-d') }}</span>
                    to
                    <span class="mono">{{ $toDate->format('Y-m-d') }}</span>
                </div>
            </div>
            <div class="sub" style="text-align:right">
                Generated:<br>
                <span class="mono">{{ now()->format('Y-m-d h:i A') }}</span>
            </div>
        </div>

        {{-- Summary --}}
        @php
            $totalGross   = (float) ($s['totalGross'] ?? 0);
            $totalAdvance = (float) ($s['totalAdvance'] ?? 0);
            $totalPaid    = (float) ($s['totalPaid'] ?? 0);   // ✅ changed
            $totalDue     = (float) ($s['totalDue'] ?? 0);
            $totalStaff   = (int) ($s['totalStaff'] ?? 0);
            $avgPaid      = (float) ($s['avgSalary'] ?? 0);
        @endphp

        <div class="cards">
            <div class="card">
                <div class="k">Total Gross</div>
                <div class="v mono">{{ number_format($totalGross, 2) }}</div>
            </div>
            <div class="card">
                <div class="k">Total Paid</div>
                <div class="v mono">{{ number_format($totalPaid, 2) }}</div>
                <div class="sub" style="margin-top:4px;">Advance:
                    <span class="mono">{{ number_format($totalAdvance, 2) }}</span>
                </div>
            </div>
            <div class="card">
                <div class="k">Total Due</div>
                <div class="v mono {{ $totalDue >= 0 ? 'pos' : 'neg' }}">{{ number_format($totalDue, 2) }}</div>
                <div class="sub" style="margin-top:4px;">{{ $totalDue >= 0 ? 'Payable' : 'Overpaid' }}</div>
            </div>
            <div class="card">
                <div class="k">Total Staff</div>
                <div class="v">{{ number_format($totalStaff) }}</div>
            </div>
            <div class="card">
                <div class="k">Avg Paid</div>
                <div class="v mono">{{ number_format($avgPaid, 2) }}</div>
            </div>
        </div>

        {{-- Table --}}
        <table>
            <thead>
                <tr>
                    <th class="center" style="width:40px;">#</th>
                    <th style="width:130px;">Month</th>
                    <th style="width:95px;">Date</th>
                    <th>Employee</th>
                    <th style="width:130px;">Designation</th>

                    <th class="right" style="width:80px;">Basic</th>
                    <th class="right" style="width:75px;">Bonus</th>
                    <th class="right" style="width:85px;">Ded.</th>
                    <th class="right" style="width:80px;">Adj</th>

                    <th class="right" style="width:85px;">Gross</th>
                    <th class="right" style="width:85px;">Adv Amt</th>  {{-- ✅ changed --}}
                    <th class="right" style="width:85px;">Paid Amt</th> {{-- ✅ changed --}}
                    <th class="right" style="width:85px;">Due</th>
                </tr>
            </thead>

            <tbody>
                @forelse($rows as $i => $r)
                    @php
                        $monthLabel = $r->salary_month
                            ? \Illuminate\Support\Carbon::createFromFormat('Y-m', $r->salary_month)->format('F Y')
                            : '';

                        $name = trim(($r->first_name ?? '') . ' ' . ($r->last_name ?? ''));

                        $due = (float) ($r->due_salary ?? 0);
                    @endphp

                    <tr>
                        <td class="center">{{ $i + 1 }}</td>
                        <td><b>{{ $monthLabel }}</b></td>
                        <td class="mono">{{ \Illuminate\Support\Carbon::parse($r->sheet_date)->format('Y-m-d') }}</td>

                        <td>
                            <div class="emp-name">{{ $name }}</div>
                            <div class="emp-code mono">{{ $r->employee_code }}</div>
                        </td>

                        <td>{{ $r->designation_name ?? '-' }}</td>

                        <td class="right mono">{{ number_format((float) $r->basic_salary, 2) }}</td>
                        <td class="right mono">{{ number_format((float) $r->bonus, 2) }}</td>
                        <td class="right mono">{{ number_format((float) $r->deduction, 2) }}</td>
                        <td class="right mono">{{ number_format((float) $r->adjustment, 2) }}</td>

                        <td class="right mono"><b>{{ number_format((float) $r->gross_salary, 2) }}</b></td>

                        {{-- ✅ new columns --}}
                        <td class="right mono">{{ number_format((float) $r->advance_amount, 2) }}</td>
                        <td class="right mono">{{ number_format((float) $r->paid_amount, 2) }}</td>

                        <td class="right mono">
                            <span class="{{ $due >= 0 ? 'pos' : 'neg' }}">{{ number_format($due, 2) }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="13" class="center" style="padding:18px;color:var(--muted);">
                            No data found
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="foot">
            <div>
                Generated at:
                <span class="mono" style="color:var(--ink);font-weight:900;">{{ now()->format('Y-m-d H:i') }}</span>
            </div>
            <div>{{ $rs?->name ?? config('app.name') }}</div>
        </div>

    </div>
</body>

</html>
