@extends('layouts.admin.app')

@section('title', 'AleefShop Commercial Agreements')

@push('css_or_js')
<style>
    .agreement-hero{background:linear-gradient(115deg,#102f46,#176d70);color:#fff;border-radius:14px;padding:22px}
    .agreement-card{border:1px solid #e6ecef;border-radius:12px}
    .agreement-muted{font-size:12px;color:#6c7b85}
    .agreement-section{border:1px solid #e8edf0;border-radius:10px;padding:16px;margin-bottom:14px}
    .agreement-section h5{font-size:15px;font-weight:700;margin-bottom:12px}
    .agreement-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:12px}
    .agreement-toggle{display:flex;gap:8px;align-items:flex-start;padding:8px;border:1px solid #edf0f2;border-radius:8px}
    .agreement-toggle input{margin-top:4px}
    .charge-row{border:1px solid #e2e8eb;border-radius:10px;padding:12px;margin-bottom:10px;background:#fbfcfd}
    .charge-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px}
    .agreement-status{display:inline-block;border-radius:20px;padding:4px 9px;background:#eef2f4;font-size:11px;font-weight:700;text-transform:uppercase}
    @media(max-width:767px){.agreement-hero{padding:16px}.agreement-section{padding:12px}}
</style>
@endpush

@section('content')
<div class="content container-fluid">
    <div class="page-header d-flex flex-wrap justify-content-between align-items-center">
        <div>
            <h1 class="page-header-title">Commercial Agreement Builder</h1>
            <p class="text-muted mb-0">One Vendor or Store can have one or multiple independent charges in one accepted agreement.</p>
        </div>
        <a href="{{ route('admin.business-settings.platform-revenue.index') }}" class="btn btn-outline-secondary mt-2">Revenue Settings</a>
    </div>

    @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if ($errors->any())
        <div class="alert alert-danger"><strong>Please correct the following:</strong><ul class="mb-0 mt-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <section class="agreement-hero mb-3">
        <span class="small text-uppercase">Master Admin Control</span>
        <h3 class="text-white mt-2 mb-2">Build a negotiated agreement, not a fixed subscription switch.</h3>
        <p class="mb-2">Subscription Only, Order Commission Only, or Combined Subscription + Commission. Terms remain separate and are accepted by the Vendor before activation.</p>
        <div class="font-weight-bold">Recurring platform fee ≠ per-order commission ≠ boosting credits</div>
    </section>

    <section class="card agreement-card mb-4">
        <div class="card-header">
            <h4 class="mb-1">Create a New Agreement</h4>
            <p class="agreement-muted mb-0">Basic / Business / Enterprise packages are reusable templates only. The agreement below can override the package for this Vendor or Store.</p>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.business-settings.commercial-agreements.store') }}" id="agreement-form">
                @csrf
                <div class="agreement-section">
                    <h5>01 · Counterparty & Assignment</h5>
                    <div class="agreement-grid">
                        <div>
                            <label>Agreement Name</label>
                            <input class="form-control" name="agreement_name" required maxlength="191" placeholder="e.g. Special Grocery Partner Deal" value="{{ old('agreement_name') }}">
                        </div>
                        <div>
                            <label>Agreement Scope</label>
                            <select class="form-control" name="party_type" id="party-type">
                                <option value="vendor" {{ old('party_type','vendor') === 'vendor' ? 'selected' : '' }}>Vendor / Seller Account (all Stores)</option>
                                <option value="store" {{ old('party_type') === 'store' ? 'selected' : '' }}>One Store / Service Provider Business</option>
                            </select>
                        </div>
                        <div id="vendor-select-wrap">
                            <label>Vendor / Seller</label>
                            <select class="form-control" name="party_id" id="vendor-select">
                                <option value="">Select Vendor</option>
                                @foreach($vendors as $vendor)
                                    <option value="{{ $vendor->id }}" {{ old('party_id') == $vendor->id && old('party_type','vendor') === 'vendor' ? 'selected' : '' }}>
                                        #{{ $vendor->id }} · {{ trim(($vendor->f_name ?? '').' '.($vendor->l_name ?? '')) }} · {{ $vendor->email ?? '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div id="store-select-wrap" style="display:none">
                            <label>Store / Service Provider</label>
                            <select class="form-control" name="store_party_id" id="store-select">
                                <option value="">Select Store</option>
                                @foreach($stores as $store)
                                    <option value="{{ $store->id }}" {{ old('party_id') == $store->id && old('party_type') === 'store' ? 'selected' : '' }}>
                                        #{{ $store->id }} · {{ $store->name }} · {{ $store->module_name ?? 'Module not assigned' }} · Vendor #{{ $store->vendor_id }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="agreement-muted">Service Provider storefronts use their existing Store record and module assignment.</small>
                        </div>
                        <div>
                            <label>Existing Subscription Package (Optional Template)</label>
                            <select class="form-control" name="subscription_package_id">
                                <option value="">Private / Custom Agreement</option>
                                @foreach($packages as $package)
                                    <option value="{{ $package->id }}" {{ old('subscription_package_id') == $package->id ? 'selected' : '' }}>
                                        {{ $package->package_name }} · {{ number_format((float)$package->price,2) }} / {{ $package->validity }} days
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="d-flex align-items-end">
                            <label class="agreement-toggle w-100 mb-0" id="all-stores-wrap">
                                <input type="checkbox" name="applies_to_all_stores" value="1" checked>
                                <span><strong>Apply to all current & future Stores</strong><br><small class="agreement-muted">Vendor-wide default agreement. For one Store, choose Store-specific.</small></span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="agreement-section">
                    <h5>02 · Term, Billing & Free Practice</h5>
                    <div class="agreement-grid">
                        <div><label>Agreement Term</label><input class="form-control" type="number" min="1" max="3650" name="term_value" placeholder="e.g. 12" value="{{ old('term_value') }}"></div>
                        <div><label>Term Unit</label><select class="form-control" name="term_unit"><option value="month">Month</option><option value="day">Day</option><option value="week">Week</option><option value="year">Year</option></select></div>
                        <div><label>Billing Every</label><input class="form-control" type="number" min="1" max="3650" name="billing_interval_value" placeholder="Same as term" value="{{ old('billing_interval_value') }}"></div>
                        <div><label>Billing Unit</label><select class="form-control" name="billing_interval_unit"><option value="month">Month</option><option value="day">Day</option><option value="week">Week</option><option value="year">Year</option></select></div>
                        <div><label>Agreement Currency</label><select class="form-control" name="currency_code"><option value="">Use each charge currency</option>@foreach($currencies as $currency)<option value="{{ $currency->currency_code }}">{{ $currency->currency_code }}</option>@endforeach</select></div>
                        <div><label>Free Practice / Trial Duration</label><input class="form-control" type="number" min="0" max="3650" name="trial_duration_value" value="{{ old('trial_duration_value',0) }}"></div>
                        <div><label>Trial Unit</label><select class="form-control" name="trial_duration_unit"><option value="day">Day</option><option value="week">Week</option><option value="month">Month</option><option value="year">Year</option></select></div>
                        <div><label>Grace Period (days)</label><input class="form-control" type="number" min="0" max="365" name="grace_period_days" value="{{ old('grace_period_days',0) }}"></div>
                        <div><label>Start Date (Optional)</label><input class="form-control" type="datetime-local" name="starts_at"></div>
                        <div><label>End Date (Optional)</label><input class="form-control" type="datetime-local" name="ends_at"></div>
                    </div>
                    <div class="mt-3">
                        <small class="agreement-muted">Trial waiver is configured charge-by-charge below. Default commercial policy: waive recurring subscription charges only; Order Commission continues unless explicitly waived.</small>
                    </div>
                    <div class="agreement-grid mt-2 mb-3">
                        <label class="agreement-toggle"><input type="checkbox" name="waive_recurring_during_trial" value="1" checked><span><strong>Free Subscription during Trial</strong><br><small class="agreement-muted">Waive recurring Subscription / Platform Usage fee by default. Per-order commission remains payable unless separately waived.</small></span></label>
                    </div>
                    <div class="agreement-grid mt-2">
                        <label class="agreement-toggle"><input type="checkbox" name="allow_auto_renew" value="1"><span>Allow Auto Renewal</span></label>
                        <label class="agreement-toggle"><input type="checkbox" name="auto_downgrade_enabled" value="1"><span>Allow configured expiry downgrade</span></label>
                    </div>
                </div>

                <div class="agreement-section">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                        <div><h5 class="mb-1">03 · Commercial Charges</h5><small class="agreement-muted">Add one or more fee lines. A subscription charge and order commission can be active together.</small></div>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="add-charge">+ Add Charge</button>
                    </div>
                    <div id="charge-rows">
                        <div class="charge-row">
                            <div class="charge-grid">
                                <div><label>Charge Type</label><select class="form-control charge-type-select" name="charges[0][charge_key]" required>@foreach($chargeTypes as $charge)<option value="{{ $charge->charge_key }}" data-calculations='@json(json_decode($charge->allowed_calculation_types, true) ?? [])' data-bases='@json(json_decode($charge->allowed_charge_bases, true) ?? [])'>{{ $charge->label }} ({{ $charge->charge_key }})</option>@endforeach</select></div>
                                <div><label>Calculation</label><select class="form-control charge-calculation-select" name="charges[0][calculation_type]" required></select></div>
                                <div><label>Rate / Amount</label><input class="form-control" type="number" min="0" max="999999999999" step="0.0001" name="charges[0][amount]" value="0" required></div>
                                <div><label>Charge Currency</label><select class="form-control" name="charges[0][currency_code]"><option value="">Agreement Currency</option>@foreach($currencies as $currency)<option value="{{ $currency->currency_code }}">{{ $currency->currency_code }}</option>@endforeach</select></div>
                                <div><label>Charge Basis</label><select class="form-control charge-basis-select" name="charges[0][charge_basis]" required></select></div>
                                <div><label>Target Scope</label><select class="form-control" name="charges[0][target_type]"><option value="global">Global</option><option value="country">Country</option><option value="store">Store</option><option value="product">Product</option><option value="category">Category</option><option value="brand">Brand</option><option value="seller_type">Seller Type</option></select></div>
                                <div><label>Target ID (0 for Global)</label><input class="form-control" type="number" min="0" name="charges[0][target_id]" value="0"></div>
                                <div><label>Priority</label><input class="form-control" type="number" min="1" max="9999" name="charges[0][priority]" value="100"></div>
                                <div><label>Trigger Event (Optional)</label><input class="form-control" name="charges[0][charge_trigger]" placeholder="order_completed"></div>
                                <div><label>Commission Base Key (Optional)</label><input class="form-control" name="charges[0][calculation_base_key]" placeholder="eligible_subtotal"></div>
                            </div>
                            <div class="agreement-grid mt-2">
                                <label class="agreement-toggle"><input type="checkbox" name="charges[0][stackable]" value="1"><span>Allow stacking with another matching fee</span></label>
                                <label class="agreement-toggle"><input type="checkbox" name="charges[0][waive_during_trial]" value="1"><span>Waive this charge during Free Practice</span></label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="agreement-section">
                    <h5>04 · Module, Feature, Button, Service & Capacity Entitlements</h5>
                    <p class="agreement-muted">Controls below are generated only from registered modules/capabilities. Checked grants access; unchecked records an explicit agreement-level denial. Global and geographic policy denials still take precedence.</p>
                    <div class="mb-3">
                        <strong>Business Modules</strong>
                        <div class="agreement-grid mt-2">
                            @foreach($modules as $module)
                                <label class="agreement-toggle">
                                    <input type="hidden" name="entitlements[{{ 'module_'.$module->id }}][entitlement_type]" value="module">
                                    <input type="hidden" name="entitlements[{{ 'module_'.$module->id }}][entitlement_key]" value="module.available.{{ $module->id }}">
                                    <input type="hidden" name="entitlements[{{ 'module_'.$module->id }}][is_enabled]" value="0">
                                    <input type="checkbox" name="entitlements[{{ 'module_'.$module->id }}][is_enabled]" value="1">
                                    <span>{{ $module->module_name }}<br><small class="agreement-muted">{{ $module->module_type }}</small></span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="mb-3">
                        <strong>Registered Features & Capabilities</strong>
                        <div class="agreement-grid mt-2">
                            @foreach($registry->filter(fn($item) => !str_starts_with($item['key'], 'button.') && !str_starts_with($item['key'], 'module.available.')) as $item)
                                <label class="agreement-toggle">
                                    <input type="hidden" name="entitlements[{{ 'cap_'.md5($item['key']) }}][entitlement_type]" value="feature">
                                    <input type="hidden" name="entitlements[{{ 'cap_'.md5($item['key']) }}][entitlement_key]" value="{{ $item['key'] }}">
                                    <input type="hidden" name="entitlements[{{ 'cap_'.md5($item['key']) }}][is_enabled]" value="0">
                                    <input type="checkbox" name="entitlements[{{ 'cap_'.md5($item['key']) }}][is_enabled]" value="1">
                                    <span>{{ $item['label'] }}<br><small class="agreement-muted">{{ $item['key'] }}</small></span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="mb-3">
                        <strong>Feature Buttons</strong>
                        <div class="agreement-grid mt-2">
                            @foreach($registry->filter(fn($item) => str_starts_with($item['key'], 'button.')) as $item)
                                <label class="agreement-toggle">
                                    <input type="hidden" name="entitlements[{{ 'btn_'.md5($item['key']) }}][entitlement_type]" value="button">
                                    <input type="hidden" name="entitlements[{{ 'btn_'.md5($item['key']) }}][entitlement_key]" value="{{ $item['key'] }}">
                                    <input type="hidden" name="entitlements[{{ 'btn_'.md5($item['key']) }}][is_enabled]" value="0">
                                    <input type="checkbox" name="entitlements[{{ 'btn_'.md5($item['key']) }}][is_enabled]" value="1">
                                    <span>{{ $item['label'] }}<br><small class="agreement-muted">{{ $item['key'] }}</small></span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="mb-3">
                        <strong>Order & Service Modes</strong>
                        <div class="agreement-grid mt-2">
                            @foreach(['zone' => 'Zone Service', 'nearby' => 'Nearby Zones Service', 'global' => 'Global Service'] as $mode => $label)
                                <label class="agreement-toggle">
                                    <input type="hidden" name="entitlements[{{ 'mode_'.$mode }}][entitlement_type]" value="service_mode">
                                    <input type="hidden" name="entitlements[{{ 'mode_'.$mode }}][entitlement_key]" value="{{ $mode }}">
                                    <input type="hidden" name="entitlements[{{ 'mode_'.$mode }}][is_enabled]" value="0">
                                    <input type="checkbox" name="entitlements[{{ 'mode_'.$mode }}][is_enabled]" value="1">
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <strong>Capacity Upgrades</strong>
                        <div class="agreement-grid mt-2">
                            @foreach($capacities as $capacity)
                                <div class="border rounded p-2">
                                    <input type="hidden" name="entitlements[{{ 'capqty_'.$capacity->resource_key }}][entitlement_type]" value="capacity">
                                    <input type="hidden" name="entitlements[{{ 'capqty_'.$capacity->resource_key }}][entitlement_key]" value="{{ $capacity->resource_key }}">
                                    <input type="hidden" name="entitlements[{{ 'capqty_'.$capacity->resource_key }}][is_enabled]" value="0">
                                    <label class="agreement-toggle mb-2"><input type="checkbox" name="entitlements[{{ 'capqty_'.$capacity->resource_key }}][is_enabled]" value="1"><span>{{ $capacity->label }} quota</span></label>
                                    <input class="form-control form-control-sm" type="number" min="0" step="1" name="entitlements[{{ 'capqty_'.$capacity->resource_key }}][quantity]" value="{{ $capacity->default_quantity }}" placeholder="Allowed {{ $capacity->unit }}">
                                    <input type="hidden" name="entitlements[{{ 'capqty_'.$capacity->resource_key }}][quantity_unit]" value="{{ $capacity->unit }}">
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="agreement-section">
                    <h5>05 · Approval & Reason</h5>
                    <label>Negotiation / Business Reason (required for audit)</label>
                    <textarea class="form-control" name="change_reason" rows="3" maxlength="2000" required placeholder="Record the agreed commercial reason, special discount, negotiated rate or free practice arrangement.">{{ old('change_reason') }}</textarea>
                    <small class="agreement-muted">Saving creates Draft only. Master Admin must review and explicitly click “Send Offer”; the Vendor must accept the immutable terms before activation.</small>
                </div>

                <div class="d-flex flex-wrap justify-content-end">
                    <button class="btn btn--primary" type="submit">Save Draft Agreement</button>
                </div>
            </form>
        </div>
    </section>

    <section class="card agreement-card">
        <div class="card-header"><h4 class="mb-0">Agreement Register</h4><small class="agreement-muted">Latest 250 agreements · accepted terms are kept as immutable snapshots</small></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="thead-light"><tr><th>Code / Agreement</th><th>Counterparty</th><th>Term</th><th>Charges</th><th>Entitlements</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    @forelse($agreements as $agreement)
                        <tr>
                            <td><strong>{{ $agreement->agreement_code }}</strong><br><small>{{ $agreement->agreement_name }}</small><br><small class="agreement-muted">v{{ $agreement->version_no }}</small></td>
                            <td>
                                @if($agreement->party_type === 'vendor')
                                    Vendor #{{ $agreement->vendor_id }} · {{ trim(($agreement->vendor_first_name ?? '').' '.($agreement->vendor_last_name ?? '')) }}<br><small class="agreement-muted">All current & future Stores</small>
                                @else
                                    Store #{{ $agreement->store_id }} · {{ $agreement->store_name }}
                                @endif
                            </td>
                            <td>{{ $agreement->term_value ? $agreement->term_value.' '.$agreement->term_unit : 'No fixed term' }}<br><small class="agreement-muted">Trial: {{ $agreement->trial_duration_value }} {{ $agreement->trial_duration_unit }}</small></td>
                            <td>{{ $chargeCounts[$agreement->id] ?? 0 }} line(s)</td>
                            <td>{{ $entitlementCounts[$agreement->id] ?? 0 }} rules</td>
                            <td><span class="agreement-status">{{ $agreement->status }}</span><br><small class="agreement-muted">{{ $agreement->currency_code ?? 'Multi-currency lines' }}</small></td>
                            <td>
                                @if($agreement->status === 'draft')
                                    <form method="POST" action="{{ route('admin.business-settings.commercial-agreements.offer',$agreement->id) }}" onsubmit="return confirm('Send this exact agreement to the Vendor for acceptance?')">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-primary" type="submit">Send Offer</button>
                                    </form>
                                @elseif($agreement->status === 'accepted')
                                    <form method="POST" action="{{ route('admin.business-settings.commercial-agreements.activate',$agreement->id) }}" onsubmit="return confirm('Activate this accepted agreement?')">
                                        @csrf
                                        <button class="btn btn-sm btn-success" type="submit">Activate</button>
                                    </form>
                                @else
                                    <small class="agreement-muted">No action</small>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center p-4 text-muted">No commercial agreements created yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>

<template id="charge-template">
<div class="charge-row">
    <div class="d-flex justify-content-between align-items-center mb-2"><strong>Additional Charge</strong><button type="button" class="btn btn-sm btn-outline-danger remove-charge">Remove</button></div>
    <div class="charge-grid">
        <div><label>Charge Type</label><select class="form-control charge-type-select" name="charges[__INDEX__][charge_key]" required>@foreach($chargeTypes as $charge)<option value="{{ $charge->charge_key }}" data-calculations='@json(json_decode($charge->allowed_calculation_types, true) ?? [])' data-bases='@json(json_decode($charge->allowed_charge_bases, true) ?? [])'>{{ $charge->label }} ({{ $charge->charge_key }})</option>@endforeach</select></div>
        <div><label>Calculation</label><select class="form-control charge-calculation-select" name="charges[__INDEX__][calculation_type]" required></select></div>
        <div><label>Rate / Amount</label><input class="form-control" type="number" min="0" max="999999999999" step="0.0001" name="charges[__INDEX__][amount]" value="0" required></div>
        <div><label>Charge Currency</label><select class="form-control" name="charges[__INDEX__][currency_code]"><option value="">Agreement Currency</option>@foreach($currencies as $currency)<option value="{{ $currency->currency_code }}">{{ $currency->currency_code }}</option>@endforeach</select></div>
        <div><label>Charge Basis</label><select class="form-control charge-basis-select" name="charges[__INDEX__][charge_basis]" required></select></div>
        <div><label>Target Scope</label><select class="form-control" name="charges[__INDEX__][target_type]"><option value="global">Global</option><option value="country">Country</option><option value="store">Store</option><option value="product">Product</option><option value="category">Category</option><option value="brand">Brand</option><option value="seller_type">Seller Type</option></select></div>
        <div><label>Target ID</label><input class="form-control" type="number" min="0" name="charges[__INDEX__][target_id]" value="0"></div>
        <div><label>Priority</label><input class="form-control" type="number" min="1" max="9999" name="charges[__INDEX__][priority]" value="100"></div>
        <div><label>Trigger Event (Optional)</label><input class="form-control" name="charges[__INDEX__][charge_trigger]" placeholder="order_completed"></div>
        <div><label>Commission Base Key (Optional)</label><input class="form-control" name="charges[__INDEX__][calculation_base_key]" placeholder="eligible_subtotal"></div>
    </div>
    <div class="agreement-grid mt-2">
        <label class="agreement-toggle"><input type="checkbox" name="charges[__INDEX__][stackable]" value="1"><span>Allow stacking</span></label>
        <label class="agreement-toggle"><input type="checkbox" name="charges[__INDEX__][waive_during_trial]" value="1"><span>Waive during Free Practice</span></label>
    </div>
</div>
</template>

<script>
(function () {
    const partyType = document.getElementById('party-type');
    const vendorWrap = document.getElementById('vendor-select-wrap');
    const storeWrap = document.getElementById('store-select-wrap');
    const allStoresWrap = document.getElementById('all-stores-wrap');
    const vendorSelect = document.getElementById('vendor-select');
    const storeSelect = document.getElementById('store-select');

    function updatePartyFields() {
        const isStore = partyType.value === 'store';
        vendorWrap.style.display = isStore ? 'none' : '';
        storeWrap.style.display = isStore ? '' : 'none';
        allStoresWrap.style.display = isStore ? 'none' : 'flex';
        vendorSelect.disabled = isStore;
        vendorSelect.required = !isStore;
        storeSelect.disabled = !isStore;
        storeSelect.required = isStore;
    }
    partyType.addEventListener('change', updatePartyFields);
    updatePartyFields();

    const addButton = document.getElementById('add-charge');
    const rows = document.getElementById('charge-rows');
    const template = document.getElementById('charge-template').innerHTML;
    let nextIndex = 1;
    function syncChargeRow(row) {
        const type = row.querySelector('.charge-type-select');
        const calculation = row.querySelector('.charge-calculation-select');
        const basis = row.querySelector('.charge-basis-select');
        if (!type || !calculation || !basis) return;
        const option = type.selectedOptions[0];
        let calculations = [];
        let bases = [];
        try { calculations = JSON.parse(option.dataset.calculations || '[]'); } catch (e) {}
        try { bases = JSON.parse(option.dataset.bases || '[]'); } catch (e) {}
        const oldCalculation = calculation.value;
        const oldBasis = basis.value;
        calculation.innerHTML = '';
        calculations.forEach(function (value) {
            const item = document.createElement('option');
            item.value = value;
            item.textContent = value === 'flat' ? 'Flat Amount' : (value === 'percentage' ? 'Percentage' : 'Credits');
            calculation.appendChild(item);
        });
        basis.innerHTML = '';
        bases.forEach(function (value) {
            const item = document.createElement('option');
            item.value = value;
            item.textContent = value.replaceAll('_', ' ');
            basis.appendChild(item);
        });
        if (calculations.includes(oldCalculation)) calculation.value = oldCalculation;
        if (bases.includes(oldBasis)) basis.value = oldBasis;
    }
    rows.querySelectorAll('.charge-row').forEach(syncChargeRow);
    addButton.addEventListener('click', function () {
        rows.insertAdjacentHTML('beforeend', template.replaceAll('__INDEX__', String(nextIndex++)));
        syncChargeRow(rows.lastElementChild);
    });
    rows.addEventListener('change', function (event) {
        if (event.target.matches('.charge-type-select')) syncChargeRow(event.target.closest('.charge-row'));
    });
    rows.addEventListener('click', function (event) {
        const remove = event.target.closest('.remove-charge');
        if (remove) {
            remove.closest('.charge-row').remove();
        }
    });

    document.getElementById('agreement-form').addEventListener('submit', function () {
        if (partyType.value === 'store') {
            vendorSelect.disabled = true;
            storeSelect.disabled = false;
            storeSelect.name = 'party_id';
            vendorSelect.removeAttribute('name');
        } else {
            vendorSelect.disabled = false;
            vendorSelect.name = 'party_id';
            storeSelect.removeAttribute('name');
            storeSelect.disabled = true;
        }
    });
})();
</script>
@endsection
