<div class="card mt-3 border">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
        <div>
            <h4 class="mb-1">Vendor Multi-Wallet Overview</h4>
            <small class="text-muted">Separate cash, Store Points, order commissions and reward ledgers. Amounts in different currencies and points are never combined.</small>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2"><span class="badge badge-info">Seven-day pending protection</span><a href="{{ route('vendor.order-reward-settlements.index') }}" class="btn btn-sm btn-outline-warning">Order Holds / Review</a></div>
    </div>
    <div class="card-body">
        <div class="alert alert-info mb-3">
            <strong>Pending is not a main-wallet debit or credit.</strong>
            Order-linked points, commissions and incentives remain in their own pending ledger during the seven-day review. The main Store/Vendor balance changes only when the settlement is released.
        </div>

        <h5 class="mb-2">1. Vendor Cash / Earnings Wallet</h5>
        <div class="row g-3 mb-4">
            <div class="col-md-3 col-sm-6"><div class="p-3 rounded border h-100"><small class="text-muted">Withdrawable Cash Balance</small><h4 class="mb-0">{{ \App\CentralLogics\Helpers::format_currency((float) ($wallet->balance ?? 0)) }}</h4><small class="text-muted">Existing StoreWallet balance</small></div></div>
            <div class="col-md-3 col-sm-6"><div class="p-3 rounded border h-100"><small class="text-muted">Total Released Earnings</small><h4 class="mb-0">{{ \App\CentralLogics\Helpers::format_currency((float) ($wallet->total_earning ?? 0)) }}</h4><small class="text-muted">Already posted to Vendor cash wallet</small></div></div>
            <div class="col-md-3 col-sm-6"><div class="p-3 rounded border h-100"><small class="text-muted">Pending Withdrawals</small><h4 class="mb-0">{{ \App\CentralLogics\Helpers::format_currency((float) ($wallet->pending_withdraw ?? 0)) }}</h4><small class="text-muted">Withdrawal requests, not order holds</small></div></div>
            <div class="col-md-3 col-sm-6"><div class="p-3 rounded border h-100"><small class="text-muted">Cash Collected</small><h4 class="mb-0">{{ \App\CentralLogics\Helpers::format_currency((float) ($wallet->collected_cash ?? 0)) }}</h4><small class="text-muted">Existing cash-in-hand reconciliation</small></div></div>
        </div>

        <h5 class="mb-2">2. Store Points Main Wallet & Pending Commitments</h5>
        <div class="row g-3 mb-3">
            <div class="col-md-2 col-sm-6"><div class="p-3 rounded border h-100"><small class="text-muted">Actual Main Store Points</small><h4 class="mb-0">{{ number_format((float) ($storePoints['main_balance'] ?? 0), 3) }} pts</h4><small class="text-muted">Persisted balance; not reduced early</small></div></div>
            <div class="col-md-2 col-sm-6"><div class="p-3 rounded border h-100"><small class="text-muted">Pending Point Debit</small><h4 class="mb-0">{{ number_format((float) ($storePoints['pending_debits'] ?? 0), 3) }} pts</h4><small class="text-muted">Waiting for release</small></div></div>
            <div class="col-md-2 col-sm-6"><div class="p-3 rounded border h-100"><small class="text-muted">Held Point Debit</small><h4 class="mb-0">{{ number_format((float) ($storePoints['held_debits'] ?? 0), 3) }} pts</h4><small class="text-muted">Blocked by active review hold</small></div></div>
            <div class="col-md-2 col-sm-6"><div class="p-3 rounded border h-100"><small class="text-muted">Pending / Held Credits</small><h4 class="mb-0">{{ number_format((float) (($storePoints['pending_credits'] ?? 0) + ($storePoints['held_credits'] ?? 0)), 3) }} pts</h4><small class="text-muted">Not yet in main balance</small></div></div>
            <div class="col-md-2 col-sm-6"><div class="p-3 rounded border h-100"><small class="text-muted">Available After Pending / Hold</small><h4 class="mb-0">{{ number_format((float) ($storePoints['projected_available'] ?? 0), 3) }} pts</h4><small class="text-muted">Display-only projection; DB unchanged</small></div></div>
            <div class="col-md-2 col-sm-6"><div class="p-3 rounded border h-100"><small class="text-muted">Released Point Debits</small><h4 class="mb-0">{{ number_format((float) ($storePoints['released_debits'] ?? 0), 3) }} pts</h4><small class="text-muted">Already posted to main balance</small></div></div>
        </div>
        <div class="small text-muted mb-4">Released Store Point credits: {{ number_format((float) ($storePoints['released_credits'] ?? 0), 3) }} pts · Stores included: {{ $stores->count() }}</div>

        @if(($storeCoinGroups ?? collect())->isNotEmpty())
            <h6 class="mb-2">Store Points — Separate Action / Reward Sub-Ledgers</h6>
            <div class="table-responsive mb-4">
                <table class="table table-sm table-bordered">
                    <thead class="thead-light"><tr><th>Sub-Ledger Action</th><th>Status</th><th>Entries</th><th>Pending / Released Debit</th><th>Pending / Released Credit</th></tr></thead>
                    <tbody>
                    @foreach($storeCoinGroups as $group)
                        <tr>
                            <td>{{ ucwords(str_replace('_', ' ', $group->action)) }}</td>
                            <td>@if($group->effective_status === 'released')<span class="badge badge-success">Released</span>@elseif($group->effective_status === 'held')<span class="badge badge-warning">Held</span>@else<span class="badge badge-info">Pending</span>@endif</td>
                            <td>{{ (int) $group->transaction_count }}</td>
                            <td>{{ number_format((float) $group->debit_total, 3) }} pts</td>
                            <td>{{ number_format((float) $group->credit_total, 3) }} pts</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <h5 class="mb-2">3. Pending Store Earnings & Master Admin Commission — by Currency</h5>
        @if(($pendingFinancialByCurrency ?? collect())->isNotEmpty())
            <div class="table-responsive mb-4">
                <table class="table table-sm table-bordered table-hover">
                    <thead class="thead-light"><tr><th>Currency</th><th>Settlement Status</th><th>Orders</th><th>Pending Vendor Store Earnings</th><th>Pending Master Admin Commission</th><th>Pending Rider Earnings</th></tr></thead>
                    <tbody>
                    @foreach($pendingFinancialByCurrency as $row)
                        <tr>
                            <td><strong>{{ $row->currency_code }}</strong></td>
                            <td>@if($row->effective_status === 'held')<span class="badge badge-warning">Held / Review</span>@else<span class="badge badge-info">Pending</span>@endif</td>
                            <td>{{ (int) $row->order_count }}</td>
                            <td>{{ number_format((float) $row->pending_store_earnings, 4) }} {{ $row->currency_code }}</td>
                            <td>{{ number_format((float) $row->pending_master_admin_commission, 4) }} {{ $row->currency_code }}</td>
                            <td>{{ number_format((float) $row->pending_rider_earnings, 4) }} {{ $row->currency_code }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="alert alert-light border mb-4">No pending Live Order financial settlements are recorded for this Vendor.</div>
        @endif

        <h5 class="mb-2">4. Reward / Commission Sub-Wallet Ledgers</h5>
        @if(($rewardBuckets ?? collect())->isNotEmpty())
            <div class="table-responsive">
                <table class="table table-sm table-bordered table-hover">
                    <thead class="thead-light"><tr><th>Sub-Wallet / Asset</th><th>Beneficiary</th><th>Asset Type</th><th>Currency</th><th>Ledger Status</th><th>Entries</th><th>Pending / Released Amount</th></tr></thead>
                    <tbody>
                    @foreach($rewardBuckets as $bucket)
                        <tr>
                            <td><strong>{{ ucwords(str_replace('_', ' ', $bucket->reward_key)) }}</strong></td>
                            <td>{{ ucwords(str_replace('_', ' ', (string) $bucket->beneficiary_type)) }}</td>
                            <td>{{ $bucket->entry_kind === 'money' ? 'Money / Commission' : 'Points / Incentive' }}</td>
                            <td>{{ $bucket->currency_code ?: ($bucket->entry_kind === 'points' ? 'PTS' : '—') }}</td>
                            <td>
                                @if($bucket->effective_status === 'released') <span class="badge badge-success">Released</span>
                                @elseif($bucket->effective_status === 'held') <span class="badge badge-warning">Held / Review</span>
                                @elseif($bucket->effective_status === 'reversed') <span class="badge badge-danger">Reversed</span>
                                @else <span class="badge badge-info">Pending</span> @endif
                            </td>
                            <td>{{ (int) $bucket->entry_count }}</td>
                            <td>
                                @if($bucket->entry_kind === 'money')
                                    {{ number_format((float) $bucket->amount_total, 4) }} {{ $bucket->currency_code }}
                                @else
                                    {{ number_format((float) $bucket->points_total, 3) }} pts
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="alert alert-light border mb-0">No order-linked reward sub-wallet entries have been recorded for this Vendor yet.</div>
        @endif
    </div>
</div>
