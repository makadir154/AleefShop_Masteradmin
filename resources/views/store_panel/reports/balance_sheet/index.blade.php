@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div class="mx-auto space-y-8">

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-4xl font-bold tracking-tight text-gray-900">Balance Sheet</h1>
                    <p class="text-gray-500 mt-1">
                        As of date statement (Assets = Liabilities + Equity).
                    </p>

                    <div class="mt-2 flex flex-wrap gap-2 text-xs">
                        <span class="px-2 py-1 border bg-white">
                            As of: <b>{{ $asOf->toDateString() }}</b>
                        </span>
                        <span class="px-2 py-1 border bg-white">
                            Equation: <b>Assets = Liabilities + Equity</b>
                        </span>
                    </div>
                </div>

                <div class="flex gap-2 no-print">
                    <a target="_blank" href="{{ route('store-panel.reports.balance_sheet.print', request()->query()) }}"
                        class="inline-flex items-center justify-center h-10 px-6 font-medium text-gray-900 bg-white border-2 border-gray-900 hover:bg-gray-50 transition-colors">
                        Print
                    </a>
                </div>
            </div>

            {{-- Filter --}}
            <form method="GET" class="border-2 border-gray-200 p-4 bg-white no-print">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-2">As of Date</label>
                        <input type="date" name="as_of" value="{{ request('as_of', $asOf->toDateString()) }}"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                    </div>
                    <div></div>
                    <div></div>
                    <div class="flex items-end">
                        <button
                            class="w-full h-10 px-6 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                            Generate
                        </button>
                    </div>
                </div>
            </form>

            {{-- Top summary --}}
            <div class="grid gap-4 md:grid-cols-3">
                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="text-sm font-medium text-gray-500">Total Assets</div>
                    <div class="text-3xl font-bold mt-2">{{ number_format($totalAssets, 2) }}</div>
                    <p class="text-xs text-gray-500 mt-1">As of {{ $asOf->format('M d, Y') }}</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="text-sm font-medium text-gray-500">Total Liabilities</div>
                    <div class="text-3xl font-bold mt-2">{{ number_format($totalLiabilities, 2) }}</div>
                    <p class="text-xs text-gray-500 mt-1">Supplier dues & obligations</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <div class="text-sm font-medium text-gray-500">Equity (Assets − Liabilities)</div>
                    <div class="text-3xl font-bold mt-2">{{ number_format($balancingEquity, 2) }}</div>
                    <p class="text-xs text-gray-500 mt-1">Balancing figure</p>
                </div>
            </div>

            {{-- Main 3 columns --}}
            <div class="grid gap-6 lg:grid-cols-3">
                {{-- Assets --}}
                <div class="border-2 border-gray-200 bg-white">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-bold">Assets</h3>
                        <p class="text-sm text-gray-500 mt-1">What the business owns.</p>
                    </div>
                    <div class="p-6">
                        <table class="w-full text-sm">
                            <tbody class="divide-y divide-gray-200">
                                @foreach ($assets as $r)
                                    <tr>
                                        <td class="py-3 pr-3">{{ $r['key'] }}</td>
                                        <td class="py-3 text-right font-mono font-bold">
                                            {{ number_format((float) $r['amount'], 2) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t-2 border-gray-200">
                                <tr>
                                    <td class="pt-4 font-bold">Total Assets</td>
                                    <td class="pt-4 text-right font-mono font-bold">
                                        {{ number_format($totalAssets, 2) }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>

                        <div class="mt-4 text-xs text-gray-500 leading-5">
                            <b>Cash & Bank</b> is calculated from Accounts balance as of date:
                            <span class="font-mono">opening + credits − debits</span>.
                        </div>
                    </div>
                </div>

                {{-- Liabilities --}}
                <div class="border-2 border-gray-200 bg-white">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-bold">Liabilities</h3>
                        <p class="text-sm text-gray-500 mt-1">What the business owes.</p>
                    </div>
                    <div class="p-6">
                        <table class="w-full text-sm">
                            <tbody class="divide-y divide-gray-200">
                                @foreach ($liabilities as $r)
                                    <tr>
                                        <td class="py-3 pr-3">{{ $r['key'] }}</td>
                                        <td class="py-3 text-right font-mono font-bold">
                                            {{ number_format((float) $r['amount'], 2) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t-2 border-gray-200">
                                <tr>
                                    <td class="pt-4 font-bold">Total Liabilities</td>
                                    <td class="pt-4 text-right font-mono font-bold">
                                        {{ number_format($totalLiabilities, 2) }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>

                        <div class="mt-4 text-xs text-gray-500 leading-5">
                            <b>Accounts Payable</b> is calculated as:
                            Purchases − Purchase Returns − Supplier Payments (plus supplier opening balance if used).
                        </div>
                    </div>
                </div>

                {{-- Equity --}}
                <div class="border-2 border-gray-200 bg-white">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-bold">Equity</h3>
                        <p class="text-sm text-gray-500 mt-1">Owner’s claim on assets.</p>
                    </div>

                    <div class="p-6 space-y-4">
                        <div class="border-2 border-gray-200 p-4">
                            <div class="text-sm text-gray-500">Retained Earnings (Calculated)</div>
                            <div class="text-2xl font-bold mt-2 {{ $retained >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ number_format($retained, 2) }}
                            </div>
                            <p class="text-xs text-gray-500 mt-1">
                                Sales − COGS − Expense − Salary
                            </p>
                            <p class="text-xs text-gray-500 mt-1">
                                COGS is calculated from <span class="font-mono">sale_items.buy_total</span>.
                                Salary is taken from <span class="font-mono">salary_payments.total_amount</span>.
                            </p>
                        </div>

                        <div class="border-2 border-gray-200 p-4 bg-gray-50">
                            <div class="text-sm text-gray-500">Equity (Assets − Liabilities)</div>
                            <div class="text-2xl font-bold mt-2">
                                {{ number_format($balancingEquity, 2) }}
                            </div>
                            <p class="text-xs text-gray-500 mt-1">Balance Sheet balancing figure</p>
                        </div>

                        <div class="text-xs text-gray-500 leading-5">
                            * Inventory is a current stock snapshot (no stock-history).
                            If you need inventory as-of date, you must store stock movements history.
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
@endsection
