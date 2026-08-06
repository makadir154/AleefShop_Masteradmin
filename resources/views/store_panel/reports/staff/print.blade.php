<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Report</title>
    <style>
        :root{
            --ink:#111827;
            --muted:#6b7280;
            --line:#e5e7eb;
            --soft:#f3f4f6;
            --soft2:#f9fafb;
            --paper:#ffffff;
        }

        *{ box-sizing:border-box; }
        body{
            margin:0;
            font-family: ui-sans-serif,system-ui,-apple-system,Segoe UI,Roboto,Arial;
            color:var(--ink);
            background:#fff;
        }

        /* action bar */
        .actions{
            margin:12px auto;
            padding:0 14mm;
            display:flex;
            justify-content:flex-end;
            gap:8px;
        }
        .btn{
            height:38px;
            padding:0 14px;
            border:2px solid var(--ink);
            background:#fff;
            cursor:pointer;
            font-weight:900;
            font-size:12px;
        }
        .btn.primary{ background:var(--ink); color:#fff; }
        .btn:hover{ background:var(--soft2); }
        .btn.primary:hover{ filter:brightness(.95); }

        /* page */
        .page{
            min-height:297mm;
            padding:14mm;
            margin:0 auto;
        }

        /* restaurant header (center) */
        .resto{
            text-align:center;
            padding-bottom:10px;
            border-bottom:2px solid var(--line);
            margin-bottom:14px;
        }
        .resto .logo{
            width:64px;height:64px;
            border-radius:16px;
            object-fit:cover;
            border:1px solid var(--line);
            background:#fff;
            display:inline-block;
            margin-bottom:10px;
        }
        .resto h1{
            margin:0;
            font-size:20px;
            font-weight:900;
            letter-spacing:.3px;
        }
        .resto .addr{
            margin-top:4px;
            font-size:12px;
            color:var(--muted);
            line-height:1.4;
        }
        .resto .contact{
            margin-top:6px;
            font-size:12px;
            color:var(--muted);
            display:flex;
            justify-content:center;
            gap:16px;
            flex-wrap:wrap;
        }
        .resto .contact b{ color:var(--ink); font-weight:900; }
        .sep{
            width:140px;height:2px;
            background:var(--line);
            margin:12px auto 0;
        }

        /* report header */
        .header{
            display:flex;
            justify-content:space-between;
            align-items:flex-start;
            gap:16px;
            padding-bottom:10px;
            border-bottom:2px solid var(--line);
            margin-bottom:14px;
        }
        .brand h2{
            margin:0;
            font-size:18px;
            font-weight:900;
            letter-spacing:.08em;
        }
        .brand p{
            margin:6px 0 0;
            color:var(--muted);
            font-size:12px;
            line-height:1.4;
        }
        .meta{ text-align:right; }
        .meta .title{
            margin:0;
            font-size:18px;
            font-weight:900;
            letter-spacing:.08em;
        }
        .meta .sub{
            margin-top:6px;
            color:var(--muted);
            font-size:12px;
            line-height:1.4;
        }

        .grid{
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:12px;
            margin-bottom:14px;
        }
        .card{
            border:2px solid var(--line);
            padding:12px;
            background:var(--paper);
        }
        .card h3{
            margin:0 0 8px;
            font-size:12px;
            text-transform:uppercase;
            letter-spacing:.08em;
            color:var(--muted);
            font-weight:900;
        }
        .kv{
            display:grid;
            grid-template-columns:150px 1fr;
            gap:6px 10px;
            font-size:12px;
        }
        .kv .k{ color:var(--muted); }
        .kv .v{ font-weight:900; }

        .mono{
            font-family: ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,"Courier New",monospace;
        }

        .section{
            border:2px solid var(--line);
            margin-bottom:14px;
            background:var(--paper);
        }
        .section-h{
            padding:10px 12px;
            border-bottom:2px solid var(--line);
            background:var(--soft2);
            font-weight:900;
            font-size:13px;
            display:flex;
            justify-content:space-between;
            align-items:center;
            gap:10px;
        }
        .badge{
            display:inline-block;
            padding:2px 8px;
            border:1px solid var(--line);
            border-radius:999px;
            font-size:11px;
            background:#fff;
            font-weight:900;
        }

        /* FULL BORDER TABLE */
        table{
            width:100%;
            border-collapse:collapse;
            border:2px solid var(--line);
        }
        thead th{
            background:var(--soft);
            border:1px solid var(--line);
            font-size:12px;
            text-align:left;
            padding:10px 10px;
            font-weight:900;
            white-space:nowrap;
        }
        tbody td{
            border:1px solid var(--line);
            padding:9px 10px;
            font-size:12px;
            vertical-align:top;
        }
        tfoot td{
            border:1px solid var(--line);
            padding:10px 10px;
            font-size:12px;
            font-weight:900;
            background:var(--soft2);
        }

        .right{ text-align:right; }
        .center{ text-align:center; }

        /* employee cell */
        .emp-name{ font-weight:900; color:var(--ink); }
        .emp-code{ color:var(--muted); font-size:11px; margin-top:2px; }

        /* footer */
        .foot{
            margin-top:12px;
            color:var(--muted);
            font-size:11px;
            display:flex;
            justify-content:space-between;
            gap:12px;
            border-top:2px solid var(--line);
            padding-top:10px;
        }

        @page{ size:A4; margin:10mm; }
        @media print{
            .no-print{ display:none !important; }
            .page{ padding:0; width:auto; min-height:auto; }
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

    {{-- Restaurant Header --}}
    <div class="resto">
        @if($rs?->logo_path)
            {{-- ✅ fixed: $r -> $rs --}}
            <img class="logo" src="{{ asset($rs->logo_path) }}" alt="Logo">
        @endif

        <h1>{{ $rs?->name ?? config('app.name') }}</h1>

        @if($rs?->address)
            <div class="addr">{{ $rs->address }}</div>
        @endif

        <div class="contact">
            @if($rs?->mobile)
                <span><b>Mobile:</b> {{ $rs->mobile }}</span>
            @endif
            @if($rs?->email)
                <span><b>Email:</b> {{ $rs->email }}</span>
            @endif
        </div>

        <div class="sep"></div>
    </div>

    {{-- Report Header --}}
    <div class="header">
        <div class="brand">
            <h2>STAFF REPORT</h2>
            <p>Generated: <span class="mono">{{ now()->format('Y-m-d h:i A') }}</span></p>
        </div>

        <div class="meta">
            <p class="title">FILTERS</p>
            <div class="sub">
                Designation:
                <span class="mono">
                    {{ $designationId ? (optional($designations->firstWhere('id', (int) $designationId))->name ?? 'Selected') : 'All' }}
                </span><br>
                Status:
                <span class="mono">{{ $status ?: 'All' }}</span>
            </div>
        </div>
    </div>

    {{-- Summary (UPDATED) --}}
    <div class="grid">
        <div class="card">
            <h3>Summary (Filtered)</h3>
            <div class="kv">
                <div class="k">Total Staff</div>
                <div class="v mono">{{ number_format($totalStaff) }}</div>

                <div class="k">Basic Salary</div>
                <div class="v mono">{{ number_format($sumBasic ?? 0, 2) }}</div>

                <div class="k">Total Salary</div>
                <div class="v mono">{{ number_format($sumTotal ?? $totalSalary ?? 0, 2) }}</div>

                <div class="k">Total Advance</div>
                <div class="v mono">{{ number_format($sumAdvance ?? 0, 2) }}</div>

                <div class="k">Total Deduction</div>
                <div class="v mono">{{ number_format($sumDeduct ?? 0, 2) }}</div>

                <div class="k">Net Salary</div>
                <div class="v mono">{{ number_format($sumNet ?? 0, 2) }}</div>

                <div class="k">Due Salary</div>
                <div class="v mono">{{ number_format($sumDue ?? 0, 2) }}</div>

                <div class="k">Avg Salary (Basic)</div>
                <div class="v mono">
                    {{ number_format(($totalStaff ?? 0) > 0 ? (($sumBasic ?? 0) / max(1, $totalStaff)) : 0, 2) }}
                </div>
            </div>
        </div>

        <div class="card">
            <h3>Overall Status</h3>
            <div class="kv">
                <div class="k">Active</div>
                <div class="v mono">{{ number_format($activeCount) }}</div>

                <div class="k">Inactive</div>
                <div class="v mono">{{ number_format($inactiveCount) }}</div>

                <div class="k">On Leave</div>
                <div class="v mono">{{ number_format($onLeaveCount) }}</div>
            </div>
        </div>
    </div>

    {{-- Staff List (UPDATED COLUMNS) --}}
    <div class="section">
        <div class="section-h">
            <div>Staff List</div>
            <div class="badge">Rows: {{ count(($rows) ?? []) }}</div>
        </div>

        <table>
            <thead>
                <tr>
                    <th class="center" style="width:34px;">#</th>
                    <th style="width:20%;">Employee</th>
                    <th style="width:12%;">Designation</th>

                    <th style="width:11%;">Phone</th>
                    <th style="width:9%;">Status</th>

                    <th class="right" style="width:10%;">Basic</th>
                    <th class="right" style="width:10%;">Total</th>
                    <th class="right" style="width:9%;">Advance</th>
                    <th class="right" style="width:9%;">Deduction</th>
                    <th class="right" style="width:10%;">Net</th>
                    <th class="right" style="width:10%;">Due</th>

                    <th style="width:10%;">Joining</th>
                </tr>
            </thead>

            <tbody>
                @forelse($rows as $i => $s)
                    @php
                        // ✅ safe numeric fallbacks
                        $basic = (float) ($s->basic_salary ?? $s->monthly_salary ?? 0);
                        $total = (float) ($s->total_salary ?? 0);
                        $adv   = (float) ($s->total_advance ?? 0);
                        $ded   = (float) ($s->total_deduction ?? 0);
                        $net   = (float) ($s->net_salary ?? ($total - $adv - $ded));
                        $due   = (float) ($s->due_salary ?? max(0, $basic - $net));
                    @endphp

                    <tr>
                        <td class="center">{{ $i + 1 }}</td>

                        <td>
                            <div class="emp-name">{{ trim($s->first_name . ' ' . $s->last_name) }}</div>
                            <div class="emp-code mono">{{ $s->employee_code }}</div>
                        </td>

                        <td>{{ $s->designation?->name }}</td>

                        <td class="mono">{{ $s->phone }}</td>

                        <td style="font-weight:900">{{ strtoupper(str_replace('_', ' ', $s->status)) }}</td>

                        <td class="right mono" style="font-weight:900">{{ number_format($basic, 2) }}</td>
                        <td class="right mono" style="font-weight:900">{{ number_format($total, 2) }}</td>
                        <td class="right mono">{{ number_format($adv, 2) }}</td>
                        <td class="right mono">{{ number_format($ded, 2) }}</td>

                        <td class="right mono" style="font-weight:900;">
                            {{ number_format($net, 2) }}
                        </td>

                        <td class="right mono" style="font-weight:900; {{ $due > 0 ? 'color:#b91c1c' : 'color:var(--ink)' }}">
                            {{ number_format($due, 2) }}
                        </td>

                        <td class="mono">
                            {{ $s->joining_date ? \Illuminate\Support\Carbon::parse($s->joining_date)->format('Y-m-d') : '—' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="12" class="center" style="padding:14px; color:var(--muted);">No data found</td>
                    </tr>
                @endforelse
            </tbody>

            {{-- Footer totals --}}
            <tfoot>
                <tr>
                    <td colspan="5" class="right">Totals</td>
                    <td class="right mono">{{ number_format($sumBasic ?? 0, 2) }}</td>
                    <td class="right mono">{{ number_format($sumTotal ?? ($totalSalary ?? 0), 2) }}</td>
                    <td class="right mono">{{ number_format($sumAdvance ?? 0, 2) }}</td>
                    <td class="right mono">{{ number_format($sumDeduct ?? 0, 2) }}</td>
                    <td class="right mono">{{ number_format($sumNet ?? 0, 2) }}</td>
                    <td class="right mono">{{ number_format($sumDue ?? 0, 2) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="foot">
        <div>
            Generated at:
            <span class="mono" style="color:var(--ink);font-weight:900;">
                {{ now()->format('Y-m-d H:i') }}
            </span>
        </div>
        <div>{{ $rs?->name ?? config('app.name') }}</div>
    </div>

</div>
</body>
</html>
