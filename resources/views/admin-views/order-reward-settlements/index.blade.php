@extends('layouts.admin.app')

@section('title', 'Order Reward Holds & Settlement')

@section('content')
<div class="content container-fluid">
    <div class="page-header d-flex flex-wrap justify-content-between align-items-center">
        <div>
            <h1 class="page-header-title">Order Reward Holds & Settlement</h1>
            <p class="text-muted mb-0">Master Admin control for seven-day Live Order and Store Front POS reward protection.</p>
        </div>
    </div>

    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if($errors->any()) <div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div> @endif

    <div class="alert alert-info">
        Pending entries are not payable wallet balances. A release is possible only after the seven-day eligibility time, full payment, no active manual hold and successful order checks.
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>Source</th><th>Store</th><th>Reference</th><th>Status</th><th>Eligible At</th><th>Pending Entries</th><th>Active Holds</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse($settlements as $item)
                    @php($totals = $entryTotals->get($item->id))
                    @php($holds = $activeHolds->get($item->id, collect()))
                    <tr>
                        <td>{{ strtoupper(str_replace('_',' ',$item->source_type)) }} #{{ $item->source_id }}</td>
                        <td>{{ $item->store_name ?: '—' }}<div class="small text-muted">Store ID {{ $item->store_id ?: '—' }}</div></td>
                        <td>{{ $item->source_reference ?: '—' }}</td>
                        <td><span class="badge badge-{{ $item->status === 'held' ? 'warning' : ($item->status === 'released' ? 'success' : 'secondary') }}">{{ strtoupper($item->status) }}</span></td>
                        <td>{{ $item->eligible_at ?: 'Waiting for full payment' }}</td>
                        <td>{{ (int)($totals->entry_count ?? 0) }} entries<div class="small text-muted">{{ number_format((float)($totals->pending_points ?? 0),3) }} points · {{ number_format((float)($totals->pending_amount ?? 0),2) }} amount</div></td>
                        <td>@forelse($holds as $hold)<div class="small">{{ ucfirst($hold->held_by_type) }} #{{ $hold->held_by_id }}: {{ $hold->reason }}</div>@empty <span class="text-muted">None</span>@endforelse</td>
                        <td style="min-width:240px">
                            @if(!in_array($item->status,['released','reversed']))
                                <form method="POST" action="{{ route('admin.business-settings.order-reward-settlements.hold',[$item->source_type,$item->source_id]) }}" class="mb-2">
                                    @csrf
                                    <input name="reason" class="form-control form-control-sm mb-1" minlength="5" maxlength="2000" required placeholder="Hold reason">
                                    <button class="btn btn-sm btn-warning">Place Hold</button>
                                </form>
                                @if($holds->isNotEmpty())
                                <form method="POST" action="{{ route('admin.business-settings.order-reward-settlements.release-hold',[$item->source_type,$item->source_id]) }}">
                                    @csrf
                                    <input name="reason" class="form-control form-control-sm mb-1" minlength="5" maxlength="2000" required placeholder="Release reason">
                                    <button class="btn btn-sm btn-outline-success">Release Admin / Vendor Holds</button>
                                </form>
                                @endif
                                <form method="POST" action="{{ route('admin.business-settings.order-reward-settlements.notify-customer',[$item->source_type,$item->source_id]) }}" class="mt-2">
                                    @csrf
                                    <textarea name="message" class="form-control form-control-sm mb-1" minlength="5" maxlength="1000" rows="2" required placeholder="Manual customer notification"></textarea>
                                    <button class="btn btn-sm btn-outline-primary">Queue Customer Notice</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No order reward settlements found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $settlements->links() }}</div>
    </div>
</div>
@endsection
