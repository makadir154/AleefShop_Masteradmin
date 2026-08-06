@extends('store-panel::layouts.app')

@section('content')
    <div class="p-4 lg:p-8">
        <div class="max-w-6xl mx-auto space-y-4">
            <div class="flex items-center justify-between gap-3 flex-wrap">
                <div>
                    <h1 class="text-2xl font-bold">Opening Stock Import Preview</h1>
                    <p class="text-gray-500 text-sm">Review rows then click Save to apply stock + movements.</p>
                </div>
                <a href="{{ route('store-panel.opening.stock.screen') }}"
                    class="h-10 px-4 border-2 border-gray-200 hover:bg-gray-50 flex items-center font-bold">
                    ← Back
                </a>
            </div>

            @if (!empty($errors))
                <div class="border-2 border-red-200 bg-red-50 p-4 text-red-700">
                    <div class="font-bold mb-2">Skipped rows:</div>
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors as $e)
                            <li>{{ $e }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="border-2 border-gray-200 bg-white">
                <div class="p-4 border-b border-gray-200 flex items-center justify-between flex-wrap gap-3">
                    <div class="font-bold">Valid Items: {{ count(($items) ?? []) }}</div>

                    <form method="POST" action="{{ route('store-panel.opening.stock.import.commit') }}"
                        class="flex items-center gap-2 flex-wrap">
                        @csrf
                        <input type="hidden" name="token" value="{{ $token }}">

                        <label class="text-sm text-gray-600 font-semibold">Date</label>
                        <input type="date" name="date" value="{{ now()->toDateString() }}"
                            class="h-10 px-3 border-2 border-gray-200" required>

                        <input type="text" name="note" placeholder="Optional note..."
                            class="h-10 px-3 border-2 border-gray-200 w-[260px]">

                        <button class="h-10 px-5 bg-green-900 text-white font-black hover:bg-gray-800">
                            Save Import
                        </button>
                    </form>
                </div>

                <div class="p-4 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="px-3 py-2 text-left">Product</th>
                                <th class="px-3 py-2 text-left">Codes</th>
                                <th class="px-3 py-2 text-right">Current</th>
                                <th class="px-3 py-2 text-right">Add Qty</th>
                                <th class="px-3 py-2 text-right">New Stock</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($items as $it)
                                <tr>
                                    <td class="px-3 py-2 font-semibold">{{ $it['name'] }}</td>
                                    <td class="px-3 py-2 text-xs text-gray-600 font-mono">
                                        {{ $it['product_code'] ?? '-' }} • {{ $it['sku'] ?? '-' }} •
                                        {{ $it['barcode'] ?? '-' }}
                                    </td>
                                    <td class="px-3 py-2 text-right font-mono font-bold">{{ $it['current_stock'] }}</td>
                                    <td class="px-3 py-2 text-right font-mono font-bold">{{ $it['qty'] }}</td>
                                    <td class="px-3 py-2 text-right font-mono font-bold">
                                        {{ $it['current_stock'] + $it['qty'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-3 py-8 text-center text-gray-500">No valid rows found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
@endsection
