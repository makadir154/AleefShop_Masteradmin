@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="max-w-7xl mx-auto space-y-6">

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Salary Payments</h1>
                    <p class="text-gray-500">Pay salary by sheet (row-wise) and push account transaction.</p>
                </div>

                <div class="flex gap-2">
                    <a href="{{ route('store-panel.salary-sheets.index') }}"
                        class="h-10 px-4 border-2 border-gray-200 hover:bg-gray-50 flex items-center">Salary Sheets</a>

                    <form method="get" class="flex gap-2">
                        <select name="mode" class="h-10 border-2 border-gray-200 px-3">
                            <option value="unpaid" @selected($mode === 'unpaid')>Only Not Paid Yet</option>
                            <option value="due" @selected($mode === 'due')>Has Due</option>
                        </select>
                        <button class="h-10 px-4 bg-green-900 text-white hover:bg-gray-800">Filter</button>
                    </form>
                </div>
            </div>

            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-bold">Sheets</h3>
                </div>

                <div class="p-6">
                    <div class="border-2 border-gray-200 overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-100 text-gray-900">
                                <tr>
                                    <th class="px-4 py-3 font-bold">Month</th>
                                    <th class="px-4 py-3 font-bold">Date</th>
                                    <th class="px-4 py-3 font-bold text-right">Gross</th>
                                    <th class="px-4 py-3 font-bold text-right">Advance</th>
                                    <th class="px-4 py-3 font-bold text-right">Paid</th>
                                    <th class="px-4 py-3 font-bold text-right">Due</th>
                                    <th class="px-4 py-3 font-bold text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @forelse($sheets as $s)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-3 font-mono font-medium">{{ $s->salary_month }}</td>
                                        <td class="px-4 py-3">{{ $s->sheet_date?->format('Y-m-d') }}</td>

                                        <td class="px-4 py-3 text-right font-mono">
                                            {{ number_format((float) $s->total_gross, 2) }}</td>
                                        <td class="px-4 py-3 text-right font-mono">
                                            {{ number_format((float) $s->total_advance, 2) }}</td>
                                        <td class="px-4 py-3 text-right font-mono">
                                            {{ number_format((float) $s->total_payment, 2) }}</td>

                                        <td class="px-4 py-3 text-right font-mono">
                                            <span
                                                class="{{ ((float) $s->total_due) > 0 ? 'text-red-700 font-bold' : 'text-green-700 font-bold' }}">
                                                {{ number_format((float) $s->total_due, 2) }}
                                            </span>
                                        </td>

                                        <td class="px-4 py-3 text-right">
                                            <a href="{{ route('store-panel.salary-payments.create', $s) }}"
                                                class="h-9 px-3 bg-green-900 text-white hover:bg-gray-800 inline-flex items-center">
                                                Pay Now
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-4 py-8 text-center text-gray-500">No sheets found</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $sheets->links() }}
                    </div>
                </div>
            </div>

        </div>
    </div>
@endsection
