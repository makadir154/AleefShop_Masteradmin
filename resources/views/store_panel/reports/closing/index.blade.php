@extends('store-panel::layouts.app')

@section('content')
<div class="flex-1 overflow-auto p-4 lg:p-8">
    <div class="mx-auto space-y-6">

        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Daily Closing Report</h1>
                <p class="text-gray-500 mt-1">Top: Opening • Middle: Receipts/Payments • Bottom: Receivable/Payable → Closing</p>
            </div>

            <div class="flex gap-2 no-print">
                <a target="_blank"
                   href="{{ route('store-panel.reports.closing.print', request()->query()) }}"
                   class="inline-flex items-center justify-center h-10 px-5 font-medium text-gray-900 bg-white border-2 border-gray-900 hover:bg-gray-50">
                    Print
                </a>
            </div>
        </div>

        <form method="GET" class="border-2 border-gray-200 p-4 bg-white no-print">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                <div>
                    <label class="block text-sm font-medium mb-2">Date</label>
                    <input type="date" name="date" value="{{ request('date', $date->toDateString()) }}"
                        class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                </div>
                <div class="md:col-span-2"></div>
                <div>
                    <button class="w-full h-10 px-6 font-medium text-white bg-green-900 hover:bg-gray-800">
                        Generate
                    </button>
                </div>
            </div>
        </form>

        {{-- ✅ TOP: Opening only --}}
        <div class="grid gap-4 md:grid-cols-3">
            <div class="border-2 border-gray-200 p-5 bg-white md:col-span-2">
                <div class="text-sm text-gray-500 font-medium">Opening (All Accounts)</div>
                <div class="text-3xl font-bold mt-2 font-mono">{{ number_format($totalOpening, 2) }}</div>
                <div class="text-xs text-gray-500 mt-1">Date: {{ $date->toDateString() }}</div>
            </div>

            <div class="border-2 border-gray-200 p-5 bg-white">
                <div class="text-sm text-gray-500 font-medium">Net Cash (Today)</div>
                <div class="text-3xl font-bold mt-2 font-mono {{ $netCash >= 0 ? 'text-green-600' : 'text-red-600' }}">
                    {{ ($netCash >= 0 ? '+' : '') . number_format($netCash, 2) }}
                </div>
                <div class="text-xs text-gray-500 mt-1">Receipt − Payment</div>
            </div>
        </div>

        {{-- Middle: Receipt vs Payment --}}
        <div class="grid gap-4 md:grid-cols-2">
            <div class="border-2 border-gray-200 bg-white">
                <div class="p-4 border-b border-gray-200">
                    <h3 class="font-bold">Receipts (Money In)</h3>
                    <p class="text-xs text-gray-500">From store_account_transactions (dc=credit)</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b">
                            <tr>
                                <th class="text-left py-2 px-3 font-bold">SL</th>
                                <th class="text-left py-2 px-3 font-bold">Type</th>
                                <th class="text-left py-2 px-3 font-bold">Account</th>
                                <th class="text-right py-2 px-3 font-bold">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($receipts as $r)
                                <tr class="border-b">
                                    <td class="py-2 px-3 font-mono font-bold">{{ $loop->iteration }}</td>
                                    <td class="py-2 px-3 font-mono">{{ $r->type }}</td>
                                    <td class="py-2 px-3">{{ $r->account_name ?? ('Account#'.$r->account_id) }}</td>
                                    <td class="py-2 px-3 text-right font-mono font-bold">{{ number_format($r->amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-6 text-center text-gray-500">No receipts</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr>
                                <td colspan="3" class="py-2 px-3 font-bold">Total Receipt</td>
                                <td class="py-2 px-3 text-right font-mono font-bold">{{ number_format($totalReceipts, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="border-2 border-gray-200 bg-white">
                <div class="p-4 border-b border-gray-200">
                    <h3 class="font-bold">Payments (Money Out)</h3>
                    <p class="text-xs text-gray-500">From store_account_transactions (dc=debit)</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b">
                            <tr>
                                <th class="text-left py-2 px-3 font-bold">SL</th>
                                <th class="text-left py-2 px-3 font-bold">Type</th>
                                <th class="text-left py-2 px-3 font-bold">Account</th>
                                <th class="text-right py-2 px-3 font-bold">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($payments as $p)
                                <tr class="border-b">
                                    <td class="py-2 px-3 font-mono font-bold">{{ $loop->iteration }}</td>
                                    <td class="py-2 px-3 font-mono">{{ $p->type }}</td>
                                    <td class="py-2 px-3">{{ $p->account_name ?? ('Account#'.$p->account_id) }}</td>
                                    <td class="py-2 px-3 text-right font-mono font-bold">{{ number_format($p->amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-6 text-center text-gray-500">No payments</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr>
                                <td colspan="3" class="py-2 px-3 font-bold">Total Payment</td>
                                <td class="py-2 px-3 text-right font-mono font-bold">{{ number_format($totalPayments, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        {{-- Middle: Expense + Salary --}}
        <div class="grid gap-4 md:grid-cols-3">
            <div class="border-2 border-gray-200 bg-white md:col-span-2">
                <div class="p-4 border-b border-gray-200">
                    <h3 class="font-bold">Expense Breakdown (by Type)</h3>
                    <p class="text-xs text-gray-500">From expenses + Chart of Accounts expense ledgers</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b">
                            <tr>
                                <th class="text-left py-2 px-3 font-bold">SL</th>
                                <th class="text-left py-2 px-3 font-bold">Expense Account</th>
                                <th class="text-left py-2 px-3 font-bold">Account</th>
                                <th class="text-right py-2 px-3 font-bold">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($expenseRows as $e)
                                <tr class="border-b">
                                    <td class="py-2 px-3 font-mono font-bold">{{ $loop->iteration }}</td>
                                    <td class="py-2 px-3">{{ $e->expense_type }}</td>
                                    <td class="py-2 px-3">{{ $e->account_name ?? '—' }}</td>
                                    <td class="py-2 px-3 text-right font-mono font-bold">{{ number_format($e->amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-6 text-center text-gray-500">No expenses</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr>
                                <td colspan="3" class="py-2 px-3 font-bold">Total Expense</td>
                                <td class="py-2 px-3 text-right font-mono font-bold">{{ number_format($expenseTotal, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="border-2 border-gray-200 bg-white">
                <div class="p-4 border-b border-gray-200">
                    <h3 class="font-bold">Salary & Advance</h3>
                    <p class="text-xs text-gray-500">From salary_payments + staff_advances</p>
                </div>

                <div class="p-4 space-y-4">
                    <div>
                        <div class="text-xs font-bold text-gray-500 uppercase">Salary Paid</div>
                        <div class="text-xl font-mono font-bold mt-1">{{ number_format($salaryTotal, 2) }}</div>
                    </div>
                    <div>
                        <div class="text-xs font-bold text-gray-500 uppercase">Staff Advance (Cash Out)</div>
                        <div class="text-xl font-mono font-bold mt-1">{{ number_format($advanceTotal, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Account wise closing --}}
        <div class="border-2 border-gray-200 bg-white">
            <div class="p-4 border-b border-gray-200 flex justify-between items-center">
                <div>
                    <h3 class="font-bold">Account Balances (Opening → Closing)</h3>
                    <p class="text-xs text-gray-500">Closing balance will be next day opening</p>
                </div>
                <div class="text-xs font-mono text-gray-500">{{ $date->toDateString() }}</div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b">
                        <tr>
                            <th class="text-left py-2 px-3 font-bold">SL</th>
                            <th class="text-left py-2 px-3 font-bold">Account</th>
                            <th class="text-left py-2 px-3 font-bold">Method</th>
                            <th class="text-right py-2 px-3 font-bold">Opening</th>
                            <th class="text-right py-2 px-3 font-bold">In</th>
                            <th class="text-right py-2 px-3 font-bold">Out</th>
                            <th class="text-right py-2 px-3 font-bold">Closing</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $r)
                            <tr class="border-b">
                                <td class="py-2 px-3 font-mono font-bold">{{ $loop->iteration }}</td>
                                <td class="py-2 px-3">
                                    <div class="font-semibold">{{ $r->name }}</div>
                                    <div class="text-xs text-gray-500">{{ trim(($r->provider ?? '').' '.($r->account_no ?? '')) }}</div>
                                </td>
                                <td class="py-2 px-3 text-gray-600">{{ $r->payment_method }}</td>
                                <td class="py-2 px-3 text-right font-mono font-bold">{{ number_format($r->opening, 2) }}</td>
                                <td class="py-2 px-3 text-right font-mono font-bold">{{ number_format($r->in, 2) }}</td>
                                <td class="py-2 px-3 text-right font-mono font-bold">{{ number_format($r->out, 2) }}</td>
                                <td class="py-2 px-3 text-right font-mono font-bold {{ $r->closing < 0 ? 'text-red-600' : '' }}">
                                    {{ number_format($r->closing, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr>
                            <td colspan="3" class="py-2 px-3 font-bold">Total</td>
                            <td class="py-2 px-3 text-right font-mono font-bold">{{ number_format($totalOpening, 2) }}</td>
                            <td class="py-2 px-3 text-right font-mono font-bold">{{ number_format($totalIn, 2) }}</td>
                            <td class="py-2 px-3 text-right font-mono font-bold">{{ number_format($totalOut, 2) }}</td>
                            <td class="py-2 px-3 text-right font-mono font-bold">{{ number_format($totalClosing, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- ✅ BOTTOM (LAST): Receivable + Payable then Closing --}}
        <div class="grid gap-4 md:grid-cols-3">
            <div class="border-2 border-gray-200 p-5 bg-white">
                <div class="text-sm text-gray-500 font-medium">Account Receivable (Total)</div>
                <div class="text-2xl font-bold mt-2 font-mono text-blue-700">{{ number_format($netReceivable, 2) }}</div>
                <div class="text-xs text-gray-500 mt-1">As of {{ $date->toDateString() }}</div>
            </div>

            <div class="border-2 border-gray-200 p-5 bg-white">
                <div class="text-sm text-gray-500 font-medium">Account Payable (Total)</div>
                <div class="text-2xl font-bold mt-2 font-mono text-amber-700">{{ number_format($netPayable, 2) }}</div>
                <div class="text-xs text-gray-500 mt-1">As of {{ $date->toDateString() }}</div>
            </div>

            <div class="border-2 border-gray-200 p-5 bg-white">
                <div class="text-sm text-gray-500 font-medium">Closing (All Accounts)</div>
                <div class="text-2xl font-bold mt-2 font-mono">{{ number_format($totalClosing, 2) }}</div>
                <div class="text-xs text-gray-500 mt-1">Next day opening = this closing</div>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div class="border-2 border-gray-200 bg-white">
                <div class="p-4 border-b border-gray-200 font-bold">Receivable (Customer Wise)</div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b">
                            <tr>
                                <th class="text-left py-2 px-3 font-bold">SL</th>
                                <th class="text-left py-2 px-3 font-bold">Customer</th>
                                <th class="text-right py-2 px-3 font-bold">Due</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($receivableRows as $cr)
                                <tr class="border-b">
                                    <td class="py-2 px-3 font-mono font-bold">{{ $loop->iteration }}</td>
                                    <td class="py-2 px-3">{{ $cr->customer_name }}</td>
                                    <td class="py-2 px-3 text-right font-mono font-bold">{{ number_format($cr->due, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="py-6 text-center text-gray-500">No receivable</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="border-2 border-gray-200 bg-white">
                <div class="p-4 border-b border-gray-200 font-bold">Payable (Supplier Wise)</div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b">
                            <tr>
                                <th class="text-left py-2 px-3 font-bold">SL</th>
                                <th class="text-left py-2 px-3 font-bold">Supplier</th>
                                <th class="text-right py-2 px-3 font-bold">Due</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($payableRows as $sr)
                                <tr class="border-b">
                                    <td class="py-2 px-3 font-mono font-bold">{{ $loop->iteration }}</td>
                                    <td class="py-2 px-3">{{ $sr->supplier_name }}</td>
                                    <td class="py-2 px-3 text-right font-mono font-bold">{{ number_format($sr->due, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="py-6 text-center text-gray-500">No payable</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection
