@extends('layouts.admin.app')

@section('title', 'Customer KYC Review')

@section('content')
<div class="content container-fluid">
    <div class="page-header d-flex flex-wrap justify-content-between align-items-center">
        <div>
            <h1 class="page-header-title">Customer KYC Review</h1>
            <p class="text-muted mb-0">Review customer residence and permanent home country submissions. Only Global Super Admin can verify or return a submission.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="row mb-3">
        @foreach (['pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Needs correction', 'incomplete' => 'Incomplete'] as $key => $label)
            <div class="col-md-3 mb-2">
                <div class="card"><div class="card-body">
                    <small class="text-muted">{{ $label }}</small>
                    <h3 class="mb-0">{{ (int) ($counts[$key] ?? 0) }}</h3>
                </div></div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <h5 class="mb-0">KYC Submissions</h5>
            <form method="GET" class="d-flex align-items-center">
                <select name="status" class="form-control mr-2">
                    <option value="">All statuses</option>
                    @foreach (['pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Needs correction', 'incomplete' => 'Incomplete'] as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn btn-outline-primary" type="submit">Filter</button>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr>
                    <th>Customer</th><th>Mobile country</th><th>Current residence</th><th>Permanent home</th><th>Status</th><th>Submitted</th><th style="min-width:280px">Review action</th>
                </tr></thead>
                <tbody>
                @forelse ($profiles as $profile)
                    <tr>
                        <td>
                            <strong>{{ trim(($profile->user->f_name ?? '').' '.($profile->user->l_name ?? '')) ?: 'Customer #'.$profile->user_id }}</strong><br>
                            <small class="text-muted">{{ $profile->user->email ?? '' }} {{ $profile->user->phone ?? '' }}</small>
                        </td>
                        <td>{{ $profile->mobile_country_iso2 ?: '—' }}</td>
                        <td><strong>{{ $profile->currentCountry->name ?? '—' }}</strong><br><small>{{ $profile->current_address }}</small></td>
                        <td><strong>{{ $profile->homeCountry->name ?? '—' }}</strong><br><small>{{ $profile->permanent_address }}</small></td>
                        <td><span class="badge badge-{{ $profile->status === 'verified' ? 'success' : ($profile->status === 'pending' ? 'warning' : 'secondary') }}">{{ ucfirst($profile->status) }}</span>
                            @if ($profile->review_note)<br><small class="text-muted">{{ $profile->review_note }}</small>@endif
                        </td>
                        <td>{{ optional($profile->submitted_at)->format('Y-m-d H:i') ?: '—' }}</td>
                        <td>
                            @if ($profile->status === 'pending')
                                <form method="POST" action="{{ route('admin.business-settings.customer-kyc.verify', $profile->id) }}" class="mb-2">
                                    @csrf
                                    <input name="review_note" class="form-control form-control-sm mb-1" maxlength="2000" placeholder="Optional verification note">
                                    <button class="btn btn-sm btn-success" type="submit" onclick="return confirm('Verify this customer KYC?')">Verify KYC</button>
                                </form>
                                <form method="POST" action="{{ route('admin.business-settings.customer-kyc.reject', $profile->id) }}">
                                    @csrf
                                    <input name="review_note" required minlength="5" maxlength="2000" class="form-control form-control-sm mb-1" placeholder="Correction reason (required)">
                                    <button class="btn btn-sm btn-outline-danger" type="submit" onclick="return confirm('Return this KYC for correction?')">Request correction</button>
                                </form>
                            @else
                                <span class="text-muted">No action available</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No KYC submissions found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $profiles->links() }}</div>
    </div>
</div>
@endsection
