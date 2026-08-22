<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Shipment {{ $shipment->tracking_no }}</title>
    <style>
        @page {
            size: A4;
            margin: 10mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f3f4f6;
            color: #111827;
            font-family: Inter, "Segoe UI", Arial, Helvetica, sans-serif;
            font-size: 11px;
            line-height: 1.35;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .no-print {
            position: fixed;
            top: 14px;
            right: 14px;
            z-index: 50;
            display: flex;
            gap: 8px;
        }

        .btn {
            height: 34px;
            padding: 0 14px;
            border: 1px solid #111827;
            border-radius: 4px;
            background: #111827;
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
        }

        .btn.secondary {
            background: #fff;
            color: #111827;
        }

        .paper {
            width: 100%;
            max-width: 790px;
            margin: 18px auto;
            background: #fff;
            border: 1px solid #d1d5db;
            box-shadow: 0 8px 22px rgba(17, 24, 39, .10);
        }

        .header {
            display: table;
            width: 100%;
            border-bottom: 2px solid #111827;
            padding: 14px 16px 12px;
        }

        .header-left,
        .header-right {
            display: table-cell;
            vertical-align: top;
        }

        .header-right {
            width: 260px;
            text-align: right;
        }

        .doc-label {
            display: inline-block;
            border: 1px solid #111827;
            padding: 3px 8px;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        h1 {
            margin: 8px 0 4px;
            font-size: 20px;
            line-height: 1.1;
            font-weight: 800;
            letter-spacing: -.02em;
        }

        .muted {
            color: #4b5563;
        }

        .tracking-no {
            margin-top: 4px;
            font-size: 18px;
            font-family: Consolas, Monaco, monospace;
            font-weight: 800;
            letter-spacing: .02em;
        }

        .barcode {
            margin-top: 5px;
            font-family: Consolas, Monaco, monospace;
            font-size: 20px;
            letter-spacing: 2px;
            line-height: 1;
            color: #111827;
        }

        .section {
            padding: 12px 16px;
            border-bottom: 1px solid #d1d5db;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .grid-main {
            display: grid;
            grid-template-columns: 1.05fr .95fr;
            gap: 12px;
        }

        .box {
            border: 1px solid #d1d5db;
            background: #fff;
        }

        .box-title {
            padding: 6px 8px;
            border-bottom: 1px solid #d1d5db;
            background: #f9fafb;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .06em;
        }

        .box-body {
            padding: 8px;
        }

        .name {
            font-size: 14px;
            font-weight: 800;
            margin-bottom: 3px;
        }

        .strong {
            font-weight: 800;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px 12px;
        }

        .info-item {
            display: flex;
            gap: 6px;
            min-height: 18px;
        }

        .info-label {
            flex: 0 0 86px;
            color: #4b5563;
            font-weight: 700;
        }

        .info-value {
            flex: 1;
            font-weight: 700;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #d1d5db;
            padding: 6px 7px;
            vertical-align: top;
        }

        th {
            background: #f9fafb;
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: .04em;
        }

        td.amount {
            text-align: right;
            font-family: Consolas, Monaco, monospace;
            font-weight: 700;
            white-space: nowrap;
        }

        .total-row td {
            background: #111827;
            color: #fff;
            font-weight: 800;
        }

        .due-row td {
            font-weight: 800;
        }

        .status-line {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
        }

        .status-card {
            border: 1px solid #d1d5db;
            padding: 7px 8px;
            background: #f9fafb;
        }

        .status-label {
            font-size: 9px;
            text-transform: uppercase;
            color: #4b5563;
            font-weight: 800;
            letter-spacing: .05em;
        }

        .status-value {
            margin-top: 2px;
            font-size: 12px;
            font-weight: 800;
        }

        .tracking-list {
            border: 1px solid #d1d5db;
        }

        .tracking-item {
            padding: 7px 8px;
            border-bottom: 1px solid #e5e7eb;
        }

        .tracking-item:last-child {
            border-bottom: 0;
        }

        .tracking-head {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            font-weight: 800;
        }

        .tracking-time {
            font-family: Consolas, Monaco, monospace;
            color: #4b5563;
            font-size: 10px;
            white-space: nowrap;
        }

        .footer {
            padding: 10px 16px;
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 12px;
            align-items: end;
        }

        .sign-box {
            padding-top: 24px;
            border-top: 1px solid #111827;
            text-align: center;
            font-size: 10px;
            font-weight: 700;
            color: #374151;
        }

        .note {
            font-size: 10px;
            color: #4b5563;
        }

        @media print {
            body {
                background: #fff !important;
            }

            .no-print {
                display: none !important;
            }

            .paper {
                max-width: none;
                margin: 0;
                border: 0;
                box-shadow: none;
            }

            .section {
                break-inside: avoid;
            }
        }
    </style>
</head>
@php
    $fmt = fn($n) => number_format((float) ($n ?? 0), 2);
    $senderName = $shipment->sender_name ?? ($shipment->sender?->name ?? '-');
    $senderPhone = $shipment->sender_phone ?? ($shipment->sender?->phone ?? '-');
    $senderAddress = $shipment->sender_address ?? ($shipment->sender?->address ?? '-');
    $receiverName = $shipment->receiver_name ?? ($shipment->receiver?->name ?? '-');
    $receiverPhone = $shipment->receiver_phone ?? ($shipment->receiver?->phone ?? '-');
    $receiverAddress = $shipment->receiver_address ?? ($shipment->receiver?->address ?? '-');
@endphp

<body>
    <div class="no-print">
        <button onclick="window.print()" class="btn">Print</button>
        <button onclick="window.close()" class="btn secondary">Close</button>
    </div>

    <main class="paper">
        <section class="header">
            <div class="header-left">
                <div class="doc-label">Courier Shipment</div>
                <h1>Consignment Note</h1>
                <div class="muted strong">Booking Date: {{ optional($shipment->booking_date)->format('Y-m-d') ?: '-' }}</div>
            </div>
            <div class="header-right">
                <div class="muted strong" style="font-size:10px;text-transform:uppercase;letter-spacing:.06em;">Tracking No</div>
                <div class="tracking-no">{{ $shipment->tracking_no }}</div>
                <div class="barcode">||||||||||||||||</div>
            </div>
        </section>

        <section class="section">
            <div class="grid-2">
                <div class="box">
                    <div class="box-title">Sender Details</div>
                    <div class="box-body">
                        <div class="name">{{ $senderName }}</div>
                        <div class="strong">{{ $senderPhone }}</div>
                        <div class="muted" style="margin-top:4px;">{{ $senderAddress }}</div>
                        <div class="muted">
                            {{ collect([$shipment->sender_area ?? null, $shipment->sender_city ?? null])->filter()->join(', ') ?: '-' }}
                        </div>
                    </div>
                </div>
                <div class="box">
                    <div class="box-title">Receiver Details</div>
                    <div class="box-body">
                        <div class="name">{{ $receiverName }}</div>
                        <div class="strong">{{ $receiverPhone }}</div>
                        <div class="muted" style="margin-top:4px;">{{ $receiverAddress }}</div>
                        <div class="muted">
                            {{ collect([$shipment->receiver_area ?? null, $shipment->receiver_city ?? null])->filter()->join(', ') ?: '-' }}
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="section">
            <div class="status-line">
                <div class="status-card">
                    <div class="status-label">Status</div>
                    <div class="status-value">{{ ucwords(str_replace('_', ' ', $shipment->status ?? 'booked')) }}</div>
                </div>
                <div class="status-card">
                    <div class="status-label">Payment</div>
                    <div class="status-value">{{ strtoupper($shipment->payment_type ?? '-') }}</div>
                </div>
                <div class="status-card">
                    <div class="status-label">Priority</div>
                    <div class="status-value">{{ ucfirst($shipment->priority ?? 'normal') }}</div>
                </div>
                <div class="status-card">
                    <div class="status-label">Service</div>
                    <div class="status-value">{{ $shipment->service?->name ?? '-' }}</div>
                </div>
            </div>
        </section>

        <section class="section">
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Route</div>
                    <div class="info-value">{{ $shipment->pickupBranch?->name ?? '-' }} → {{ $shipment->destinationBranch?->name ?? '-' }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Parcel Type</div>
                    <div class="info-value">{{ ucfirst($shipment->parcel_type ?? 'parcel') }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Weight / Qty</div>
                    <div class="info-value">{{ $shipment->weight }} KG / {{ $shipment->quantity }} pcs</div>
                </div>
                <div class="info-item">
                    <div class="info-label">COD Amount</div>
                    <div class="info-value">{{ $fmt($shipment->cod_amount) }}</div>
                </div>
                <div class="info-item" style="grid-column:1/-1;">
                    <div class="info-label">Description</div>
                    <div class="info-value">{{ $shipment->parcel_description ?: '-' }}</div>
                </div>
                @if (!empty($shipment->note))
                    <div class="info-item" style="grid-column:1/-1;">
                        <div class="info-label">Note</div>
                        <div class="info-value">{{ $shipment->note }}</div>
                    </div>
                @endif
            </div>
        </section>

        <section class="section">
            <div class="grid-main">
                <div>
                    <div class="box-title" style="border:1px solid #d1d5db;border-bottom:0;">Tracking History</div>
                    <div class="tracking-list">
                        @forelse($shipment->trackingEvents as $event)
                            <div class="tracking-item">
                                <div class="tracking-head">
                                    <span>{{ ucwords(str_replace('_', ' ', $event->status)) }}</span>
                                    <span class="tracking-time">{{ optional($event->event_time)->format('Y-m-d H:i') }}</span>
                                </div>
                                @if (!empty($event->location))
                                    <div class="muted">{{ $event->location }}</div>
                                @endif
                                @if (!empty($event->note))
                                    <div class="muted">{{ $event->note }}</div>
                                @endif
                            </div>
                        @empty
                            <div class="tracking-item muted">No tracking events.</div>
                        @endforelse
                    </div>
                </div>

                <div>
                    <div class="box-title" style="border:1px solid #d1d5db;border-bottom:0;">Charge Summary</div>
                    <table>
                        <tbody>
                            <tr>
                                <td>Declared Value</td>
                                <td class="amount">{{ $fmt($shipment->declared_value) }}</td>
                            </tr>
                            <tr>
                                <td>COD Amount</td>
                                <td class="amount">{{ $fmt($shipment->cod_amount) }}</td>
                            </tr>
                            <tr>
                                <td>Delivery Charge</td>
                                <td class="amount">{{ $fmt($shipment->delivery_charge) }}</td>
                            </tr>
                            <tr>
                                <td>COD Charge</td>
                                <td class="amount">{{ $fmt($shipment->cod_charge) }}</td>
                            </tr>
                            <tr>
                                <td>Point Discount</td>
                                <td class="amount">{{ $fmt($shipment->point_discount_amount ?? 0) }}</td>
                            </tr>
                            <tr class="total-row">
                                <td>Total Charge</td>
                                <td class="amount">{{ $fmt($shipment->total_charge) }}</td>
                            </tr>
                            <tr>
                                <td>Paid Amount</td>
                                <td class="amount">{{ $fmt($shipment->paid_amount) }}</td>
                            </tr>
                            <tr class="due-row">
                                <td>Due Amount</td>
                                <td class="amount">{{ $fmt($shipment->due_amount) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section class="footer">
            <div class="note">
                This document is system generated. Please keep it for delivery reference.
            </div>
            <div class="sign-box">Sender Signature</div>
            <div class="sign-box">Authorized Signature</div>
        </section>
    </main>

    <script>
        window.addEventListener('load', () => setTimeout(() => window.print(), 350));
    </script>
</body>

</html>
