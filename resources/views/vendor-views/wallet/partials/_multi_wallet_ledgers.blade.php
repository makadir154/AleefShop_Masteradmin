<div class="card mt-3 border">
    <div class="card-header"><h4 class="mb-0">Vendor Wallet — Separate Ledger Reports</h4></div>
    <div class="card-body">
        <h5>Store Point / Customer Reward Funding Ledger</h5>
        <p class="small text-muted">Status Pending means the point debit/credit is only staged. It does not change stores.coin until the seven-day settlement is released.</p>
        @if($storeCoinLedger && $storeCoinLedger->count())
            <div class="table-responsive mb-3">
                <table class="table table-sm table-bordered table-hover">
                    <thead class="thead-light"><tr><th>Date</th><th>Store</th><th>Action / Sub-Wallet</th><th>Debit (pts)</th><th>Credit (pts)</th><th>Main Balance Snapshot</th><th>Status</th><th>Reference</th></tr></thead>
                    <tbody>
                    @foreach($storeCoinLedger as $entry)
                        @php($payload = is_array($entry->payload) ? $entry->payload : (json_decode((string) $entry->payload, true) ?: []))
                        <tr>
                            <td>{{ $entry->created_at }}</td>
                            <td>{{ $entry->store_name ?: ('Store #' . $entry->store_id) }}</td>
                            <td>{{ ucwords(str_replace('_', ' ', $entry->action)) }}</td>
                            <td>{{ number_format((float) $entry->debit, 3) }}</td>
                            <td>{{ number_format((float) $entry->credit, 3) }}</td>
                            <td>{{ number_format((float) $entry->current_coin, 3) }}</td>
                            <td>@if($entry->effective_status === 'released')<span class="badge badge-success">Released</span>@elseif($entry->effective_status === 'held')<span class="badge badge-warning">Held / Review</span>@else<span class="badge badge-info">Pending — not posted</span>@endif</td>
                            <td>{{ $payload['order_id'] ?? $payload['sale_id'] ?? $payload['reference'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                {{ $storeCoinLedger->links() }}
            </div>
        @else
            <div class="alert alert-light border">No Store Point ledger transactions found.</div>
        @endif

        <hr>
        <h5>Order Commission / Reward Ledger</h5>
        <p class="small text-muted">Amounts and points remain separate. When the settlement is held, the effective status is displayed as Held even if the original ledger row is still pending.</p>
        @if($rewardLedger && $rewardLedger->count())
            <div class="table-responsive mb-3">
                <table class="table table-sm table-bordered table-hover">
                    <thead class="thead-light"><tr><th>Date</th><th>Order / POS Reference</th><th>Store</th><th>Sub-Wallet</th><th>Beneficiary</th><th>Amount / Points</th><th>Status</th><th>Release Eligible</th></tr></thead>
                    <tbody>
                    @foreach($rewardLedger as $entry)
                        @php($effective = in_array($entry->settlement_status, ['held', 'review_required'], true) ? 'held' : $entry->entry_status)
                        <tr>
                            <td>{{ $entry->created_at }}</td>
                            <td>{{ strtoupper($entry->source_type) }} · {{ $entry->source_reference ?: '—' }}</td>
                            <td>{{ $entry->store_name ?: '—' }}</td>
                            <td>{{ ucwords(str_replace('_', ' ', $entry->reward_key)) }}</td>
                            <td>{{ ucwords(str_replace('_', ' ', (string) $entry->beneficiary_type)) }}{{ $entry->beneficiary_id ? ' #' . $entry->beneficiary_id : '' }}</td>
                            <td>@if($entry->entry_kind === 'money'){{ number_format((float) $entry->amount, 4) }} {{ $entry->currency_code }}@else{{ number_format((float) $entry->points, 3) }} pts@endif</td>
                            <td>@if($effective === 'released')<span class="badge badge-success">Released</span>@elseif($effective === 'held')<span class="badge badge-warning">Held / Review</span>@elseif($effective === 'reversed')<span class="badge badge-danger">Reversed</span>@else<span class="badge badge-info">Pending</span>@endif</td>
                            <td>{{ $entry->eligible_at ?: '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                {{ $rewardLedger->links() }}
            </div>
        @else
            <div class="alert alert-light border">No order reward ledger entries found for this Vendor.</div>
        @endif

        <hr>
        <h5>Live Order Financial Settlement Ledger</h5>
        <p class="small text-muted">Vendor earnings and Master Admin commission are displayed separately by the Store's currency. Actual cash wallet posting occurs only after the seven-day settlement succeeds.</p>
        @if($financialSettlementLedger && $financialSettlementLedger->count())
            <div class="table-responsive">
                <table class="table table-sm table-bordered table-hover">
                    <thead class="thead-light"><tr><th>Order</th><th>Store</th><th>Vendor Earnings</th><th>Master Admin Commission</th><th>Rider Earnings</th><th>Status</th><th>Eligible At</th><th>Released At</th></tr></thead>
                    <tbody>
                    @foreach($financialSettlementLedger as $row)
                        <tr>
                            <td>#{{ $row->order_id }}</td>
                            <td>{{ $row->store_name ?: ('Store #' . $row->store_id) }}</td>
                            <td>{{ number_format((float) $row->store_earning_delta, 4) }} {{ $row->currency_code }}</td>
                            <td>{{ number_format((float) $row->admin_commission_delta, 4) }} {{ $row->currency_code }}</td>
                            <td>{{ number_format((float) $row->delivery_man_earning_delta, 4) }} {{ $row->currency_code }}</td>
                            <td>@if($row->effective_status === 'released')<span class="badge badge-success">Released</span>@elseif($row->effective_status === 'held')<span class="badge badge-warning">Held / Review</span>@elseif($row->effective_status === 'reversed')<span class="badge badge-danger">Reversed</span>@else<span class="badge badge-info">Pending</span>@endif</td>
                            <td>{{ $row->eligible_at ?: '—' }}</td>
                            <td>{{ $row->released_at ?: '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                {{ $financialSettlementLedger->links() }}
            </div>
        @else
            <div class="alert alert-light border">No Live Order financial settlement records found for this Vendor.</div>
        @endif
    </div>
</div>
