@extends('layouts.admin.app')

@section('title', 'Zone Workspace · '.$zoneModel->name)

@section('content')
<div class="content container-fluid">
    <div class="page-header d-flex flex-wrap justify-content-between align-items-center">
        <div>
            <h1 class="page-header-title">Zone / Area Workspace · {{ $zoneModel->display_name ?: $zoneModel->name }}</h1>
            <p class="text-muted mb-0">Business operations and payment settings for this existing Zone record.</p>
        </div>
        <div>
            <a href="{{ route('admin.business-settings.platform-workspaces.index', ['country_id' => $zoneModel->country, 'zone_id' => $zoneModel->id]) }}" class="btn btn-outline-secondary">Zone Overview</a>
            <a href="{{ route('admin.business-settings.platform-capabilities.index', ['scope_type' => 'zone', 'scope_id' => $zoneModel->id]) }}" class="btn btn-primary">Zone Module & Feature Controls</a>
        </div>
    </div>

    @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="row mb-3">
        <div class="col-md-4"><div class="card"><div class="card-body"><small class="text-muted">Stores in Zone</small><h3>{{ number_format($storeCount) }}</h3></div></div></div>
        <div class="col-md-4"><div class="card"><div class="card-body"><small class="text-muted">Active Stores</small><h3>{{ number_format($activeStoreCount) }}</h3></div></div></div>
        <div class="col-md-4"><div class="card"><div class="card-body"><small class="text-muted">Zone Status</small><h3>{{ (int) $zoneModel->status === 1 ? 'Active' : 'Disabled' }}</h3></div></div></div>
    </div>

    <div class="alert alert-info">
        <strong>Control rule:</strong> Zone settings cannot override a disabled Country or Global capability. Zone status is also enforced by the shared Scope Policy Resolver for descendant Stores.
    </div>

    <form method="POST" action="{{ route('admin.business-settings.zone-workspaces.update', $zoneModel->id) }}">
        @csrf
        @method('PUT')
        <div class="card mb-3">
            <div class="card-header"><h5 class="mb-0">Zone Business Profile</h5></div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Zone Name</label>
                        <input name="name" class="form-control" required maxlength="120" value="{{ old('name', $zoneModel->name) }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Display Name</label>
                        <input name="display_name" class="form-control" maxlength="160" value="{{ old('display_name', $zoneModel->display_name) }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Country</label>
                        <select name="country" class="form-control" required>
                            @foreach ($countries as $country)
                                <option value="{{ $country->id }}" {{ (int) old('country', $zoneModel->country) === (int) $country->id ? 'selected' : '' }}>{{ $country->name }} ({{ $country->iso2 }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>State / Province / Division</label>
                        <select name="state" class="form-control">
                            <option value="">Not assigned</option>
                            @foreach ($states as $state)
                                <option value="{{ $state->id }}" {{ (int) old('state', $zoneModel->state) === (int) $state->id ? 'selected' : '' }}>{{ $state->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>City / District</label>
                        <select name="city" class="form-control">
                            <option value="">Not assigned</option>
                            @foreach ($cities as $city)
                                <option value="{{ $city->id }}" {{ (int) old('city', $zoneModel->city) === (int) $city->id ? 'selected' : '' }}>{{ $city->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Currency</label>
                        <select name="currency_id" class="form-control">
                            <option value="">Use Country / Store currency</option>
                            @foreach ($currencies as $currency)
                                <option value="{{ $currency->id }}" {{ (int) old('currency_id', $zoneModel->currency_id) === (int) $currency->id ? 'selected' : '' }}>{{ $currency->currency_code }} · {{ $currency->currency_symbol }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Zone Status</label>
                        <select name="status" class="form-control">
                            <option value="1" {{ (string) old('status', $zoneModel->status) === '1' ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ (string) old('status', $zoneModel->status) === '0' ? 'selected' : '' }}>Disabled</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><h5 class="mb-0">Zone Payment & Delivery Settings</h5></div>
            <div class="card-body">
                <div class="row">
                    @foreach ([
                        'cash_on_delivery' => 'Cash on Delivery',
                        'digital_payment' => 'Digital Payment',
                        'offline_payment' => 'Offline Payment',
                        'increased_delivery_fee_status' => 'Enable Zone Delivery Fee Increase',
                    ] as $field => $label)
                        <div class="col-md-3 form-group">
                            <label>{{ $label }}</label>
                            <select name="{{ $field }}" class="form-control">
                                <option value="1" {{ (string) old($field, $zoneModel->{$field}) === '1' ? 'selected' : '' }}>Enabled</option>
                                <option value="0" {{ (string) old($field, $zoneModel->{$field}) === '0' ? 'selected' : '' }}>Disabled</option>
                            </select>
                        </div>
                    @endforeach
                    <div class="col-md-4 form-group">
                        <label>Additional Delivery Fee</label>
                        <input type="number" min="0" step="0.01" name="increased_delivery_fee" class="form-control" value="{{ old('increased_delivery_fee', $zoneModel->increased_delivery_fee) }}">
                    </div>
                    <div class="col-md-8 form-group">
                        <label>Delivery Charge Message</label>
                        <input name="increase_delivery_charge_message" class="form-control" maxlength="500" value="{{ old('increase_delivery_charge_message', $zoneModel->increase_delivery_charge_message) }}">
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
                <h5 class="mb-0">Existing Module-Zone Assignments</h5>
                <a href="{{ route('admin.business-settings.platform-capabilities.index', ['scope_type' => 'zone', 'scope_id' => $zoneModel->id]) }}">Configure module & feature availability</a>
            </div>
            <div class="card-body">
                @forelse ($modules as $module)
                    <span class="badge badge-{{ in_array((int) $module->id, $moduleIds, true) ? 'success' : 'secondary' }} mr-1 mb-1">
                        {{ $module->module_name }} · {{ in_array((int) $module->id, $moduleIds, true) ? 'Assigned' : 'Not assigned' }}
                    </span>
                @empty
                    <span class="text-muted">No existing modules found.</span>
                @endforelse
                <p class="text-muted small mb-0 mt-2">Module-zone assignments are displayed from the existing module_zone relationship and are not modified on this page. Use the existing module/zone assignment workflow to change service coverage.</p>
            </div>
        </div>

        <div class="form-group">
            <label>Change Reason (Required)</label>
            <input name="reason" class="form-control" maxlength="1000" required placeholder="Explain why these Zone settings are being changed">
        </div>
        <button class="btn btn-primary btn-lg">Save Zone Business Settings</button>
    </form>
</div>
@endsection
