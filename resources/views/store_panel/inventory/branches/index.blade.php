@extends('store-panel::layouts.app')
@section('content')
<div class="sp-compact-page">
    <div class="sp-page-head flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="font-black">Store Branches</h1>
            <p class="text-gray-500">Main Branch and additional operating locations.</p>
            <p class="text-xs text-gray-500 mt-1">Subscription allowance: {{ $branchUsage }} / {{ is_null($branchLimit) ? 'Unlimited' : $branchLimit }} branches · Main Branch is included in the base allowance.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('store-panel.inventory.warehouses.index') }}" class="sp-btn sp-btn-secondary">Warehouses</a>
            @if($canAddBranch)
                <a href="{{ route('store-panel.inventory.branches.create') }}" class="sp-btn">+ Add Branch</a>
            @else
                <span class="sp-btn sp-btn-secondary opacity-60">Branch Limit Reached</span>
            @endif
        </div>
    </div>
    @include('store-panel::inventory._flash')
    <div class="sp-table-card overflow-x-auto">
        <table class="w-full">
            <thead><tr><th>SL</th><th>Branch</th><th>Code</th><th>Type</th><th>Zone ID</th><th>Status</th><th>Main</th><th>Action</th></tr></thead>
            <tbody>
            @forelse($branches as $branch)
                <tr>
                    <td>{{ ($branches->currentPage()-1)*$branches->perPage()+$loop->iteration }}</td>
                    <td><b>{{ $branch->name }}</b><div class="text-xs text-gray-500">{{ $branch->address }}</div></td>
                    <td>{{ $branch->code }}</td>
                    <td>{{ strtoupper($branch->branch_type) }}</td>
                    <td>{{ $branch->zone_id ?: '—' }}</td>
                    <td>{{ $branch->is_active ? 'Active' : 'Inactive' }}</td>
                    <td>{{ $branch->is_default ? 'Yes' : 'No' }}</td>
                    <td>
                        <div class="flex gap-1">
                            <a href="{{ route('store-panel.inventory.branches.edit',$branch) }}" class="sp-btn">Edit</a>
                            @if(!$branch->is_default && $branch->is_active)
                                <form method="POST" action="{{ route('store-panel.inventory.branches.destroy',$branch) }}" onsubmit="return confirm('Deactivate this branch? History is retained.')">
                                    @csrf @method('DELETE')
                                    <button class="sp-btn sp-btn-danger">Disable</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-gray-500">No branch records found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-2">{{ $branches->links() }}</div>
</div>
@endsection
