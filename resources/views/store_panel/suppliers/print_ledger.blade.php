<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supplier Ledger</title>

    <style>
        :root {
            --ink: #111827;
            --muted: #6b7280;
            --line: #e5e7eb;
            --soft: #f3f4f6;
            --soft2: #f9fafb;
            --paper: #ffffff;
        }
        * { box-sizing: border-box; }
        body { margin:0; font-family: system-ui,-apple-system,Segoe UI,Roboto,Arial; color:var(--ink); background:#fff; }

        .bar { display:flex; justify-content:flex-end; gap:8px; margin:10px auto; padding:0 12mm; }
        .btn { height:38px; padding:0 14px; border:2px solid var(--ink); background:#fff; cursor:pointer; font-weight:900; font-size:12px; }
        .btn.primary { background:var(--ink); color:#fff; }
        .btn:hover { background:var(--soft2); }
        .btn.primary:hover { filter:brightness(.95); }

        .wrap { margin:0 auto; padding:12mm; }

        .resto { text-align:center; padding-bottom:10px; border-bottom:2px solid var(--line); margin-bottom:14px; }
        .resto .logo { width:64px; height:64px; border-radius:16px; object-fit:cover; border:1px solid var(--line); background:#fff; display:inline-block; margin-bottom:10px; }
        .resto h1 { margin:0; font-size:20px; font-weight:900; letter-spacing:.3px; }
        .resto .addr { margin-top:4px; font-size:12px; color:var(--muted); line-height:1.4; }
        .resto .contact { margin-top:6px; font-size:12px; color:var(--muted); display:flex; justify-content:center; gap:16px; flex-wrap:wrap; }
        .resto .contact b { color:var(--ink); font-weight:900; }
        .sep { width:140px; height:2px; background:var(--line); margin:12px auto 0; }

        .head { display:flex; justify-content:space-between; gap:12px; padding-bottom:10px; border-bottom:2px solid var(--line); margin-bottom:14px; }
        .head h2 { margin:0; font-size:18px; font-weight:900; letter-spacing:.08em; }
        .sub { margin-top:6px; color:var(--muted); font-size:12px; line-height:1.4; }
        .mono { font-family: ui-monospace, Menlo, Consolas, "Courier New", monospace; }
        .badge { display:inline-block; padding:2px 8px; border:1px solid var(--line); border-radius:999px; background:#fff; color:var(--ink); font-size:11px; font-weight:900; }

        .cards { display:grid; grid-template-columns: repeat(4, 1fr); gap:10px; margin:14px 0; }
        .card { border:2px solid var(--line); padding:10px; background:var(--paper); }
        .k { color:var(--muted); font-size:11px; font-weight:900; text-transform:uppercase; letter-spacing:.08em; }
        .v { margin-top:6px; font-size:16px; font-weight:900; }

        .section { border:2px solid var(--line); margin-bottom:14px; background:var(--paper); }
        .section-h { padding:10px 12px; border-bottom:2px solid var(--line); background:var(--soft2); font-weight:900; font-size:13px; display:flex; justify-content:space-between; align-items:center; gap:10px; }

        table { width:100%; border-collapse:collapse; border:2px solid var(--line); }
        thead th { background:var(--soft); border:1px solid var(--line); text-align:left; padding:10px 12px; font-size:12px; font-weight:900; white-space:nowrap; }
        tbody td { border:1px solid var(--line); padding:9px 12px; font-size:12px; }
        .right { text-align:right; }
        .center { text-align:center; }

        .foot { margin-top:10px; color:var(--muted); font-size:11px; display:flex; justify-content:space-between; gap:12px; border-top:2px solid var(--line); padding-top:10px; }

        @page { size:A4; margin:10mm; }
        @media print { .no-print{display:none!important;} .wrap{width:auto; padding:0;} }
    </style>
</head>

<body>
@php
    $rs = restaurant();
    $running = (float)$opening;
@endphp

<div class="bar no-print">
    <button class="btn primary" onclick="window.print()">Print</button>
</div>

<div class="wrap">

    {{-- Restaurant Header --}}
    <div class="resto">
 {{--        @if ($rs?->logo_path)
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

    {{-- Report Head --}}
    <div class="head">
        <div>
            <h2>SUPPLIER LEDGER</h2>
            <div class="sub">
                Period:
                <span class="mono" style="font-weight:900;color:var(--ink)">{{ $fromDate->format('Y-m-d') }}</span>
                to
                <span class="mono" style="font-weight:900;color:var(--ink)">{{ $toDate->format('Y-m-d') }}</span>

                <span style="margin-left:8px;">•</span>
                <span class="badge">Supplier: {{ $supplier->name }} ({{ $supplier->code }})</span>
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
            <div class="k">Opening Balance</div>
            <div class="v mono">{{ number_format($opening, 2) }}</div>
        </div>
        <div class="card">
            <div class="k">Total Debit</div>
            <div class="v mono">{{ number_format($totalDebit, 2) }}</div>
        </div>
        <div class="card">
            <div class="k">Total Credit</div>
            <div class="v mono">{{ number_format($totalCredit, 2) }}</div>
        </div>
        <div class="card">
            <div class="k">Closing Balance</div>
            <div class="v mono">{{ number_format($closing, 2) }}</div>
        </div>
    </div>

    {{-- Statement --}}
    <div class="section">
        <div class="section-h">
            <div>Statement</div>
            <div class="badge">Rows: {{ count(($rows) ?? []) }}</div>
        </div>

        <table>
            <thead>
            <tr>
                <th style="width:110px;">Date</th>
                <th style="width:140px;">Type</th>
                <th style="width:150px;">Reference</th>
                <th>Note</th>
                <th class="right" style="width:120px;">Debit</th>
                <th class="right" style="width:120px;">Credit</th>
                <th class="right" style="width:140px;">Balance</th>
            </tr>
            </thead>
            <tbody>
            {{-- Opening row --}}
            <tr>
                <td class="mono">{{ $fromDate->format('Y-m-d') }}</td>
                <td style="font-weight:900;">Opening</td>
                <td class="mono">—</td>
                <td style="color:var(--muted);">Opening balance before period</td>
                <td class="right mono">0.00</td>
                <td class="right mono">0.00</td>
                <td class="right mono" style="font-weight:900;">{{ number_format($running, 2) }}</td>
            </tr>

            @foreach($rows as $r)
                @php
                    $debit = (float)($r->debit ?? 0);
                    $credit = (float)($r->credit ?? 0);
                    $running = $running + $credit - $debit;

                    $type = match($r->tx_type){
                        'purchase' => 'Purchase',
                        'purchase_return' => 'Purchase Return',
                        'payment' => 'Payment',
                        default => ucfirst((string)$r->tx_type),
                    };
                @endphp
                <tr>
                    <td class="mono">{{ \Carbon\Carbon::parse($r->tx_date)->format('Y-m-d') }}</td>
                    <td style="font-weight:900;">{{ $type }}</td>
                    <td class="mono">{{ $r->ref_no ?? '—' }}</td>
                    <td>{{ $r->note ?: '—' }}</td>
                    <td class="right mono">{{ number_format($debit, 2) }}</td>
                    <td class="right mono">{{ number_format($credit, 2) }}</td>
                    <td class="right mono" style="font-weight:900;">{{ number_format($running, 2) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="foot">
        <div>
            Generated at:
            <span class="mono" style="color:var(--ink);font-weight:900;">{{ now()->format('Y-m-d H:i') }}</span>
        </div>
       {{--  <div>{{ $rs?->name ?? config('app.name') }}</div> --}}
    </div>

</div>
</body>
</html>
