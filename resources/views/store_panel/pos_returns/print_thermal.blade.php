{{-- resources/views/pos_returns/print_thermal.blade.php --}}
@php
    $shop = restaurant();
    // $return, $items, $payments expected
    $paper = request('paper', '80'); // 80 or 58
    $w = $paper === '58' ? '58mm' : '80mm';
@endphp
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Return Slip • {{ $return->return_no ?? '' }}</title>

    <style>
        @page {
            size: {{ $w }} auto;
            margin: 6mm;
        }

        * { box-sizing: border-box; }

        body {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace;
            font-size: 12px;
            line-height: 1.35;
            margin: 0;
            color: #000;
        }

        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: 700; }
        .muted { color: #444; }

        .hr {
            border-top: 1px dashed #000;
            margin: 8px 0;
        }

        .row {
            display: flex;
            justify-content: space-between;
            gap: 8px;
        }

        .col { flex: 1; }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 3px 0;
            vertical-align: top;
        }

        th { font-weight: 700; }

        .small { font-size: 11px; }
        .big { font-size: 14px; font-weight: 800; }
        .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace; }

        /* ✅ no print button now */
    </style>
</head>

<body>

    <div class="center">
        <div class="big">{{ $shop->name ?? 'My Shop' }}</div>
        <div class="small muted">{{ $shop->address ?? '' }}</div>
        <div class="small muted">{{ $shop->mobile ?? '' }}</div>
    </div>

    <div class="hr"></div>

    <div class="row small">
        <div class="col">
            <div><span class="bold">Return:</span> {{ $return->return_no ?? '-' }}</div>
            <div><span class="bold">Mode:</span> {{ strtoupper($return->mode ?? 'REFUND') }}</div>
        </div>
        <div class="col right">
            <div>
                <span class="bold">Date:</span>
                {{ optional($return->returned_at)->format('Y-m-d H:i') ?? ($return->return_date ?? '') }}
            </div>
            <div><span class="bold">Cashier:</span> {{ $return->user?->name ?? '-' }}</div>
        </div>
    </div>

    @if (!empty($return->sale_id))
        <div class="small">
            <span class="bold">Invoice:</span> {{ $return->sale?->invoice_no ?? $return->sale_id }}
        </div>
    @endif

    @if (!empty($return->customer_id))
        <div class="small">
            <span class="bold">Customer:</span> {{ $return->customer?->name ?? '#' . $return->customer_id }}
        </div>
    @endif

    @if (!empty($return->reason))
        <div class="small"><span class="bold">Reason:</span> {{ $return->reason }}</div>
    @endif

    @if (!empty($return->note))
        <div class="small"><span class="bold">Note:</span> {{ $return->note }}</div>
    @endif

    <div class="hr"></div>

    <table class="small">
        <thead>
            <tr>
                <th class="bold">Item</th>
                <th class="bold right">Qty</th>
                <th class="bold right">Price</th>
                <th class="bold right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $it)
                <tr>
                    <td>
                        <div class="bold">{{ $it->product?->name ?? ($it->name ?? 'Item') }}</div>
                        @if (!empty($it->product?->sku))
                            <div class="muted small">{{ $it->product->sku }}</div>
                        @endif
                    </td>
                    <td class="right">{{ number_format((float) $it->qty, 3) }}</td>
                    <td class="right">{{ number_format((float) $it->unit_price, 2) }}</td>
                    <td class="right">{{ number_format((float) $it->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="hr"></div>

    <div class="small">
        <div class="row">
            <div class="bold">Subtotal</div>
            <div class="right">{{ number_format((float) ($return->subtotal ?? 0), 2) }}</div>
        </div>

        <div class="row">
            <div class="bold">Discount</div>
            <div class="right">- {{ number_format((float) ($return->discount ?? 0), 2) }}</div>
        </div>

        <div class="row">
            <div class="bold">VAT</div>
            <div class="right">+ {{ number_format((float) ($return->vat ?? 0), 2) }}</div>
        </div>

        <div class="hr"></div>

        <div class="row big">
            <div class="bold">RETURN TOTAL</div>
            <div class="right">{{ number_format((float) ($return->total ?? 0), 2) }}</div>
        </div>
    </div>

    @if (($return->mode ?? '') === 'exchange')
        <div class="hr"></div>
        <div class="small">
            <div class="row">
                <div class="bold">Exchange Sale</div>
                <div class="right">{{ $return->exchange_sale?->invoice_no ?? ($return->exchange_sale_id ?? '-') }}</div>
            </div>
            <div class="row">
                <div class="bold">Exchange Total</div>
                <div class="right">{{ number_format((float) ($return->exchange_sale_total ?? 0), 2) }}</div>
            </div>
            <div class="row">
                <div class="bold">Difference</div>
                <div class="right">
                    {{ number_format((float) (($return->exchange_sale_total ?? 0) - ($return->total ?? 0)), 2) }}
                </div>
            </div>
        </div>
    @endif

    @if (($payments ?? collect())->count())
        <div class="hr"></div>
        <div class="small bold">Payments / Refund:</div>

        @foreach ($payments as $p)
            <div class="row small">
                <div>
                    {{ $p->method?->name ?? ($p->paymentMethod?->name ?? 'Method') }}
                    @if (!empty($p->reference))
                        <span class="muted">({{ $p->reference }})</span>
                    @endif
                </div>
                <div class="right">{{ number_format((float) $p->amount, 2) }}</div>
            </div>
        @endforeach
    @endif

    @if (!empty($return->adjustment_amount) && (float) $return->adjustment_amount > 0)
        <div class="hr"></div>
        <div class="row small">
            <div class="bold">Adjustment (Store Credit)</div>
            <div class="right bold">{{ number_format((float) $return->adjustment_amount, 2) }}</div>
        </div>
    @endif

    <div class="hr"></div>

    <div class="center small muted">
        <div>Thank you</div>
        <div>Powered by POS</div>
    </div>

    <script>
        // ✅ Auto print on load (no button)
        window.onload = function() {
            window.print();
        };

        // ✅ Optional: auto close after print
        window.onafterprint = function() {
            window.close();
        };
    </script>
</body>
</html>
