@extends('layouts.admin.app')

@section('title', 'Country Workspace · '.$country->name)

@section('content')
<div class="content container-fluid">
    <div class="page-header d-flex flex-wrap justify-content-between align-items-center">
        <div>
            <h1 class="page-header-title">Country Workspace · {{ $country->name }}</h1>
            <p class="text-muted mb-0">Country profile governance using the existing Country and Currency masters.</p>
        </div>
        <div class="d-flex flex-wrap">
            <a href="{{ route('admin.business-settings.platform-workspaces.index', ['country_id' => $country->id]) }}" class="btn btn-outline-secondary mr-2">Country Overview</a>
            <a href="{{ route('admin.business-settings.platform-capabilities.index', ['scope_type' => 'country', 'scope_id' => $country->id]) }}" class="btn btn-primary">Country Business Capability Settings</a>
        </div>
    </div>

    @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="row mb-3">
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">ISO Country Code</small><h4>{{ $country->iso2 }} / {{ $country->iso3 }}</h4></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">Current Currency</small><h4>{{ $country->currency_code ?: 'Not set' }}</h4><small>{{ $country->currency_symbol ?: '—' }}</small></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">Country Status</small><h4>{{ $country->is_active ? 'Active' : 'Inactive' }}</h4></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">Default Country</small><h4>{{ $country->is_default ? 'Yes' : 'No' }}</h4></div></div></div>
    </div>

    <div class="alert alert-info">
        <strong>Governance:</strong> Save Draft → Submit for Review → Approve by a different Super Admin → Publish. Draft and approved changes do not alter live country settings. Currency conversion rates are not changed by this profile workflow.
    </div>

    <div class="card mb-3">
        <div class="card-header"><h5 class="mb-0">Create Country Profile Draft</h5></div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.business-settings.country-workspaces.draft') }}">
                @csrf
                <input type="hidden" name="country_id" value="{{ $country->id }}">
                @php $draftConfig = $draft ? (json_decode($draft->configuration, true) ?: []) : []; @endphp
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Country Name</label>
                        <input name="name" class="form-control" required maxlength="120" value="{{ old('name', $draftConfig['name'] ?? $country->name) }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Phone Code</label>
                        <input name="phone_code" class="form-control" maxlength="12" value="{{ old('phone_code', $draftConfig['phone_code'] ?? $country->phone_code) }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Region</label>
                        <input name="region" class="form-control" maxlength="120" value="{{ old('region', $draftConfig['region'] ?? $country->region) }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Subregion</label>
                        <input name="subregion" class="form-control" maxlength="120" value="{{ old('subregion', $draftConfig['subregion'] ?? $country->subregion) }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Country Currency</label>
                        <select name="currency_code" class="form-control" required>
                            @foreach ($currencies as $currency)
                                <option value="{{ $currency->currency_code }}" {{ old('currency_code', $draftConfig['currency_code'] ?? $country->currency_code) === $currency->currency_code ? 'selected' : '' }}>
                                    {{ $currency->currency_code }} · {{ $currency->currency_symbol }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 form-group">
                        <label>Country Active</label>
                        <select name="is_active" class="form-control">
                            <option value="1" {{ (string) old('is_active', $draftConfig['is_active'] ?? (int) $country->is_active) === '1' ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ (string) old('is_active', $draftConfig['is_active'] ?? (int) $country->is_active) === '0' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-2 form-group">
                        <label>Default Country</label>
                        <select name="is_default" class="form-control">
                            <option value="0" {{ (string) old('is_default', $draftConfig['is_default'] ?? (int) $country->is_default) === '0' ? 'selected' : '' }}>No</option>
                            <option value="1" {{ (string) old('is_default', $draftConfig['is_default'] ?? (int) $country->is_default) === '1' ? 'selected' : '' }}>Yes</option>
                        </select>
                    </div>
                    <div class="col-12 form-group">
                        <label>Change Reason (Required)</label>
                        <input name="change_reason" class="form-control" maxlength="1000" required placeholder="Explain why this country profile is being changed">
                    </div>
                </div>
                <button class="btn btn-primary">Save Draft Only</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h5 class="mb-0">Country Profile Governance History</h5></div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Version</th><th>Status</th><th>Reason</th><th>Created By</th><th>Submitted By</th><th>Approved By</th><th>Published By</th><th>Action</th></tr></thead>
                <tbody>
                @forelse ($revisions as $revision)
                    <tr>
                        <td>V{{ $revision->version }}</td>
                        <td><span class="badge badge-{{ $revision->status === 'published' ? 'success' : ($revision->status === 'approved' ? 'primary' : 'secondary') }}">{{ ucfirst($revision->status) }}</span></td>
                        <td>{{ \Illuminate\Support\Str::limit($revision->change_reason ?: '—', 50) }}</td>
                        <td>{{ $revision->created_by ?: '—' }}</td>
                        <td>{{ $revision->submitted_by ?: '—' }}</td>
                        <td>{{ $revision->approved_by ?: '—' }}</td>
                        <td>{{ $revision->published_by ?: '—' }}</td>
                        <td class="text-nowrap">
                            @if ($revision->status === 'draft')
                                <form method="POST" action="{{ route('admin.business-settings.country-workspaces.submit', $revision->id) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-primary">Submit</button></form>
                            @elseif ($revision->status === 'submitted')
                                <form method="POST" action="{{ route('admin.business-settings.country-workspaces.approve', $revision->id) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-success">Approve</button></form>
                            @elseif ($revision->status === 'approved')
                                <form method="POST" action="{{ route('admin.business-settings.country-workspaces.publish', $revision->id) }}" class="d-inline">@csrf<button class="btn btn-sm btn-primary">Publish</button></form>
                            @else
                                <span class="text-muted">Published</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No country profile revisions yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @php $taxDraftConfig = $taxDraft ? (json_decode($taxDraft->configuration, true) ?: []) : []; @endphp
    <div class="card mb-3">
        <div class="card-header">
            <h5 class="mb-0">Country VAT / Tax Policy</h5>
            <small class="text-muted">Country defaults and Store override boundaries. New policy becomes effective only after maker-checker approval and publish.</small>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.business-settings.country-workspaces.tax-draft') }}">
                @csrf
                <input type="hidden" name="country_id" value="{{ $country->id }}">
                <div class="row">
                    <div class="col-md-3 form-group">
                        <label>VAT Available in Country</label>
                        <select name="vat_enabled" class="form-control">
                            <option value="1" {{ (string) old('vat_enabled', $taxDraftConfig['vat_enabled'] ?? 1) === '1' ? 'selected' : '' }}>Enabled</option>
                            <option value="0" {{ (string) old('vat_enabled', $taxDraftConfig['vat_enabled'] ?? 1) === '0' ? 'selected' : '' }}>Disabled</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>VAT Mandatory for Stores</label>
                        <select name="vat_mandatory" class="form-control">
                            <option value="0" {{ (string) old('vat_mandatory', $taxDraftConfig['vat_mandatory'] ?? 0) === '0' ? 'selected' : '' }}>Optional / Store eligibility</option>
                            <option value="1" {{ (string) old('vat_mandatory', $taxDraftConfig['vat_mandatory'] ?? 0) === '1' ? 'selected' : '' }}>Mandatory</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>VAT Name</label>
                        <input name="vat_name" class="form-control" maxlength="60" required value="{{ old('vat_name', $taxDraftConfig['vat_name'] ?? 'VAT') }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Tax Registration Required</label>
                        <select name="registration_required" class="form-control">
                            <option value="0" {{ (string) old('registration_required', $taxDraftConfig['registration_required'] ?? 0) === '0' ? 'selected' : '' }}>No</option>
                            <option value="1" {{ (string) old('registration_required', $taxDraftConfig['registration_required'] ?? 0) === '1' ? 'selected' : '' }}>Yes</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Country Standard Rate (%)</label>
                        <input type="number" name="vat_rate" class="form-control" min="0" max="100" step="0.001" required value="{{ old('vat_rate', $taxDraftConfig['vat_rate'] ?? 0) }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Price Mode</label>
                        <select name="vat_price_mode" class="form-control">
                            <option value="exclusive" {{ old('vat_price_mode', $taxDraftConfig['vat_price_mode'] ?? 'exclusive') === 'exclusive' ? 'selected' : '' }}>VAT Exclusive</option>
                            <option value="inclusive" {{ old('vat_price_mode', $taxDraftConfig['vat_price_mode'] ?? 'exclusive') === 'inclusive' ? 'selected' : '' }}>VAT Inclusive</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>VAT Rounding (Decimals)</label>
                        <select name="vat_rounding" class="form-control">
                            @foreach ([0,1,2,3,4] as $precision)
                                <option value="{{ $precision }}" {{ (string) old('vat_rounding', $taxDraftConfig['vat_rounding'] ?? 2) === (string) $precision ? 'selected' : '' }}>{{ $precision }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Store Rate Override</label>
                        <select name="store_override_allowed" class="form-control">
                            <option value="0" {{ (string) old('store_override_allowed', $taxDraftConfig['store_override_allowed'] ?? 0) === '0' ? 'selected' : '' }}>Locked to Country Rate</option>
                            <option value="1" {{ (string) old('store_override_allowed', $taxDraftConfig['store_override_allowed'] ?? 0) === '1' ? 'selected' : '' }}>Allowed within Ceiling</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Maximum Store Rate (%)</label>
                        <input type="number" name="store_max_rate" class="form-control" min="0" max="100" step="0.001" required value="{{ old('store_max_rate', $taxDraftConfig['store_max_rate'] ?? $taxDraftConfig['vat_rate'] ?? 0) }}">
                        <small class="text-muted">Must be at least the Country Standard Rate when override is allowed.</small>
                    </div>
                    <div class="col-12 form-group">
                        <label>Change Reason (Required)</label>
                        <input name="change_reason" class="form-control" maxlength="1000" required placeholder="Explain the Country VAT / Tax policy change">
                    </div>
                </div>
                <button class="btn btn-primary">Save VAT Policy Draft</button>
            </form>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header"><h5 class="mb-0">Country VAT Policy Governance History</h5></div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Version</th><th>Status</th><th>Configuration</th><th>Reason</th><th>Maker / Reviewer</th><th>Action</th></tr></thead>
                <tbody>
                @forelse ($taxRevisions as $revision)
                    @php $taxConfig = json_decode($revision->configuration, true) ?: []; @endphp
                    <tr>
                        <td>V{{ $revision->version }}</td>
                        <td><span class="badge badge-{{ $revision->status === 'published' ? 'success' : ($revision->status === 'approved' ? 'primary' : 'secondary') }}">{{ ucfirst($revision->status) }}</span></td>
                        <td>
                            {{ !empty($taxConfig['vat_enabled']) ? number_format((float) ($taxConfig['vat_rate'] ?? 0), 3).'%' : 'VAT disabled' }}
                            · {{ $taxConfig['vat_price_mode'] ?? 'exclusive' }}
                            · {{ !empty($taxConfig['vat_mandatory']) ? 'Mandatory' : 'Optional' }}
                            · {{ !empty($taxConfig['store_override_allowed']) ? 'Store override ≤ '.number_format((float) ($taxConfig['store_max_rate'] ?? 0), 3).'%' : 'Store rate locked' }}
                        </td>
                        <td>{{ \Illuminate\Support\Str::limit($revision->change_reason ?: '—', 65) }}</td>
                        <td>Created: {{ $revision->created_by ?: '—' }}<br>Submitted: {{ $revision->submitted_by ?: '—' }}<br>Approved: {{ $revision->approved_by ?: '—' }}<br>Published: {{ $revision->published_by ?: '—' }}</td>
                        <td class="text-nowrap">
                            @if ($revision->status === 'draft')
                                <form method="POST" action="{{ route('admin.business-settings.country-workspaces.submit', $revision->id) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-primary">Submit</button></form>
                            @elseif ($revision->status === 'submitted')
                                <form method="POST" action="{{ route('admin.business-settings.country-workspaces.approve', $revision->id) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-success">Approve</button></form>
                            @elseif ($revision->status === 'approved')
                                <form method="POST" action="{{ route('admin.business-settings.country-workspaces.publish', $revision->id) }}" class="d-inline">@csrf<button class="btn btn-sm btn-primary">Publish</button></form>
                            @else
                                <span class="text-muted">Published</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No Country VAT policy revisions yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
