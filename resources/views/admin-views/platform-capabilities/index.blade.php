@extends('layouts.admin.app')

@section('title', 'Global Module & Feature Controls')

@push('css_or_js')
<style>
    .capability-page .intro { background:linear-gradient(120deg,#073f43,#08766e); color:#fff; border-radius:14px; padding:22px; }
    .capability-page .control-card { border:1px solid #e8edef; border-radius:12px; height:100%; }
    .capability-page .control-row { display:flex; justify-content:space-between; align-items:center; gap:18px; padding:13px 16px; border-bottom:1px solid #edf0f2; }
    .capability-page .control-row:last-child { border-bottom:0; }
    .capability-page .control-title { font-weight:700; color:#193f40; }
    .capability-page .control-desc { color:#6d7b7e; font-size:12px; margin-top:3px; }
    .capability-page .form-check-input { width:2.25rem; height:1.15rem; cursor:pointer; }
    .capability-page .sticky-save { position:sticky; bottom:12px; z-index:5; }
    @media(max-width:767px){.capability-page .intro{padding:17px}.capability-page .control-row{padding:12px;gap:10px}}
</style>
@endpush

@section('content')
<div class="content container-fluid capability-page">
    <div class="page-header d-flex flex-wrap align-items-center justify-content-between">
        <div>
            <h1 class="page-header-title">Global Module & Feature Controls</h1>
            <p class="text-muted mb-0">Master availability limits for every country, zone, store and seller workspace.</p>
        </div>
        <a href="{{ route('admin.business-settings.platform-workspaces.index') }}" class="btn btn-outline-secondary mt-2">Back to Global Control Plane</a>
    </div>

    <div class="intro mb-3">
        <div class="text-uppercase small mb-1">Root authority · Super Admin</div>
        <h3 class="text-white mb-2">Global rules cannot be overridden by a lower admin.</h3>
        <p class="mb-0">A disabled module or feature stays unavailable below this level. An enabled feature is only eligible for a subscription plan; it is not automatically granted to every store.</p>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('admin.business-settings.platform-capabilities.update') }}">
        @csrf
        @method('PUT')

        <div class="card control-card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div><h5 class="mb-0">Business Modules</h5><small class="text-muted">Uses the existing modules master and status field. No duplicate module registry.</small></div>
                <span class="badge badge-soft-primary">{{ $modules->count() }} module records</span>
            </div>
            <div class="card-body p-0">
                @forelse ($modules as $index => $module)
                    <div class="control-row">
                        <div>
                            <div class="control-title">{{ $module->module_name }}</div>
                            <div class="control-desc">{{ $module->module_type }} · {{ number_format($module->stores_count ?? 0) }} stores</div>
                        </div>
                        <div class="text-nowrap">
                            <input type="hidden" name="modules[{{ $index }}][id]" value="{{ $module->id }}">
                            <input type="hidden" name="modules[{{ $index }}][enabled]" value="0">
                            <label class="mb-0 d-inline-flex align-items-center">
                                <input class="form-check-input" type="checkbox" role="switch" name="modules[{{ $index }}][enabled]" value="1" {{ (int) $module->status === 1 ? 'checked' : '' }}>
                                <span class="ml-2 small font-weight-bold">{{ (int) $module->status === 1 ? 'Available' : 'Disabled' }}</span>
                            </label>
                        </div>
                    </div>
                @empty
                    <div class="p-4 text-muted">No business modules are configured in the existing module master.</div>
                @endforelse
            </div>
        </div>

        @foreach ($featureGroups as $group => $features)
            <div class="card control-card mb-3">
                <div class="card-header"><h5 class="mb-0">{{ $group }}</h5></div>
                <div class="card-body p-0">
                    @foreach ($features as $index => $feature)
                        <div class="control-row">
                            <div>
                                <div class="control-title">{{ $feature['label'] }}</div>
                                <div class="control-desc">{{ $feature['description'] }}</div>
                                <code class="small">{{ $feature['key'] }}</code>
                            </div>
                            <div class="text-nowrap">
                                <input type="hidden" name="features[{{ $group }}_{{ $index }}][key]" value="{{ $feature['key'] }}">
                                <input type="hidden" name="features[{{ $group }}_{{ $index }}][enabled]" value="0">
                                <label class="mb-0 d-inline-flex align-items-center">
                                    <input class="form-check-input" type="checkbox" role="switch" name="features[{{ $group }}_{{ $index }}][enabled]" value="1" {{ $feature['enabled'] ? 'checked' : '' }}>
                                    <span class="ml-2 small font-weight-bold">{{ $feature['enabled'] ? 'Available' : 'Disabled' }}</span>
                                </label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach

        <div class="sticky-save text-right">
            <button type="submit" class="btn btn-primary btn-lg">Save Global Controls</button>
        </div>
    </form>

    <div class="alert alert-info mt-3">
        <strong>Access calculation:</strong>
        Global availability → Country allowance → Zone allowance → Subscription plan entitlement → Store Admin choice → Store role/user permission.
        Every layer can further restrict access; no lower layer can turn on what an upper layer has disabled.
        PO and GRN are optional workflows. Stores may use Direct Stock Update when their plan and the effective controls allow it.
    </div>
</div>
@endsection
