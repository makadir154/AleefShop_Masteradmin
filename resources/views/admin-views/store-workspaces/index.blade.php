@extends('layouts.admin.app')

@section('title', 'Store Workspace · '.$storeRecord->name)

@section('content')
<div class="content container-fluid">
    <div class="page-header d-flex flex-wrap justify-content-between align-items-center">
        <div>
            <h1 class="page-header-title">Store Workspace · {{ $storeRecord->name }}</h1>
            <p class="text-muted mb-0">Existing Store, Module, Subscription, Branch, Warehouse and POS location records.</p>
        </div>
        <div>
            <a href="{{ route('admin.business-settings.platform-workspaces.index', ['country_id' => ($storeRecord->country_id ?: $storeRecord->zone_country_id), 'zone_id' => $storeRecord->zone_id, 'module_id' => $storeRecord->module_id, 'store_id' => $storeRecord->id]) }}" class="btn btn-outline-secondary">Global Overview</a>
            <a href="{{ route('admin.business-settings.platform-capabilities.index', ['scope_type' => 'store', 'scope_id' => $storeRecord->id]) }}" class="btn btn-primary">Store Feature Controls</a>
        </div>
    </div>

    @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between">
                <div>
                    <h3 class="mb-1">{{ $storeRecord->name }}</h3>
                    <div class="text-muted">
                        {{ $storeRecord->country_name ?: 'Country not resolved' }}
                        · {{ $storeRecord->zone_name ?: 'No Zone' }}
                        · {{ $storeRecord->module_name ?: 'No Module' }}
                        · {{ strtoupper((string) ($storeRecord->country_code ?: '')) }}
                        / {{ strtoupper((string) ($storeRecord->currency_code ?: '')) }}
                    </div>
                </div>
                <div class="text-right">
                    <span class="badge badge-{{ (int) $storeRecord->status === 1 ? 'success' : 'danger' }}">{{ (int) $storeRecord->status === 1 ? 'Approved / Active' : 'Inactive / Suspended' }}</span>
                    <span class="badge badge-{{ (int) $storeRecord->module_status === 1 ? 'success' : 'warning' }}">{{ (int) $storeRecord->module_status === 1 ? 'Module Enabled' : 'Module Disabled' }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">Store Business Model</small><h5>{{ ucfirst($subscriptionSummary['business_model']) }}</h5></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">Subscription Package</small><h5>{{ $subscriptionSummary['package_name'] ?: ($subscriptionSummary['package_id'] ? 'Package #'.$subscriptionSummary['package_id'] : 'Not Applicable / Missing') }}</h5></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">Subscription Validity</small><h5>{{ $subscriptionSummary['business_model'] === 'subscription' ? ($subscriptionSummary['valid'] ? 'Valid' : 'Invalid / Expired') : 'Commission Model' }}</h5><small>{{ $subscriptionSummary['expiry_date'] ?: '—' }}</small></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">Module Status</small><h5>{{ (int) $storeRecord->module_status === 1 ? 'Available' : 'Blocked' }}</h5><small>{{ $storeRecord->module_type ?: '—' }}</small></div></div></div>
    </div>

    <div class="card mb-3">
        <div class="card-header"><h5 class="mb-0">Store Business Category</h5></div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.business-settings.store-workspaces.update', $storeRecord->id) }}">
                @csrf
                @method('PUT')
                <div class="row align-items-end">
                    <div class="col-md-5 form-group">
                        <label>Store Category</label>
                        <input name="store_category" maxlength="120" class="form-control" value="{{ old('store_category', $storeRecord->store_category) }}" placeholder="Existing Store category label">
                        <small class="text-muted">Updates only the existing stores.store_category field. This does not change the business module, subscription plan or permission rules.</small>
                    </div>
                    <div class="col-md-5 form-group">
                        <label>Change Reason (Required)</label>
                        <input name="reason" maxlength="1000" required class="form-control" placeholder="Why is this Store category changing?">
                    </div>
                    <div class="col-md-2 form-group">
                        <button class="btn btn-primary btn-block">Save Category</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <h5 class="mb-0">Subscription Capacity & Resource Usage</h5>
            <a href="{{ route('admin.business-settings.subscriptionackage.index') }}" class="btn btn-sm btn-outline-primary">Subscription Package Master</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Resource</th><th>Current Usage</th><th>Plan Limit</th><th>Remaining</th><th>Plan Capacity</th></tr></thead>
                <tbody>
                @foreach ($resources as $resource)
                    <tr>
                        <td>{{ $resource['label'] }}</td>
                        <td>{{ number_format($resource['usage']) }}</td>
                        <td>{{ $resource['unlimited'] ? 'Unlimited' : number_format($resource['limit']) }}</td>
                        <td>{{ $resource['unlimited'] ? 'Unlimited' : number_format($resource['remaining']) }}</td>
                        <td><span class="badge badge-{{ $resource['plan_capacity_available'] ? 'success' : 'warning' }}">{{ $resource['plan_capacity_available'] ? 'Capacity available' : 'Limit reached / plan unavailable' }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-footer text-muted small">Limits include the provisioned Main Branch, Main Warehouse and Main Cash Counter. Existing records are retained when a plan is downgraded. Additional locations require both plan capacity and the corresponding capability permission.</div>
    </div>

    <div class="card mb-3">
        <div class="card-header"><h5 class="mb-0">Effective Multi-Location Capabilities</h5></div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Capability</th><th>Effective Decision</th><th>Capability Key</th><th>Reason</th></tr></thead>
                <tbody>
                @foreach ($capabilities as $capability)
                    <tr>
                        <td>{{ $capability['label'] }}</td>
                        <td><span class="badge badge-{{ $capability['allowed'] ? 'success' : 'warning' }}">{{ $capability['allowed'] ? 'Enabled' : 'Blocked' }}</span></td>
                        <td><code>{{ $capability['key'] }}</code></td>
                        <td>{{ $capability['reason'] }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="row">
        @foreach ([
            ['title' => 'Branches', 'scope' => 'branch', 'items' => $branches, 'name' => 'name', 'code' => 'code', 'status' => 'is_active', 'default' => 'is_default'],
            ['title' => 'Warehouses', 'scope' => 'warehouse', 'items' => $warehouses, 'name' => 'name', 'code' => 'code', 'status' => 'is_active', 'default' => 'is_default'],
            ['title' => 'Cash Counters', 'scope' => 'cash_counter', 'items' => $counters, 'name' => 'name', 'code' => 'code', 'status' => 'is_active', 'default' => 'is_default'],
            ['title' => 'POS Registers', 'scope' => 'pos_register', 'items' => $registers, 'name' => 'name', 'code' => 'location', 'status' => 'status', 'default' => null],
        ] as $section)
            <div class="col-xl-6 mb-3">
                <div class="card h-100">
                    <div class="card-header"><h5 class="mb-0">{{ $section['title'] }}</h5></div>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Name</th><th>Code / Location</th><th>Status</th><th>Main</th><th>Controls</th></tr></thead>
                            <tbody>
                            @forelse ($section['items'] as $item)
                                <tr>
                                    <td>{{ data_get($item, $section['name']) }}</td>
                                    <td>{{ data_get($item, $section['code']) ?: '—' }}</td>
                                    <td>{{ (string) data_get($item, $section['status']) === '1' || (string) data_get($item, $section['status']) === 'active' ? 'Active' : 'Disabled' }}</td>
                                    <td>{{ $section['default'] && data_get($item, $section['default']) ? 'Yes' : '—' }}</td>
                                    <td><a href="{{ route('admin.business-settings.platform-capabilities.index', ['scope_type' => $section['scope'], 'scope_id' => $item->id]) }}">Feature controls</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">No records in this Store.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="alert alert-info mb-0">
        <strong>Authority:</strong> Global → Country → State / City → Zone → Module → Store → Branch / Warehouse / Cash Counter / POS Register. This page shows current entitlements and location records. Plan limits are controlled in the existing Subscription Package Master; the Store cannot override a higher-level restriction.
    </div>
</div>
@endsection
