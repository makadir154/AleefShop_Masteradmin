@extends('store-panel::layouts.app')
@section('content')
  <div class="sp-compact-page max-w-[1000px] mx-auto">
    <div class="sp-page-head flex items-center justify-between mb-2">
      <div>
        <h1 class="font-black">{{ $mode === 'edit' ? 'Edit Deposit' : 'Add Deposit' }}</h1>
        <p class="text-gray-500">Cash / Mobile Bank → Bank Account</p>
      </div><a href="{{ route('store-panel.cash.deposits.index') }}" class="sp-btn">Back</a>
    </div>
    @if($errors->any())
    <div class="border bg-red-50 p-2 text-red-700 mb-2">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ $action }}" class="sp-form-panel">@csrf @if($mode === 'edit') @method('PUT') @endif
      <div class="sp-form-grid sp-form-grid-3">
        <div class="sp-field"><label>From Cash / Mobile Account</label><select name="source_account_id" class="searchable"
            data-placeholder="Search cash/mobile account" required>
            <option value="">Select account</option>@foreach($sourceAccounts as $a)
              <option value="{{ $a->id }}" @selected((int) old('source_account_id', $sourceAccountId ?? 0) === (int) $a->id)>
            {{ $a->name }} ({{ number_format((float) ($a->current_balance ?? 0), 2) }})</option>@endforeach
          </select></div>
        <div class="sp-field"><label>To Bank Account</label><select name="account_id" class="searchable"
            data-placeholder="Search bank account" required>
            <option value="">Select bank</option>@foreach($targetAccounts as $a)
              <option value="{{ $a->id }}" @selected((int) old('account_id', $tx->account_id ?? 0) === (int) $a->id)>{{ $a->name }}
            ({{ number_format((float) ($a->current_balance ?? 0), 2) }})</option>@endforeach
          </select></div>
        <div class="sp-field"><label>Amount</label><input name="amount" type="number" min="0.01" step="0.01"
            value="{{ old('amount', $tx->amount ?? '') }}" required></div>
        <div class="sp-field"><label>Date</label><input name="tx_date" type="date"
            value="{{ old('tx_date', isset($tx) && $tx?->tx_date?->format('Y-m-d') ?: now()->format('Y-m-d')) }}" required>
        </div>
        <div class="sp-field"><label>Reference No.</label><input name="reference_no"
            value="{{ old('reference_no', $tx->reference_no ?? '') }}"></div>
        <div class="sp-field"><label>Remark</label><input name="remark" value="{{ old('remark', $tx->remark ?? '') }}"></div>
      </div>
      <div class="sp-form-actions"><a href="{{ route('store-panel.cash.deposits.index') }}"
          class="sp-btn">Cancel</a><button class="sp-btn">{{ $mode === 'edit' ? 'Update Deposit' : 'Save Deposit' }}</button>
      </div>
    </form>
  </div>
@endsection