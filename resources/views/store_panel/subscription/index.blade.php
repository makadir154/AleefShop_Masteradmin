@extends('store-panel::layouts.app')

@section('content')
<div class="sp-compact-page max-w-[1500px] mx-auto">
    <div class="sp-page-head flex flex-wrap items-center justify-between gap-2 mb-2">
        <div>
            <h1 class="font-black">Store Subscription</h1>
            <p class="text-gray-500">Choose a plan and submit the request from your Store Panel.</p>
        </div>
    </div>

    @if(session('success'))<div class="border bg-green-50 p-2 text-green-800 mb-2">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="border bg-red-50 p-2 text-red-800 mb-2">{{ $errors->first() }}</div>@endif

    <div class="grid lg:grid-cols-3 gap-2 mb-3">
        <section class="sp-form-panel lg:col-span-2">
            <div class="font-black mb-1">Current Subscription</div>
            <table class="w-full" data-no-sl="1">
                <tbody>
                <tr><th class="text-left">Store</th><td>{{ $store->name }}</td></tr>
                <tr><th class="text-left">Business Model</th><td>{{ ucfirst($store->store_business_model ?? 'commission') }}</td></tr>
                <tr><th class="text-left">Package</th><td>{{ $activeSubscription?->package?->package_name ?? 'No active package' }}</td></tr>
                <tr><th class="text-left">Expiry</th><td>{{ $activeSubscription?->expiry_date ?? '-' }}</td></tr>
                <tr><th class="text-left">Products / Orders</th><td>{{ $activeSubscription?->max_product ?? '-' }} / {{ $activeSubscription?->max_order ?? '-' }}</td></tr>
                </tbody>
            </table>
        </section>
        <section class="sp-form-panel">
            <div class="font-black mb-1">Request Status</div>
            @if($pendingRequest)
                <div class="border bg-amber-50 p-2 mb-2"><b>Pending:</b> {{ ucfirst($pendingRequest->request_type) }} @if($pendingRequest->package) · {{ $pendingRequest->package->package_name }} @endif</div>
                <form method="POST" action="{{ route('store-panel.subscription.request.cancel',$pendingRequest) }}">@csrf @method('DELETE')<button class="sp-btn">Cancel Pending Request</button></form>
            @else
                <div class="text-gray-500">No pending request.</div>
                @if($activeSubscription)
                    <form method="POST" action="{{ route('store-panel.subscription.request') }}" class="mt-2">@csrf<input type="hidden" name="request_type" value="cancel"><button class="sp-btn">Request Cancellation</button></form>
                @endif
            @endif
        </section>
    </div>

    <section class="mb-3">
        <div class="flex items-center justify-between mb-2">
            <div><h2 class="font-black">Subscription Pricing</h2><p class="text-gray-500">Package limits and included services.</p></div>
        </div>
        <div class="grid sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-3">
            @forelse($packages as $package)
                @php
                    $isCurrent = $activeSubscription && (int)$activeSubscription->package_id === (int)$package->id;
                    $features = [
                        ['POS', (bool)$package->pos],
                        ['Mobile App', (bool)$package->mobile_app],
                        ['Chat', (bool)$package->chat],
                        ['Customer Review', (bool)$package->review],
                        ['Self Delivery', (bool)$package->self_delivery],
                    ];
                @endphp
                <article class="sp-package-card {{ $isCurrent ? 'is-current' : '' }}">
                    <div class="sp-package-card__top">
                        <div>
                            <div class="sp-package-name">{{ $package->package_name }}</div>
                            @if($isCurrent)<span class="sp-package-badge">CURRENT PLAN</span>@endif
                        </div>
                        <div class="sp-package-price">{{ \App\StorePanel\Helpers\storeConfigHelper::formatAmount($package->price) }}</div>
                        <div class="text-gray-500">for {{ $package->validity }} days</div>
                    </div>
                    @if($package->text)<div class="sp-package-desc">{{ $package->text }}</div>@endif
                    <div class="sp-package-limits">
                        <div><span>Max Products</span><b>{{ $package->max_product }}</b></div>
                        <div><span>Max Orders</span><b>{{ $package->max_order }}</b></div>
                        <div><span>Validity</span><b>{{ $package->validity }} days</b></div>
                    </div>
                    <div class="sp-package-features">
                        @foreach($features as [$label,$enabled])
                            <div class="{{ $enabled ? 'enabled' : 'disabled' }}"><span>{{ $enabled ? '✓' : '×' }}</span>{{ $label }}</div>
                        @endforeach
                    </div>
                    <form method="POST" action="{{ route('store-panel.subscription.request') }}" class="mt-auto pt-2">
                        @csrf
                        <input type="hidden" name="package_id" value="{{ $package->id }}">
                        <input type="hidden" name="request_type" value="{{ $isCurrent ? 'renew' : ($activeSubscription ? 'change' : 'subscribe') }}">
                        <button class="sp-btn w-full" @disabled($pendingRequest)>{{ $isCurrent ? 'Request Renewal' : ($activeSubscription ? 'Request Plan Change' : 'Request This Plan') }}</button>
                    </form>
                </article>
            @empty
                <div class="sp-form-panel text-gray-500">No active subscription package found.</div>
            @endforelse
        </div>
    </section>

    <section class="sp-table-card">
        <div class="border-b px-2 py-1.5 font-black">Subscription Request History</div>
        <div class="overflow-x-auto"><table class="w-full"><thead><tr><th>SL</th><th>Date</th><th>Request</th><th>Package</th><th>Status</th><th>Note</th><th>Processed</th></tr></thead><tbody>
        @forelse($requests as $r)<tr><td>{{ $loop->iteration }}</td><td>{{ $r->created_at?->format('Y-m-d H:i') }}</td><td>{{ ucfirst($r->request_type) }}</td><td>{{ $r->package?->package_name ?? '-' }}</td><td>{{ ucfirst($r->status) }}</td><td>{{ $r->note ?? '-' }}</td><td>{{ $r->processed_at?->format('Y-m-d H:i') ?? '-' }}</td></tr>@empty<tr><td colspan="7" class="text-center text-gray-500">No subscription request yet.</td></tr>@endforelse
        </tbody></table></div>
    </section>
</div>
@endsection
