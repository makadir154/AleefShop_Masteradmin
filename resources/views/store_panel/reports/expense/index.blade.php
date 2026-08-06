@extends('store-panel::layouts.app')

@section('content')
    <style>
        @media print {
            .no-print {
                display: none !important;
            }

            body {
                background: #fff !important;
            }
        }

        .table-wrapper {
            overflow-x: auto;
        }

        /* Professional grouped table */
        .report-table {
            width: 100%;
            border-collapse: collapse;
        }

        .report-table th,
        .report-table td {
            border: 1px solid #e5e7eb;
            padding: 10px;
            vertical-align: top;
        }

        .report-table thead th {
            background: #f9fafb;
            font-weight: 700;
            text-align: left;
        }

        .group-row td {
            background: #111827;
            color: #fff;
            font-weight: 700;
        }

        .subtotal-row td {
            background: #f9fafb;
        }

        .grand-row td {
            background: #eef2ff;
            font-weight: 800;
        }

        .muted {
            color: #6b7280;
            font-size: 12px;
            margin-top: 2px;
        }

        .mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
        }
    </style>

    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div class="mx-auto space-y-8">

            {{-- Header --}}
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-4xl font-bold tracking-tight text-gray-900">Expense Report</h1>
                    <p class="text-gray-500 mt-1">Monitor all business expenses and spending patterns.</p>
                </div>
                <div class="flex gap-2 no-print">
                    <a target="_blank" href="{{ route('store-panel.expense-report.print', request()->query()) }}"
                        class="inline-flex items-center justify-center h-10 px-6 font-medium text-gray-900 bg-white border-2 border-gray-900 hover:bg-gray-50 transition-colors">
                        Print
                    </a>

                    <a href="{{ route('store-panel.expense-report.export', request()->query()) }}"
                        class="inline-flex items-center justify-center h-10 px-6 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                        Export
                    </a>
                </div>
            </div>

            {{-- Filters --}}
            <form method="GET" class="border-2 border-gray-200 p-4 bg-white no-print">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-2">From Date</label>
                        <input type="date" name="from_date" value="{{ $fromDate->format('Y-m-d') }}"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2">To Date</label>
                        <input type="date" name="to_date" value="{{ $toDate->format('Y-m-d') }}"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2">Expense Type</label>
                        <select name="expense_type_id"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                            <option value="">All</option>
                            @foreach ($types as $t)
                                <option value="{{ $t->id }}" @selected((string) $typeId === (string) $t->id)>
                                    {{ $t->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button
                            class="w-full h-10 px-6 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                            Generate Report
                        </button>
                    </div>
                </div>
            </form>

            {{-- Summary Cards --}}
            @php
                $topSimple = $byTypeSimple?->first();
                $topName = $topSimple?->type_name ?? '—';
                $topAmount = $topSimple?->total_amount ?? 0;
            @endphp

            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <div class="border-2 border-gray-200 p-6 bg-white">
                    <h3 class="text-sm font-medium text-gray-500">Total Expenses</h3>
                    <div class="text-3xl font-bold mt-2">{{ number_format($totalAmount, 2) }}</div>
                    <p class="text-xs text-gray-500 mt-1">{{ $fromDate->format('M d, Y') }} -
                        {{ $toDate->format('M d, Y') }}</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <h3 class="text-sm font-medium text-gray-500">Top Category</h3>
                    <div class="text-xl font-bold mt-2">{{ $topName }}</div>
                    <p class="text-xs text-gray-500 mt-1">{{ number_format($topAmount, 2) }}</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <h3 class="text-sm font-medium text-gray-500">Total Entries</h3>
                    <div class="text-3xl font-bold mt-2">{{ number_format($totalRows) }}</div>
                    <p class="text-xs text-gray-500 mt-1">Expenses recorded</p>
                </div>

                <div class="border-2 border-gray-200 p-6 bg-white">
                    <h3 class="text-sm font-medium text-gray-500">Average Expense</h3>
                    <div class="text-3xl font-bold mt-2">
                        {{ number_format($totalRows > 0 ? $totalAmount / $totalRows : 0, 2) }}
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Per entry</p>
                </div>
            </div>

            {{-- ✅ Category Summary (No Entries/No Percentage) --}}
            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-bold">Category Summary</h3>
                    <p class="text-sm text-gray-500 mt-1">Total amount by expense category</p>
                </div>

                <div class="table-wrapper">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b-2 border-gray-200">
                            <tr>
                                <th class="text-left py-3 px-4 font-bold text-sm">Category</th>
                                <th class="text-right py-3 px-4 font-bold text-sm">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($byTypeSimple as $r)
                                <tr class="border-b border-gray-200 hover:bg-gray-50">
                                    <td class="py-3 px-4 font-medium">{{ $r->type_name }}</td>
                                    <td class="py-3 px-4 text-right mono font-bold">
                                        {{ number_format($r->total_amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="py-10 px-4 text-center text-gray-500">No data found</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if (count(($byTypeSimple) ?? []))
                            <tfoot class="bg-gray-50 border-t-2 border-gray-200">
                                <tr>
                                    <td class="py-3 px-4 font-bold">Total</td>
                                    <td class="py-3 px-4 text-right mono font-bold">{{ number_format($totalAmount, 2) }}
                                    </td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>

            {{-- ✅ Professional Details (Grouped by Category + Subtotal) --}}
            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-bold">Expense Details</h3>
                    <p class="text-sm text-gray-500 mt-1">Category-wise detailed list with subtotals</p>
                </div>

                <div class="table-wrapper p-6 pt-0">
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th style="width:70px;">SL</th>
                                <th style="width:200px;">Category</th>
                                <th>Description</th>
                                <th style="width:160px;">Payment</th>
                                <th style="width:140px; text-align:right;">Amount</th>
                            </tr>
                        </thead>

                        <tbody>
                            @php $sl = 1; @endphp

                            @forelse($grouped as $g)
                                <tr>
                                    <td colspan="5">{{ $g['type_name'] }}</td>
                                </tr>

                                @foreach ($g['items'] as $e)
                                    <tr>
                                        <td>{{ $sl++ }}</td>
                                        <td>{{ $e->type?->name ?? '—' }}</td>
                                        <td>
                                            <div class="font-medium">{{ $e->description }}</div>

                                            <div class="muted">
                                                Date: {{ \Carbon\Carbon::parse($e->expense_date)->format('d M, Y') }}
                                                @if ($e->paid_to)
                                                    &nbsp; • &nbsp; Paid To: {{ $e->paid_to }}
                                                @endif
                                            </div>

                                            @if ($e->receipt_path)
                                                <div class="muted">Receipt: /storage/{{ $e->receipt_path }}</div>
                                            @endif
                                        </td>
                                        <td>{{ ucwords(str_replace('_', ' ', $e->payment_method)) }}</td>
                                        <td style="text-align:right;" class="mono font-bold">
                                            {{ number_format($e->amount, 2) }}</td>
                                    </tr>
                                @endforeach

                                <tr class="subtotal-row">
                                    <td colspan="4" style="text-align:right;"><strong>Subtotal</strong></td>
                                    <td style="text-align:right;" class="mono">
                                        <strong>{{ number_format($g['subtotal'], 2) }}</strong></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-10 px-4 text-center text-gray-500">No data found</td>
                                </tr>
                            @endforelse
                        </tbody>

                        @if (count(($grouped) ?? []))
                            <tfoot>
                                <tr class="grand-row">
                                    <td colspan="4" style="text-align:right;">Grand Total</td>
                                    <td style="text-align:right;" class="mono">{{ number_format($totalAmount, 2) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>

        </div>
    </div>
@endsection
