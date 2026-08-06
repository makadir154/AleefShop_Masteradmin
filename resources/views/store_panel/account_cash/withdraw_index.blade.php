@extends('store-panel::layouts.app')

@section('content')
    @php
        $groupUuids = collect($items ?? [])->pluck('group_uuid')->filter()->unique()->values();

        $creditRows = \App\Models\AccountTransaction::query()
            ->with(['account:id,name'])
            ->where('type', 'transfer')
            ->where('dc', 'credit')
            ->when($groupUuids->isNotEmpty(), function ($q) use ($groupUuids) {
                $q->whereIn('group_uuid', $groupUuids);
            })
            ->get()
            ->keyBy('group_uuid');
    @endphp

    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div class="mx-auto space-y-4">

            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Cash Withdraw</h1>
                    <p class="text-gray-500 mt-1">Withdraw cash from any account.</p>
                </div>

                <a href="{{ route('store-panel.cash.withdraws.create') }}"
                    class="h-10 px-5 bg-green-900 hover:bg-gray-800 text-white inline-flex items-center font-medium rounded">
                    + Add Withdraw
                </a>
            </div>

            @if (session('success'))
                <div class="p-3 border-2 border-green-600 bg-green-50 text-green-800 rounded">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-3 border-2 border-red-600 bg-red-50 text-red-800 rounded">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $e)
                            <li>{{ $e }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="GET" action="{{ route('store-panel.cash.transfers.index') }}"
                class="bg-white border-2 border-gray-200 p-4 flex flex-col md:flex-row gap-2 md:items-end rounded">

                <div class="flex-1">
                    <label class="block text-xs font-bold text-gray-600 mb-1">From Account</label>
                    <select name="from_account_id" class="w-full h-10 px-3 border-2 border-gray-200 rounded">
                        <option value="">All</option>
                        @foreach ($accounts as $a)
                            <option value="{{ $a->id }}" @selected(($fromAcc ?? '') == $a->id)>
                                {{ $a->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex-1">
                    <label class="block text-xs font-bold text-gray-600 mb-1">To Account</label>
                    <select name="to_account_id" class="w-full h-10 px-3 border-2 border-gray-200 rounded">
                        <option value="">All</option>
                        @foreach ($accounts as $a)
                            <option value="{{ $a->id }}" @selected(($toAcc ?? '') == $a->id)>
                                {{ $a->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">From</label>
                    <input type="date" name="from" value="{{ $from ?? '' }}"
                        class="h-10 px-3 border-2 border-gray-200 rounded">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">To</label>
                    <input type="date" name="to" value="{{ $to ?? '' }}"
                        class="h-10 px-3 border-2 border-gray-200 rounded">
                </div>

                <button type="submit"
                    class="h-10 px-5 border-2 border-gray-900 hover:bg-gray-50 font-medium rounded">
                    Filter
                </button>

                <a href="{{ route('store-panel.cash.transfers.index') }}"
                    class="h-10 px-5 border-2 border-gray-200 hover:border-gray-900 hover:bg-gray-50 inline-flex items-center font-medium rounded">
                    Reset
                </a>
            </form>

            <div class="bg-white border-2 border-gray-200 overflow-x-auto rounded">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b-2 border-gray-200">
                        <tr>
                            <th class="text-left py-3 px-4 font-bold">Date</th>
                            <th class="text-left py-3 px-4 font-bold">From</th>
                            <th class="text-left py-3 px-4 font-bold">To</th>
                            <th class="text-left py-3 px-4 font-bold">Reference</th>
                            <th class="text-left py-3 px-4 font-bold">Remark</th>
                            <th class="text-right py-3 px-4 font-bold">Amount</th>
                            <th class="text-right py-3 px-4 font-bold">Action</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-200">
                        @forelse($items as $t)
                            @php
                                $credit = !empty($t->group_uuid) ? ($creditRows[$t->group_uuid] ?? null) : null;
                                $fromName = $t->from_account_name ?? $t->account?->name ?? '-';
                                $toName = $t->to_account_name ?? $credit?->account?->name ?? '-';
                            @endphp

                            <tr class="hover:bg-gray-50">
                                <td class="py-3 px-4">{{ $t->tx_date ? \Illuminate\Support\Carbon::parse($t->tx_date)->format('Y-m-d') : '-' }}</td>
                                <td class="py-3 px-4">{{ $fromName }}</td>
                                <td class="py-3 px-4">{{ $toName }}</td>
                                <td class="py-3 px-4 font-mono text-xs">{{ $t->reference_no ?? '-' }}</td>
                                <td class="py-3 px-4">{{ $t->remark ?? '-' }}</td>
                                <td class="py-3 px-4 text-right font-mono">
                                    {{ number_format((float) $t->amount, 2) }}
                                </td>

                                <td class="py-3 px-4 text-right">
                                    @if(!empty($t->group_uuid))
                                        <div class="inline-flex gap-2">
                                            <a href="{{ route('store-panel.cash.transfers.edit', ['group_uuid' => $t->group_uuid]) }}"
                                                class="h-9 px-3 inline-flex items-center border-2 border-gray-200 hover:border-gray-900 hover:bg-gray-50 rounded">
                                                Edit
                                            </a>

                                            <form method="POST"
                                                action="{{ route('store-panel.cash.transfers.destroy', ['group_uuid' => $t->group_uuid]) }}"
                                                onsubmit="return confirm('Delete this transfer? (both sides)')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="h-9 px-3 inline-flex items-center border-2 border-red-200 text-red-600 hover:bg-red-50 rounded">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-400">N/A</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-10 px-4 text-center text-gray-500">
                                    No transfers found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>
                {{ $items->links() }}
            </div>

        </div>
    </div>
@endsection