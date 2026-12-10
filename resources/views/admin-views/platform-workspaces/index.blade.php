@extends('layouts.admin.app')

@section('title', 'AleefShop Global Control Plane')

@push('css_or_js')
<style>
    .platform-workspace .scope-banner { background:linear-gradient(120deg,#073f43,#08766e); border-radius:14px; color:#fff; padding:22px 24px; }
    .platform-workspace .scope-banner p { color:rgba(255,255,255,.82); margin-bottom:0; }
    .platform-workspace .metric-card,.platform-workspace .section-card { border:1px solid #edf0f2; border-radius:12px; height:100%; }
    .platform-workspace .metric-value { font-size:25px; font-weight:700; line-height:1.2; color:#163b3c; }
    .platform-workspace .metric-label { color:#647277; font-size:13px; }
    .platform-workspace .section-card .card-header { background:#fff; border-bottom:1px solid #edf0f2; }
    .platform-workspace .muted-note { color:#78878a; font-size:12px; }
    .platform-workspace .table td,.platform-workspace .table th { vertical-align:middle; white-space:nowrap; }
    .platform-workspace .status-pill { display:inline-block; border-radius:30px; padding:4px 9px; font-size:11px; font-weight:600; }
    .platform-workspace .status-on { background:#e7f7ef; color:#16794b; }
    .platform-workspace .status-off { background:#fff1e8; color:#a85a27; }
    .platform-workspace .filter-card { border:1px solid #e7edef; border-radius:12px; }
    .platform-workspace .report-number { font-size:23px; font-weight:700; color:#163b3c; }
    .platform-workspace .config-link { font-size:12px; font-weight:600; }
    @media(max-width:767px){.platform-workspace .scope-banner{padding:18px}.platform-workspace .metric-value{font-size:21px}}
</style>
@endpush

@section('content')
<div class="content container-fluid platform-workspace">
    <div class="page-header d-flex flex-wrap align-items-center justify-content-between">
        <div>
            <h1 class="page-header-title">AleefShop Global Overview & Workspaces</h1>
            <p class="text-muted mb-0">Global, country and operational business visibility using the existing Mostofa-Adnan database masters.</p>
        </div>
        <div class="d-flex flex-wrap gap-2 mt-2">
            <a class="btn btn-primary mt-2" href="{{ route('admin.business-settings.platform-capabilities.index') }}">Capability & Workspace Configuration</a>
            <a class="btn btn-outline-primary" href="{{ route('admin.business-settings.platform-revenue.index') }}">Subscription & Revenue</a>
        </div>
    </div>

    <div class="scope-banner mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center">
            <div class="mb-2 mb-md-0">
                <div class="text-uppercase small mb-1">Current overview scope</div>
                <h2 class="text-white mb-1">
                    @if ($selectedCountry)
                        {{ $selectedCountry->name }}
                    @else
                        Global · All Countries
                    @endif
                    @if ($selectedState) / {{ $selectedState->name }} @endif
                    @if ($selectedCity) / {{ $selectedCity->name }} @endif
                    @if ($selectedZone) / {{ $selectedZone->name }} @endif
                    @if ($selectedModule) / {{ $selectedModule->module_name }} @endif
                    @if ($selectedStore) / {{ $selectedStore->name }} @endif
                    @if ($selectedBranch) / {{ $selectedBranch->name }} @endif
                    @if ($selectedWarehouse) / {{ $selectedWarehouse->name }} @endif
                </h2>
                <p>Currency amounts are not aggregated across countries. The global dashboard presents counts and drill-down reports; each country ledger remains in its own currency.</p>
            </div>
            <div class="text-md-right">
                <div class="small">Signed-in Admin</div>
                <strong>{{ auth('admin')->user()->email }}</strong>
                <div class="small mt-1">Root authority · Super Admin</div>
            </div>
        </div>
    </div>

    <div class="card filter-card mb-3">
        <div class="card-header bg-white"><h5 class="mb-0">Global → Country → State / Division → City / District → Zone / Area → Module → Store → Branch → Warehouse Filters</h5></div>
        <div class="card-body">
            <form id="platformWorkspaceFilters" method="GET" action="{{ route('admin.business-settings.platform-workspaces.index') }}">
                <div class="row">
                    <div class="col-lg-3 col-md-4 form-group">
                        <label>Country</label>
                        <select id="filter-country" name="country_id" class="form-control">
                            <option value="">All Countries</option>
                            @foreach ($filtersData['countries'] as $item)
                                <option value="{{ $item->id }}" {{ $filters['country_id'] === (int) $item->id ? 'selected' : '' }}>{{ $item->name }} ({{ $item->iso2 }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-4 form-group">
                        <label>State / Province / Division</label>
                        <select id="filter-state" name="state_id" class="form-control">
                            <option value="">All States</option>
                            @foreach ($filtersData['states'] as $item)
                                <option value="{{ $item->id }}" {{ $filters['state_id'] === (int) $item->id ? 'selected' : '' }}>{{ $item->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-4 form-group">
                        <label>City / District</label>
                        <select id="filter-city" name="city_id" class="form-control">
                            <option value="">All Cities</option>
                            @foreach ($filtersData['cities'] as $item)
                                <option value="{{ $item->id }}" {{ $filters['city_id'] === (int) $item->id ? 'selected' : '' }}>{{ $item->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-4 form-group">
                        <label>Zone / Area</label>
                        <select id="filter-zone" name="zone_id" class="form-control">
                            <option value="">All Zones</option>
                            @foreach ($filtersData['zones'] as $item)
                                <option value="{{ $item->id }}" {{ $filters['zone_id'] === (int) $item->id ? 'selected' : '' }}>{{ $item->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-4 form-group">
                        <label>Business Module</label>
                        <select id="filter-module" name="module_id" class="form-control">
                            <option value="">All Modules</option>
                            @foreach ($filtersData['modules'] as $item)
                                <option value="{{ $item->id }}" {{ $filters['module_id'] === (int) $item->id ? 'selected' : '' }}>{{ $item->module_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-4 form-group">
                        <label>Seller / Store</label>
                        <select id="filter-store" name="store_id" class="form-control">
                            <option value="">All Stores</option>
                            @foreach ($filtersData['stores'] as $item)
                                <option value="{{ $item->id }}" {{ $filters['store_id'] === (int) $item->id ? 'selected' : '' }}>{{ $item->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-4 form-group">
                        <label>Branch</label>
                        <select id="filter-branch" name="branch_id" class="form-control">
                            <option value="">All Branches</option>
                            @foreach ($filtersData['branches'] as $item)
                                <option value="{{ $item->id }}" {{ $filters['branch_id'] === (int) $item->id ? 'selected' : '' }}>{{ $item->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-4 form-group">
                        <label>Warehouse</label>
                        <select id="filter-warehouse" name="warehouse_id" class="form-control">
                            <option value="">All Warehouses</option>
                            @foreach ($filtersData['warehouses'] as $item)
                                <option value="{{ $item->id }}" {{ $filters['warehouse_id'] === (int) $item->id ? 'selected' : '' }}>{{ $item->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center">
                    <button type="submit" class="btn btn-primary mr-2">Apply Filters</button>
                    <a href="{{ route('admin.business-settings.platform-workspaces.index') }}" class="btn btn-outline-secondary">Reset to Global</a>
                    <span class="muted-note ml-md-3 mt-2 mt-md-0">Filters are applied server-side and scoped by existing country/state/city/zone/store IDs.</span>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-3">
        @foreach ([
            ['Countries', 'countries', 'active_countries'],
            ['States / Provinces', 'states', null],
            ['Cities / Districts', 'cities', null],
            ['Zones / Areas', 'zones', 'active_zones'],
            ['Business Modules', 'modules', 'active_modules'],
            ['Seller / Stores', 'stores', 'active_stores'],
            ['Branches', 'branches', null],
            ['Warehouses', 'warehouses', null],
            ['Cash Counters', 'cash_counters', null],
        ] as $item)
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card metric-card"><div class="card-body">
                    <div class="metric-label">{{ $item[0] }}</div>
                    <div class="metric-value">{{ number_format($metrics[$item[1]]) }}</div>
                    @if ($item[2])
                        <div class="muted-note">{{ number_format($metrics[$item[2]]) }} active / available</div>
                    @else
                        <div class="muted-note">Records in selected scope</div>
                    @endif
                </div></div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12"><h4 class="mb-0">Operational Ledger & Report Index</h4><div class="muted-note">Record counts are scoped to the selected business area. Open detailed ledgers in their respective Store ERP workspace.</div></div>
        @foreach ([
            ['Orders', 'orders'],
            ['POS / Store Sales', 'sales'],
            ['Stock Movements', 'stock_movements'],
            ['Account Transactions', 'account_transactions'],
            ['Double-Entry Journal Lines', 'journal_entries'],
            ['Platform Audit Events', 'audit_events'],
        ] as $item)
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card section-card"><div class="card-body">
                    <div class="metric-label">{{ $item[0] }}</div>
                    <div class="report-number">{{ number_format($reportCounts[$item[1]]) }}</div>
                    <div class="muted-note">Existing database records</div>
                </div></div>
            </div>
        @endforeach
    </div>

    <div class="card section-card mb-3">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <div><h5 class="mb-0">Country Business Directory & Workspace</h5><small class="muted-note">Country master, operational counts and independent country configuration.</small></div>
            <span class="badge badge-soft-secondary">{{ $countryDirectory->count() }} country master records</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Country</th><th>ISO2</th><th>Currency</th><th>States</th><th>Zones</th><th>Stores</th><th>Status</th><th>Workspace</th></tr></thead>
                <tbody>
                @forelse ($countryDirectory->take(20) as $item)
                    <tr>
                        <td><strong>{{ $item->name }}</strong></td>
                        <td>{{ strtoupper($item->iso2) }}</td>
                        <td>{{ $item->currency_code ?: '—' }}</td>
                        <td>{{ number_format($item->states_count) }}</td>
                        <td>{{ number_format($item->zones_count) }}</td>
                        <td>{{ number_format($item->stores_count) }}</td>
                        <td><span class="status-pill {{ $item->is_active ? 'status-on' : 'status-off' }}">{{ $item->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td>
                            <a class="config-link" href="{{ route('admin.business-settings.platform-workspaces.index', ['country_id' => $item->id]) }}">Open Overview</a>
                            <span class="text-muted"> · </span>
                            <a class="config-link" href="{{ route('admin.business-settings.country-workspaces.index', ['country_id' => $item->id]) }}">Country Workspace</a>
                            <span class="text-muted"> · </span>
                            <a class="config-link" href="{{ route('admin.business-settings.platform-capabilities.index', ['scope_type' => 'country', 'scope_id' => $item->id]) }}">Feature Controls</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No country records found in the existing Country Master.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($countryDirectory->count() > 20)
            <div class="card-footer muted-note">Showing first 20 countries. Use the Country filter above to open any country workspace.</div>
        @endif
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-6">
            <div class="card section-card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
                    <div><h5 class="mb-0">Existing Business Module Registry</h5><small class="muted-note">Uses modules + module-zone/store relationships.</small></div>
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.business-settings.platform-capabilities.index') }}">Configure modules</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Module</th><th>Type</th><th>Stores in scope</th><th>Status</th><th>Workspace</th></tr></thead>
                        <tbody>
                        @forelse ($modules as $item)
                            <tr>
                                <td>{{ $item->module_name }}</td>
                                <td>{{ $item->module_type }}</td>
                                <td>{{ number_format((int) ($moduleCounts[$item->id] ?? 0)) }}</td>
                                <td><span class="status-pill {{ (string) $item->status === '1' ? 'status-on' : 'status-off' }}">{{ (string) $item->status === '1' ? 'Active' : 'Disabled' }}</span></td>
                                <td>
                                    <a class="config-link" href="{{ route('admin.business-settings.module-workspaces.index', $item->id) }}">Module Workspace</a>
                                    <span class="text-muted"> · </span>
                                    <a class="config-link" href="{{ route('admin.business-settings.platform-capabilities.index', ['scope_type' => 'module', 'scope_id' => $item->id]) }}">Feature Controls</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No modules found in the existing database.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card section-card mt-3">
                <div class="card-header">
                    <h5 class="mb-0">AleefShop Canonical 20 Business Modules</h5>
                    <small class="muted-note">Canonical business catalogue. Missing legacy Module records are shown as not provisioned; this view never inserts duplicate Module rows.</small>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead><tr><th>Canonical Module</th><th>Code</th><th>Legacy Master Mapping</th></tr></thead>
                        <tbody>
                        @foreach ($canonicalModuleDirectory as $canonical)
                            <tr>
                                <td><strong>{{ $canonical['label'] }}</strong></td>
                                <td><code>{{ $canonical['type'] }}</code></td>
                                <td>
                                    @forelse ($canonical['records'] as $record)
                                        <a href="{{ route('admin.business-settings.module-workspaces.index', $record->id) }}">#{{ $record->id }} · {{ $record->module_name }}</a>
                                        <span class="badge badge-{{ (string) $record->status === '1' ? 'success' : 'secondary' }}">{{ (string) $record->status === '1' ? 'Enabled' : 'Disabled' }}</span>
                                    @empty
                                        <span class="text-muted">Not yet mapped to an existing Module record</span>
                                    @endforelse
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card section-card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
                    <div><h5 class="mb-0">Zone Business Workspaces</h5><small class="muted-note">Existing zones linked to country, state/city and module-zone mapping.</small></div>
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.business-settings.zone.home') }}">Legacy zone master</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Zone / Area</th><th>Country ID</th><th>Status</th><th>Workspace</th></tr></thead>
                        <tbody>
                        @forelse ($zones as $item)
                            <tr>
                                <td>{{ $item->display_name ?: $item->name }}</td>
                                <td>{{ $item->country }}</td>
                                <td><span class="status-pill {{ (int) $item->status === 1 ? 'status-on' : 'status-off' }}">{{ (int) $item->status === 1 ? 'Active' : 'Disabled' }}</span></td>
                                <td>
                                    <a class="config-link" href="{{ route('admin.business-settings.zone-workspaces.index', $item->id) }}">Zone Workspace</a>
                                    <span class="text-muted"> · </span>
                                    <a class="config-link" href="{{ route('admin.business-settings.platform-capabilities.index', ['scope_type' => 'zone', 'scope_id' => $item->id]) }}">Feature Controls</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">No zones match the current filter.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-7">
            <div class="card section-card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
                    <div><h5 class="mb-0">Seller / Store Business Directory</h5><small class="muted-note">Store category and module assignment from existing stores table.</small></div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Store</th><th>Category</th><th>Country / Currency</th><th>Module ID</th><th>Status</th><th>Workspace</th></tr></thead>
                        <tbody>
                        @forelse ($stores as $item)
                            <tr>
                                <td>{{ $item->name }}</td>
                                <td>{{ $item->store_category ?: '—' }}</td>
                                <td>{{ strtoupper($item->country_code ?: '—') }} / {{ $item->currency_code ?: '—' }}</td>
                                <td>{{ $item->module_id }}</td>
                                <td><span class="status-pill {{ $item->active ? 'status-on' : 'status-off' }}">{{ $item->active ? 'Active' : 'Inactive' }}</span></td>
                                <td>
                                    <a class="config-link" href="{{ route('admin.business-settings.store-workspaces.index', $item->id) }}">Store Workspace</a>
                                    <span class="text-muted"> · </span>
                                    <a class="config-link" href="{{ route('admin.business-settings.platform-capabilities.index', ['scope_type' => 'store', 'scope_id' => $item->id]) }}">Feature Controls</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No stores match the current filters.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($metrics['stores'] > count($stores))
                    <div class="card-footer muted-note">Showing 20 of {{ number_format($metrics['stores']) }} stores in this scope. Refine filters to narrow the directory.</div>
                @endif
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card section-card mb-3">
                <div class="card-header"><h5 class="mb-0">Store Categories</h5></div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0"><thead><tr><th>Category</th><th class="text-right">Stores</th></tr></thead><tbody>
                    @forelse ($storeCategories as $item)
                        <tr><td>{{ $item->store_category ?: 'Uncategorized' }}</td><td class="text-right">{{ number_format($item->total) }}</td></tr>
                    @empty
                        <tr><td colspan="2" class="text-center text-muted">No Store categories in scope.</td></tr>
                    @endforelse
                    </tbody></table>
                </div>
            </div>
            <div class="card section-card">
                <div class="card-header"><h5 class="mb-0">Branch & Warehouse Directory</h5></div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0"><thead><tr><th>Resource</th><th>Name</th><th>Store ID</th></tr></thead><tbody>
                    @forelse ($branches->take(5) as $item)
                        <tr><td>Branch</td><td>{{ $item->name }}</td><td>{{ $item->store_id }}</td></tr>
                    @empty
                    @endforelse
                    @forelse ($warehouses->take(5) as $item)
                        <tr><td>Warehouse</td><td>{{ $item->name }}</td><td>{{ $item->store_id }}</td></tr>
                    @empty
                    @endforelse
                    @if ($branches->isEmpty() && $warehouses->isEmpty())
                        <tr><td colspan="3" class="text-center text-muted">No branch/warehouse records found.</td></tr>
                    @endif
                    </tbody></table>
                </div>
            </div>
        </div>
    </div>

    <div class="card section-card mb-3">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <div><h5 class="mb-0">Recent Configuration & Audit Events</h5><small class="muted-note">Read from aleefshop_audit_events. Financial posting details remain in accounting journals.</small></div>
            <span class="badge badge-soft-secondary">{{ $reportCounts['audit_events'] }} events in scope</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Date</th><th>Event</th><th>Subject</th><th>Actor</th><th>Reason</th></tr></thead>
                <tbody>
                @forelse ($recentAudits as $item)
                    <tr>
                        <td>{{ $item->occurred_at }}</td>
                        <td>{{ $item->event_key }}</td>
                        <td>{{ $item->subject_type }} {{ $item->subject_id ? '#'.$item->subject_id : '' }}</td>
                        <td>{{ $item->actor_type }} {{ $item->actor_id ? '#'.$item->actor_id : '' }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($item->reason ?: '—', 90) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No audit events are recorded for this scope yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="alert alert-info mb-0">
        <strong>Phase 1 scope:</strong> This is a live Laravel overview over existing platform masters and ledgers. Currency totals are intentionally kept country-specific. Subscription capability and resource quota enforcement is provided by the resolver; Store branch/warehouse/cash-counter CRUD and the remaining finance, tax/VAT, rewards, points and ranking workstreams are delivered in their respective integration phases, not simulated in this overview.
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('platformWorkspaceFilters');
    if (!form) return;

    const fields = {
        country: document.getElementById('filter-country'),
        state: document.getElementById('filter-state'),
        city: document.getElementById('filter-city'),
        zone: document.getElementById('filter-zone'),
        module: document.getElementById('filter-module'),
        store: document.getElementById('filter-store'),
        branch: document.getElementById('filter-branch'),
        warehouse: document.getElementById('filter-warehouse')
    };

    const submitAfterClearing = function (source, clearKeys) {
        clearKeys.forEach(function (key) {
            if (fields[key]) fields[key].value = '';
        });
        form.submit();
    };

    fields.country?.addEventListener('change', () => submitAfterClearing('country', ['state','city','zone','store','branch','warehouse']));
    fields.state?.addEventListener('change', () => submitAfterClearing('state', ['city','zone','store','branch','warehouse']));
    fields.city?.addEventListener('change', () => submitAfterClearing('city', ['zone','store','branch','warehouse']));
    fields.zone?.addEventListener('change', () => submitAfterClearing('zone', ['store','branch','warehouse']));
    fields.module?.addEventListener('change', () => submitAfterClearing('module', ['store','branch','warehouse']));
    fields.store?.addEventListener('change', () => submitAfterClearing('store', ['branch','warehouse']));
    fields.branch?.addEventListener('change', () => submitAfterClearing('branch', ['warehouse']));
    fields.warehouse?.addEventListener('change', () => form.submit());
});
</script>
@endsection
