@extends('layouts.vendor.app')
@section('title', 'Order Reward Holds & Settlement')

@section('content')
<div class="content container-fluid">
    <div class="page-header">
        <h1 class="page-header-title">Order Reward Holds & Settlement</h1>
        <p class="text-muted mb-0">Review your Store's Pending Live Order and POS reward settlements.</p>
    </div>
    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if($errors->any()) <div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div> @endif
    <div class="alert alert-info">All commissions and reward/point entries remain Pending during the seven-day review. Your manual hold is recorded with actor, time and reason and notifies the customer through the notification outbox.</div>
    @forelse($settlements as $item)
        <div class="card mb-3">
            <div class="card-header d-flex flex-wrap justify-content-between">
                <strong>{{ strtoupper(str_replace('_',' ',$item->source_type)) }} #{{ $item->source_id }} · {{ $item->source_reference }}</strong>
                <span class="badge badge-{{ $item->status === 'held' ? 'warning' : ($item->status === 'released' ? 'success' : 'secondary') }}">{{ strtoupper($item->status) }}</span>
            </div>
            <div class="card-body">
                <div class="row mb-2">
                    <div class="col-md-4"><small class="text-muted">Completed</small><div>{{ $item->completed_at ?: 'Waiting for full payment' }}</div></div>
                    <div class="col-md-4"><small class="text-muted">Eligible At</small><div>{{ $item->eligible_at ?: 'Not started' }}</div></div>
                    <div class="col-md-4"><small class="text-muted">Currency</small><div>{{ $item->currency_code ?: '—' }}</div></div>
                </div>
                <h6>Pending Reward Ledger</h6>
                <div class="table-responsive"><table class="table table-sm table-bordered">
                    <thead><tr><th>Type</th><th>Beneficiary</th><th>Points</th><th>Amount</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse($entries->get($item->id,collect()) as $entry)
                        <tr><td>{{ ucwords(str_replace('_',' ',$entry->reward_key)) }}</td><td>{{ $entry->beneficiary_type ?: '—' }} #{{ $entry->beneficiary_id ?: '—' }}</td><td>{{ number_format((float)$entry->points,3) }}</td><td>{{ number_format((float)$entry->amount,2) }} {{ $entry->currency_code }}</td><td>{{ strtoupper($entry->status) }}</td></tr>
                    @empty <tr><td colspan="5" class="text-muted">No individual entries recorded for this source yet.</td></tr> @endforelse
                    </tbody>
                </table></div>
                @php($active = $holds->get($item->id,collect()))
                @forelse($active as $hold)
                    <div class="alert alert-warning py-2"><strong>{{ ucfirst($hold->held_by_type) }} #{{ $hold->held_by_id }}:</strong> {{ $hold->reason }} <small class="d-block">{{ $hold->held_at }}</small></div>
                @empty @endforelse
                @if(!in_array($item->status,['released','reversed']))
                    <div class="row">
                        <div class="col-lg-6">
                            <form method="POST" action="{{ route('vendor.order-reward-settlements.hold',[$item->source_type,$item->source_id]) }}">
                                @csrf
                                <label>Place Manual Hold</label>
                                <input name="reason" class="form-control mb-2" minlength="5" maxlength="2000" required placeholder="Order issue / refund / replacement reason">
                                <label class="d-block mb-2"><input type="checkbox" name="notify_customer" value="1" checked> Notify customer</label>
                                <button class="btn btn-warning btn-sm">Hold Settlement</button>
                            </form>
                        </div>
                        @if($active->isNotEmpty())
                        <div class="col-lg-6">
                            <form method="POST" action="{{ route('vendor.order-reward-settlements.release-hold',[$item->source_type,$item->source_id]) }}">
                                @csrf
                                <label>Release Your Hold</label>
                                <input name="reason" class="form-control mb-2" minlength="5" maxlength="2000" required placeholder="Resolution / release reason">
                                <button class="btn btn-outline-success btn-sm">Remove My Hold</button>
                            </form>
                        </div>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('vendor.order-reward-settlements.notify-customer',[$item->source_type,$item->source_id]) }}" class="mt-3">
                        @csrf
                        <label>Send a manual customer notification</label>
                        <textarea name="message" class="form-control mb-2" minlength="5" maxlength="1000" rows="2" required placeholder="Write a clear customer update"></textarea>
                        <button class="btn btn-outline-primary btn-sm">Queue Customer Notification</button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <div class="card"><div class="card-body text-center text-muted">No reward settlements are available for this Store.</div></div>
    @endforelse
    {{ $settlements->links() }}
</div>
@endsection
