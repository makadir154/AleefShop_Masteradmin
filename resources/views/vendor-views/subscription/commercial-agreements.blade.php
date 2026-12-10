@extends('layouts.vendor.app')
@section('title', 'AleefShop Commercial Agreements')

@section('content')
<div class="content container-fluid">
    <div class="page-header">
        <h1 class="page-header-title">AleefShop Commercial Agreements</h1>
        <p class="text-muted mb-0">Review negotiated Subscription, Order Commission, Platform Fees and Store entitlements.</p>
    </div>

    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="alert alert-info">
        Accepting an agreement records your consent to the exact offered terms. It does not activate billing immediately; Master Admin activation and the effective start date are also required.
    </div>

    @forelse($agreements as $agreement)
        <section class="card mb-3">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
                <div>
                    <strong>{{ $agreement->agreement_name }}</strong>
                    <div class="small text-muted">{{ $agreement->agreement_code }} · Version {{ $agreement->version_no }} · {{ ucfirst($agreement->party_type) }} #{{ $agreement->party_id }}</div>
                </div>
                <span class="badge badge-secondary">{{ strtoupper($agreement->status) }}</span>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-3"><small class="text-muted">Agreement Term</small><div>{{ $agreement->term_value ? $agreement->term_value.' '.$agreement->term_unit : 'No fixed term' }}</div></div>
                    <div class="col-md-3"><small class="text-muted">Billing Interval</small><div>{{ $agreement->billing_interval_value ? $agreement->billing_interval_value.' '.$agreement->billing_interval_unit : 'Not specified' }}</div></div>
                    <div class="col-md-3"><small class="text-muted">Free Practice</small><div>{{ $agreement->trial_duration_value }} {{ $agreement->trial_duration_unit }}</div></div>
                    <div class="col-md-3"><small class="text-muted">Currency</small><div>{{ $agreement->currency_code ?? 'Per charge line' }}</div></div>
                </div>

                <h6>Commercial Charges</h6>
                <div class="table-responsive mb-3">
                    <table class="table table-sm table-bordered">
                        <thead><tr><th>Charge</th><th>Calculation</th><th>Amount</th><th>Basis</th><th>Target</th><th>Free Trial</th></tr></thead>
                        <tbody>
                        @forelse($charges->get($agreement->id, collect()) as $charge)
                            <tr>
                                <td>{{ ucwords(str_replace('_',' ',$charge->charge_key)) }}</td>
                                <td>{{ ucfirst($charge->calculation_type) }}</td>
                                <td>{{ number_format((float)$charge->amount,4) }} {{ $charge->currency_code }}</td>
                                <td>{{ $charge->charge_basis }}</td>
                                <td>{{ $charge->target_type }} #{{ $charge->target_id }}</td>
                                <td>{{ $charge->waive_during_trial ? 'Waived' : 'Payable' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">No separate charge lines.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                <h6>Included / Restricted Entitlements</h6>
                <div class="table-responsive mb-3">
                    <table class="table table-sm table-bordered">
                        <thead><tr><th>Type</th><th>Entitlement</th><th>Access</th><th>Quota</th></tr></thead>
                        <tbody>
                        @forelse($entitlements->get($agreement->id, collect()) as $entitlement)
                            <tr>
                                <td>{{ ucfirst(str_replace('_',' ',$entitlement->entitlement_type)) }}</td>
                                <td>{{ $entitlement->entitlement_key }}</td>
                                <td>{{ $entitlement->is_enabled ? 'Enabled' : 'Not included' }}</td>
                                <td>{{ $entitlement->quantity !== null ? $entitlement->quantity.' '.($entitlement->quantity_unit ?? '') : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">No custom entitlement lines.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                @if($agreement->status === 'offered')
                    <form method="POST" action="{{ route('vendor.subscriptionackage.commercial-agreements.respond', $agreement->id) }}">
                        @csrf
                        <div class="form-group">
                            <label>Optional response note</label>
                            <textarea class="form-control" name="reason" rows="2" maxlength="2000" placeholder="Add any acceptance note or reason for rejecting / requesting changes."></textarea>
                        </div>
                        <div class="d-flex flex-wrap justify-content-end" style="gap:8px">
                            <button class="btn btn-outline-danger" name="decision" value="reject" type="submit" onclick="return confirm('Reject this agreement offer?')">Reject Offer</button>
                            <button class="btn btn-success" name="decision" value="accept" type="submit" onclick="return confirm('I agree to the commercial terms displayed above. Accept this offer?')">Accept Agreement</button>
                        </div>
                    </form>
                @elseif($agreement->status === 'accepted')
                    <div class="alert alert-success mb-0">You accepted this offer. It is waiting for Master Admin activation.</div>
                @elseif($agreement->status === 'active')
                    <div class="alert alert-success mb-0">This agreement is active. Refer to your invoices and statements for billing transactions.</div>
                @elseif($agreement->status === 'rejected')
                    <div class="alert alert-warning mb-0">This offer was rejected. The record is retained for audit history.</div>
                @endif
            </div>
        </section>
    @empty
        <div class="card"><div class="card-body text-center text-muted p-5">No commercial agreement has been offered to your Vendor account yet.</div></div>
    @endforelse
</div>
@endsection
