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
    .capability-page .scope-box { border:1px solid #e6ecee; border-radius:12px; padding:16px; background:#fff; }
    .capability-page .scope-meta { font-size:12px; color:#647277; }
    .capability-page .scope-tag { display:inline-block; padding:4px 8px; border-radius:30px; background:#edf5f4; color:#165c56; font-size:11px; font-weight:700; }
    .capability-page .inherit-label { font-size:11px; color:#78878a; }
    @media(max-width:767px){.capability-page .intro{padding:17px}.capability-page .control-row{padding:12px;gap:10px;align-items:flex-start}}
</style>
@endpush

@section('content')
<div class="content container-fluid capability-page">
    <div class="page-header d-flex flex-wrap align-items-center justify-content-between">
        <div>
            <h1 class="page-header-title">Global Capability & Workspace Configuration</h1>
            <p class="text-muted mb-0">Configure module availability, common business features and editable Store Admin entry points.</p>
        </div>
        <a href="{{ route('admin.business-settings.platform-workspaces.index') }}" class="btn btn-outline-secondary mt-2">Back to Global Overview</a>
        <a href="{{ route('admin.business-settings.platform-revenue.index') }}" class="btn btn-primary mt-2 ml-2">Subscription & Revenue</a>
    </div>

    <div class="intro mb-3">
        <div class="text-uppercase small mb-1">Authoritative configuration · Global Super Admin</div>
        <h3 class="text-white mb-2">Higher-level restrictions cannot be reopened below.</h3>
        <p class="mb-0">Global availability → Country → State/Province → City/District → Zone/Area → Module → Store. A child scope may restrict an enabled feature, but cannot re-enable a feature denied by a parent scope. Subscription entitlement and staff permissions are checked separately at runtime.</p>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="scope-box mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <div>
                <div class="scope-tag">ACTIVE WORKSPACE</div>
                <h4 class="mb-1 mt-2">{{ $scopeLabel }}</h4>
                <div class="scope-meta">Selected scope: {{ strtoupper(str_replace('_', ' ', $scopeType)) }} · ID {{ $scopeId }} · changes are versioned and audit logged.</div>
            </div>
            <a class="btn btn-outline-primary btn-sm mt-2" href="{{ route('admin.business-settings.platform-workspaces.index') }}">Open hierarchy overview</a>
        </div>
        <form method="GET" action="{{ route('admin.business-settings.platform-capabilities.index') }}" class="row align-items-end">
            <div class="col-lg-3 col-md-4 mb-2">
                <label for="scope-selection" class="font-weight-bold">Workspace scope</label>
                <select id="scope-selection" name="scope_selection" class="form-control">
                    <option value="global:0" {{ $scopeType === 'global' ? 'selected' : '' }}>Global · All Countries</option>
                    <optgroup label="Countries">
                        @foreach ($scopeOptions['countries'] as $option)
                            <option value="country:{{ $option->id }}" {{ $scopeType === 'country' && $scopeId === (int) $option->id ? 'selected' : '' }}>{{ $option->name }} ({{ $option->iso2 }})</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="States / Provinces / Divisions">
                        @foreach ($scopeOptions['states'] as $option)
                            <option value="state:{{ $option->id }}" {{ $scopeType === 'state' && $scopeId === (int) $option->id ? 'selected' : '' }}>{{ $option->name }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Cities / Districts">
                        @foreach ($scopeOptions['cities'] as $option)
                            <option value="city:{{ $option->id }}" {{ $scopeType === 'city' && $scopeId === (int) $option->id ? 'selected' : '' }}>{{ $option->name }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Zones / Areas">
                        @foreach ($scopeOptions['zones'] as $option)
                            <option value="zone:{{ $option->id }}" {{ $scopeType === 'zone' && $scopeId === (int) $option->id ? 'selected' : '' }}>{{ $option->name }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Business Modules">
                        @foreach ($scopeOptions['modules'] as $option)
                            <option value="module:{{ $option->id }}" {{ $scopeType === 'module' && $scopeId === (int) $option->id ? 'selected' : '' }}>{{ $option->module_name }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Seller / Stores">
                        @foreach ($scopeOptions['stores'] as $option)
                            <option value="store:{{ $option->id }}" {{ $scopeType === 'store' && $scopeId === (int) $option->id ? 'selected' : '' }}>{{ $option->name }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Store Branches">
                        @foreach ($scopeOptions['branches'] as $option)
                            <option value="branch:{{ $option->id }}" {{ $scopeType === 'branch' && $scopeId === (int) $option->id ? 'selected' : '' }}>{{ $option->name }} · Store #{{ $option->store_id }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Warehouses">
                        @foreach ($scopeOptions['warehouses'] as $option)
                            <option value="warehouse:{{ $option->id }}" {{ $scopeType === 'warehouse' && $scopeId === (int) $option->id ? 'selected' : '' }}>{{ $option->name }} · Store #{{ $option->store_id }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Cash Counters">
                        @foreach ($scopeOptions['cashCounters'] as $option)
                            <option value="cash_counter:{{ $option->id }}" {{ $scopeType === 'cash_counter' && $scopeId === (int) $option->id ? 'selected' : '' }}>{{ $option->name }} · Branch #{{ $option->branch_id }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="POS Registers">
                        @foreach ($scopeOptions['posRegisters'] as $option)
                            <option value="pos_register:{{ $option->id }}" {{ $scopeType === 'pos_register' && $scopeId === (int) $option->id ? 'selected' : '' }}>{{ $option->name }} · Store #{{ $option->store_id }}</option>
                        @endforeach
                    </optgroup>
                </select>
            </div>
            <div class="col-lg-7 col-md-6 mb-2">
                <label class="font-weight-bold">Scope purpose</label>
                <div class="form-control-plaintext scope-meta">
                    @if ($scopeType === 'global')
                        Master defaults and platform-wide availability.
                    @elseif ($scopeType === 'country')
                        Country-specific module and business capability limits.
                    @elseif ($scopeType === 'state' || $scopeType === 'city')
                        Geographic availability restrictions inherited by child zones and stores.
                    @elseif ($scopeType === 'zone')
                        Zone workspace: module access, operational features and local restrictions.
                    @elseif ($scopeType === 'module')
                        Module workspace: module-specific common capability settings.
                    @elseif ($scopeType === 'store')
                        Store workspace: store-specific feature choices, still bounded by upper policies and subscription.
                    @elseif ($scopeType === 'branch')
                        Branch workspace: local operational capability choices, still bounded by Store, Module, Country and Global policies.
                    @elseif ($scopeType === 'warehouse')
                        Warehouse workspace: inventory and stock-operation controls for this physical location.
                    @elseif ($scopeType === 'cash_counter')
                        Cash Counter workspace: POS/cashier operation controls for this counter.
                    @else
                        POS Register workspace: register-level operational controls within its Store, Branch and Counter authority.
                    @endif
                </div>
            </div>
            <div class="col-lg-2 col-md-2 mb-2">
                <button type="submit" class="btn btn-primary btn-block">Open Workspace</button>
            </div>
        </form>
    </div>

    <form method="POST" action="{{ route('admin.business-settings.platform-capabilities.update') }}">
        @csrf
        @method('PUT')
        <input type="hidden" name="scope_type" value="{{ $scopeType }}">
        <input type="hidden" name="scope_id" value="{{ $scopeId }}">

        <div class="card control-card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-0">Business Modules</h5>
                    <small class="text-muted">Uses the existing modules master. No new module rows are seeded or duplicated.</small>
                </div>
                <span class="badge badge-soft-primary">{{ $modules->count() }} existing module records</span>
            </div>
            <div class="card-body p-0">
                @forelse ($modules as $index => $module)
                    <div class="control-row">
                        <div>
                            <div class="control-title">{{ $module->module_name }}</div>
                            <div class="control-desc">{{ $module->module_type }} · {{ number_format($module->stores_count ?? 0) }} stores · {{ $module->local_override === null ? 'Inherited at this scope' : 'Local scope override' }}</div>
                            @if(!$module->parent_allowed)<div class="inherit-label text-danger">Locked by a higher-level rule or disabled in the Global Module Master.</div>@endif
                        </div>
                        <div class="text-nowrap">
                            <input type="hidden" name="modules[{{ $index }}][id]" value="{{ $module->id }}">
                            <input type="hidden" name="modules[{{ $index }}][enabled]" value="0">
                            <label class="mb-0 d-inline-flex align-items-center">
                                <input class="form-check-input" type="checkbox" role="switch" name="modules[{{ $index }}][enabled]" value="1" {{ $module->effective_enabled ? 'checked' : '' }} {{ (!$module->parent_allowed || $scopeType === 'module') ? 'disabled' : '' }}>
                                <span class="ml-2 small font-weight-bold">{{ $module->effective_enabled ? 'Available' : 'Restricted' }}</span>
                            </label>
                        </div>
                    </div>
                @empty
                    <div class="p-4 text-muted">No modules are configured in the existing module master.</div>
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
                                <div class="inherit-label">
                                    {{ $feature['inherited'] ? 'Inherited from higher scope' : 'Explicit local override' }}
                                    · {{ $feature['enabled'] ? 'Effectively enabled' : 'Effectively disabled' }}
                                    @if(!$feature['parent_allowed']) · <span class="text-danger">Locked by parent policy</span> @endif
                                </div>
                            </div>
                            <div class="text-nowrap">
                                <input type="hidden" name="features[{{ $group }}_{{ $index }}][key]" value="{{ $feature['key'] }}">
                                <input type="hidden" name="features[{{ $group }}_{{ $index }}][enabled]" value="0">
                                <label class="mb-0 d-inline-flex align-items-center">
                                    <input class="form-check-input" type="checkbox" role="switch" name="features[{{ $group }}_{{ $index }}][enabled]" value="1" {{ $feature['enabled'] ? 'checked' : '' }} {{ !$feature['parent_allowed'] ? 'disabled' : '' }}>
                                    <span class="ml-2 small font-weight-bold">{{ $feature['enabled'] ? 'Enabled' : 'Disabled' }}</span>
                                </label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach

        <div class="form-group">
            <label for="reason">Change reason / audit note</label>
            <input id="reason" name="reason" class="form-control" maxlength="1000" placeholder="Example: Enable GRN for Enterprise grocery stores in this country">
        </div>

        <div class="sticky-save text-right">
            <button type="submit" class="btn btn-primary btn-lg">Save {{ ucfirst($scopeType) }} Workspace Controls</button>
        </div>
    </form>

    <div class="alert alert-info mt-3">
        <strong>Important:</strong> A visible button is not permission by itself. Runtime access must pass the global/scope policy, module status, active subscription entitlement, resource quota and the signed-in user's role. PO and GRN remain optional workflows; small stores can use audited Direct Stock Update when permitted by their plan.
    </div>
</div>
@endsection
