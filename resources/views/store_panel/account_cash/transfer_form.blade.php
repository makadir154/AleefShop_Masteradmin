@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div class="max-w-4xl mx-auto space-y-6">

            {{-- Header --}}
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">
                        {{ $mode === 'edit' ? 'Edit Transfer' : 'Cash Transfer' }}
                    </h1>
                    <p class="text-gray-500 mt-1">
                        Transfer money from one account to another.
                    </p>
                </div>

                <a href="{{ route('store-panel.cash.transfers.index') }}"
                    class="h-10 px-5 inline-flex items-center border-2 border-gray-900 hover:bg-gray-50 font-medium">
                    Back
                </a>
            </div>

            {{-- Errors --}}
            @if ($errors->any())
                <div class="p-4 border-2 border-red-600 bg-red-50">
                    <ul class="list-disc pl-5 text-sm">
                        @foreach ($errors->all() as $e)
                            <li>{{ $e }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Form --}}
            <form method="POST" action="{{ $action }}" class="bg-white border-2 border-gray-200 p-6 space-y-4">

                @csrf
                @if ($mode === 'edit')
                    @method('PUT')
                @endif

                {{-- Accounts --}}
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-2">From Account</label>
                        <select name="from_account_id"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none"
                            required>
                            <option value="">Select account</option>
                            @foreach ($accounts as $a)
                                <option value="{{ $a->id }}" @selected(old('from_account_id', $debitRow->account_id ?? '') == $a->id)>
                                    {{ $a->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2">To Account</label>
                        <select name="to_account_id"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none"
                            required>
                            <option value="">Select account</option>
                            @foreach ($accounts as $a)
                                <option value="{{ $a->id }}" @selected(old('to_account_id', $creditRow->account_id ?? '') == $a->id)>
                                    {{ $a->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Amount + Date --}}
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-2">Amount</label>
                        <input type="number" step="0.01" min="0.01" name="amount"
                            value="{{ old('amount', $debitRow->amount ?? '') }}"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none"
                            required>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2">Date</label>
                        <input type="date" name="tx_date"
                            value="{{ old('tx_date', ($debitRow->tx_date ?? now())->format('Y-m-d')) }}"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none"
                            required>
                    </div>
                </div>

                {{-- Reference + Remark --}}
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-2">Reference No</label>
                        <input type="text" name="reference_no"
                            value="{{ old('reference_no', $debitRow->reference_no ?? '') }}"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2">Remark</label>
                        <input type="text" name="remark" value="{{ old('remark', $debitRow->remark ?? '') }}"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                    </div>
                </div>

                {{-- Actions --}}
                <div class="flex justify-end gap-2 pt-4">
                    <a href="{{ route('store-panel.cash.transfers.index') }}"
                        class="h-10 px-5 border-2 border-gray-900 bg-white hover:bg-gray-50 font-medium">
                        Cancel
                    </a>
                    <button class="h-10 px-6 bg-green-900 hover:bg-gray-800 text-white font-medium">
                        {{ $mode === 'edit' ? 'Update Transfer' : 'Create Transfer' }}
                    </button>
                </div>

            </form>

        </div>
    </div>
@endsection
