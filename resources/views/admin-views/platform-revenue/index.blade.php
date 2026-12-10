@extends('layouts.admin.app')

@section('title', 'AleefShop Subscription & Revenue Management')

@push('css_or_js')
<style>
    .revenue-hero{background:linear-gradient(120deg,#102f46,#146b72);color:#fff;border-radius:14px;padding:22px}
    .revenue-card{border:1px solid #e7ecef;border-radius:12px}
    .revenue-muted{font-size:12px;color:#6d7b84}
    .revenue-tag{display:inline-flex;align-items:center;border-radius:30px;padding:4px 9px;background:#edf5f5;color:#195d60;font-size:11px;font-weight:700}
    .revenue-table td,.revenue-table th{vertical-align:middle}
    .plan-form{border-top:1px solid #edf0f2;padding-top:14px;margin-top:14px}
    @media(max-width:767px){.revenue-hero{padding:16px}.revenue-card .card-body{padding:14px}}
</style>
@endpush

@section('content')
<div class="content container-fluid">
    <div class="page-header d-flex flex-wrap justify-content-between align-items-center">
        <div>
            <h1 class="page-header-title">Subscription & Platform Revenue Management</h1>
            <p class="text-muted mb-0">Master pricing, service-mode entitlements and independent revenue streams.</p>
        </div>
        <a href="{{ route('admin.business-settings.platform-workspaces.index') }}" class="btn btn-outline-secondary mt-2">Global Overview</a>
        <a href="{{ route('admin.business-settings.commercial-agreements.index') }}" class="btn btn--primary mt-2 ml-2">Commercial Agreements</a>
        <a href="{{ route('admin.business-settings.subscription-engine.index') }}" class="btn btn-outline-primary mt-2 ml-2">Independent Subscription Engine</a>
        <a href="{{ route('admin.business-settings.order-reward-settlements.index') }}" class="btn btn-outline-warning mt-2 ml-2">7-Day Reward Holds</a>
    </div>

    @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <section class="revenue-hero mb-3">
        <span class="text-uppercase small">AleefShop Global Commercial Control</span>
        <h3 class="text-white mt-2 mb-2">One seller can pay more than one way.</h3>
        <p class="mb-2">A Store may pay its recurring Platform / POS / System Subscription and also pay per-order Commission. B2B / Stock Partner fees and promotion credits are separate streams.</p>
        <div class="font-weight-bold">Plan Price = Base Store Plan + Module Add-ons + Feature Packs + Capacity Upgrades</div>
        <div class="small mt-2">A 3 or 6 month subscription-free period waives only the recurring subscription component. Per-order commission and transaction fees remain independently assessable.</div>
    </section>

    <div class="row mb-3">
        <div class="col-md-4 mb-2"><div class="card revenue-card h-100"><div class="card-body"><span class="revenue-tag">01 · Recurring</span><h5 class="mt-2">Basic / Business / Enterprise</h5><p class="revenue-muted mb-0">Monthly, 3-month, 6-month or annual plan, with optional free initial months.</p></div></div></div>
        <div class="col-md-4 mb-2"><div class="card revenue-card h-100"><div class="card-body"><span class="revenue-tag">02 · Transaction</span><h5 class="mt-2">Commission & Platform Fees</h5><p class="revenue-muted mb-0">Percentage or flat fee, scoped to Store / Product / Category / Brand / Country / Seller Type.</p></div></div></div>
        <div class="col-md-4 mb-2"><div class="card revenue-card h-100"><div class="card-body"><span class="revenue-tag">03 · Growth</span><h5 class="mt-2">Boosts & Point Credits</h5><p class="revenue-muted mb-0">Product, Store, Ads, Social and Affiliate reach promotions can be purchased with platform credit points.</p></div></div></div>
    </div>

    <section class="card revenue-card mb-4">
        <div class="card-header"><h5 class="mb-0">Existing Subscription Packages · Pricing & Entitlements</h5><p class="revenue-muted mb-0">The existing Subscription Package remains the Base Store Plan master. This workspace adds plan terms and component pricing; it does not create duplicate package records.</p></div>
        <div class="card-body">
            @forelse ($packages as $package)
                @php
                    $term = $terms->get($package->id);
                    $grants = $modeGrants->get($package->id, collect())->keyBy('service_mode');
                    $planComponents = $term ? $components->get($term->id, collect()) : collect();
                @endphp
                <article class="border rounded p-3 mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center">
                        <div>
                            <span class="revenue-tag">Package #{{ $package->id }}</span>
                            <h5 class="mb-1 mt-2">{{ $package->package_name }}</h5>
                            <div class="revenue-muted">Legacy Package Price: {{ number_format((float) $package->price, 2) }} · Validity: {{ $package->validity }} days · {{ (int) $package->status === 1 ? 'Active' : 'Inactive' }}</div>
                        </div>
                        <div class="text-right">
                            <span class="badge badge-{{ $term && $term->is_active ? 'success' : 'secondary' }}">{{ $term ? strtoupper($term->tier) : 'NO ALEEFSHOP TERM' }}</span>
                            <div class="revenue-muted mt-1">{{ $term ? $term->billing_period_months.' month billing' : 'Save a plan term below' }}</div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.business-settings.platform-revenue.packages.term', $package->id) }}" class="plan-form">
                        @csrf
                        @method('PUT')
                        <h6>Base Store Plan & Billing</h6>
                        <div class="form-row">
                            <div class="form-group col-lg-2 col-md-4"><label>Tier</label>
                                <select name="tier" required class="form-control">
                                    @foreach (['basic'=>'Basic','business'=>'Business','enterprise'=>'Enterprise'] as $key=>$label)
                                        <option value="{{ $key }}" {{ ($term->tier ?? 'basic') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-lg-2 col-md-4"><label>Billing Period</label>
                                <select name="billing_period_months" required class="form-control">
                                    @foreach ([1,3,6,12] as $months)
                                        <option value="{{ $months }}" {{ (int) ($term->billing_period_months ?? 1) === $months ? 'selected' : '' }}>{{ $months === 1 ? 'Monthly' : ($months === 12 ? 'Yearly' : $months.' Months') }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-lg-2 col-md-4"><label>Base Price</label><input type="number" min="0" step="0.0001" name="base_store_price" value="{{ $term->base_store_price ?? $package->price }}" required class="form-control"></div>
                            <div class="form-group col-lg-2 col-md-4"><label>Currency</label>
                                <select name="currency_code" required class="form-control">
                                    @foreach ($currencies as $currency)
                                        <option value="{{ $currency->currency_code }}" {{ ($term->currency_code ?? '') === $currency->currency_code ? 'selected' : '' }}>{{ $currency->currency_code }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-lg-2 col-md-4"><label>Free Initial Months</label>
                                <select name="free_period_months" required class="form-control">
                                    @foreach ([0,3,6] as $months)
                                        <option value="{{ $months }}" {{ (int) ($term->free_period_months ?? 0) === $months ? 'selected' : '' }}>{{ $months === 0 ? 'No Free Period' : $months.' Months Free' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-lg-2 col-md-4"><label>Status</label>
                                <select name="is_active" required class="form-control">
                                    <option value="1" {{ ($term->is_active ?? true) ? 'selected' : '' }}>Active</option>
                                    <option value="0" {{ isset($term) && !$term->is_active ? 'selected' : '' }}>Inactive</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row align-items-end">
                            <div class="form-group col-md-9"><label>Reason (Required)</label><input name="reason" required maxlength="1000" class="form-control" placeholder="Plan pricing approval / change reason"></div>
                            <div class="form-group col-md-3"><button class="btn btn-primary btn-block">Save Base Plan</button></div>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('admin.business-settings.platform-revenue.packages.service-modes', $package->id) }}" class="plan-form">
                        @csrf
                        @method('PUT')
                        <h6>Service Mode Entitlements · Master Admin Approval</h6>
                        <div class="form-row">
                            @foreach (['zone'=>'1 · Zone','nearby'=>'2 · Nearby Zones','global'=>'3 · Global'] as $mode=>$label)
                                <div class="form-group col-md-4">
                                    <input type="hidden" name="service_modes[{{ $mode }}]" value="0">
                                    <label class="d-flex align-items-center border rounded p-3 mb-0">
                                        <input type="checkbox" name="service_modes[{{ $mode }}]" value="1" class="mr-2" {{ (bool) ($grants->get($mode)->is_enabled ?? false) ? 'checked' : '' }}>
                                        <span>{{ $label }}</span>
                                    </label>
                                    <small class="revenue-muted">Package grant: {{ (bool) ($grants->get($mode)->is_enabled ?? false) ? 'Enabled' : 'Disabled' }}</small>
                                </div>
                            @endforeach
                        </div>
                        <div class="form-row align-items-end">
                            <div class="form-group col-md-9"><label>Reason (Required)</label><input name="reason" required maxlength="1000" class="form-control" placeholder="Why these service modes are included in this package"></div>
                            <div class="form-group col-md-3"><button class="btn btn-outline-primary btn-block">Save Service Grants</button></div>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('admin.business-settings.platform-revenue.packages.components', $package->id) }}" class="plan-form">
                        @csrf
                        <h6>Module Add-ons · Feature Packs · Capacity Upgrades</h6>
                        <div class="form-row">
                            <div class="form-group col-lg-2 col-md-4"><label>Component Type</label>
                                <select name="component_type" required class="form-control">
                                    <option value="module_addon">Module Add-on</option>
                                    <option value="feature_pack">Feature Pack</option>
                                    <option value="capacity_upgrade">Capacity Upgrade</option>
                                </select>
                            </div>
                            <div class="form-group col-lg-3 col-md-8"><label>Component Key</label><input name="component_key" required maxlength="120" class="form-control" placeholder="e.g. workflow.grn / pos.offline_first / limit.branches"></div>
                            <div class="form-group col-lg-2 col-md-4"><label>Module (Optional)</label><select name="module_id" class="form-control"><option value="">Not module-specific</option>@foreach ($modules as $module)<option value="{{ $module->id }}">{{ $module->module_name }}</option>@endforeach</select></div>
                            <div class="form-group col-lg-2 col-md-4"><label>Unit Price</label><input type="number" name="unit_price" min="0" step="0.0001" required class="form-control" value="0"></div>
                            <div class="form-group col-lg-1 col-md-4"><label>Included Qty</label><input type="number" name="included_quantity" min="0" step="0.001" class="form-control"></div>
                            <div class="form-group col-lg-1 col-md-4"><label>Currency</label><select name="currency_code" required class="form-control">@foreach ($currencies as $currency)<option value="{{ $currency->currency_code }}">{{ $currency->currency_code }}</option>@endforeach</select></div>
                            <div class="form-group col-lg-1 col-md-4"><label>Active</label><select name="is_active" class="form-control"><option value="1">Yes</option><option value="0">No</option></select></div>
                        </div>
                        <div class="form-row align-items-end">
                            <div class="form-group col-md-9"><label>Reason (Required)</label><input name="reason" required maxlength="1000" class="form-control" placeholder="Component pricing / entitlement reason"></div>
                            <div class="form-group col-md-3"><button class="btn btn-outline-secondary btn-block">Save Component</button></div>
                        </div>
                        @if ($planComponents->isNotEmpty())
                            <div class="table-responsive mt-2"><table class="table table-sm table-bordered revenue-table mb-0">
                                <thead><tr><th>Type</th><th>Key</th><th>Price</th><th>Included Qty</th><th>Currency</th></tr></thead>
                                <tbody>@foreach ($planComponents as $component)
                                    <tr><td>{{ str_replace('_',' ',ucfirst($component->component_type)) }}</td><td><code>{{ $component->component_key }}</code></td><td>{{ number_format((float) $component->unit_price, 4) }}</td><td>{{ $component->included_quantity ?? '—' }}</td><td>{{ $component->currency_code }}</td></tr>
                                @endforeach</tbody>
                            </table></div>
                        @endif
                    </form>
                </article>
            @empty
                <div class="text-muted">No existing subscription packages were found.</div>
            @endforelse
        </div>
    </section>

    <section class="card revenue-card mb-4">
        <div class="card-header"><h5 class="mb-0">Create Revenue Rule · Commission / Fees / Growth</h5><p class="revenue-muted mb-0">Rules can be scoped by global, country, seller type, store, product, category or brand. Rules are assessed separately from finance posting.</p></div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.business-settings.platform-revenue.rules') }}">
                @csrf
                <div class="form-row">
                    <div class="form-group col-lg-3 col-md-6"><label>Revenue Stream</label>
                        <select name="revenue_stream" required class="form-control">
                            @foreach ([
                                'order_commission'=>'Per-Order Commission',
                                'product_boost'=>'Product Boost',
                                'store_feature_boost'=>'Store / Featured Product Boost',
                                'ads_boost'=>'Advertisement Boost',
                                'social_boost'=>'Social Boost',
                                'pro_account_reversal'=>'Pro Account Benefit Reversal',
                                'b2b_platform_fee'=>'B2B Platform Fee',
                                'b2b_commission'=>'B2B Commission',
                                'stock_partner_platform_fee'=>'Stock Partner Platform Fee',
                                'stock_partner_commission'=>'Stock Partner Commission',
                                'affiliate_reach_boost'=>'Affiliate Product Reach / Boost',
                            ] as $key=>$label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-lg-2 col-md-6"><label>Target Type</label>
                        <select name="target_type" required class="form-control">
                            @foreach (['global'=>'Global','country'=>'Country','seller_type'=>'Seller Type','store'=>'Store','product'=>'Product','category'=>'Category','brand'=>'Brand'] as $key=>$label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-lg-1 col-md-4"><label>Target ID</label><input type="number" name="target_id" min="0" value="0" required class="form-control"></div>
                    <div class="form-group col-lg-2 col-md-4"><label>Calculation</label>
                        <select name="calculation_type" required class="form-control"><option value="percentage">Percentage</option><option value="flat">Flat Amount</option><option value="credits">Point Credits</option></select>
                    </div>
                    <div class="form-group col-lg-1 col-md-4"><label>Rate / Amount</label><input type="number" name="amount" min="0" step="0.0001" required class="form-control"></div>
                    <div class="form-group col-lg-1 col-md-4"><label>Currency</label><select name="currency_code" class="form-control"><option value="">N/A</option>@foreach ($currencies as $currency)<option value="{{ $currency->currency_code }}">{{ $currency->currency_code }}</option>@endforeach</select></div>
                    <div class="form-group col-lg-2 col-md-4"><label>Charge Basis</label>
                        <select name="charge_basis" required class="form-control">
                            @foreach (['per_order'=>'Per Order','per_item'=>'Per Item','per_month'=>'Per Month','per_campaign'=>'Per Campaign','per_event'=>'Per Event','per_reversal'=>'Per Reversal'] as $key=>$label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-2"><label>Priority</label><input type="number" name="priority" value="100" min="1" max="9999" class="form-control"></div>
                    <div class="form-group col-md-3"><label>Effective At</label><input type="datetime-local" name="effective_at" class="form-control"></div>
                    <div class="form-group col-md-3"><label>Expires At</label><input type="datetime-local" name="expires_at" class="form-control"></div>
                    <div class="form-group col-md-2"><label>Status</label><select name="is_active" class="form-control"><option value="1">Active</option><option value="0">Inactive</option></select></div>
                    <div class="form-group col-md-12"><label>Reason (Required)</label><input name="reason" maxlength="1000" required class="form-control" placeholder="Policy approval / reason for this revenue rule"></div>
                    <div class="form-group col-md-12"><button class="btn btn-primary">Create Revenue Rule</button></div>
                </div>
            </form>
        </div>
    </section>

    <section class="card revenue-card">
        <div class="card-header"><h5 class="mb-0">Recent Revenue Rules</h5></div>
        <div class="table-responsive">
            <table class="table table-hover revenue-table mb-0">
                <thead><tr><th>Stream</th><th>Target</th><th>Calculation</th><th>Basis</th><th>Priority</th><th>Status</th><th>Effective / Expiry</th></tr></thead>
                <tbody>
                @forelse ($rules as $rule)
                    <tr>
                        <td>{{ str_replace('_',' ',ucfirst($rule->revenue_stream)) }}</td>
                        <td>{{ $rule->target_type }} #{{ $rule->target_id }}</td>
                        <td>{{ number_format((float) $rule->amount, 4) }} {{ $rule->calculation_type === 'percentage' ? '%' : ($rule->currency_code ?: 'credits') }}</td>
                        <td>{{ str_replace('_',' ',$rule->charge_basis) }}</td>
                        <td>{{ $rule->priority }}</td>
                        <td><span class="badge badge-{{ $rule->is_active ? 'success' : 'secondary' }}">{{ $rule->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td><small>{{ $rule->effective_at ?: 'Immediate' }}<br>{{ $rule->expires_at ?: 'No expiry' }}</small></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted">No revenue rules configured.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
