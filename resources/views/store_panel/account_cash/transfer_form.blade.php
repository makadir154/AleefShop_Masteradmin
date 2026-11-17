@extends('store-panel::layouts.app')
@section('content')
<div class="sp-compact-page max-w-[1000px] mx-auto">
 <div class="sp-page-head flex items-center justify-between mb-2"><div><h1 class="font-black">{{ $mode==='edit'?'Edit Bank Transfer':'Bank Transfer' }}</h1><p class="text-gray-500">Bank Account → Bank Account</p></div><a href="{{ route('store-panel.cash.transfers.index') }}" class="sp-btn">Back</a></div>
 @if($errors->any())<div class="border bg-red-50 p-2 text-red-700 mb-2">{{ $errors->first() }}</div>@endif
 <form method="POST" action="{{ $action }}" class="sp-form-panel">@csrf @if($mode==='edit') @method('PUT') @endif
  <div class="sp-form-grid sp-form-grid-3">
   <div class="sp-field"><label>From Bank Account</label><select name="from_account_id" class="searchable" data-placeholder="Search bank" required><option value="">Select bank</option>@foreach($accounts as $a)<option value="{{ $a->id }}" @selected((int)old('from_account_id',$debitRow->account_id??0)===(int)$a->id)>{{ $a->name }} ({{ number_format((float)($a->current_balance??0),2) }})</option>@endforeach</select></div>
   <div class="sp-field"><label>To Bank Account</label><select name="to_account_id" class="searchable" data-placeholder="Search bank" required><option value="">Select bank</option>@foreach($accounts as $a)<option value="{{ $a->id }}" @selected((int)old('to_account_id',$creditRow->account_id??0)===(int)$a->id)>{{ $a->name }}</option>@endforeach</select></div>
   <div class="sp-field"><label>Amount</label><input name="amount" type="number" min="0.01" step="0.01" value="{{ old('amount',$debitRow->amount??'') }}" required></div>
   <div class="sp-field"><label>Date</label><input name="tx_date" type="date" value="{{ old('tx_date',isset($debitRow)&&$debitRow?->tx_date?->format('Y-m-d')??now()->format('Y-m-d')) }}" required></div>
   <div class="sp-field"><label>Reference No.</label><input name="reference_no" value="{{ old('reference_no',$debitRow->reference_no??'') }}"></div>
   <div class="sp-field"><label>Remark</label><input name="remark" value="{{ old('remark',$debitRow->remark??'') }}"></div>
  </div>
  <div class="sp-form-actions"><a href="{{ route('store-panel.cash.transfers.index') }}" class="sp-btn">Cancel</a><button class="sp-btn">{{ $mode==='edit'?'Update Transfer':'Save Transfer' }}</button></div>
 </form>
</div>
@endsection
