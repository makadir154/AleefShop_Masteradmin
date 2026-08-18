@extends('layouts.admin.app')
@section('title','Store Panel Subscription Requests')
@section('subscription','active')
@section('content')
<div class="content container-fluid">
    <div class="page-header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h1 class="page-header-title">Store Panel Subscription Requests</h1>
                <p class="text-muted mb-0">Approve or reject owner-requested upgrades and downgrades. Approved plans are applied through the existing subscription engine.</p>
            </div>
        </div>
    </div>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="thead-light"><tr><th>ID</th><th>Store</th><th>Current</th><th>Requested</th><th>Type</th><th>Status</th><th>Owner Note</th><th>Requested</th><th class="text-right">Action</th></tr></thead>
                <tbody>
                @forelse($requests as $r)
                    <tr>
                        <td>#{{ $r->id }}</td>
                        <td><strong>{{ $r->store?->name ?? 'Store #'.$r->store_id }}</strong><div class="small text-muted">ID: {{ $r->store_id }}</div></td>
                        <td>{{ $r->currentPackage?->package_name ?? '—' }}</td>
                        <td><strong>{{ $r->requestedPackage?->package_name ?? '#'.$r->requested_package_id }}</strong></td>
                        <td><span class="badge badge-soft-info">{{ ucfirst($r->direction) }}</span></td>
                        <td><span class="badge {{ $r->status==='pending' ? 'badge-soft-warning' : ($r->status==='approved' ? 'badge-soft-success' : 'badge-soft-danger') }}">{{ ucfirst($r->status) }}</span></td>
                        <td>{{ $r->note ?: '—' }}</td>
                        <td>{{ $r->created_at }}</td>
                        <td class="text-right" style="min-width:230px">
                            @if($r->status==='pending')
                                <form class="mb-2" method="POST" action="{{ route('admin.business-settings.subscriptionackage.store-panel-requests.approve',$r) }}">
                                    @csrf
                                    <input class="form-control form-control-sm mb-2" name="admin_note" placeholder="Approval note (optional)">
                                    <button class="btn btn-sm btn-primary btn-block">Approve & Apply Plan</button>
                                </form>
                                <form method="POST" action="{{ route('admin.business-settings.subscriptionackage.store-panel-requests.reject',$r) }}">
                                    @csrf
                                    <input class="form-control form-control-sm mb-2" name="admin_note" placeholder="Rejection reason (optional)">
                                    <button class="btn btn-sm btn-outline-danger btn-block">Reject</button>
                                </form>
                            @else
                                <span class="small text-muted">Reviewed {{ $r->reviewed_at }}</span>
                                @if($r->admin_note)<div class="small mt-1">{{ $r->admin_note }}</div>@endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center p-4">No Store Panel subscription requests.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $requests->links() }}</div>
    </div>
</div>
@endsection
