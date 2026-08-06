@extends('store-panel::layouts.app')

@section('content')
<div class="p-6 space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-black text-slate-900">Store Switcher</h1>
            <p class="text-slate-500">Select which store context this session should use.</p>
        </div>
    </div>

    @if(session('success')) <div class="p-4 rounded-xl bg-emerald-50 text-emerald-700 font-bold">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="p-4 rounded-xl bg-red-50 text-red-700 font-bold">{{ session('error') }}</div> @endif

    <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-4">
        @forelse($stores as $store)
            <div class="bg-white rounded-2xl shadow p-5 border {{ $currentStore?->id === $store->id ? 'border-emerald-500' : 'border-transparent' }}">
                <div class="font-black text-lg text-slate-900">{{ $store->name }}</div>
                <div class="text-sm text-slate-500 mt-1">{{ $store->address }}</div>
                <div class="text-xs text-slate-400 mt-2">Currency: {{ $store->currency_code ?? '-' }} | Module: {{ $store->module_id ?? '-' }}</div>
                <form method="POST" action="{{ route('store-panel.store-context.switch') }}" class="mt-4">
                    @csrf
                    <input type="hidden" name="store_id" value="{{ $store->id }}">
                    <button class="px-4 py-2 rounded-xl font-bold {{ $currentStore?->id === $store->id ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-900 text-white' }}">
                        {{ $currentStore?->id === $store->id ? 'Current Store' : 'Switch to this store' }}
                    </button>
                </form>
            </div>
        @empty
            <div class="bg-white rounded-2xl shadow p-6 text-slate-500">No active store found for this vendor.</div>
        @endforelse
    </div>
</div>
@endsection
