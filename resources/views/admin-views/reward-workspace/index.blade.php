@extends('layouts.admin.app')
@section('title', 'AleefShop Rank & Reward Workspace')
@push('css_or_js')
<link rel="stylesheet" href="{{ asset('css/aleefshop-rewards.css') }}?v=1.0.0">
@endpush

@section('content')
<div class="container-fluid py-3 re-reward-workspace">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div><div class="text-uppercase text-muted small font-weight-bold">ALEEFSHOP · GLOBAL CONTROL PLANE</div><h2 class="mb-1">Rank & Reward Business Workspace</h2><p class="text-muted mb-0">Rank progression · requirements · referrals · affiliate · vendor referral · 10-level commission</p></div>
        <form method="GET" class="form-inline"><label class="mr-2">Country</label><select class="form-control" name="country" onchange="this.form.submit()"><option value="all" @selected($countryCode === 'ALL')>All Countries</option>@foreach(DB::table('countries')->where('is_active',1)->orderBy('name')->get() as $c)<option value="{{ $c->iso2 }}" @selected($countryCode === strtoupper($c->iso2))>{{ $c->name }} · {{ $c->currency_code }}</option>@endforeach</select></form>
    </div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    <div class="alert alert-info"><strong>Development approval mode:</strong> Verification and approval controls are available to authorized Admins. No browser-submitted sales/team metrics are trusted. Commission entries remain pending until the existing order/POS seven-day settlement and Finance release gate succeeds.</div>

    <div class="row mb-4">
        @foreach([['Rank Definitions',$ranks->count()],['Requirement Versions',$requirements->total()],['Rank Approval Queue',$rankQueue->total()],['Referrals',$referralStats['total']],['Qualified Referrals',$referralStats['qualified']]] as [$label,$value])
            <div class="col-6 col-xl mb-2"><div class="card h-100 re-panel"><div class="card-body"><div class="small re-muted">{{ $label }}</div><div class="h3 mb-0">{{ number_format($value) }}</div></div></div></div>
        @endforeach
    </div>

    <div class="card mb-4"><div class="card-header"><strong>Customer & Seller Rank Ladders</strong></div><div class="card-body"><div class="d-flex flex-wrap align-items-center">
        @foreach($ranks as $rank)<div class="border rounded p-2 m-1 text-center" style="min-width:145px"><div class="small text-muted">{{ strtoupper($rank->rank_group) }} · {{ $rank->rank_order }}</div><strong>{{ data_get(json_decode($rank->name,true),'en',$rank->rank_key) }}</strong><div class="small mt-1"><span class="badge badge-{{ $rank->status === 'published' ? 'success' : 'secondary' }}">{{ strtoupper($rank->status) }}</span></div></div>@endforeach
    </div><p class="small text-muted mt-2 mb-0">Customer and Seller rank groups are evaluated independently. Country-specific versions can override global requirements.</p></div></div>

    <div class="row">
        <div class="col-xl-4 mb-4"><div class="card h-100"><div class="card-header"><strong>Create Rank Requirement Draft</strong></div><div class="card-body">
            <form method="POST" action="{{ route('admin.business-settings.aleefshop-rewards.requirements.store') }}">@csrf
                <div class="form-group"><label>Target Rank</label><select class="form-control" name="rank_definition_id" required>@foreach($ranks as $rank)<option value="{{ $rank->id }}">{{ $rank->rank_group }} · {{ $rank->rank_key }}</option>@endforeach</select></div>
                <div class="form-group"><label>Evaluation Mode</label><select class="form-control" name="evaluation_mode"><option value="all_required">All requirements</option><option value="any_required">Any requirement</option></select></div>
                <div class="form-group"><label>Requirement JSON</label><textarea class="form-control" name="requirements_json" rows="7" required>[{"metric":"completed_orders","operator":">=","target":10,"weight":1},{"metric":"net_sales","operator":">=","target":1000,"weight":1},{"metric":"active_team_members","operator":">=","target":3,"weight":1}]</textarea><small class="text-muted">Server-side metrics only. This form defines targets, not evidence.</small></div>
                <div class="form-group"><label>Effective Date</label><input type="datetime-local" class="form-control" name="effective_at" value="{{ now()->format('Y-m-d\\TH:i') }}" required></div>
                <div class="form-group"><label>Change Reason</label><textarea class="form-control" name="change_reason" rows="2" required></textarea></div><button class="btn btn-primary btn-block">Save Requirement Draft</button>
            </form>
        </div></div></div>
        <div class="col-xl-8 mb-4"><div class="card h-100"><div class="card-header"><strong>Rank Requirement Governance</strong></div><div class="card-body table-responsive"><table class="table table-hover"><thead><tr><th>Rank</th><th>Version</th><th>Mode</th><th>Status</th><th>Action</th></tr></thead><tbody>
            @forelse($requirements as $rule)<tr><td>{{ $rule->rank_key }}</td><td>v{{ $rule->version }}</td><td>{{ $rule->evaluation_mode }}</td><td><span class="badge badge-secondary">{{ strtoupper($rule->status) }}</span></td><td>@php($next=['draft'=>'submit','submitted'=>'review','reviewed'=>'approve','approved'=>'publish'][$rule->status] ?? null)@if($next)<form method="POST" action="{{ route('admin.business-settings.aleefshop-rewards.requirements.action',[$rule->id,$next]) }}">@csrf<input type="hidden" name="reason" value="Development governance {{ $next }} action"><button class="btn btn-sm btn-outline-primary">{{ ucfirst($next) }}</button></form>@else<span class="text-muted">Published</span>@endif</td></tr>@empty<tr><td colspan="5" class="text-center text-muted">No requirement versions.</td></tr>@endforelse
        </tbody></table>{{ $requirements->links() }}</div></div></div>
    </div>

    <div class="card mb-4"><div class="card-header"><strong>Reward Program Rules · Versioned Governance</strong></div><div class="card-body">
        <form method="POST" action="{{ route('admin.business-settings.aleefshop-rewards.reward-rules.store') }}">@csrf
            <div class="form-row">
                <div class="form-group col-md-3"><label>Program</label><select class="form-control" name="program_key">@foreach($rewardPrograms as $program)<option value="{{ $program->program_key }}">{{ $program->program_key }}</option>@endforeach</select></div>
                <div class="form-group col-md-2"><label>Scope</label><select class="form-control" name="scope_type"><option>global</option><option>country</option><option>zone</option><option>module</option><option>store</option></select></div>
                <div class="form-group col-md-2"><label>Scope ID</label><input class="form-control" name="scope_id" type="number" min="0" value="0"></div>
                <div class="form-group col-md-2"><label>Country ID</label><input class="form-control" name="country_id" type="number" min="1"></div>
                <div class="form-group col-md-2"><label>Currency</label><input class="form-control" name="currency_code" maxlength="3" placeholder="AED / BDT"></div>
            </div>
            <div class="form-group"><label>Rule Payload JSON</label><textarea class="form-control" name="rule_payload_json" rows="3" required>{"points_per_currency_unit":100,"minimum_redemption_points":2000,"earn_rate_percent":1}</textarea></div>
            <div class="form-row"><div class="form-group col-md-4"><label>Effective Date</label><input type="datetime-local" class="form-control" name="effective_at" value="{{ now()->format('Y-m-d\\TH:i') }}" required></div><div class="form-group col-md-8"><label>Change Reason</label><input class="form-control" name="change_reason" required></div></div>
            <button class="btn btn-primary">Save Reward Rule Draft</button>
        </form>
        <hr><div class="table-responsive"><table class="table table-sm table-hover"><thead><tr><th>Program</th><th>Scope</th><th>Currency</th><th>Version</th><th>Status</th><th>Governance</th></tr></thead><tbody>
            @forelse($rewardRules as $rule)<tr><td>{{ $rule->program_key }}</td><td>{{ $rule->scope_type }} #{{ $rule->scope_id }}</td><td>{{ $rule->currency_code ?: 'Any' }}</td><td>v{{ $rule->version }}</td><td>{{ strtoupper($rule->status) }}</td><td>@php($next=['draft'=>'submit','submitted'=>'review','reviewed'=>'approve','approved'=>'publish'][$rule->status] ?? null)@if($next)<form method="POST" action="{{ route('admin.business-settings.aleefshop-rewards.reward-rules.action',[$rule->id,$next]) }}">@csrf<input type="hidden" name="reason" value="Reward rule {{ $next }} in development"><button class="btn btn-sm btn-outline-primary">{{ ucfirst($next) }}</button></form>@else<span class="text-muted">Immutable</span>@endif</td></tr>@empty<tr><td colspan="6" class="text-muted text-center">No Reward Rules yet.</td></tr>@endforelse
        </tbody></table></div>
    </div></div>

    <div class="card mb-4"><div class="card-header"><strong>Rank Increment Verification & Approval Queue</strong><span class="badge badge-warning ml-2">Maker · Checker · Approver</span></div><div class="card-body table-responsive"><table class="table table-hover"><thead><tr><th>Subject</th><th>Target Rank</th><th>Evidence Snapshot</th><th>Status</th><th>Action</th></tr></thead><tbody>
        @forelse($rankQueue as $item)<tr><td>{{ $item->subject_type }} #{{ $item->subject_id }}</td><td>{{ $item->rank_key }}</td><td><small>{{ \\Illuminate\\Support\\Str::limit($item->qualification_snapshot,130) }}</small></td><td>{{ strtoupper($item->status) }}</td><td>@if($item->status==='pending_verification')<form method="POST" action="{{ route('admin.business-settings.aleefshop-rewards.ranks.verify',$item->id) }}">@csrf<input type="hidden" name="reason" value="Source metrics verified"><button class="btn btn-sm btn-outline-info">Verify</button></form>@elseif($item->status==='verified')<form method="POST" action="{{ route('admin.business-settings.aleefshop-rewards.ranks.approve',$item->id) }}">@csrf<input type="hidden" name="reason" value="Independent rank approval"><button class="btn btn-sm btn-success">Approve Rank</button></form>@endif</td></tr>@empty<tr><td colspan="5" class="text-center text-muted">No rank requests waiting.</td></tr>@endforelse
    </tbody></table>{{ $rankQueue->links() }}</div></div>

    <div class="row">
        <div class="col-lg-4 mb-4"><div class="card h-100"><div class="card-header"><strong>Referral & Invitation</strong></div><div class="card-body"><div class="h4">{{ number_format($referralStats['total']) }} total</div><div>Pending: {{ $referralStats['pending'] }}</div><div>Qualified: {{ $referralStats['qualified'] }}</div><div>Rejected: {{ $referralStats['rejected'] }}</div><small class="text-muted">Referral code, referrer, invitee, country/currency and source idempotency are separated.</small></div></div></div>
        <div class="col-lg-8 mb-4"><div class="card h-100"><div class="card-header"><strong>Affiliate · Vendor Referral · 10-Level Commission</strong></div><div class="card-body table-responsive"><table class="table table-sm"><thead><tr><th>Type</th><th>Status</th><th>Currency</th><th>Entries</th><th>Total</th></tr></thead><tbody>@forelse($commissionStats as $row)<tr><td>{{ $row->commission_type }}</td><td>{{ $row->status }}</td><td>{{ $row->currency_code }}</td><td>{{ number_format($row->entries) }}</td><td>{{ number_format((float)$row->total,4) }} {{ $row->currency_code }}</td></tr>@empty<tr><td colspan="5" class="text-muted text-center">No commission entries recorded yet.</td></tr>@endforelse</tbody></table><div class="alert alert-warning small mb-0">Ten levels are stored as independent pending beneficiary entries. Commission rates and payouts are not activated until their versioned rule and source-upline adapter are approved.</div></div></div></div>
    </div>
</div>
@endsection
