@extends('layouts.admin.app')

@section('title', 'Customer Feature Policies')

@section('content')
<div class="content container-fluid">
    <div class="mb-3">
        <h2 class="h1 mb-1">Customer Feature Policies</h2>
        <p class="text-muted mb-0">Configure customer-facing features by all customers, country, rank or individual customer. User overrides rank, rank overrides country, and country overrides global defaults.</p>
    </div>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">Create / Update Policy</h5></div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.business-settings.customer-feature-policies.store') }}">
                @csrf
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>Feature</label>
                        <select name="feature_key" class="form-control" required>
                            @foreach($features as $feature)
                                <option value="{{ $feature->key }}" {{ old('feature_key') === $feature->key ? 'selected' : '' }}>
                                    {{ $feature->group_key }} — {{ $feature->label }} ({{ $feature->key }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label>Apply to</label>
                        <select name="scope_type" id="policy-scope-type" class="form-control" required>
                            @foreach(['global'=>'All users / All countries','country'=>'Specific country','rank'=>'Specific rank','user'=>'Specific user'] as $value=>$label)
                                <option value="{{ $value }}" {{ old('scope_type','global') === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-3" id="policy-country-wrap">
                        <label>Country</label>
                        <select name="scope_id" class="form-control">
                            <option value="">Select country</option>
                            @foreach($countries as $country)
                                <option value="{{ $country->id }}" {{ (string) old('scope_id') === (string) $country->id ? 'selected' : '' }}>{{ $country->name }} ({{ $country->iso2 }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-3" id="policy-user-wrap">
                        <label>Find customer by ID, name, email or phone</label>
                        <input type="text" id="policy-customer-search" class="form-control" autocomplete="off" placeholder="Type at least 2 characters">
                        <input type="hidden" name="scope_id" id="policy-customer-id" value="{{ old('scope_id') }}">
                        <div id="policy-customer-results" class="list-group mt-1" style="position:relative;z-index:5"></div>
                        <small class="text-muted" id="policy-customer-selected">Select a customer from the results.</small>
                    </div>
                    <div class="form-group col-md-3" id="policy-rank-wrap">
                        <label>Customer rank</label>
                        <select name="rank_key" class="form-control">
                            <option value="">Select rank</option>
                            @foreach($ranks as $rank)<option value="{{ $rank->rank_key }}" {{ old('rank_key') === $rank->rank_key ? 'selected' : '' }}>{{ $rank->name ?: $rank->rank_key }} ({{ $rank->rank_key }})</option>@endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-2">
                        <label>Feature status</label>
                        <select name="is_enabled" class="form-control" required>
                            <option value="1" {{ old('is_enabled','1') === '1' ? 'selected' : '' }}>Enabled</option>
                            <option value="0" {{ old('is_enabled') === '0' ? 'selected' : '' }}>Disabled</option>
                        </select>
                    </div>
                    <div class="form-group col-md-2">
                        <label>Requirement</label>
                        <select name="is_required" class="form-control" required>
                            <option value="0" {{ old('is_required','0') === '0' ? 'selected' : '' }}>Optional</option>
                            <option value="1" {{ old('is_required') === '1' ? 'selected' : '' }}>Mandatory</option>
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label>Effective from (optional)</label>
                        <input type="datetime-local" name="effective_at" class="form-control" value="{{ old('effective_at') }}">
                    </div>
                    <div class="form-group col-md-12">
                        <label>Reason / audit note</label>
                        <input name="change_reason" class="form-control" maxlength="1000" minlength="5" required value="{{ old('change_reason') }}" placeholder="Why is this customer feature policy changing?">
                    </div>
                </div>
                <button class="btn btn-primary" type="submit">Save Policy</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h5 class="mb-0">Policy history</h5></div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Feature</th><th>Scope</th><th>Scope ID / Rank</th><th>Enabled</th><th>Required</th><th>Version</th><th>Reason</th><th>Effective</th></tr></thead>
                <tbody>
                @forelse($policies as $policy)
                    <tr>
                        <td>{{ $policy->feature_key }}</td><td>{{ ucfirst($policy->scope_type) }}</td>
                        <td>{{ $policy->scope_type === 'rank' ? $policy->rank_key : $policy->scope_id }}</td>
                        <td><span class="badge badge-{{ $policy->is_enabled ? 'success' : 'secondary' }}">{{ $policy->is_enabled ? 'Enabled' : 'Disabled' }}</span></td>
                        <td>{{ $policy->is_required ? 'Mandatory' : 'Optional' }}</td>
                        <td>{{ $policy->version }}</td><td>{{ $policy->change_reason }}</td><td>{{ $policy->effective_at }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted p-4">No customer feature policies saved yet. Features default to enabled and optional until configured.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $policies->links() }}</div>
    </div>
</div>
<script>
(function () {
    const scope = document.getElementById('policy-scope-type');
    const countryWrap = document.getElementById('policy-country-wrap');
    const userWrap = document.getElementById('policy-user-wrap');
    const rankWrap = document.getElementById('policy-rank-wrap');
    function update() {
        countryWrap.style.display = scope.value === 'country' ? '' : 'none';
        userWrap.style.display = scope.value === 'user' ? '' : 'none';
        rankWrap.style.display = scope.value === 'rank' ? '' : 'none';
        countryWrap.querySelectorAll('input, select').forEach(function (control) { control.disabled = scope.value !== 'country'; });
        userWrap.querySelectorAll('input, select').forEach(function (control) { control.disabled = scope.value !== 'user'; });
        rankWrap.querySelectorAll('input, select').forEach(function (control) { control.disabled = scope.value !== 'rank'; });
    }
    scope.addEventListener('change', update);
    update();

    const customerSearch = document.getElementById('policy-customer-search');
    const customerId = document.getElementById('policy-customer-id');
    const customerResults = document.getElementById('policy-customer-results');
    const customerSelected = document.getElementById('policy-customer-selected');
    let customerTimer = null;
    if (customerSearch) {
        customerSearch.addEventListener('input', function () {
            customerId.value = '';
            customerSelected.textContent = 'Select a customer from the results.';
            customerResults.innerHTML = '';
            clearTimeout(customerTimer);
            const term = customerSearch.value.trim();
            if (term.length < 2) return;
            customerTimer = setTimeout(async function () {
                try {
                    const url = new URL(@json(route('admin.business-settings.customer-feature-policies.customers.search')), window.location.origin);
                    url.searchParams.set('q', term);
                    const response = await fetch(url.toString(), {headers: {'Accept': 'application/json'}});
                    if (!response.ok) throw new Error('Customer search failed');
                    const data = await response.json();
                    customerResults.innerHTML = '';
                    (data.results || []).forEach(function (customer) {
                        const option = document.createElement('button');
                        option.type = 'button';
                        option.className = 'list-group-item list-group-item-action';
                        option.textContent = customer.text;
                        option.addEventListener('click', function () {
                            customerId.value = customer.id;
                            customerSearch.value = customer.text;
                            customerSelected.textContent = 'Selected customer ID: ' + customer.id;
                            customerResults.innerHTML = '';
                        });
                        customerResults.appendChild(option);
                    });
                } catch (error) {
                    customerResults.textContent = 'Unable to search customers. Please retry.';
                }
            }, 250);
        });
    }
})();
</script>
@endsection
