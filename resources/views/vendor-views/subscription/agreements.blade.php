@extends('layouts.vendor.app')

@section('title', 'Commercial Agreements')

@section('content')
<div class="content container-fluid">
    <div class="page-header d-flex flex-wrap align-items-center justify-content-between">
        <div>
            <h1 class="page-header-title">Commercial Agreements</h1>
            <p class="text-muted mb-0">Review the terms offered by AleefShop Master Admin for your Vendor account and Stores.</p>
        </div>
        <a href="{{ route('vendor.subscriptionackage.subscriberDetail') }}" class="btn btn-outline-secondary mt-2">Subscription Overview</a>
    </div>

    @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="alert alert-info">
        Subscription charges and per-order commissions are separate. A combined agreement may include both. Accepting an offer confirms only the immutable terms shown in that offer; later changes require a new agreement version and acceptance.
    </div>

    @forelse($agreements as $agreement)
        <article class="card mb-3" style="border-radius:12px;border:1px solid #e7ecef">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
                <div>
                    <strong>{{ $agreement->agreement_name }}</strong>
                    <div class="small text-muted">{{ $agreement->agreement_code }} · Version {{ $agreement->version_no }}</div>
                </div>
                <span class="badge badge-{{ $agreement->status === 'offered' ? 'warning' : ($agreement->status === 'active' ? 'success' : 'secondary') }}">{{ strtoupper($agreement->status) }}</span>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4"><small class="text-muted">Applies to</small><div>{{ $agreement->party_type === 'vendor' ? 'All current & future Stores under your Vendor account' : ($agreement->store_name ?? 'Assigned Store') }}</div></div>
                    <div class="col-md-4"><small class="text-muted">Agreement Term</small><div>{{ $agreement->term_value ? $agreement->term_value.' '.$agreement->term_unit : 'No fixed term' }}</div></div>
                    <div class="col-md-4"><small class="text-muted">Free Practice</small><div>{{ $agreement->trial_duration_value }} {{ $agreement->trial_duration_unit }}</div></div>
                </div>

                <h6 class="font-weight-bold">Commercial Charges</h6>
                @php($chargeRows = $charges->get($agreement->id, collect()))
                @if($chargeRows->isEmpty())
                    <p class="small text-muted">No separate charge lines; the agreement grants entitlements only.</p>
                @else
                    <div class="table-responsive mb-3">
                        <table class="table table-sm table-bordered">
                            <thead class="thead-light"><tr><th>Charge</th><th>Calculation</th><th>Rate / Amount</th><th>Basis</th><th>Trial</th></tr></thead>
                            <tbody>
                            @foreach($chargeRows as $charge)
                                <tr>
                                    <td>{{ ucwords(str_replace('_',' ',$charge->charge_key)) }}</td>
                                    <td>{{ strtoupper($charge->calculation_type) }}</td>
                                    <td>{{ number_format((float)$charge->amount,4) }} {{ $charge->currency_code ?? $agreement->currency_code ?? '' }}</td>
                                    <td>{{ $charge->charge_basis }}</td>
                                    <td>{{ $charge->waive_during_trial ? 'Waived' : 'Payable' }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <h6 class="font-weight-bold mt-3">Modules, Features & Service Access</h6>
                @php($entitlementRows = $entitlements->get($agreement->id, collect()))
                @if($entitlementRows->isEmpty())
                    <p class="small text-muted">No additional entitlement changes.</p>
                @else
                    <div class="row">
                        @foreach($entitlementRows->where('is_enabled',1) as $entitlement)
                            <div class="col-md-6 mb-1"><span class="text-success">✓</span> {{ ucwords(str_replace(['_','.'], ' ', $entitlement->entitlement_key)) }}
                                @if($entitlement->quantity !== null) · {{ rtrim(rtrim(number_format((float)$entitlement->quantity,2), '0'), '.') }} {{ $entitlement->quantity_unit }} @endif
                            </div>
                        @endforeach
                        @if($entitlementRows->where('is_enabled',1)->isEmpty())
                            <div class="col-12 small text-muted">No optional modules/features are enabled in this agreement.</div>
                        @endif
                    </div>
                @endif

                <div class="border-top mt-3 pt-3">
                    @if($agreement->status === 'offered')
                        <div class="alert alert-warning small">Please review every charge, term, free practice condition and enabled/disabled feature carefully before accepting.</div>
                        <div class="d-flex flex-wrap align-items-start justify-content-between">
                            <form method="POST" action="{{ route('vendor.commercial-agreements.respond',$agreement->id) }}" class="mb-2">
                                @csrf
                                <input type="hidden" name="decision" value="accept">
                                <label class="d-block mb-2"><input type="checkbox" name="terms_accepted" value="1" required> I have read and accept this agreement and its commercial terms.</label>
                                <button type="submit" class="btn btn-success">Accept Agreement</button>
                            </form>
                            <form method="POST" action="{{ route('vendor.commercial-agreements.respond',$agreement->id) }}" class="mb-2" onsubmit="return confirm('Reject this commercial offer?')">
                                @csrf
                                <input type="hidden" name="decision" value="reject">
                                <input type="text" class="form-control mb-2" name="reason" maxlength="1000" placeholder="Optional reason for rejection">
                                <button type="submit" class="btn btn-outline-danger">Reject Offer</button>
                            </form>
                        </div>
                    @elseif($agreement->status === 'accepted')
                        <div class="text-info">Accepted. This agreement is scheduled to become active on {{ $agreement->starts_at ? \App\CentralLogics\Helpers::date_format($agreement->starts_at) : 'the effective date' }}. Master Admin will activate or the scheduled activation service will apply it.</div>
                    @elseif($agreement->status === 'active')
                        <div class="text-success font-weight-bold">This agreement is active.</div>
                    @elseif($agreement->status === 'rejected')
                        <div class="text-muted">You rejected this offer. Master Admin may issue a revised offer.</div>
                    @else
                        <div class="text-muted">Agreement status: {{ $agreement->status }}.</div>
                    @endif
                </div>
            </div>
        </article>
    @empty
        <div class="card"><div class="card-body text-center text-muted p-5">No commercial offers have been sent to your Vendor account yet.</div></div>
    @endforelse
</div>
@endsection
