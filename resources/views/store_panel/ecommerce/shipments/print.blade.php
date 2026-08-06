<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Shipment {{ $shipment->shipment_no }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body class="bg-gray-100 text-gray-900">
    <div class="max-w-4xl mx-auto p-4">
        <div class="no-print mb-4 flex justify-end gap-2">
            <button onclick="window.print()" class="px-4 h-10 bg-gray-900 text-white font-bold">Print</button>
            <button onclick="window.close()" class="px-4 h-10 border-2 border-gray-200 bg-white font-bold">Close</button>
        </div>

        <div class="bg-white border-2 border-gray-900 p-6">
            <div class="flex justify-between gap-4 border-b-2 border-gray-900 pb-4">
                <div>
                    <div class="text-2xl font-black">SHIPMENT LABEL</div>
                    <div class="text-sm text-gray-600 mt-1">E-commerce Delivery / Courier Copy</div>
                </div>
                <div class="text-right">
                    <div class="text-xs text-gray-500">Shipment No</div>
                    <div class="text-xl font-black font-mono">{{ $shipment->shipment_no }}</div>
                    <div class="text-xs text-gray-500 mt-1">Order: {{ $order->order_no }}</div>
                </div>
            </div>

            <div class="grid md:grid-cols-2 gap-4 mt-5">
                <div class="border-2 border-gray-200 p-4">
                    <div class="text-xs font-bold text-gray-500 uppercase tracking-wide">Receiver</div>
                    <div class="text-xl font-black mt-1">{{ $order->customer_name }}</div>
                    <div class="font-mono font-bold mt-1">{{ $order->customer_phone }}</div>
                    @if ($order->customer_email)
                        <div class="text-sm text-gray-600">{{ $order->customer_email }}</div>
                    @endif
                    <div class="text-sm mt-3 leading-6">
                        {{ $order->shipping_address }}
                        @if ($order->shipping_area), {{ $order->shipping_area }} @endif
                        @if ($order->shipping_city), {{ $order->shipping_city }} @endif
                    </div>
                </div>

                <div class="border-2 border-gray-200 p-4">
                    <div class="text-xs font-bold text-gray-500 uppercase tracking-wide">Courier</div>
                    <div class="text-lg font-black mt-1">{{ $shipment->courier_name ?: '-' }}</div>
                    <div class="text-sm mt-2">Tracking No:</div>
                    <div class="text-xl font-black font-mono">{{ $shipment->tracking_no ?: '-' }}</div>
                    <div class="grid grid-cols-2 gap-3 mt-4 text-sm">
                        <div>
                            <div class="text-xs text-gray-500">Status</div>
                            <div class="font-bold">{{ ucfirst(str_replace('_', ' ', $shipment->status)) }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Charge</div>
                            <div class="font-bold font-mono">{{ number_format((float) $shipment->shipping_charge, 2) }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Shipped Date</div>
                            <div class="font-bold">{{ $shipment->shipped_date ? $shipment->shipped_date->format('Y-m-d') : '-' }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Delivered Date</div>
                            <div class="font-bold">{{ $shipment->delivered_date ? $shipment->delivered_date->format('Y-m-d') : '-' }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-5 border-2 border-gray-200 overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="text-left px-3 py-2 font-black">Product</th>
                            <th class="text-right px-3 py-2 font-black">Qty</th>
                            <th class="text-right px-3 py-2 font-black">Price</th>
                            <th class="text-right px-3 py-2 font-black">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="px-3 py-2">
                                    <div class="font-semibold">{{ $item->product_name }}</div>
                                    @if ($item->sku)
                                        <div class="text-xs text-gray-500 font-mono">{{ $item->sku }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-2 text-right font-mono">{{ number_format((float) $item->qty, 2) }}</td>
                                <td class="px-3 py-2 text-right font-mono">{{ number_format((float) $item->unit_price, 2) }}</td>
                                <td class="px-3 py-2 text-right font-mono font-bold">{{ number_format((float) $item->line_total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="grid md:grid-cols-2 gap-4 mt-5">
                <div class="border-2 border-gray-200 p-4">
                    <div class="text-xs font-bold text-gray-500 uppercase tracking-wide">Note</div>
                    <div class="text-sm mt-2 whitespace-pre-line">{{ $shipment->note ?: '-' }}</div>
                </div>
                <div class="border-2 border-gray-200 p-4">
                    <div class="flex justify-between py-1"><span>Subtotal</span><b class="font-mono">{{ number_format((float) $order->subtotal, 2) }}</b></div>
                    <div class="flex justify-between py-1"><span>Discount</span><b class="font-mono">{{ number_format((float) $order->discount, 2) }}</b></div>
                    <div class="flex justify-between py-1"><span>VAT</span><b class="font-mono">{{ number_format((float) $order->vat, 2) }}</b></div>
                    <div class="flex justify-between py-1"><span>Shipping</span><b class="font-mono">{{ number_format((float) $order->shipping_charge, 2) }}</b></div>
                    <div class="flex justify-between border-t-2 border-gray-200 mt-2 pt-2 text-lg"><span class="font-black">Total</span><b class="font-mono">{{ number_format((float) $order->total, 2) }}</b></div>
                    <div class="flex justify-between py-1"><span>Paid</span><b class="font-mono">{{ number_format((float) $order->paid_amount, 2) }}</b></div>
                    <div class="flex justify-between py-1"><span>Due</span><b class="font-mono">{{ number_format((float) $order->due_amount, 2) }}</b></div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-12 mt-12 text-sm">
                <div class="border-t-2 border-gray-900 pt-2 text-center font-bold">Prepared By</div>
                <div class="border-t-2 border-gray-900 pt-2 text-center font-bold">Received By</div>
            </div>
        </div>
    </div>
</body>
</html>
