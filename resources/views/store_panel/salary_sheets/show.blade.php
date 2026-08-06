@extends('store-panel::layouts.app')

@section('content')
<div class="flex-1 overflow-auto p-4 lg:p-8">
    <div class="max-w-7xl mx-auto space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">Salary Sheet {{ $sheet->salary_month }}</h1>
                <p class="text-gray-500">Date: {{ $sheet->sheet_date?->format('Y-m-d') }} · {{ $sheet->remark ?: 'No remark' }}</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('store-panel.salary-sheets.index') }}" class="h-10 px-4 border-2 inline-flex items-center">Back</a>
                <a href="{{ route('store-panel.salary-sheets.edit', $sheet) }}" class="h-10 px-4 border-2 inline-flex items-center">Edit</a>
                <a href="{{ route('store-panel.salary-sheets.print', $sheet) }}" target="_blank" class="h-10 px-4 bg-gray-900 text-white inline-flex items-center">Print</a>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach([
                'Gross' => $sheet->total_gross,
                'Advance' => $sheet->total_advance,
                'Salary Paid' => $sheet->total_payment,
                'Due' => $sheet->total_due,
            ] as $label => $value)
                <div class="border-2 bg-white p-4">
                    <div class="text-sm text-gray-500">{{ $label }}</div>
                    <div class="mt-1 text-2xl font-bold font-mono">{{ number_format((float)$value, 2) }}</div>
                </div>
            @endforeach
        </div>

        <div class="border-2 border-gray-200 bg-white overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="p-3 text-left">Vendor Employee</th>
                        <th class="p-3 text-right">Basic</th>
                        <th class="p-3 text-right">Bonus</th>
                        <th class="p-3 text-right">Deduction</th>
                        <th class="p-3 text-right">Adjustment</th>
                        <th class="p-3 text-right">Gross</th>
                        <th class="p-3 text-right">Advance</th>
                        <th class="p-3 text-right">Paid</th>
                        <th class="p-3 text-right">Due</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sheet->items as $item)
                        <tr class="border-t">
                            <td class="p-3">
                                <div class="font-bold">{{ $item->staff?->full_name ?: 'Employee #' . $item->staff_id }}</div>
                                <div class="text-xs text-gray-500">{{ $item->staff?->employee_code ?: '-' }}</div>
                            </td>
                            @foreach(['basic_salary','bonus','deduction','adjustment','gross_salary','advance_amount','paid_amount','due_salary'] as $field)
                                <td class="p-3 text-right font-mono">{{ number_format((float)$item->{$field}, 2) }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="9" class="p-8 text-center text-gray-500">No salary rows found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
