{{-- resources/views/pharmacy/print.blade.php --}}
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Pharmacy Receipt</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <style>
        @page {
            size: 80mm auto;
            margin: 0;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            background: #fff;
        }

        body {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace;
            font-size: 12px;
            color: #000;
        }

        .wrap {
            width: 72mm;
            padding: 4mm;
        }

        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: 800; }
        .small { font-size: 11px; }
        .tiny { font-size: 10px; }
        .muted { opacity: .82; }
        .line { border-top: 1px dashed #000; margin: 6px 0; }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        td {
            padding: 2px 0;
            vertical-align: top;
        }

        .item-name {
            font-weight: 800;
            word-break: break-word;
        }

        @media print {
            body {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>

<body>
@php
    use Illuminate\Support\Carbon;

    $shopName = function_exists('restaurant') ? restaurant('name', config('app.name', 'Pharmacy')) : config('app.name', 'Pharmacy');
    $shopAddress = function_exists('restaurant') ? restaurant('address', '') : '';
    $shopMobile = function_exists('restaurant') ? restaurant('mobile', '') : '';

    $soldAtRaw = $sale->sold_at ?? $sale->sale_at ?? $sale->created_at ?? now();
    try {
        $soldAt = $soldAtRaw instanceof \DateTimeInterface ? $soldAtRaw : Carbon::parse($soldAtRaw);
    } catch (\Throwable $e) {
        $soldAt = now();
    }

    $customer = $sale->customer ?? null;
    $customerName = null;
    if ($customer) {
        $customerName = $customer->name ?: trim(($customer->f_name ?? '') . ' ' . ($customer->l_name ?? ''));
    }

    $sub = (float) ($sale->sub_total ?? ($sale->subtotal ?? 0));
    $discount = (float) ($sale->discount ?? 0);
    $vat = (float) ($sale->vat ?? ($sale->tax ?? 0));
    $grand = (float) ($sale->grand_total ?? ($sale->total ?? 0));
    $paid = (float) ($sale->paid_total ?? ($sale->paid_amount ?? 0));
    $due = (float) ($sale->due_total ?? ($sale->due_amount ?? 0));
    $change = (float) ($sale->change_amount ?? 0);
    $rounding = (float) ($sale->rounding ?? 0);

    $pointRedeemed = (float) ($sale->point_redeemed ?? 0);
    $pointDiscount = (float) ($sale->point_discount_amount ?? 0);
    $pointRate = (float) ($sale->point_exchange_rate ?? 100);
@endphp

    <div class="wrap">
        <div class="center bold" style="font-size: 14px;">{{ $shopName }}</div>

        @if ($shopAddress)
            <div class="center small muted">{{ $shopAddress }}</div>
        @endif

        @if ($shopMobile)
            <div class="center small muted">{{ $shopMobile }}</div>
        @endif

        <div class="center tiny muted">Pharmacy POS Receipt</div>

        <div class="line"></div>

        <div class="small">
            <div><b>Invoice:</b> {{ $sale->invoice_no ?? '-' }}</div>
            <div><b>Date:</b> {{ $soldAt->format('d-m-Y h:i A') }}</div>
            <div><b>Cashier:</b> {{ optional($sale->user ?? $sale->cashier)->name ?? optional(\App\StorePanel\Helpers\storeConfigHelper::actor())->name ?? '-' }}</div>

            @if ($customerName)
                <div><b>Customer:</b> {{ $customerName }}</div>
                @if (!empty($customer->phone))
                    <div><b>Phone:</b> {{ $customer->phone }}</div>
                @endif
            @else
                <div><b>Customer:</b> Walk-in</div>
            @endif
        </div>

        <div class="line"></div>

        <table>
            @forelse ($sale->items as $it)
                @php
                    $product = $it->product ?? null;
                    $name = $it->product_name ?? ($product->name ?? 'Item');
                    $qty = (float) ($it->qty ?? ($it->quantity ?? 0));
                    $price = (float) ($it->unit_price ?? ($it->price ?? 0));
                    $line = (float) ($it->total ?? ($it->total_price ?? ($it->line_total ?? ($qty * $price))));

                    $unitTxt = optional($it->productUnit)->short_name
                        ?? optional($it->productUnit)->name
                        ?? optional(optional($product)->unit)->unit
                        ?? optional(optional($product)->unit)->short_name
                        ?? optional(optional($product)->unit)->name
                        ?? '';
                @endphp

                <tr>
                    <td colspan="2">
                        <div class="item-name">{{ $name }}</div>
                        <div class="tiny muted">
                            @if (!empty($it->sku)) SKU: {{ $it->sku }} @endif
                            @if (!empty($it->barcode)) {{ !empty($it->sku) ? ' • ' : '' }}BC: {{ $it->barcode }} @endif
                            @if (!empty($it->product_code)) {{ (!empty($it->sku) || !empty($it->barcode)) ? ' • ' : '' }}Code: {{ $it->product_code }} @endif
                        </div>
                    </td>
                </tr>
                <tr class="small">
                    <td>
                        {{ number_format($qty, 3) }}@if ($unitTxt) {{ $unitTxt }}@endif
                        x {{ number_format($price, 2) }}
                    </td>
                    <td class="right">{{ number_format($line, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="2" class="center small muted">No items found</td>
                </tr>
            @endforelse
        </table>

        <div class="line"></div>

        <table class="small">
            <tr>
                <td>Sub Total</td>
                <td class="right">{{ number_format($sub, 2) }}</td>
            </tr>

            @if ($discount > 0)
                <tr>
                    <td>Discount</td>
                    <td class="right">-{{ number_format($discount, 2) }}</td>
                </tr>
            @endif

            @if ($vat > 0)
                <tr>
                    <td>VAT/Tax</td>
                    <td class="right">{{ number_format($vat, 2) }}</td>
                </tr>
            @endif

            @if ($rounding != 0)
                <tr>
                    <td>Round Off</td>
                    <td class="right">{{ number_format($rounding, 2) }}</td>
                </tr>
            @endif

            <tr>
                <td class="bold">Grand Total</td>
                <td class="right bold" style="font-size: 14px;">{{ number_format($grand, 2) }}</td>
            </tr>

            @if ($pointRedeemed > 0 || $pointDiscount > 0)
                <tr>
                    <td>Point Used</td>
                    <td class="right">{{ number_format($pointRedeemed, 3) }}</td>
                </tr>
                <tr>
                    <td>Point Discount</td>
                    <td class="right">-{{ number_format($pointDiscount, 2) }}</td>
                </tr>
                <tr>
                    <td class="tiny muted" colspan="2">Rate: {{ number_format($pointRate, 0) }} points = 1</td>
                </tr>
            @endif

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

        @if ($sale->relationLoaded('payments') && $sale->payments->count())
            <div class="line"></div>
            <div class="small bold">Cash/Card Payments</div>
            <table class="small">
                @foreach ($sale->payments as $p)
                    <tr>
                        <td>{{ $p->method ?? optional($p->paymentMethod)->name ?? optional($p->account)->name ?? 'Payment' }}</td>
                        <td class="right">{{ number_format((float) ($p->amount ?? 0), 2) }}</td>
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
        <div class="center tiny muted">Powered by POS</div>
    </div>

    <script>
        window.onload = function() {
            window.print();
            setTimeout(function() {
                window.close();
            }, 700);
        };
    </script>
</body>

</html>
