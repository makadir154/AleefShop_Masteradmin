@extends('store-panel::layouts.app')

@section('content')
    <style>
        .table-wrapper { overflow-x: auto; }

        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
        }
    </style>

    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div class="mx-auto space-y-8">

            {{-- Header --}}
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-4xl font-bold tracking-tight text-gray-900">Staff Report</h1>
                    <p class="text-gray-500 mt-1">Staff list summary by designation and status.</p>
                </div>
                <div class="flex gap-2 no-print">
                    <a target="_blank" href="{{ route('store-panel.staff-report.print', request()->query()) }}"
                        class="inline-flex items-center justify-center h-10 px-6 font-medium text-gray-900 bg-white border-2 border-gray-900 hover:bg-gray-50 transition-colors">
                        Print
                    </a>
                    <a href="{{ route('store-panel.staff-report.export', request()->query()) }}"
                        class="inline-flex items-center justify-center h-10 px-6 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                        Export
                    </a>
                </div>
            </div>

            {{-- Filters --}}
            <form method="GET" class="border-2 border-gray-200 p-4 bg-white no-print">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-2">Designation</label>
                        <select name="designation_id"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                            <option value="">All</option>
                            @foreach ($designations as $d)
                                <option value="{{ $d->id }}" @selected((string) $designationId === (string) $d->id)>
                                    {{ $d->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2">Status</label>
                        <select name="status"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                            <option value="">All</option>
                            <option value="active" @selected($status === 'active')>Active</option>
                            <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                            <option value="on_leave" @selected($status === 'on_leave')>On Leave</option>
                        </select>
                    </div>

                    <div class="flex items-end">
                        <button
                            class="w-full h-10 px-6 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                            Generate Report
                        </button>
                    </div>

                    <div class="flex items-end">
                        <a href="{{ route('store-panel.staff-report.index') }}"
                            class="w-full h-10 px-6 font-medium text-gray-900 bg-white border-2 border-gray-200 hover:bg-gray-50 transition-colors flex items-center justify-center">
                            Reset
                        </a>
                    </div>
                </div>
            </form>

            {{-- Summary Cards (UPDATED) --}}
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <div class="border-2 border-gray-200 p-6 bg-white">
                    <h3 class="text-sm font-medium text-gray-500">Total Staff (Filtered)</h3>
                    <div class="text-3xl font-bold mt-2">{{ number_format($totalStaff) }}</div>
                    <p class="text-xs text-gray-500 mt-1">Matching current filters</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <h3 class="text-sm font-medium text-gray-500">Basic Salary (Sum)</h3>
                    <div class="text-3xl font-bold mt-2">{{ number_format($sumBasic ?? 0, 2) }}</div>
                    <p class="text-xs text-gray-500 mt-1">Monthly basic total</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <h3 class="text-sm font-medium text-gray-500">Net Salary (Sum)</h3>
                    <div class="text-3xl font-bold mt-2">{{ number_format($sumNet ?? 0, 2) }}</div>
                    <p class="text-xs text-gray-500 mt-1">After advance & deduction</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <h3 class="text-sm font-medium text-gray-500">Due Salary (Sum)</h3>
                    <div class="text-3xl font-bold mt-2">{{ number_format($sumDue ?? 0, 2) }}</div>
                    <p class="text-xs text-gray-500 mt-1">Outstanding / payable</p>
                </div>
            </div>

            {{-- Extra Cards (Optional) --}}
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <div class="border-2 border-gray-200 p-6 bg-white">
                    <h3 class="text-sm font-medium text-gray-500">Active / Inactive</h3>
                    <div class="text-3xl font-bold mt-2">{{ number_format($activeCount) }}</div>
                    <p class="text-xs text-gray-500 mt-1">
                        Inactive: {{ number_format($inactiveCount) }}, On leave: {{ number_format($onLeaveCount) }}
                    </p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <h3 class="text-sm font-medium text-gray-500">Total Salary (Sum)</h3>
                    <div class="text-3xl font-bold mt-2">{{ number_format($sumTotal ?? 0, 2) }}</div>
                    <p class="text-xs text-gray-500 mt-1">Salary sheet items total</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <h3 class="text-sm font-medium text-gray-500">Total Advance (Sum)</h3>
                    <div class="text-3xl font-bold mt-2">{{ number_format($sumAdvance ?? 0, 2) }}</div>
                    <p class="text-xs text-gray-500 mt-1">Advance total</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <h3 class="text-sm font-medium text-gray-500">Total Deduction (Sum)</h3>
                    <div class="text-3xl font-bold mt-2">{{ number_format($sumDeduct ?? 0, 2) }}</div>
                    <p class="text-xs text-gray-500 mt-1">Deduction total</p>
                </div>
            </div>

            {{-- Table (UPDATED) --}}
            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-bold">Staff List</h3>
                </div>

                <div class="table-wrapper">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b-2 border-gray-200">
                            <tr>
                                <th class="text-left py-3 px-4 font-bold text-sm">SL</th>
                                <th class="text-left py-3 px-4 font-bold text-sm">Employee</th>
                                <th class="text-left py-3 px-4 font-bold text-sm">Position</th>
                                <th class="text-left py-3 px-4 font-bold text-sm">Contact</th>
                                <th class="text-left py-3 px-4 font-bold text-sm">Status</th>

                                <th class="text-right py-3 px-4 font-bold text-sm">Basic</th>
                                <th class="text-right py-3 px-4 font-bold text-sm">Total</th>
                                <th class="text-right py-3 px-4 font-bold text-sm">Advance</th>
                                <th class="text-right py-3 px-4 font-bold text-sm">Deduction</th>
                                <th class="text-right py-3 px-4 font-bold text-sm">Net</th>
                                <th class="text-right py-3 px-4 font-bold text-sm">Due</th>

                                <th class="text-left py-3 px-4 font-bold text-sm">Joining</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rows as $s)
                                @php
                                    $basic = (float) ($s->basic_salary ?? $s->monthly_salary ?? 0);
                                    $total = (float) ($s->total_salary ?? 0);
                                    $adv = (float) ($s->total_advance ?? 0);
                                    $ded = (float) ($s->total_deduction ?? 0);
                                    $net = (float) ($s->net_salary ?? ($total - $adv - $ded));
                                    $due = (float) ($s->due_salary ?? max(0, $basic - $net));

                                    $cls =
                                        $s->status === 'active'
                                            ? 'bg-green-600 text-white'
                                            : ($s->status === 'on_leave'
                                                ? 'bg-gray-200 text-gray-700'
                                                : 'bg-red-100 text-red-700');
                                @endphp

                                <tr class="border-b border-gray-200 hover:bg-gray-50">
                                    <td class="py-3 px-4 font-mono font-bold">{{ $rows->firstItem() + $loop->index }}</td>
                                    <td class="py-3 px-4">
                                        <div class="font-medium">{{ trim($s->first_name . ' ' . $s->last_name) }}</div>
                                        <div class="text-xs text-gray-500 font-mono">{{ $s->employee_code }}</div>
                                    </td>

                                    <td class="py-3 px-4">{{ $s->designation?->name }}</td>

                                    <td class="py-3 px-4">
                                        <div class="text-sm">{{ $s->phone }}</div>
                                        <div class="text-xs text-gray-500">{{ $s->email }}</div>
                                    </td>

                                    <td class="py-3 px-4">
                                        <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium {{ $cls }}">
                                            {{ strtoupper(str_replace('_', ' ', $s->status)) }}
                                        </span>
                                    </td>

                                    <td class="py-3 px-4 text-right font-mono">{{ number_format($basic, 2) }}</td>
                                    <td class="py-3 px-4 text-right font-mono font-bold">{{ number_format($total, 2) }}</td>
                                    <td class="py-3 px-4 text-right font-mono">{{ number_format($adv, 2) }}</td>
                                    <td class="py-3 px-4 text-right font-mono">{{ number_format($ded, 2) }}</td>

                                    <td class="py-3 px-4 text-right font-mono font-bold {{ $net >= 0 ? 'text-green-700' : 'text-red-700' }}">
                                        {{ number_format($net, 2) }}
                                    </td>

                                    <td class="py-3 px-4 text-right font-mono {{ $due > 0 ? 'text-red-700 font-bold' : 'text-gray-700' }}">
                                        {{ number_format($due, 2) }}
                                    </td>

                                    <td class="py-3 px-4 text-sm">
                                        {{ $s->joining_date ? \Illuminate\Support\Carbon::parse($s->joining_date)->format('Y-m-d') : '—' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="12" class="py-10 px-4 text-center text-gray-500">No staff found</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Table Footer Totals (Nice) --}}
                <div class="p-4 border-t border-gray-200">
                    <div class="grid grid-cols-2 md:grid-cols-6 gap-3 text-sm">
                        <div class="border-2 border-gray-200 p-3 bg-gray-50">
                            <div class="text-xs text-gray-500">Basic Sum</div>
                            <div class="font-bold font-mono">{{ number_format($sumBasic ?? 0, 2) }}</div>
                        </div>
                        <div class="border-2 border-gray-200 p-3 bg-gray-50">
                            <div class="text-xs text-gray-500">Total Sum</div>
                            <div class="font-bold font-mono">{{ number_format($sumTotal ?? 0, 2) }}</div>
                        </div>
                        <div class="border-2 border-gray-200 p-3 bg-gray-50">
                            <div class="text-xs text-gray-500">Advance Sum</div>
                            <div class="font-bold font-mono">{{ number_format($sumAdvance ?? 0, 2) }}</div>
                        </div>
                        <div class="border-2 border-gray-200 p-3 bg-gray-50">
                            <div class="text-xs text-gray-500">Deduction Sum</div>
                            <div class="font-bold font-mono">{{ number_format($sumDeduct ?? 0, 2) }}</div>
                        </div>
                        <div class="border-2 border-gray-200 p-3 bg-gray-50">
                            <div class="text-xs text-gray-500">Net Sum</div>
                            <div class="font-bold font-mono">{{ number_format($sumNet ?? 0, 2) }}</div>
                        </div>
                        <div class="border-2 border-gray-200 p-3 bg-gray-50">
                            <div class="text-xs text-gray-500">Due Sum</div>
                            <div class="font-bold font-mono {{ ($sumDue ?? 0) > 0 ? 'text-red-700' : '' }}">
                                {{ number_format($sumDue ?? 0, 2) }}
                            </div>
                        </div>
                    </div>
                </div>

            </div>

        </div>
    </div>
@endsection
