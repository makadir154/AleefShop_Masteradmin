@extends('store-panel::layouts.app')

@section('content')
<div class="flex-1 overflow-auto p-4 lg:p-8">
  <div class="mx-auto space-y-4">

    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-3xl font-bold text-gray-900">Bank Transfer</h1>
        <p class="text-gray-500 mt-1">Transfer from one Bank account to another Bank account.</p>
      </div>
      <a href="{{ route('store-panel.cash.transfers.create') }}"
         class="h-10 px-5 bg-green-900 hover:bg-gray-800 text-white inline-flex items-center font-medium">
        + Add Transfer
      </a>
    </div>

    @if(session('success'))
      <div class="p-3 border-2 border-green-600 bg-green-50">{{ session('success') }}</div>
    @endif

    {{-- Filters --}}
    <form class="bg-white border-2 border-gray-200 p-4 flex flex-col md:flex-row gap-2 md:items-end">
      <div class="flex-1">
        <label class="block text-xs font-bold text-gray-600 mb-1">From Account</label>
        <select name="from_account_id" class="w-full h-10 px-3 border-2 border-gray-200">
          <option value="">All</option>
          @foreach($accounts as $a)
            <option value="{{ $a->id }}" @selected(($fromAcc ?? '') == $a->id)>{{ $a->name }}</option>
          @endforeach
        </select>
      </div>

      <div class="flex-1">
        <label class="block text-xs font-bold text-gray-600 mb-1">To Account</label>
        <select name="to_account_id" class="w-full h-10 px-3 border-2 border-gray-200">
          <option value="">All</option>
          @foreach($accounts as $a)
            <option value="{{ $a->id }}" @selected(($toAcc ?? '') == $a->id)>{{ $a->name }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="block text-xs font-bold text-gray-600 mb-1">From</label>
        <input type="date" name="from" value="{{ $from ?? '' }}" class="h-10 px-3 border-2 border-gray-200">
      </div>

      <div>
        <label class="block text-xs font-bold text-gray-600 mb-1">To</label>
        <input type="date" name="to" value="{{ $to ?? '' }}" class="h-10 px-3 border-2 border-gray-200">
      </div>

      <button class="h-10 px-5 border-2 border-gray-900 hover:bg-gray-50 font-medium">
        Filter
      </button>

      <a href="{{ route('store-panel.cash.transfers.index') }}"
         class="h-10 px-5 border-2 border-gray-200 hover:border-gray-900 hover:bg-gray-50 inline-flex items-center font-medium">
        Reset
      </a>
    </form>

    {{-- Table --}}
    <div class="bg-white border-2 border-gray-200 overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b-2 border-gray-200">
          <tr>
            <th class="text-left py-3 px-4 font-bold">Date</th>
            <th class="text-left py-3 px-4 font-bold">From</th>
            <th class="text-left py-3 px-4 font-bold">To</th>
            <th class="text-left py-3 px-4 font-bold">Ref</th>
            <th class="text-left py-3 px-4 font-bold">Remark</th>
            <th class="text-right py-3 px-4 font-bold">Amount</th>
            <th class="text-right py-3 px-4 font-bold">Action</th>
          </tr>
        </thead>

        <tbody class="divide-y divide-gray-200">
          @forelse($items as $t)
            <tr class="hover:bg-gray-50">
              <td class="py-3 px-4">{{ $t->tx_date }}</td>
              <td class="py-3 px-4">{{ $t->from_account_name }}</td>
              <td class="py-3 px-4">{{ $t->to_account_name }}</td>
              <td class="py-3 px-4 font-mono text-xs">{{ $t->reference_no ?? '-' }}</td>
              <td class="py-3 px-4">{{ $t->remark ?? '' }}</td>
              <td class="py-3 px-4 text-right font-mono">{{ number_format((float)$t->amount, 2) }}</td>

              <td class="py-3 px-4 text-right">
                <div class="inline-flex gap-2">
                  <a href="{{ route('store-panel.cash.transfers.edit', $t->group_uuid) }}"
                     class="h-9 px-3 inline-flex items-center border-2 border-gray-200 hover:border-gray-900 hover:bg-gray-50">
                    Edit
                  </a>

                  <form method="POST" action="{{ route('store-panel.cash.transfers.destroy', $t->group_uuid) }}"
                        onsubmit="return confirm('Delete this transfer? (both sides will be deleted)')">
                    @csrf
                    @method('DELETE')
                    <button class="h-9 px-3 inline-flex items-center border-2 border-red-200 text-red-600 hover:bg-red-50">
                      Delete
                    </button>
                  </form>
                </div>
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
