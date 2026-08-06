<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Report</title>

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

        /* Page */
        .wrap {
            margin: 0 auto;
            padding: 12mm;
        }

        /* Center restaurant header */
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

        /* Summary cards */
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

        /* Sections */
        .section {
            border: 2px solid var(--line);
            margin-bottom: 14px;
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

        /* ===== Tables (FULL BORDER) ===== */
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
            text-align: right;
        }

        .center {
            text-align: center;
        }

        /* Footer */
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
    @php
        $rs = restaurant();
    @endphp

    <div class="bar no-print">
        <button class="btn primary" onclick="window.print()">Print</button>
    </div>

    <div class="wrap">

        {{-- Restaurant Header --}}
        <div class="resto">
          {{--   @if ($rs?->logo_path)
                <img class="logo" src="{{ asset($r->logo_path) }}" alt="Logo">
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
                <h2>PURCHASE REPORT</h2>
                <div class="sub">
                    Period:
                    <span class="mono"
                        style="font-weight:900;color:var(--ink)">{{ $fromDate->format('Y-m-d') }}</span>
                    to
                    <span class="mono" style="font-weight:900;color:var(--ink)">{{ $toDate->format('Y-m-d') }}</span>

                    @if ($supplierId)
                        <span style="margin-left:8px;">•</span>
                        <span class="badge">
                            Supplier: {{ $suppliers->firstWhere('id', $supplierId)?->name }}
                        </span>
                    @endif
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
                <div class="k">Total Purchases</div>
                <div class="v mono">{{ number_format($totalPurchases, 2) }}</div>
            </div>
            <div class="card">
                <div class="k">Total Orders</div>
                <div class="v">{{ number_format($totalOrders) }}</div>
            </div>
            <div class="card">
                <div class="k">Average Order</div>
                <div class="v mono">{{ number_format($avgOrder, 2) }}</div>
            </div>
            <div class="card">
                <div class="k">Active Suppliers</div>
                <div class="v">{{ number_format($activeSuppliers) }}</div>
            </div>
        </div>

        {{-- By Supplier --}}
        <div class="section">
            <div class="section-h">
                <div>Purchases by Supplier</div>
                <div class="badge">Rows: {{ count(($bySupplier) ?? []) }}</div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th class="center" style="width:50px;">#</th>
                        <th>Supplier</th>
                        <th class="right" style="width:120px;">Orders</th>
                        <th class="right" style="width:160px;">Total</th>
                        <th class="right" style="width:160px;">Avg</th>
                        <th class="right" style="width:90px;">%</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bySupplier as $i => $r)
                        <tr>
                            <td class="center mono">{{ $i + 1 }}</td>
                            <td style="font-weight:900;">{{ $r->supplier_name }}</td>
                            <td class="right mono">{{ number_format($r->orders_count) }}</td>
                            <td class="right mono" style="font-weight:900;">{{ number_format($r->total_amount, 2) }}
                            </td>
                            <td class="right mono">{{ number_format($r->avg_order, 2) }}</td>
                            <td class="right">{{ number_format($r->percent, 2) }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="padding:18px; text-align:center; color:var(--muted);">No data</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Recent Orders --}}
        <div class="section">
            <div class="section-h">
                <div>Recent Purchase Orders</div>
                <div class="badge">Rows: {{ count(($recent) ?? []) }}</div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th class="center" style="width:50px;">#</th>
                        <th style="width:140px;">PO</th>
                        <th style="width:120px;">Date</th>
                        <th>Supplier</th>
                        <th class="right" style="width:90px;">Items</th>
                        <th class="right" style="width:160px;">Total</th>
                        <th style="width:120px;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recent as $i => $p)
                        <tr>
                            <td class="center mono">{{ $i + 1 }}</td>
                            <td class="mono" style="font-weight:900;">{{ $p->po_number }}</td>
                            <td class="mono">{{ \Carbon\Carbon::parse($p->purchase_date)->format('Y-m-d') }}</td>
                            <td>{{ $p->supplier?->name }}</td>
                            <td class="right mono">{{ number_format($p->items_count) }}</td>
                            <td class="right mono" style="font-weight:900;">{{ number_format($p->total_amount, 2) }}
                            </td>
                            <td>{{ ucfirst($p->status) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="padding:18px; text-align:center; color:var(--muted);">No orders
                            </td>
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
