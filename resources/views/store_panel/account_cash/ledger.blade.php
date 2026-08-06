@extends('store-panel::layouts.app')

@section('content')
@php
  // Map transfer pair rows for current page (group_uuid => {debit, credit})
  $uuids = $q->pluck('group_uuid')->filter()->unique()->values();

  $transferPairs = \App\Models\AccountTransaction::query()
      ->with(['account:id,name'])
      ->where('type','transfer')
      ->whereIn('group_uuid', $uuids)
      ->get()
      ->groupBy('group_uuid')
      ->map(function($rows){
          return [
              'debit'  => $rows->firstWhere('dc','debit'),
              'credit' => $rows->firstWhere('dc','credit'),
          ];
      });
@endphp

<div class="flex-1 overflow-auto p-4 lg:p-8">
  <div class="max-w-7xl mx-auto space-y-6">

    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
      <div>
        <h1 class="text-3xl font-bold text-gray-900">Cash Ledger</h1>
        <p class="text-gray-500 mt-1">All deposits, withdraws and transfers.</p>
      </div>
      <div class="flex gap-2 flex-wrap">
        <a href="{{ route('store-panel.cash.deposits.create') }}"
           class="h-10 px-4 inline-flex items-center border-2 border-gray-900 hover:bg-gray-50 font-medium">
          Deposit
        </a>
        <a href="{{ route('store-panel.cash.withdraws.create') }}"
           class="h-10 px-4 inline-flex items-center border-2 border-gray-900 hover:bg-gray-50 font-medium">
          Withdraw
        </a>
        <a href="{{ route('store-panel.cash.transfers.create') }}"
           class="h-10 px-4 inline-flex items-center border-2 border-gray-900 hover:bg-gray-50 font-medium">
          Transfer
        </a>
      </div>
    </div>

    {{-- Filters --}}
    <form class="bg-white border-2 border-gray-200 p-4 flex flex-col lg:flex-row gap-3 lg:items-end">
      <div class="flex-1">
        <label class="block text-xs font-medium mb-1">Account</label>
        <select name="account_id"
                class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
          <option value="">All</option>
          @foreach($accounts as $a)
            <option value="{{ $a->id }}" @selected((string)($accountId ?? '') === (string)$a->id)>{{ $a->name }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="block text-xs font-medium mb-1">Type</label>
        <select name="type"
                class="h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
          <option value="">All</option>
          <option value="cash_deposit" @selected(($type ?? '') === 'cash_deposit')>Cash Deposit</option>
          <option value="cash_withdraw" @selected(($type ?? '') === 'cash_withdraw')>Cash Withdraw</option>
          <option value="transfer" @selected(($type ?? '') === 'transfer')>Transfer</option>
        </select>
      </div>

      <div>
        <label class="block text-xs font-medium mb-1">From</label>
        <input type="date" name="from" value="{{ $from ?? '' }}"
               class="h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
      </div>

      <div>
        <label class="block text-xs font-medium mb-1">To</label>
        <input type="date" name="to" value="{{ $to ?? '' }}"
               class="h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
      </div>

      <div class="flex gap-2">
        <button class="h-10 px-5 bg-green-900 hover:bg-gray-800 text-white font-medium">Filter</button>
        <a href="{{ route('store-panel.cash.ledger') }}"
           class="h-10 px-5 inline-flex items-center border-2 border-gray-200 hover:border-gray-900 hover:bg-gray-50 font-medium">
          Reset
        </a>
      </div>
    </form>

    {{-- Table --}}
    <div class="bg-white border-2 border-gray-200 overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b-2 border-gray-200">
          <tr>
            <th class="text-left py-3 px-4 font-bold">Date</th>
            <th class="text-left py-3 px-4 font-bold">Account</th>
            <th class="text-left py-3 px-4 font-bold">Type</th>
            <th class="text-left py-3 px-4 font-bold">Remark</th>
            <th class="text-left py-3 px-4 font-bold">Ref</th>
            <th class="text-right py-3 px-4 font-bold">Debit</th>
            <th class="text-right py-3 px-4 font-bold">Credit</th>
            <th class="text-left py-3 px-4 font-bold">Transfer</th>
            <th class="text-right py-3 px-4 font-bold">Running</th>
          </tr>
        </thead>

        <tbody class="divide-y divide-gray-200">
          @php $running = null; @endphp

          @forelse($q as $t)
            @php
              // Type badge label
              $typeLabel = match($t->type){
                'cash_deposit' => 'Deposit',
                'cash_withdraw' => 'Withdraw',
                'transfer' => 'Transfer',
                default => $t->type
              };

              // Transfer from/to show
              $pair = $t->group_uuid ? ($transferPairs[$t->group_uuid] ?? null) : null;
              $fromName = $pair['debit']?->account?->name ?? null;
              $toName   = $pair['credit']?->account?->name ?? null;

              // Running balance only when single account selected
              if (!empty($accountId) && (string)$t->account_id === (string)$accountId) {
                  if ($running === null) $running = 0;
                  if ($t->dc === 'credit') $running += (float)$t->amount;
                  else $running -= (float)$t->amount;
              }
            @endphp

            <tr class="hover:bg-gray-50">
              <td class="py-3 px-4">{{ optional($t->tx_date)->format('Y-m-d') }}</td>

              <td class="py-3 px-4">{{ $t->account?->name ?? '-' }}</td>

              <td class="py-3 px-4">
                <span class="px-2 py-1 text-xs border-2 border-gray-200 inline-flex
                  @if($t->type==='cash_deposit') border-green-200 text-green-700
                  @elseif($t->type==='cash_withdraw') border-red-200 text-red-700
                  @elseif($t->type==='transfer') border-blue-200 text-blue-700
                  @endif
                ">
                  {{ $typeLabel }}
                </span>
              </td>

              <td class="py-3 px-4">{{ $t->remark ?? '-' }}</td>

              <td class="py-3 px-4 font-mono text-xs">{{ $t->reference_no ?? '-' }}</td>

              <td class="py-3 px-4 text-right font-mono">
                {{ $t->dc === 'debit' ? number_format((float)$t->amount,2) : '-' }}
              </td>

              <td class="py-3 px-4 text-right font-mono">
                {{ $t->dc === 'credit' ? number_format((float)$t->amount,2) : '-' }}
              </td>

              <td class="py-3 px-4 text-xs">
                @if($t->type === 'transfer' && $t->group_uuid)
                  <span class="font-medium">{{ $fromName ?? '-' }}</span>
                  <span class="mx-1 text-gray-400">→</span>
                  <span class="font-medium">{{ $toName ?? '-' }}</span>
                  <div class="font-mono text-[11px] text-gray-400">{{ $t->group_uuid }}</div>
                @else
                  <span class="text-gray-400">-</span>
                @endif
              </td>

              <td class="py-3 px-4 text-right font-mono">
                @if(!empty($accountId) && (string)$t->account_id === (string)$accountId)
                  {{ number_format((float)$running, 2) }}
                @else
                  <span class="text-gray-400">-</span>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="9" class="py-8 px-4 text-center text-gray-500">No transactions found.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="pt-2">
      {{ $q->links() }}
    </div>

  </div>
</div>
@endsection
