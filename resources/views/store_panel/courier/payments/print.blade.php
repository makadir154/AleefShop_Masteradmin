<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Payment {{ $payment->payment_no }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body class="bg-gray-100 text-gray-900">
    <div class="max-w-3xl mx-auto bg-white my-6 border-2 border-gray-200">
        <div class="p-6 border-b-2 border-gray-900 flex items-start justify-between">
            <div>
                <h1 class="text-2xl font-black tracking-tight">Courier Payment Receipt</h1>
                <p class="text-sm text-gray-500">Payment No: <span class="font-mono font-bold text-gray-900">{{ $payment->payment_no }}</span></p>
            </div>
            <button onclick="window.print()" class="no-print h-10 px-4 bg-gray-900 text-white font-medium">Print</button>
        </div>

        <div class="p-6 grid grid-cols-2 gap-6 border-b border-gray-200">
            <div>
                <h3 class="font-bold mb-2">Sender / Merchant</h3>
                <div class="text-sm space-y-1">
                    <div class="font-semibold">{{ $payment->sender?->name }}</div>
                    <div>{{ $payment->sender?->phone }}</div>
                    <div>{{ $payment->sender?->address }}</div>
                </div>
            </div>
            <div class="text-sm space-y-2">
                <div><b>Date:</b> {{ $payment->payment_date ? $payment->payment_date->format('Y-m-d') : '-' }}</div>
                <div><b>Method:</b> {{ strtoupper($payment->payment_method) }}</div>
                <div><b>Reference:</b> {{ $payment->reference ?? '-' }}</div>
                <div><b>Mode:</b> {{ strtoupper($payment->apply_mode) }}</div>
            </div>
        </div>

        <div class="p-6">
            <table class="w-full text-sm border-2 border-gray-200">
                <tbody>
                    <tr class="border-b border-gray-200">
                        <td class="p-3 font-bold">Bill</td>
                        <td class="p-3 text-right font-mono">{{ number_format((float) $bill, 2) }}</td>
                    </tr>
                    <tr class="border-b border-gray-200">
                        <td class="p-3 font-bold">Total Discount</td>
                        <td class="p-3 text-right font-mono">{{ number_format((float) $discount, 2) }}</td>
                    </tr>
                    <tr class="border-b border-gray-200">
                        <td class="p-3 font-bold">Total Paid</td>
                        <td class="p-3 text-right font-mono">{{ number_format((float) $paid, 2) }}</td>
                    </tr>
                    <tr class="bg-gray-900 text-white">
                        <td class="p-3 font-bold">Current Due</td>
                        <td class="p-3 text-right font-mono font-bold">{{ number_format((float) $due, 2) }}</td>
                    </tr>
                </tbody>
            </table>

            <div class="mt-6">
                <h3 class="font-bold mb-3">This Payment Allocation</h3>
                <table class="w-full text-sm border-2 border-gray-200">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="p-3 text-left">Shipment</th>
                            <th class="p-3 text-right">Paid</th>
                            <th class="p-3 text-right">Discount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payment->allocations as $alloc)
                            <tr class="border-t border-gray-200">
                                <td class="p-3 font-mono">{{ $alloc->shipment?->tracking_no }}</td>
                                <td class="p-3 text-right font-mono">{{ number_format((float) $alloc->amount, 2) }}</td>
                                <td class="p-3 text-right font-mono">{{ number_format((float) $alloc->discount, 2) }}</td>
                            </tr>
                        @endforeach
                        <tr class="border-t-2 border-gray-900">
                            <td class="p-3 font-bold">Total</td>
                            <td class="p-3 text-right font-mono font-bold">{{ number_format((float) $payment->amount, 2) }}</td>
                            <td class="p-3 text-right font-mono font-bold">{{ number_format((float) $payment->discount, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            @if($payment->notes)
                <div class="mt-6 text-sm"><b>Notes:</b> {{ $payment->notes }}</div>
            @endif
        </div>
    </div>

    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
</body>
</html>
