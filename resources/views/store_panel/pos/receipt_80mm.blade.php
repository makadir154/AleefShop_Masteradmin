<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Receipt</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <style>
        /* 80mm thermal */
        @page {
            size: 80mm auto;
            margin: 0;
        }

        html,
        body {
            margin: 0;
            padding: 0;
        }

        body {
            font-family: ui-monospace, Menlo, Consolas, monospace;
            font-size: 12px;
            color: #000;
        }

        .wrap {
            width: 72mm;
            /* content area */
            padding: 4mm;
            /* inner padding */
        }

        .center {
            text-align: center;
        }

        .right {
            text-align: right;
        }

        .h {
            font-weight: 800;
        }

        .small {
            font-size: 11px;
        }

        .tiny {
            font-size: 10px;
        }

        .line {
            border-top: 1px dashed #000;
            margin: 6px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        td {
            padding: 2px 0;
            vertical-align: top;
        }

        .muted {
            opacity: .85;
        }

        /* print tweaks */
        @media print {
            body {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>

<body>
    <div class="wrap">

        {{-- Header --}}
        <div class="center h" style="font-size: 14px;">
            {{ restaurant('name', 'My Shop') }}
        </div>
        @if (restaurant('address', ''))
            <div class="center small muted">{{ restaurant('address', '') }}</div>
        @endif
        @if (restaurant('mobile', ''))
            <div class="center small muted">{{ restaurant('mobile', '') }}</div>
        @endif

        <div class="line"></div>

        {{-- Meta --}}
        <div class="small">
            <div><b>Invoice:</b> {{ $sale->invoice_no }}</div>
            <div>
                <b>Date:</b>
                {{ optional($sale->sale_at ?? $sale->sold_at)->format('d-m-Y h:i A') ?? now()->format('d-m-Y h:i A') }}
            </div>
            <div><b>Sold By:</b> {{ optional($sale->user)->name ?? '-' }}</div>

            @if (($sale->sale_type ?? ($sale->payment_type ?? '')) === 'credit')
                <div><b>Customer:</b> {{ optional($sale->customer)->name ?? '-' }}</div>
            @endif
        </div>

        <div class="line"></div>

        {{-- Items --}}
        <table>
            @foreach ($sale->items as $it)
                @php
                    $name = $it->product_name ?? (optional($it->product)->name ?? 'Item');

                    // unit text: try sale item unit -> product unit -> dash
                    $unitTxt =
                        optional($it->productUnit)->short_name ??
                        (optional($it->productUnit)->name ??
                            (optional(optional($it->product)->unit)->short_name ??
                                (optional(optional($it->product)->unit)->name ?? '')));

                    $qty = (float) ($it->qty ?? 0);
                    $price = (float) ($it->unit_price ?? 0);
                    $line = (float) ($it->line_total ?? $qty * $price);
                @endphp

                <tr>
                    <td colspan="2">
                        <div class="h">{{ $name }}</div>
                        <div class="tiny muted">
                            @if (!empty($it->sku))
                                SKU: {{ $it->sku }}
                            @endif
                            @if (!empty($it->barcode))
                                {{ !empty($it->sku) ? ' • ' : '' }}BC: {{ $it->barcode }}
                            @endif
                        </div>
                    </td>
                </tr>

                <tr class="small">
                    <td>
                        {{ number_format($qty, 3) }}
                        @if ($unitTxt)
                            {{ $unitTxt }}
                        @endif
                        x {{ number_format($price, 2) }}
                    </td>
                    <td class="right">{{ number_format($line, 2) }}</td>
                </tr>
            @endforeach
        </table>

        <div class="line"></div>

        {{-- Totals --}}
        @php
            // your fields might be: sub_total / subtotal, grand_total / total, paid_total / paid_amount, due_total / due_amount
            $sub = (float) ($sale->sub_total ?? ($sale->subtotal ?? 0));
            $discount = (float) ($sale->discount ?? 0);
            $vat = (float) ($sale->vat ?? 0);
            $shipping = (float) ($sale->shipping_charge ?? 0);
            $grand = (float) ($sale->grand_total ?? ($sale->total ?? 0));

            $paid = (float) ($sale->paid_total ?? ($sale->paid_amount ?? 0));
            $due = (float) ($sale->due_total ?? ($sale->due_amount ?? 0));

            $change = (float) ($sale->change_amount ?? 0);
            $rounding = (float) ($sale->rounding ?? 0);
        @endphp

        <table class="small">
            <tr>
                <td>Sub Total</td>
                <td class="right">{{ number_format($sub, 2) }}</td>
            </tr>

            @if ($discount > 0)
                <tr>
                    <td>Discount</td>
                    <td class="right">{{ number_format($discount, 2) }}</td>
                </tr>
            @endif

            @if ($vat > 0)
                <tr>
                    <td>VAT</td>
                    <td class="right">{{ number_format($vat, 2) }}</td>
                </tr>
            @endif

            @if ($shipping > 0)
                <tr>
                    <td>Shipping / Online Charge</td>
                    <td class="right">{{ number_format($shipping, 2) }}</td>
                </tr>
            @endif

            @if ($rounding != 0)
                <tr>
                    <td>Rounding</td>
                    <td class="right">{{ number_format($rounding, 2) }}</td>
                </tr>
            @endif

            <tr>
                <td class="h">Grand Total</td>
                <td class="right h" style="font-size: 14px;">{{ number_format($grand, 2) }}</td>
            </tr>

            <tr>
                <td>Paid</td>
                <td class="right">{{ number_format($paid, 2) }}</td>
            </tr>

            <tr>
                <td>Due</td>
                <td class="right">{{ number_format($due, 2) }}</td>
            </tr>

            @if ($change > 0)
                <tr>
                    <td>Change</td>
                    <td class="right">{{ number_format($change, 2) }}</td>
                </tr>
            @endif
        </table>

        {{-- Payments --}}
        @if ($sale->relationLoaded('payments') ? $sale->payments->count() : optional($sale->payments)->count())
            <div class="line"></div>
            <div class="small h">Payments</div>

            <table class="small">
                @foreach ($sale->payments as $p)
                    <tr>
                        <td>{{ optional($p->paymentMethod)->name ?? 'Method' }}</td>
                        <td class="right">{{ number_format((float) $p->amount, 2) }}</td>
                    </tr>
                    @if (!empty($p->reference))
                        <tr>
                            <td colspan="2" class="tiny muted">Ref: {{ $p->reference }}</td>
                        </tr>
                    @endif
                @endforeach
            </table>
        @endif

        <div class="line"></div>
        <div class="center small">Thank you</div>

    </div>

    {{-- Auto print + auto close --}}
    <script>
        window.onload = function() {
            window.print();
            // close after print (small delay to allow print dialog)
            setTimeout(() => window.close(), 600);
        };
    </script>
</body>

</html>
