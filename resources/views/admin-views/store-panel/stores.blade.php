@extends('layouts.admin.app')

@section('title', $module->module_name . ' Stores')

@section('content')
<div class="content container-fluid">
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col-sm mb-2 mb-sm-0">
                <h1 class="page-header-title">{{ $module->module_name }} Stores</h1>
                <p class="text-muted mb-0">Only stores assigned to the {{ $module->module_type }} module are shown.</p>
            </div>
            <div class="col-sm-auto">
                <a href="{{ route('admin.store-panel.modules') }}" class="btn btn-outline-primary">Change module</a>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Store</th>
                        <th>Vendor</th>
                        <th>Phone</th>
                        <th>Currency</th>
                        <th>Status</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($stores as $store)
                    <tr>
                        <td>
                            <strong>{{ $store->name }}</strong>
                            <div class="small text-muted">ID: {{ $store->id }}</div>
                        </td>
                        <td>{{ trim(($store->vendor?->f_name ?? '') . ' ' . ($store->vendor?->l_name ?? '')) ?: ($store->vendor?->email ?? '-') }}</td>
                        <td>{{ $store->phone ?: '-' }}</td>
                        <td>{{ $store->currency_code ?: 'BDT' }}</td>
                        <td><span class="badge badge-soft-success">Active</span></td>
                        <td class="text-right">
                            <form method="POST" action="{{ route('admin.store-panel.enter', [$module, $store]) }}">
                                @csrf
                                <button class="btn btn--primary" type="submit">Enter Store Panel</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-5 text-muted">No active store belongs to this module.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($stores->hasPages())
            <div class="card-footer">{{ $stores->links() }}</div>
        @endif
    </div>
</div>
@endsection
