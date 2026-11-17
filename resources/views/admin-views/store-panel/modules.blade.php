@extends('layouts.admin.app')

@section('title', 'Store ERP Modules')

@section('content')
<div class="content container-fluid">
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col-sm mb-2 mb-sm-0">
                <h1 class="page-header-title">Store ERP Modules</h1>
                <p class="text-muted mb-0">Select a module to view and enter its stores.</p>
            </div>
        </div>
    </div>

    <div class="row g-3">
        @forelse($modules as $module)
            <div class="col-md-6 col-xl-4">
                <a class="card h-100 text-decoration-none" href="{{ route('admin.store-panel.stores', ['module' => $module->id, 'module_id' => $module->id]) }}">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between gap-3">
                            <div>
                                <span class="badge badge-soft-primary text-uppercase mb-2">{{ $module->module_type }}</span>
                                <h3 class="mb-1 text-dark">{{ $module->module_name }}</h3>
                                <p class="text-muted mb-0">{{ $module->stores_count }} active store(s)</p>
                            </div>
                            <span class="btn btn--primary text-white">Open stores</span>
                        </div>
                    </div>
                </a>
            </div>
        @empty
            <div class="col-12">
                <div class="alert alert-warning">No active module is available.</div>
            </div>
        @endforelse
    </div>
</div>
@endsection
