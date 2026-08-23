@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">
            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Salary Payments</h1>
                    <p class="text-gray-500">View completed salary payments and pay outstanding salary sheets.</p>
                </div>

                <a href="{{ route('store-panel.salary-sheets.index') }}"
                    class="h-10 px-4 border-2 border-gray-200 hover:bg-gray-50 inline-flex items-center">
                    Salary Sheets
                </a>
            </div>

            {{-- Payment History --}}
            <div class="border-2 border-gray-200 bg-white">
                <div class="p-4 border-b border-gray-200 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-bold">Payment History</h3>
                        <p class="text-sm text-gray-500">Saved salary-payment transactions.</p>
                    </div>

                    <form method="get" action="{{ route('store-panel.salary-payments.index') }}"
                        class="flex flex-col sm:flex-row gap-2 w-full lg:w-auto">
                        <input type="hidden" name="mode" value="{{ $mode }}">
                        <input type="text" name="q" value="{{ $search }}"
                            placeholder="Payment no, month, account, date..."
                            class="h-10 w-full sm:w-72 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                        <button type="submit" class="h-10 px-4 bg-green-900 text-white hover:bg-gray-800">Search</button>
                        @if($search !== '')
                            <a href="{{ route('store-panel.salary-payments.index', ['mode' => $mode]) }}"
                                class="h-10 px-4 border-2 border-gray-200 hover:bg-gray-50 inline-flex items-center justify-center">
                                Reset
                            </a>
                        @endif
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left" data-no-sl="1">
                        <thead class="bg-gray-100 text-gray-900">
                            <tr>
                                <th class="px-4 py-3 font-bold w-16">SL</th>
                                <th class="px-4 py-3 font-bold">Payment No</th>
                                <th class="px-4 py-3 font-bold">Date</th>
                                <th class="px-4 py-3 font-bold">Salary Month</th>
                                <th class="px-4 py-3 font-bold">Account</th>
                                <th class="px-4 py-3 font-bold text-center">Employees</th>
                                <th class="px-4 py-3 font-bold text-right">Amount</th>
                                <th class="px-4 py-3 font-bold">Remark</th>
                                <th class="px-4 py-3 font-bold text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($payments as $payment)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 font-mono font-bold">
                                        {{ $payments->firstItem() + $loop->index }}
                                    </td>
                                    <td class="px-4 py-3 font-mono font-semibold">
                                        {{ $payment->payment_no }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        {{ $payment->payment_date?->format('Y-m-d') ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 font-mono">
                                        {{ $payment->sheet?->salary_month ?: '-' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        {{ $payment->account?->name ?: '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-center font-mono">
                                        {{ $payment->items_count }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono font-bold">
                                        {{ number_format((float) $payment->total_amount, 2) }}
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">
                                        {{ $payment->remark ?: '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('store-panel.salary-payments.show', $payment) }}"
                                            class="h-9 px-3 border-2 border-gray-200 hover:bg-gray-50 inline-flex items-center">
                                            View
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-4 py-8 text-center text-gray-500">
                                        {{ $search !== '' ? 'No salary payments match your search.' : 'No salary payments found yet.' }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($payments->hasPages())
                    <div class="p-4 border-t border-gray-200">
                        {{ $payments->links() }}
                    </div>
                @endif
            </div>

            {{-- Sheets available for payment --}}
            <div class="border-2 border-gray-200 bg-white">
                <div class="p-4 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-bold">Salary Sheets To Pay</h3>
                        <p class="text-sm text-gray-500">Choose a sheet to create another salary payment.</p>
                    </div>

                    <form method="get" action="{{ route('store-panel.salary-payments.index') }}" class="flex gap-2">
                        @if($search !== '')
                            <input type="hidden" name="q" value="{{ $search }}">
                        @endif
                        <select name="mode" class="h-10 border-2 border-gray-200 px-3">
                            <option value="unpaid" @selected($mode === 'unpaid')>Only Not Paid Yet</option>
                            <option value="due" @selected($mode === 'due')>Has Due</option>
                        </select>
                        <button type="submit" class="h-10 px-4 bg-green-900 text-white hover:bg-gray-800">Filter</button>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left" data-no-sl="1">
                        <thead class="bg-gray-100 text-gray-900">
                            <tr>
                                <th class="px-4 py-3 font-bold w-16">SL</th>
                                <th class="px-4 py-3 font-bold">Month</th>
                                <th class="px-4 py-3 font-bold">Date</th>
                                <th class="px-4 py-3 font-bold text-center">Employees</th>
                                <th class="px-4 py-3 font-bold text-right">Gross</th>
                                <th class="px-4 py-3 font-bold text-right">Advance</th>
                                <th class="px-4 py-3 font-bold text-right">Paid</th>
                                <th class="px-4 py-3 font-bold text-right">Due</th>
                                <th class="px-4 py-3 font-bold text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($sheets as $sheet)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 font-mono font-bold">
                                        {{ $sheets->firstItem() + $loop->index }}
                                    </td>
                                    <td class="px-4 py-3 font-mono font-medium">{{ $sheet->salary_month }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">{{ $sheet->sheet_date?->format('Y-m-d') ?? '-' }}</td>
                                    <td class="px-4 py-3 text-center font-mono">{{ $sheet->items_count }}</td>
                                    <td class="px-4 py-3 text-right font-mono">{{ number_format((float) $sheet->total_gross, 2) }}</td>
                                    <td class="px-4 py-3 text-right font-mono">{{ number_format((float) $sheet->total_advance, 2) }}</td>
                                    <td class="px-4 py-3 text-right font-mono">{{ number_format((float) $sheet->total_payment, 2) }}</td>
                                    <td class="px-4 py-3 text-right font-mono font-bold text-red-700">
                                        {{ number_format((float) $sheet->total_due, 2) }}
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('store-panel.salary-payments.create', $sheet) }}"
                                            class="h-9 px-3 bg-green-900 text-white hover:bg-gray-800 inline-flex items-center">
                                            Pay Now
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-4 py-8 text-center text-gray-500">
                                        No salary sheets available for this filter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($sheets->hasPages())
                    <div class="p-4 border-t border-gray-200">
                        {{ $sheets->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
