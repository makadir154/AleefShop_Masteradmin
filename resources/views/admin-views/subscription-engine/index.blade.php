@extends('layouts.admin.app')
@section('title','Independent Subscription Management Engine')
@section('content')
<div class="content container-fluid">
 <div class="page-header"><h1 class="page-header-title">Independent Subscription Management Engine</h1><p class="text-muted">Shared subscription, invoicing and entitlement engine for all 20 AleefShop business modules.</p></div>
 @if(session('success'))<div class="alert alert-success">{{session('success')}}</div>@endif
 @if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $e)<div>{{$e}}</div>@endforeach</div>@endif
 <div class="alert alert-info">Price formula: Base Store Plan + Module Add-ons + Feature Packs + Capacity Upgrades. New plans and components are inactive until Master Admin approves their configured prices.</div>
 <div class="card mb-4"><div class="card-header"><h4>Create Plan</h4></div><div class="card-body">
 <form method="POST" action="{{route('admin.business-settings.subscription-engine.plan.store')}}">@csrf
 <div class="row">
 @foreach([['plan_code','Plan Code','basic_store'],['name','Plan Name','Basic Store'],['currency_code','Currency','AED'],['base_price','Base Price','0'],['billing_interval_count','Billing Interval Count','1'],['trial_duration_value','Trial Duration','0'],['grace_period_days','Grace Days','0']] as [$key,$label,$placeholder])
 <div class="col-md-3 mb-2"><label>{{$label}}</label><input class="form-control" name="{{$key}}" required="{{in_array($key,['plan_code','name','currency_code','base_price','billing_interval_count'])?'required':null}}" placeholder="{{$placeholder}}" value="{{in_array($key,['base_price','billing_interval_count','trial_duration_value','grace_period_days'])?($key==='billing_interval_count'?'1':'0'):''}}"></div>
 @endforeach
 <div class="col-md-3 mb-2"><label>Billing Unit</label><select name="billing_interval_unit" class="form-control"><option value="month">Month</option><option value="year">Year</option><option value="week">Week</option><option value="day">Day</option></select></div>
 <div class="col-md-3 mb-2"><label>Trial Unit</label><select name="trial_duration_unit" class="form-control"><option value="day">Days</option><option value="week">Weeks</option><option value="month">Months</option><option value="year">Years</option></select></div>
 <div class="col-md-12 mb-2"><label>Description</label><textarea name="description" class="form-control"></textarea></div>
 </div><button class="btn btn-primary">Save Inactive Plan</button></form></div></div>
 <div class="card mb-4"><div class="card-header"><h4>Register Module / Feature / Capacity Component</h4><small>Pre-seeded canonical module keys are listed in the component registry, inactive with zero price.</small></div><div class="card-body">
 <form method="POST" action="{{route('admin.business-settings.subscription-engine.component.store')}}">@csrf
 <div class="row">
 <div class="col-md-3"><label>Key</label><input class="form-control" name="component_key" required placeholder="feature.po_grn"></div>
 <div class="col-md-3"><label>Label</label><input class="form-control" name="label" required></div>
 <div class="col-md-3"><label>Type</label><select name="component_type" class="form-control"><option value="module_addon">Module Add-on</option><option value="feature_pack">Feature Pack</option><option value="capacity_upgrade">Capacity Upgrade</option><option value="service_mode">Service Mode</option><option value="other">Other</option></select></div>
 <div class="col-md-3"><label>Charge Model</label><select name="charge_model" class="form-control"><option value="flat">Flat</option><option value="percentage">Percentage</option><option value="credits">Credits</option></select></div>
 <div class="col-md-3"><label>Price</label><input class="form-control" name="default_price" type="number" min="0" step="0.0001" required value="0"></div>
 <div class="col-md-3"><label>Currency</label><input class="form-control" name="currency_code" maxlength="3"></div>
 <div class="col-md-3"><label>Billing Unit</label><select name="billing_unit" class="form-control"><option value="per_period">Per Period</option><option value="per_month">Per Month</option><option value="per_year">Per Year</option><option value="per_day">Per Day</option><option value="per_order">Per Order</option><option value="one_time">One Time</option></select></div>
 <div class="col-md-3"><label>Capability Reference</label><input class="form-control" name="reference_key"></div>
 </div><button class="btn btn-primary mt-3">Save Inactive Component</button></form>
 </div></div>
 <div class="card mb-4"><div class="card-header"><h4>Assign Subscription</h4><small>Entitlements and priced add-ons are passed as generic registry keys, not hardcoded per module.</small></div><div class="card-body">
 <form method="POST" action="{{route('admin.business-settings.subscription-engine.assign')}}">@csrf
 <div class="row">
 <div class="col-md-3"><label>Subject Type</label><select name="subject_type" class="form-control"><option value="vendor">Vendor/Seller</option><option value="store">Store</option><option value="provider">Provider</option><option value="organization">Organization</option></select></div>
 <div class="col-md-3"><label>Subject ID</label><input name="subject_id" type="number" min="1" class="form-control" required></div>
 <div class="col-md-3"><label>Vendor ID</label><input name="vendor_id" type="number" min="1" class="form-control"></div>
 <div class="col-md-3"><label>Store ID</label><input name="store_id" type="number" min="1" class="form-control"></div>
 <div class="col-md-3"><label>Active Plan</label><select name="plan_id" class="form-control" required><option value="">Choose</option>@foreach($plans as $p)@if($p->is_active)<option value="{{$p->id}}">{{$p->name}} · {{$p->currency_code}} {{number_format((float)$p->base_price,2)}}</option>@endif @endforeach</select></div>
 <div class="col-md-3"><label>Currency</label><input name="currency_code" maxlength="3" class="form-control" required placeholder="AED"></div>
 <div class="col-md-3"><label>Trial Override (Value)</label><input name="trial_duration_value" type="number" min="0" class="form-control" placeholder="Plan default"></div>
 <div class="col-md-3"><label>Trial Unit</label><select name="trial_duration_unit" class="form-control"><option value="day">Days</option><option value="week">Weeks</option><option value="month">Months</option><option value="year">Years</option></select></div>
 </div>
 <label class="mt-3"><input type="checkbox" name="auto_renew" value="1"> Auto-renew (requires configured payment provider)</label>
 <div class="row mt-2">
 <div class="col-md-6"><label>Components JSON array</label><textarea name="components_json" class="form-control" rows="5" placeholder='[{"component_key":"module.grocery_supermarket","quantity":1}]'></textarea></div>
 <div class="col-md-6"><label>Entitlements JSON array</label><textarea name="entitlements_json" class="form-control" rows="5" placeholder='[{"entitlement_type":"module","entitlement_key":"grocery_supermarket","is_enabled":true},{"entitlement_type":"capacity","entitlement_key":"branches","is_enabled":true,"quantity":3}]'></textarea></div>
 </div><button class="btn btn-primary mt-3">Create Subscription</button>
 </form></div></div>
 <div class="card mb-4"><div class="card-header"><h4>Plan Catalogue</h4></div><div class="table-responsive"><table class="table"><thead><tr><th>Plan</th><th>Price</th><th>Billing</th><th>Trial / Grace</th><th>Status</th><th></th></tr></thead><tbody>
 @forelse($plans as $p)<tr><td>{{$p->name}}<small class="d-block text-muted">{{$p->plan_code}}</small></td><td>{{$p->currency_code}} {{number_format((float)$p->base_price,2)}}</td><td>{{$p->billing_interval_count}} {{$p->billing_interval_unit}}</td><td>{{$p->trial_duration_value}} {{$p->trial_duration_unit}} / {{$p->grace_period_days}}d</td><td>{{$p->is_active?'Active':'Inactive'}}</td><td><form method="POST" action="{{route('admin.business-settings.subscription-engine.plan.toggle',$p->id)}}">@csrf<button class="btn btn-sm btn-outline-primary">{{$p->is_active?'Disable':'Enable'}}</button></form></td></tr>@empty<tr><td colspan="6">No plans have been configured.</td></tr>@endforelse
 </tbody></table></div><div class="card-footer">{{$plans->links()}}</div></div>
 <div class="card mb-4"><div class="card-header"><h4>Component Registry</h4></div><div class="table-responsive"><table class="table"><thead><tr><th>Component</th><th>Type</th><th>Price</th><th>Status</th><th></th></tr></thead><tbody>
 @forelse($components as $c)<tr><td>{{$c->label}}<small class="d-block text-muted">{{$c->component_key}} · {{$c->reference_key}}</small></td><td>{{$c->component_type}}</td><td>{{$c->currency_code}} {{number_format((float)$c->default_price,4)}}</td><td>{{$c->is_active?'Active':'Inactive'}}</td><td><form method="POST" action="{{route('admin.business-settings.subscription-engine.component.toggle',$c->id)}}">@csrf<button class="btn btn-sm btn-outline-primary">{{$c->is_active?'Disable':'Enable'}}</button></form></td></tr>@empty<tr><td colspan="5">No components.</td></tr>@endforelse
 </tbody></table></div><div class="card-footer">{{$components->links()}}</div></div>
 <div class="card"><div class="card-header"><h4>Subscriptions</h4></div><div class="table-responsive"><table class="table"><thead><tr><th>Subscription</th><th>Subject</th><th>Plan</th><th>Amount</th><th>Period</th><th>Next Billing</th><th>Status</th></tr></thead><tbody>
 @forelse($subscriptions as $s)<tr><td>{{$s->subscription_code}}</td><td>{{ucfirst($s->subject_type)}} #{{$s->subject_id}}</td><td>#{{$s->plan_id}}</td><td>{{$s->currency_code}} {{number_format((float)$s->grand_total,2)}}</td><td>{{$s->billing_interval_count}} {{$s->billing_interval_unit}}<small class="d-block text-muted">{{$s->current_period_start}} — {{$s->current_period_end}}</small></td><td>{{$s->next_billing_at}}</td><td>{{strtoupper($s->status)}}</td></tr>@empty<tr><td colspan="7">No subscriptions assigned yet.</td></tr>@endforelse
 </tbody></table></div><div class="card-footer">{{$subscriptions->links()}}</div></div>
</div>
@endsection