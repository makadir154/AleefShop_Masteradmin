@extends('store-panel::layouts.app')

@section('content')
    <div class="p-4 lg:p-8">
        <div class="mx-auto space-y-6">

            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold">{{ $adj->adjustment_no }}</h1>
                    <p class="text-gray-500">{{ $adj->type }} • {{ $adj->adjustment_date->format('Y-m-d') }} • By
                        {{ $adj->user->name ?? '-' }}</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('store-panel.stock_adjustments.edit', $adj) }}"
                        class="h-10 px-4 bg-green-900 text-white hover:bg-gray-800 inline-flex items-center">Edit</a>
                    <a href="{{ route('store-panel.stock_adjustments.index') }}"
                        class="h-10 px-4 border-2 border-gray-200 hover:bg-gray-50 inline-flex items-center">← Back</a>
                </div>
            </div>

            <div class="bg-white border-2 border-gray-200 p-6">
                <div class="text-sm text-gray-700 mb-4">
                    <b>Note:</b> {{ $adj->note ?? '-' }}
                </div>

                <div class="border-2 border-gray-200 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="px-4 py-3 text-left font-bold">Product</th>
                                <th class="px-4 py-3 text-left font-bold">Unit</th>
                                <th class="px-4 py-3 text-left font-bold">Dir</th>
                                <th class="px-4 py-3 text-right font-bold">Qty</th>
                                <th class="px-4 py-3 text-right font-bold">Qty Base</th>
                                <th class="px-4 py-3 text-right font-bold">Amount</th>
                                <th class="px-4 py-3 text-right font-bold">Line Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($adj->items as $it)
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-bold">{{ $it->product->name ?? '-' }}</div>
                                        @if ($it->variant?->name)
                                            <div class="text-xs text-gray-500">{{ $it->variant->name }}</div>
                                        @endif
                                        <div class="text-xs text-gray-500 font-mono">{{ $it->variant?->sku ?: ($it->product->sku ?? '') }}</div>
                                    </td>
                                    <td class="px-4 py-3">{{ $it->unit->short_name ?? ($it->unit->name ?? 'Default') }}</td>
                                    <td
                                        class="px-4 py-3 font-bold {{ $it->direction === 'in' ? 'text-green-700' : 'text-red-700' }}">
                                        {{ strtoupper($it->direction) }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono">{{ number_format($it->qty, 3) }}</td>
                                    <td class="px-4 py-3 text-right font-mono">{{ number_format($it->qty_base, 3) }}</td>
                                    <td class="px-4 py-3 text-right font-mono">{{ number_format($it->amount, 2) }}</td>
                                    <td class="px-4 py-3 text-right font-mono font-bold">
                                        {{ number_format($it->line_total, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 flex justify-end gap-6 text-sm">
                    <div>IN: <b class="font-mono">{{ number_format($adj->total_in_qty, 3) }}</b></div>
                    <div>OUT: <b class="font-mono">{{ number_format($adj->total_out_qty, 3) }}</b></div>
                    <div>AMOUNT: <b class="font-mono">{{ number_format($adj->total_amount, 2) }}</b></div>
                </div>
            </div>

        </div>
    </div>
@endsection
