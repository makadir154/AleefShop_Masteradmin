@extends('store-panel::layouts.app')
@section('content')
<div class="sp-compact-page">
    <div class="sp-page-head flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="font-black">Cash Counters</h1>
            <p class="text-gray-500">POS counters assigned to Store Branches.</p>
            <p class="text-xs text-gray-500 mt-1">Subscription allowance: {{ $counterUsage }} / {{ is_null($counterLimit) ? 'Unlimited' : $counterLimit }} counters · Main Cash Counter is included in the base allowance.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('store-panel.pos-registers.index') }}" class="sp-btn sp-btn-secondary">POS Registers</a>
            <a href="{{ route('store-panel.inventory.branches.index') }}" class="sp-btn sp-btn-secondary">Branches</a>
            @if($canAddCounter)
                <a href="{{ route('store-panel.cash-counters.create') }}" class="sp-btn">+ Add Cash Counter</a>
            @else
                <span class="sp-btn sp-btn-secondary opacity-60">Counter Limit Reached</span>
            @endif
        </div>
    </div>
    @include('store-panel::inventory._flash')
    <div class="sp-table-card overflow-x-auto">
        <table class="w-full">
            <thead><tr><th>SL</th><th>Cash Counter</th><th>Code</th><th>Branch</th><th>POS Registers</th><th>Status</th><th>Main</th><th>Action</th></tr></thead>
            <tbody>
            @forelse($counters as $counter)
                <tr>
                    <td>{{ ($counters->currentPage()-1)*$counters->perPage()+$loop->iteration }}</td>
                    <td><b>{{ $counter->name }}</b></td>
                    <td>{{ $counter->code }}</td>
                    <td>{{ $counter->branch?->name ?? '—' }}</td>
                    <td>{{ $counter->registers_count }}</td>
                    <td>{{ $counter->is_active ? 'Active' : 'Inactive' }}</td>
                    <td>{{ $counter->is_default ? 'Yes' : 'No' }}</td>
                    <td>
                        <div class="flex gap-1">
                            <a href="{{ route('store-panel.cash-counters.edit', $counter) }}" class="sp-btn">Edit</a>
                            @if(!$counter->is_default && $counter->is_active)
                                <form method="POST" action="{{ route('store-panel.cash-counters.destroy', $counter) }}" onsubmit="return confirm('Deactivate this Cash Counter? POS and transaction history will be retained.')">
                                    @csrf @method('DELETE')
                                    <button class="sp-btn sp-btn-danger">Disable</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-gray-500">No Cash Counter records found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-2">{{ $counters->links() }}</div>
</div>
@endsection
