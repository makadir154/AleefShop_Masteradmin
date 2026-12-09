@extends('layouts.admin.app')

@section('title', 'Global Multi-Country Workspace')

@push('css_or_js')
<style>
    .platform-workspace .scope-banner { background: linear-gradient(120deg,#073f43,#08766e); border-radius:14px; color:#fff; padding:22px 24px; }
    .platform-workspace .scope-banner p { color:rgba(255,255,255,.82); margin-bottom:0; }
    .platform-workspace .metric-card,.platform-workspace .section-card { border:1px solid #edf0f2; border-radius:12px; height:100%; }
    .platform-workspace .metric-value { font-size:26px; font-weight:700; line-height:1.2; color:#163b3c; }
    .platform-workspace .metric-label { color:#647277; font-size:13px; }
    .platform-workspace .section-card .card-header { background:#fff; border-bottom:1px solid #edf0f2; }
    .platform-workspace .scope-step { border:1px solid #e8eeee; border-radius:9px; padding:12px; background:#fff; height:100%; }
    .platform-workspace .scope-step strong { display:block; color:#164b4b; }
    .platform-workspace .scope-step small,.platform-workspace .muted-note { color:#78878a; font-size:12px; }
    .platform-workspace .table td,.platform-workspace .table th { vertical-align:middle; }
    .platform-workspace .status-pill { display:inline-block; border-radius:30px; padding:4px 9px; font-size:11px; font-weight:600; }
    .platform-workspace .status-on { background:#e7f7ef; color:#16794b; }
    .platform-workspace .status-off { background:#fff1e8; color:#a85a27; }
    @media (max-width:767px) { .platform-workspace .scope-banner { padding:18px; } .platform-workspace .metric-value { font-size:22px; } }
</style>
@endpush

@section('content')
<div class="content container-fluid platform-workspace">
    <div class="page-header d-flex flex-wrap align-items-center justify-content-between">
        <div>
            <h1 class="page-header-title">Global Control Plane</h1>
            <p class="text-muted mb-0">Global and multi-country operational workspaces for AleefShop.</p>
        </div>
        <span class="badge badge-soft-success mt-2">Laravel Admin · Super Admin</span>
    </div>

    <div class="scope-banner mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center">
            <div class="mb-2 mb-md-0">
                <div class="text-uppercase small mb-1">Effective operating scope</div>
                <h2 class="text-white mb-1">{{ $selectedCountry ? $selectedCountry->name : 'Global · All Countries' }}</h2>
                <p>{{ $selectedCountry ? 'Country-specific overview. Use the existing country selector in the top bar to change scope.' : 'Platform-wide overview across all countries. Financial values are intentionally not combined across currencies.' }}</p>
            </div>
            <div class="text-md-right">
                <div class="small">Country context</div>
                <strong>{{ $selectedCountryCode === 'all' ? 'GLOBAL' : strtoupper($selectedCountryCode) }}</strong>
                <div class="small mt-1">Current Admin: {{ auth('admin')->user()->email }}</div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3"><div class="card metric-card"><div class="card-body"><div class="metric-label">Countries in master</div><div class="metric-value">{{ number_format($metrics['countries']) }}</div><div class="muted-note">{{ number_format($metrics['active_countries']) }} active</div></div></div></div>
        <div class="col-6 col-xl-3"><div class="card metric-card"><div class="card-body"><div class="metric-label">Stores in scope</div><div class="metric-value">{{ number_format($metrics['stores']) }}</div><div class="muted-note">{{ number_format($metrics['active_stores']) }} active</div></div></div></div>
        <div class="col-6 col-xl-3"><div class="card metric-card"><div class="card-body"><div class="metric-label">Business modules</div><div class="metric-value">{{ number_format($metrics['modules']) }}</div><div class="muted-note">{{ number_format($metrics['active_modules']) }} active in DB</div></div></div></div>
        <div class="col-6 col-xl-3"><div class="card metric-card"><div class="card-body"><div class="metric-label">Business zones in scope</div><div class="metric-value">{{ number_format($metrics['zones']) }}</div><div class="muted-note">{{ number_format($metrics['active_zones']) }} active</div></div></div></div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <div class="card section-card">
                <div class="card-header d-flex justify-content-between align-items-center"><h5 class="mb-0">Country & Currency Readiness</h5><span class="badge badge-soft-info">Existing masters</span></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2"><span>Countries with currency code and symbol</span><strong>{{ number_format($metrics['currency_ready_countries']) }} / {{ number_format($metrics['countries']) }}</strong></div>
                    <div class="d-flex justify-content-between"><span>Active currency records</span><strong>{{ number_format($metrics['active_currencies']) }}</strong></div>
                    <hr>
                    <p class="muted-note mb-0">Country master and Currency are existing database models. Versioned FX history, rate snapshots, tax/VAT and compliance overrides are not simulated here; they require separate backend integration.</p>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card section-card">
                <div class="card-header"><h5 class="mb-0">Existing Operational Workspaces</h5></div>
                <div class="card-body">
                    <div class="row g-2">
                        <div class="col-6"><a class="btn btn-outline-primary btn-block" href="{{ route('admin.business-settings.module.index') }}">Business Modules</a></div>
                        <div class="col-6"><a class="btn btn-outline-primary btn-block" href="{{ route('admin.business-settings.zone.home') }}">Zone Setup</a></div>
                        <div class="col-6"><a class="btn btn-outline-primary btn-block" href="{{ route('admin.business-settings.business-setup') }}">Business Settings</a></div>
                        <div class="col-6"><a class="btn btn-outline-primary btn-block" href="{{ route('admin.business-settings.platform-capabilities.index') }}">Global Module & Feature Controls</a></div>
                        <div class="col-6"><a class="btn btn-outline-primary btn-block" href="{{ route('admin.dashboard') }}">Module Dashboard</a></div>
                    </div>
                    <p class="muted-note mt-3 mb-0">These links open existing Mostofa-Adnan Admin screens. Workspace scope and permissions remain server-side concerns.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card section-card mb-3" id="scope-hierarchy">
        <div class="card-header"><h5 class="mb-0">Global → Local Scope Hierarchy</h5></div>
        <div class="card-body">
            <div class="row g-2">
                @foreach ([['Global','Platform-wide control'],['Country','ISO master + currency'],['State / Province','Administrative geography'],['City / District','Local operating area'],['Area / Zone','Delivery coverage polygon'],['Business Module','Capability and module routing'],['Store / Seller','Business operating entity'],['Branch / Warehouse','Stock and staff location']] as $step)
                    <div class="col-6 col-md-3 col-xl-2"><div class="scope-step"><strong>{{ $step[0] }}</strong><small>{{ $step[1] }}</small></div></div>
                @endforeach
            </div>
            <p class="muted-note mt-3 mb-0">Country, Zone, Module and Store are read from existing foundation models. Branch/Warehouse context is connected in a later integration slice through existing Store ERP and Inventory models; no parallel masters are created here.</p>
        </div>
    </div>

    <div class="card section-card mb-3" id="country-master">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <div><h5 class="mb-0">Country Master</h5><small class="muted-note">Existing countries table · read-only integration stage</small></div>
            <span class="badge badge-soft-secondary">{{ number_format($metrics['countries']) }} records</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>ISO2</th><th>ISO3</th><th>Country</th><th>Currency</th><th>Phone</th><th>Status</th><th>Default</th></tr></thead>
                <tbody>
                @forelse ($countries as $country)
                    <tr>
                        <td><strong>{{ strtoupper($country->iso2) }}</strong></td>
                        <td>{{ strtoupper($country->iso3 ?? '—') }}</td>
                        <td>{{ $country->name }}</td>
                        <td>{{ $country->currency_code ?? 'Not mapped' }} {{ $country->currency_symbol ?? '' }}</td>
                        <td>{{ $country->phone_code ?? '—' }}</td>
                        <td><span class="status-pill {{ $country->is_active ? 'status-on' : 'status-off' }}">{{ $country->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td>{{ $country->is_default ? 'Yes' : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No country records found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($countries->hasPages())
            <div class="card-footer">{{ $countries->links() }}</div>
        @endif
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-6">
            <div class="card section-card">
                <div class="card-header d-flex justify-content-between align-items-center"><div><h5 class="mb-0">Business Module Registry</h5><small class="muted-note">Existing modules table · not the final AleefShop capability registry</small></div><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.business-settings.module.index') }}">Manage</a></div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0"><thead><tr><th>Module</th><th>Type</th><th>Stores</th><th>Status</th></tr></thead><tbody>
                    @forelse ($modules as $module)
                        <tr><td>{{ $module->module_name }}</td><td>{{ $module->module_type }}</td><td>{{ number_format($module->stores_count) }}</td><td><span class="status-pill {{ (string) $module->status === '1' ? 'status-on' : 'status-off' }}">{{ (string) $module->status === '1' ? 'Active' : 'Inactive' }}</span></td></tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">No business modules found.</td></tr>
                    @endforelse
                    </tbody></table>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card section-card">
                <div class="card-header d-flex justify-content-between align-items-center"><div><h5 class="mb-0">Business Zones</h5><small class="muted-note">Existing zones + module-zone connections</small></div><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.business-settings.zone.home') }}">Manage</a></div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0"><thead><tr><th>Zone</th><th>Country</th><th>Stores</th><th>Status</th></tr></thead><tbody>
                    @forelse ($zones as $zone)
                        <tr><td>{{ $zone->display_name ?: $zone->name }}</td><td>{{ $zone->countryRelation?->iso2 ?? '—' }}</td><td>{{ number_format($zone->stores_count) }}</td><td><span class="status-pill {{ (int) $zone->status === 1 ? 'status-on' : 'status-off' }}">{{ (int) $zone->status === 1 ? 'Active' : 'Inactive' }}</span></td></tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">No zones found for this scope.</td></tr>
                    @endforelse
                    </tbody></table>
                </div>
            </div>
        </div>
    </div>

    <div class="alert alert-info mb-0">
        <strong>Integration stage 1 — read-only overview.</strong>
        Country activation, per-country module enablement, FX versioning, tax/compliance overrides, feature flags, tenant/organization bindings and Admin scope assignments will be wired as separate audited operations. No fake toggle or client-only permission is exposed here.
    </div>
</div>
@endsection
