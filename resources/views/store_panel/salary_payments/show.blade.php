@extends('store-panel::layouts.app')

@section('content')
<div class="flex-1 overflow-auto p-4 lg:p-8">
    <div class="max-w-6xl mx-auto space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">Salary Payment {{ $salary_payment->payment_no }}</h1>
                <p class="text-gray-500">
                    {{ $salary_payment->payment_date?->format('Y-m-d') ?? $salary_payment->payment_date }} ·
                    Sheet {{ $salary_payment->sheet?->salary_month ?: '-' }}
                </p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('store-panel.salary-payments.index') }}" class="h-10 px-4 border-2 inline-flex items-center">Back</a>
                @if($salary_payment->sheet)
                    <a href="{{ route('store-panel.salary-sheets.show', $salary_payment->sheet) }}" class="h-10 px-4 border-2 inline-flex items-center">View Sheet</a>
                @endif
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="border-2 bg-white p-4">
                <div class="text-sm text-gray-500">Total Amount</div>
                <div class="mt-1 text-2xl font-bold font-mono">{{ number_format((float)$salary_payment->total_amount, 2) }}</div>
            </div>
            <div class="border-2 bg-white p-4">
                <div class="text-sm text-gray-500">Account</div>
                <div class="mt-1 text-lg font-bold">{{ $salary_payment->account?->name ?: '-' }}</div>
            </div>
            <div class="border-2 bg-white p-4">
                <div class="text-sm text-gray-500">Remark</div>
                <div class="mt-1 text-lg font-bold">{{ $salary_payment->remark ?: '-' }}</div>
            </div>
        </div>

        <div class="border-2 border-gray-200 bg-white overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="p-3 text-left">Vendor Employee</th>
                        <th class="p-3 text-left">Employee Code</th>
                        <th class="p-3 text-right">Paid Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($salary_payment->items as $item)
                        <tr class="border-t">
                            <td class="p-3 font-bold">{{ $item->staff?->full_name ?: 'Employee #' . $item->staff_id }}</td>
                            <td class="p-3 font-mono">{{ $item->staff?->employee_code ?: '-' }}</td>
                            <td class="p-3 text-right font-mono font-bold">{{ number_format((float)$item->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="p-8 text-center text-gray-500">No payment rows found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
