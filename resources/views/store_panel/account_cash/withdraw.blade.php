@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div class="max-w-4xl mx-auto space-y-6">

            {{-- Header --}}
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">
                        {{ $mode === 'edit' ? 'Edit Cash Withdraw' : 'Cash Withdraw' }}
                    </h1>
                    <p class="text-gray-500 mt-1">Withdraw cash from any account.</p>
                </div>

                <div class="flex gap-2">
                    <a href="{{ route('store-panel.cash.withdraws.index') }}"
                        class="h-10 px-5 inline-flex items-center border-2 border-gray-900 hover:bg-gray-50 font-medium">
                        Back
                    </a>
                    <a href="{{ route('store-panel.cash.ledger') }}"
                        class="h-10 px-5 inline-flex items-center border-2 border-gray-200 hover:border-gray-900 hover:bg-gray-50 font-medium">
                        Ledger
                    </a>
                </div>
            </div>

            {{-- Flash + Errors --}}
            @if (session('success'))
                <div class="p-3 border-2 border-green-600 bg-green-50">{{ session('success') }}</div>
            @endif

            @if ($errors->any())
                <div class="p-3 border-2 border-red-600 bg-red-50">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $e)
                            <li>{{ $e }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Form --}}
            <form method="POST" action="{{ $action }}" class="bg-white border-2 border-gray-200 p-5 space-y-4">
                @csrf
                @if ($mode === 'edit')
                    @method('PUT')
                @endif

                <div>
                    <label class="block text-sm font-medium mb-2">Account</label>
                    <select name="account_id"
                        class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none" required>
                        <option value="">Select account</option>
                        @foreach ($accounts as $a)
                            <option value="{{ $a->id }}" @selected(old('account_id', $tx->account_id ?? '') == $a->id)>
                                {{ $a->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium mb-2">Amount</label>
                        <input name="amount" type="number" step="0.01" min="0.01"
                            value="{{ old('amount', $tx->amount ?? '') }}"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none"
                            required>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2">Date</label>
                        <input name="tx_date" type="date"
                            value="{{ old('tx_date', ($tx->tx_date ?? now())->format('Y-m-d')) }}"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none"
                            required>
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium mb-2">Reference No (optional)</label>
                        <input name="reference_no" type="text"
                            value="{{ old('reference_no', $tx->reference_no ?? '') }}"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2">Remark (optional)</label>
                        <input name="remark" type="text" value="{{ old('remark', $tx->remark ?? '') }}"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <a href="{{ route('store-panel.cash.withdraws.index') }}"
                        class="h-10 px-6 border-2 border-gray-900 bg-white hover:bg-gray-50 font-medium inline-flex items-center">
                        Cancel
                    </a>

                    <button class="h-10 px-6 bg-green-900 hover:bg-gray-800 text-white font-medium">
                        {{ $mode === 'edit' ? 'Update Withdraw' : 'Withdraw' }}
                    </button>
                </div>
            </form>

        </div>
    </div>
@endsection
