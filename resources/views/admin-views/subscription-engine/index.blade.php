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
 <div class="col-md-3 mb-2"><label>Plan Code</label><input class="form-control" name="plan_code" required placeholder="basic_store"></div>
 <div class="col-md-3 mb-2"><label>Plan Name</label><input class="form-control" name="name" required placeholder="Basic Store"></div>
 <div class="col-md-3 mb-2"><label>Currency</label><input class="form-control" name="currency_code" required minlength="3" maxlength="3" placeholder="AED"></div>
 <div class="col-md-3 mb-2"><label>Base Price</label><input class="form-control" name="base_price" type="number" min="0" step="0.0001" required value="0"></div>
 <div class="col-md-3 mb-2"><label>Billing Interval Count</label><input class="form-control" name="billing_interval_count" type="number" min="1" max="120" required value="1"></div>
 <div class="col-md-3 mb-2"><label>Trial Duration</label><input class="form-control" name="trial_duration_value" type="number" min="0" max="3650" value="0"></div>
 <div class="col-md-3 mb-2"><label>Grace Days</label><input class="form-control" name="grace_period_days" type="number" min="0" max="365" value="0"></div>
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
 @forelse($plans as $p)<tr>
 <td colspan="6">
  <form method="POST" action="{{route('admin.business-settings.subscription-engine.plan.update',$p->id)}}" class="row align-items-end">@csrf
   <div class="col-md-2 mb-2"><label class="small">Plan / Code</label><strong class="d-block">{{$p->plan_code}}</strong><input name="name" class="form-control form-control-sm" required value="{{e($p->name)}}"></div>
   <div class="col-md-2 mb-2"><label class="small">Base Price / Currency</label><input name="base_price" type="number" min="0" step="0.0001" class="form-control form-control-sm" required value="{{$p->base_price}}"><input name="currency_code" maxlength="3" class="form-control form-control-sm mt-1" required value="{{$p->currency_code}}"></div>
   <div class="col-md-2 mb-2"><label class="small">Billing Interval</label><input name="billing_interval_count" type="number" min="1" max="120" class="form-control form-control-sm" required value="{{$p->billing_interval_count}}"><select name="billing_interval_unit" class="form-control form-control-sm mt-1">@foreach(['month','year','week','day'] as $unit)<option value="{{$unit}}" @selected($p->billing_interval_unit===$unit)>{{$unit}}</option>@endforeach</select></div>
   <div class="col-md-2 mb-2"><label class="small">Trial Duration</label><input name="trial_duration_value" type="number" min="0" max="3650" class="form-control form-control-sm" value="{{$p->trial_duration_value}}"><select name="trial_duration_unit" class="form-control form-control-sm mt-1">@foreach(['day','week','month','year'] as $unit)<option value="{{$unit}}" @selected($p->trial_duration_unit===$unit)>{{$unit}}</option>@endforeach</select></div>
   <div class="col-md-2 mb-2"><label class="small">Grace Days / Status</label><input name="grace_period_days" type="number" min="0" max="365" class="form-control form-control-sm" value="{{$p->grace_period_days}}"><span class="badge badge-{{$p->is_active?'success':'secondary'}} mt-1">{{$p->is_active?'ACTIVE':'INACTIVE'}}</span></div>
   <div class="col-md-2 mb-2"><label class="small">Actions</label><button class="btn btn-sm btn-primary btn-block">Save Plan</button>
  </form>
  <form method="POST" action="{{route('admin.business-settings.subscription-engine.plan.toggle',$p->id)}}" class="mt-1">@csrf<button class="btn btn-sm btn-outline-primary btn-block">{{$p->is_active?'Disable':'Enable'}}</button></form>
 </div>
 </td></tr>@empty<tr><td colspan="6">No plans have been configured.</td></tr>@endforelse
 </tbody></table></div><div class="card-footer">{{$plans->links()}}</div></div>
 <div class="card mb-4"><div class="card-header"><h4>Component Registry</h4></div><div class="table-responsive"><table class="table"><thead><tr><th>Component</th><th>Type</th><th>Price</th><th>Status</th><th></th></tr></thead><tbody>
 @forelse($components as $c)<tr><td colspan="5">
  <form method="POST" action="{{route('admin.business-settings.subscription-engine.component.update',$c->id)}}" class="row align-items-end">@csrf
   <div class="col-md-3 mb-2"><label class="small">Component / Key</label><strong class="d-block">{{ucwords(str_replace('_',' ',$c->component_type))}}</strong><code>{{$c->component_key}}</code><input name="label" class="form-control form-control-sm" required value="{{e($c->label)}}"></div>
   <div class="col-md-2 mb-2"><label class="small">Price</label><input name="default_price" type="number" min="0" step="0.0001" class="form-control form-control-sm" required value="{{$c->default_price}}"></div>
   <div class="col-md-2 mb-2"><label class="small">Currency</label><input name="currency_code" maxlength="3" class="form-control form-control-sm" value="{{$c->currency_code}}"></div>
   <div class="col-md-2 mb-2"><label class="small">Billing Unit</label><select name="billing_unit" class="form-control form-control-sm">@foreach(['per_period','per_month','per_year','one_time','per_day','per_order'] as $unit)<option value="{{$unit}}" @selected($c->billing_unit===$unit)>{{$unit}}</option>@endforeach</select></div>
   <div class="col-md-3 mb-2"><label class="small">Capability / Module Reference</label><input name="reference_key" class="form-control form-control-sm" value="{{$c->reference_key}}"><button class="btn btn-sm btn-primary mt-1">Save Component</button>
  </form>
  <div class="d-flex justify-content-between mt-1"><small class="text-muted">{{$c->is_active?'ACTIVE':'INACTIVE'}}</small><form method="POST" action="{{route('admin.business-settings.subscription-engine.component.toggle',$c->id)}}">@csrf<button class="btn btn-sm btn-outline-primary">{{$c->is_active?'Disable':'Enable'}}</button></form></div>
 </td></tr>@empty<tr><td colspan="5">No components.</td></tr>@endforelse
 </tbody></table></div><div class="card-footer">{{$components->links()}}</div></div>
 <div class="card"><div class="card-header"><h4>Subscriptions</h4></div><div class="table-responsive"><table class="table"><thead><tr><th>Subscription</th><th>Subject</th><th>Plan</th><th>Amount</th><th>Period</th><th>Next Billing</th><th>Status</th></tr></thead><tbody>
 @forelse($subscriptions as $s)<tr><td>{{$s->subscription_code}}</td><td>{{ucfirst($s->subject_type)}} #{{$s->subject_id}}</td><td>#{{$s->plan_id}}</td><td>{{$s->currency_code}} {{number_format((float)$s->grand_total,2)}}</td><td>{{$s->billing_interval_count}} {{$s->billing_interval_unit}}<small class="d-block text-muted">{{$s->current_period_start}} — {{$s->current_period_end}}</small></td><td>{{$s->next_billing_at}}</td><td>{{strtoupper($s->status)}}</td></tr>@empty<tr><td colspan="7">No subscriptions assigned yet.</td></tr>@endforelse
 </tbody></table></div><div class="card-footer">{{$subscriptions->links()}}</div></div>
</div>
@endsection