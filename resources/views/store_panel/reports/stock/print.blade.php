<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Stock Report</title>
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
        .btn:hover { background: var(--soft2); }
        .btn.primary:hover { filter: brightness(.95); }

        .wrap { margin: 0 auto; padding: 12mm; }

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

        .mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
        }

        .right { text-align: right; }
        .center { text-align: center; }

        .cards {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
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

        .section {
            border: 2px solid var(--line);
            background: var(--paper);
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
            gap: 10px;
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
            padding: 10px 12px;
            font-size: 12px;
            font-weight: 900;
            text-align: left;
            white-space: nowrap;
        }

        tbody td {
            border: 1px solid var(--line);
            padding: 9px 12px;
            font-size: 12px;
            vertical-align: top;
        }

        .foot {
            margin-top: 12px;
            color: var(--muted);
            font-size: 11px;
            display: flex;
            justify-content: space-between;
            gap: 12px;
            border-top: 2px solid var(--line);
            padding-top: 10px;
        }

        @page { size: A4; margin: 10mm; }

        @media print {
            .no-print { display: none !important; }
            .wrap { width: auto; padding: 0; }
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

        {{-- Report Head --}}
        <div class="head">
            <div>
                <h2>STOCK REPORT</h2>
                <div class="sub">
                    Opening (Products) + Purchases (IN) - Sales (OUT)<br>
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
        <div class="cards">
            <div class="card">
                <div class="k">Total IN</div>
                <div class="v mono">{{ number_format($summary['total_in'], 3) }}</div>
            </div>
            <div class="card">
                <div class="k">Total OUT</div>
                <div class="v mono">{{ number_format($summary['total_out'], 3) }}</div>
            </div>
            <div class="card">
                <div class="k">Total Opening</div>
                <div class="v mono">{{ number_format($summary['total_opening'], 3) }}</div>
            </div>
            <div class="card">
                <div class="k">Total Closing</div>
                <div class="v mono">{{ number_format($summary['total_closing'], 3) }}</div>
            </div>
            <div class="card">
                <div class="k">Stock Value</div>
                <div class="v mono">{{ number_format($summary['total_value'], 2) }}</div>
            </div>
        </div>

        {{-- Table --}}
        <div class="section">
            <div class="section-h">
                <div>Stock Details</div>
                <div class="badge">Rows: {{ is_countable($rows) ? count(($rows) ?? []) : ($rows->count() ?? 0) }}</div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th class="center" style="width:50px;">#</th>
                        <th style="width:120px;">SKU</th>
                        <th>Product</th>
                        <th style="width:90px;">Unit</th>
                        <th class="right" style="width:110px;">Opening</th>
                        <th class="right" style="width:110px;">IN</th>
                        <th class="right" style="width:110px;">OUT</th>
                        <th class="right" style="width:110px;">Closing</th>
                        <th class="right" style="width:120px;">Buy Price</th>
                        <th class="right" style="width:140px;">Value</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $i => $r)
                        <tr>
                            <td class="center">{{ $i + 1 }}</td>
                            <td class="mono" style="font-weight:900;">{{ $r->sku }}</td>
                            <td style="font-weight:900;">{{ $r->name }}</td>

                            <td>
                                {{ $r->unit_short ?? $r->unit_name ?? '-' }}
                            </td>

                            <td class="right mono">{{ number_format($r->opening_balance, 3) }}</td>
                            <td class="right mono">{{ number_format($r->stock_in, 3) }}</td>
                            <td class="right mono">{{ number_format($r->stock_out, 3) }}</td>
                            <td class="right mono" style="font-weight:900;">{{ number_format($r->closing_balance, 3) }}</td>
                            <td class="right mono">{{ number_format($r->buy_price, 2) }}</td>
                            <td class="right mono" style="font-weight:900;">{{ number_format($r->stock_value, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="center" style="padding:18px; color:var(--muted);">No data found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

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
