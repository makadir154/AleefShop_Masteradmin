@extends('layouts.admin.app')

@section('title', 'Module Workspace · '.$moduleRecord->module_name)

@section('content')
<div class="content container-fluid">
    <div class="page-header d-flex flex-wrap justify-content-between align-items-center">
        <div>
            <h1 class="page-header-title">Module Workspace · {{ $moduleRecord->module_name }}</h1>
            <p class="text-muted mb-0">Existing Mostofa-Adnan Module Master, module-zone coverage and Store distribution.</p>
        </div>
        <div class="d-flex flex-wrap">
            <a href="{{ route('admin.business-settings.platform-workspaces.index') }}" class="btn btn-outline-secondary mr-2">Global Overview</a>
            <a href="{{ route('admin.business-settings.platform-capabilities.index', ['scope_type' => 'module', 'scope_id' => $moduleRecord->id]) }}" class="btn btn-primary">Module Feature Controls</a>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                @if ($moduleRecord->thumbnail_full_url)
                    <img src="{{ $moduleRecord->thumbnail_full_url }}" alt="" style="width:72px;height:72px;object-fit:cover;border-radius:10px;" class="mr-3">
                @endif
                <div>
                    <h3 class="mb-1">{{ $moduleRecord->module_name }}</h3>
                    <div class="text-muted">
                        Module type: <code>{{ $moduleRecord->module_type }}</code>
                        @if ($canonicalName) · Canonical: {{ $canonicalName }} @endif
                    </div>
                    <p class="mb-0 mt-1">{{ $moduleRecord->description ?: 'No module description is configured.' }}</p>
                </div>
            </div>
            <div class="text-right mt-2">
                <span class="badge badge-{{ (string) $moduleRecord->status === '1' ? 'success' : 'danger' }}">
                    {{ (string) $moduleRecord->status === '1' ? 'Master Enabled' : 'Master Disabled' }}
                </span>
                <div class="small text-muted mt-1">Theme ID: {{ $moduleRecord->theme_id }}</div>
                <div class="small text-muted">All-Zone Service: {{ (int) $moduleRecord->all_zone_service === 1 ? 'Yes' : 'No' }}</div>
            </div>
        </div>
    </div>

    @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="alert alert-info">
        <strong>Authority:</strong> Module Master status is the root availability switch. Country, Zone and Module feature policies may restrict access further, but cannot re-enable a disabled Global Module. Module-level capability preferences do not replace Store subscription entitlements or staff permissions.
    </div>

    <div class="row mb-3">
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">Total Stores</small><h3>{{ number_format($totalStores) }}</h3></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">Active Stores</small><h3>{{ number_format($activeStores) }}</h3></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">Zones in Service Coverage</small><h3>{{ number_format($totalZones) }}</h3></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">Active Assigned Zones</small><h3>{{ number_format($activeZones) }}</h3></div></div></div>
    </div>

    <div class="card mb-3">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <div>
                <h5 class="mb-0">Effective Module Availability</h5>
                <small class="text-muted">Global → geographic parent policies → this Module scope.</small>
            </div>
            <span class="badge badge-{{ $availability['allowed'] ? 'success' : 'warning' }}">{{ $availability['allowed'] ? 'Available in this scope' : 'Restricted' }}</span>
        </div>
        <div class="card-body">
            <div class="small text-muted">Decision: {{ $availability['reason'] }}</div>
            <a href="{{ route('admin.business-settings.platform-capabilities.index', ['scope_type' => 'module', 'scope_id' => $moduleRecord->id]) }}" class="btn btn-sm btn-outline-primary mt-2">Configure module feature and button policies</a>
            <a href="{{ route('admin.business-settings.platform-workspaces.index') }}" class="btn btn-sm btn-outline-secondary mt-2">Return to Module Directory</a>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header"><h5 class="mb-0">Existing Module-Zone Service Coverage</h5></div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>Country</th><th>State / Province</th><th>City / District</th><th>Zone / Area</th><th>Zone Status</th><th>Per KM</th><th>Minimum</th><th>Maximum</th><th>Max COD</th><th>Workspace</th></tr>
                </thead>
                <tbody>
                @forelse ($zoneCoverage as $zone)
                    <tr>
                        <td>{{ $zone->country_name ?: '—' }} {{ $zone->country_iso2 ? '('.$zone->country_iso2.')' : '' }}</td>
                        <td>{{ $zone->state_name ?: '—' }}</td>
                        <td>{{ $zone->city_name ?: '—' }}</td>
                        <td>{{ $zone->display_name ?: $zone->zone_name }}</td>
                        <td><span class="badge badge-{{ (int) $zone->zone_status === 1 ? 'success' : 'secondary' }}">{{ (int) $zone->zone_status === 1 ? 'Active' : 'Disabled' }}</span></td>
                        <td>{{ $zone->per_km_shipping_charge ?? '—' }}</td>
                        <td>{{ $zone->minimum_shipping_charge ?? '—' }}</td>
                        <td>{{ $zone->maximum_shipping_charge ?? '—' }}</td>
                        <td>{{ $zone->maximum_cod_order_amount ?? '—' }}</td>
                        <td><a href="{{ route('admin.business-settings.zone-workspaces.index', $zone->id) }}">Zone Workspace</a></td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-center text-muted py-4">No Zone service mappings are assigned to this Module in the existing module_zone master.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer text-muted small">
            @if ((int) $moduleRecord->all_zone_service === 1)
                All-Zone Service is enabled in the existing Module Master; active Zones are shown from the existing Zone master.
            @else
                Coverage is read from the existing module_zone pivot. This workspace does not create or duplicate Zone assignments.
            @endif
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header"><h5 class="mb-0">Store Distribution by Country</h5></div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Country</th><th>Total Stores</th><th>Active Stores</th></tr></thead>
                <tbody>
                @forelse ($storeSummary as $item)
                    <tr>
                        <td>{{ $item->country_iso2 ?: 'Unassigned / Legacy' }}</td>
                        <td>{{ number_format($item->stores_count) }}</td>
                        <td>{{ number_format($item->active_stores_count) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted py-4">No Stores are assigned to this Module.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer text-muted small">Store counts are grouped by country, not added as cross-currency financial totals.</div>
    </div>

    <div class="card mb-3">
        <div class="card-header"><h5 class="mb-0">Module Capability Summary</h5></div>
        <div class="card-body">
            @foreach ($featureGroups as $group => $features)
                <h6 class="font-weight-bold mt-2">{{ $group }}</h6>
                <div class="table-responsive">
                    <table class="table table-sm mb-2">
                        <thead><tr><th>Capability</th><th>Effective</th><th>Module Override</th><th>Key</th></tr></thead>
                        <tbody>
                        @foreach ($features as $feature)
                            <tr>
                                <td>{{ $feature['label'] }}</td>
                                <td>{{ $feature['enabled'] ? 'Enabled' : 'Restricted' }}</td>
                                <td>{{ $feature['local_override'] === null ? 'Inherited' : ($feature['local_override'] ? 'Enabled here' : 'Disabled here') }}</td>
                                <td><code>{{ $feature['key'] }}</code></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
            <a href="{{ route('admin.business-settings.platform-capabilities.index', ['scope_type' => 'module', 'scope_id' => $moduleRecord->id]) }}" class="btn btn-primary">Open Module Workspace Settings</a>
        </div>
    </div>
</div>
@endsection
