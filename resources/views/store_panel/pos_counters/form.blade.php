@extends('store-panel::layouts.app')
@section('content')
<div class="sp-compact-page max-w-[900px] mx-auto">
    <div class="sp-page-head">
        <h1 class="font-black">{{ $counter->exists ? 'Edit Cash Counter' : 'Add Cash Counter' }}</h1>
        <p class="text-gray-500">Every Cash Counter belongs to one active Branch in this Store.</p>
    </div>
    @if($errors->any())<div class="border bg-red-50 p-2 text-red-700 mb-2">{{ $errors->first() }}</div>@endif
    <div class="sp-form-panel">
        <form method="POST" action="{{ $counter->exists ? route('store-panel.cash-counters.update', $counter) : route('store-panel.cash-counters.store') }}">
            @csrf
            @if($counter->exists) @method('PUT') @endif
            <div class="grid md:grid-cols-2 gap-3">
                <div>
                    <label class="sp-label">Branch *</label>
                    <select name="branch_id" class="sp-input" required>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) old('branch_id', $counter->branch_id) === (string) $branch->id)>{{ $branch->name }}{{ $branch->is_default ? ' (Main)' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="sp-label">Cash Counter Name *</label>
                    <input name="name" required maxlength="120" class="sp-input" value="{{ old('name', $counter->name) }}" placeholder="e.g. Front Counter">
                </div>
                <div>
                    <label class="sp-label">Counter Code</label>
                    <input name="code" maxlength="64" class="sp-input" value="{{ old('code', $counter->code) }}" placeholder="Auto code if blank">
                </div>
                <div class="flex items-center gap-5 pt-6">
                    <label class="inline-flex items-center gap-2"><input type="checkbox" name="is_default" value="1" @checked(old('is_default', $counter->is_default))> Main / Default for Branch</label>
                    <label class="inline-flex items-center gap-2"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $counter->exists ? $counter->is_active : true))> Active</label>
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-4">
                <a href="{{ route('store-panel.cash-counters.index') }}" class="sp-btn sp-btn-secondary">Cancel</a>
                <button class="sp-btn">{{ $counter->exists ? 'Update Cash Counter' : 'Save Cash Counter' }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
