@extends('store-panel::layouts.app')
@section('content')
<div class="flex-1 overflow-auto p-4 lg:p-8">
  <div class="mx-auto space-y-4">

    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-3xl font-bold">Cash Deposits</h1>
        <p class="text-gray-500">Cash / Mobile Bank to Bank deposits</p>
      </div>
      <a href="{{ route('store-panel.cash.deposits.create') }}" class="h-10 px-5 bg-green-900 text-white inline-flex items-center">+ Add Deposit</a>
    </div>

    @if(session('success'))
      <div class="p-3 border-2 border-green-600 bg-green-50">{{ session('success') }}</div>
    @endif

    <form class="bg-white border-2 border-gray-200 p-4 flex flex-col md:flex-row gap-2 md:items-end">
      <div class="flex-1">
        <label class="text-xs font-bold text-gray-600">To Bank Account</label>
        <select name="account_id" class="w-full h-10 px-3 border-2 border-gray-200">
          <option value="">All</option>
          @foreach($accounts as $a)
            <option value="{{ $a->id }}" @selected($accountId==$a->id)>{{ $a->name }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="text-xs font-bold text-gray-600">From</label>
        <input type="date" name="from" value="{{ $from }}" class="h-10 px-3 border-2 border-gray-200">
      </div>
      <div>
        <label class="text-xs font-bold text-gray-600">To</label>
        <input type="date" name="to" value="{{ $to }}" class="h-10 px-3 border-2 border-gray-200">
      </div>
      <button class="h-10 px-5 border-2 border-gray-900">Filter</button>
    </form>

    <div class="bg-white border-2 border-gray-200 overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b-2 border-gray-200">
          <tr>
            <th class="text-left py-3 px-4">Date</th>
            <th class="text-left py-3 px-4">To Bank Account</th>
            <th class="text-left py-3 px-4">From Cash / Mobile</th>
            <th class="text-left py-3 px-4">Ref</th>
            <th class="text-left py-3 px-4">Remark</th>
            <th class="text-right py-3 px-4">Amount</th>
            <th class="text-right py-3 px-4">Action</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
          @forelse($items as $t)
            <tr>
              <td class="py-3 px-4">{{ $t->tx_date }}</td>
              <td class="py-3 px-4">{{ $t->account?->name }}</td>
              <td class="py-3 px-4">{{ $sourceAccounts->get($t->group_uuid)?->account?->name ?? 'External cash' }}</td>
              <td class="py-3 px-4 font-mono text-xs">{{ $t->reference_no ?? '-' }}</td>
              <td class="py-3 px-4">{{ $t->remark ?? '' }}</td>
              <td class="py-3 px-4 text-right font-mono">{{ number_format((float)$t->amount,2) }}</td>
              <td class="py-3 px-4 text-right">
                <div class="inline-flex gap-2">
                  <a href="{{ route('store-panel.cash.deposits.edit',$t) }}" class="p-2 border-2 border-gray-200 hover:bg-gray-50">Edit</a>
                  <form method="POST" action="{{ route('store-panel.cash.deposits.destroy',$t) }}" onsubmit="return confirm('Delete this deposit?')">
                    @csrf @method('DELETE')
                    <button class="p-2 border-2 border-red-200 text-red-600 hover:bg-red-50">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="py-8 text-center text-gray-500">No deposits found.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div>{{ $items->links() }}</div>

  </div>
</div>
@endsection
