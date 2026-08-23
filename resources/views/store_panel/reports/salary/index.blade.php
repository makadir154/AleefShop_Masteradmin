@extends('store-panel::layouts.app')

@section('content')
<div class="flex-1 overflow-auto p-4 lg:p-8">
    <div class="mx-auto space-y-8">

        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-4xl font-bold tracking-tight text-gray-900">Salary Report</h1>
                <p class="text-gray-500 mt-1">
                    Salary details by employee (Basic, Bonus, Deduction, Adj, Gross, Advance Amount, Paid Amount, Due).
                </p>
            </div>
            <div class="flex gap-2">
                <a target="_blank" href="{{ route('store-panel.salary-report.print', request()->query()) }}"
                   class="inline-flex items-center justify-center h-10 px-6 font-medium text-gray-900 bg-white border-2 border-gray-900 hover:bg-gray-50 transition-colors">
                    Print
                </a>
                <a href="{{ route('store-panel.salary-report.export', request()->query()) }}"
                   class="inline-flex items-center justify-center h-10 px-6 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                    Export (CSV)
                </a>
            </div>
        </div>

        <form method="GET" class="border-2 border-gray-200 p-4 bg-white">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-2">From Date</label>
                    <input type="date" name="from_date"
                           value="{{ request('from_date', $fromDate->format('Y-m-d')) }}"
                           class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2">To Date</label>
                    <input type="date" name="to_date"
                           value="{{ request('to_date', $toDate->format('Y-m-d')) }}"
                           class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                </div>
                <div></div>
                <div class="flex items-end">
                    <button class="w-full h-10 px-6 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                        Generate Report
                    </button>
                </div>
            </div>
        </form>

        <!-- Summary -->
        <div class="grid gap-4 md:grid-cols-5">
            <div class="border-2 border-gray-200 p-6 bg-white">
                <div class="text-sm font-medium text-gray-500">Total Gross</div>
                <div class="text-3xl font-bold mt-2">{{ number_format($s['totalGross'] ?? 0, 2) }}</div>
            </div>

            <div class="border-2 border-gray-200 p-6 bg-white">
                <div class="text-sm font-medium text-gray-500">Total Paid</div>
                <div class="text-3xl font-bold mt-2">{{ number_format($s['totalPaid'] ?? 0, 2) }}</div>
                <div class="text-xs text-gray-500 mt-1">
                    Advance: {{ number_format($s['totalAdvance'] ?? 0, 2) }}
                </div>
            </div>

            <div class="border-2 border-gray-200 p-6 bg-white">
                <div class="text-sm font-medium text-gray-500">Total Due</div>
                <div class="text-3xl font-bold mt-2 {{ (($s['totalDue'] ?? 0) >= 0) ? 'text-green-700' : 'text-red-700' }}">
                    {{ number_format($s['totalDue'] ?? 0, 2) }}
                </div>
                <div class="text-xs text-gray-500 mt-1">
                    {{ (($s['totalDue'] ?? 0) >= 0) ? 'Payable' : 'Overpaid' }}
                </div>
            </div>

            <div class="border-2 border-gray-200 p-6 bg-white">
                <div class="text-sm font-medium text-gray-500">Total Staff</div>
                <div class="text-3xl font-bold mt-2">{{ number_format($s['totalStaff'] ?? 0) }}</div>
            </div>

            <div class="border-2 border-gray-200 p-6 bg-white">
                <div class="text-sm font-medium text-gray-500">Avg Paid</div>
                <div class="text-3xl font-bold mt-2">{{ number_format($s['avgSalary'] ?? 0, 2) }}</div>
            </div>
        </div>

        <!-- Table -->
        <div class="border-2 border-gray-200 bg-white">
            <div class="p-6 border-b border-gray-200 flex items-center justify-between">
                <h3 class="text-lg font-bold">Salary List</h3>
                <div class="text-xs text-gray-500">
                    Showing: {{ $rows->count() }} / {{ $rows->total() }}
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-100 text-gray-900">
                        <tr>
                            <th class="px-4 py-3 font-bold">SL</th>
                            <th class="px-4 py-3 font-bold">Month</th>
                            <th class="px-4 py-3 font-bold">Date</th>
                            <th class="px-4 py-3 font-bold">Employee</th>
                            <th class="px-4 py-3 font-bold">Designation</th>

                            <th class="px-4 py-3 font-bold text-right">Basic</th>
                            <th class="px-4 py-3 font-bold text-right">Bonus</th>
                            <th class="px-4 py-3 font-bold text-right">Deduction</th>
                            <th class="px-4 py-3 font-bold text-right">Adj</th>

                            <th class="px-4 py-3 font-bold text-right">Gross</th>
                            <th class="px-4 py-3 font-bold text-right">Advance Amt</th>
                            <th class="px-4 py-3 font-bold text-right">Paid Amt</th>
                            <th class="px-4 py-3 font-bold text-right">Due</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-200">
                        @forelse($rows as $r)
                            @php
                                $monthLabel = $r->salary_month
                                    ? \Illuminate\Support\Carbon::createFromFormat('Y-m', $r->salary_month)->format('F Y')
                                    : '';
                                $name = trim(($r->first_name ?? '').' '.($r->last_name ?? ''));
                                $due = (float) ($r->due_salary ?? 0);
                            @endphp

                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 font-mono font-bold">{{ $rows->firstItem() + $loop->index }}</td>
                                <td class="px-4 py-3 font-medium">{{ $monthLabel }}</td>
                                <td class="px-4 py-3">{{ \Illuminate\Support\Carbon::parse($r->sheet_date)->format('Y-m-d') }}</td>

                                <td class="px-4 py-3">
                                    <div class="font-medium">{{ $name }}</div>
                                    <div class="text-xs text-gray-500 font-mono">{{ $r->employee_code }}</div>
                                </td>

                                <td class="px-4 py-3">{{ $r->designation_name ?? '-' }}</td>

                                <td class="px-4 py-3 text-right font-mono">{{ number_format((float)$r->basic_salary, 2) }}</td>
                                <td class="px-4 py-3 text-right font-mono">{{ number_format((float)$r->bonus, 2) }}</td>
                                <td class="px-4 py-3 text-right font-mono">{{ number_format((float)$r->deduction, 2) }}</td>
                                <td class="px-4 py-3 text-right font-mono">{{ number_format((float)$r->adjustment, 2) }}</td>

                                <td class="px-4 py-3 text-right font-mono font-bold">{{ number_format((float)$r->gross_salary, 2) }}</td>
                                <td class="px-4 py-3 text-right font-mono">{{ number_format((float)$r->advance_amount, 2) }}</td>
                                <td class="px-4 py-3 text-right font-mono">{{ number_format((float)$r->paid_amount, 2) }}</td>

                                <td class="px-4 py-3 text-right font-mono">
                                    <span class="{{ $due >= 0 ? 'text-green-700' : 'text-red-700' }} font-bold">
                                        {{ number_format($due, 2) }}
                                    </span>
                                    <div class="text-[11px] text-gray-500">
                                        {{ $due >= 0 ? 'Payable' : 'Overpaid' }}
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13" class="px-4 py-10 text-center text-gray-500">No data found</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-4">
                {{ $rows->links() }}
            </div>
        </div>

    </div>
</div>
@endsection
