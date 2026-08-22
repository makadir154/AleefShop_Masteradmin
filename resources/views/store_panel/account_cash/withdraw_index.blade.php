@extends('store-panel::layouts.app')

@section('content')
<div class="flex-1 overflow-auto p-4 lg:p-8">
    <div class="mx-auto space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Cash Withdraw</h1>
                <p class="text-gray-500 mt-1">Withdraw from a Bank account to a Cash or Mobile Bank account.</p>
            </div>
            <a href="{{ route('store-panel.cash.withdraws.create') }}"
               class="h-10 px-5 bg-green-900 hover:bg-gray-800 text-white inline-flex items-center justify-center font-medium rounded">
                + Add Withdraw
            </a>
        </div>

        @if (session('success'))
            <div class="p-3 border-2 border-green-600 bg-green-50 text-green-800 rounded">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="p-3 border-2 border-red-600 bg-red-50 text-red-800 rounded">
                <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="GET" action="{{ route('store-panel.cash.withdraws.index') }}"
              class="bg-white border-2 border-gray-200 p-4 grid grid-cols-1 md:grid-cols-4 gap-3 md:items-end rounded">
            <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">From Bank Account</label>
                <select name="account_id" class="w-full h-10 px-3 border-2 border-gray-200 rounded">
                    <option value="">All bank accounts</option>
                    @foreach ($accounts as $a)
                        <option value="{{ $a->id }}" @selected((string)($accountId ?? '') === (string)$a->id)>{{ $a->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">From</label>
                <input type="date" name="from" value="{{ $from ?? '' }}" class="w-full h-10 px-3 border-2 border-gray-200 rounded">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">To</label>
                <input type="date" name="to" value="{{ $to ?? '' }}" class="w-full h-10 px-3 border-2 border-gray-200 rounded">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="h-10 px-5 border-2 border-gray-900 hover:bg-gray-50 font-medium rounded">Filter</button>
                <a href="{{ route('store-panel.cash.withdraws.index') }}" class="h-10 px-5 border-2 border-gray-200 hover:border-gray-900 hover:bg-gray-50 inline-flex items-center font-medium rounded">Reset</a>
            </div>
        </form>

        <div class="bg-white border-2 border-gray-200 overflow-x-auto rounded">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b-2 border-gray-200">
                    <tr>
                        <th class="text-left py-3 px-4 font-bold">Date</th>
                        <th class="text-left py-3 px-4 font-bold">From Bank</th>
                        <th class="text-left py-3 px-4 font-bold">To Cash / Mobile</th>
                        <th class="text-left py-3 px-4 font-bold">Reference</th>
                        <th class="text-left py-3 px-4 font-bold">Remark</th>
                        <th class="text-right py-3 px-4 font-bold">Amount</th>
                        <th class="text-right py-3 px-4 font-bold">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($items as $t)
                        <tr class="hover:bg-gray-50">
                            <td class="py-3 px-4">{{ $t->tx_date ? \Illuminate\Support\Carbon::parse($t->tx_date)->format('Y-m-d') : '-' }}</td>
                            <td class="py-3 px-4 font-medium">{{ $t->account?->name ?? '-' }}</td>
                            <td class="py-3 px-4 font-medium">{{ $destinationAccounts->get($t->group_uuid)?->account?->name ?? '-' }}</td>
                            <td class="py-3 px-4 font-mono text-xs">{{ $t->reference_no ?? '-' }}</td>
                            <td class="py-3 px-4">{{ $t->remark ?? '-' }}</td>
                            <td class="py-3 px-4 text-right font-mono font-semibold text-red-700">{{ number_format((float)$t->amount, 2) }}</td>
                            <td class="py-3 px-4 text-right">
                                <div class="inline-flex gap-2">
                                    <a href="{{ route('store-panel.cash.withdraws.edit', $t) }}" class="h-9 px-3 inline-flex items-center border-2 border-gray-200 hover:border-gray-900 hover:bg-gray-50 rounded">Edit</a>
                                    <form method="POST" action="{{ route('store-panel.cash.withdraws.destroy', $t) }}" onsubmit="return confirm('Delete this cash withdraw?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="h-9 px-3 border-2 border-red-200 text-red-600 hover:bg-red-50 rounded">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 px-4 text-center text-gray-500">No cash withdraws found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $items->links() }}</div>
    </div>
</div>
@endsection
