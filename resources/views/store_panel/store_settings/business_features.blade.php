@extends('store-panel::layouts.app')

@section('title', 'Store Business Features')

@push('css_or_js')
<style>
    .store-feature-page .feature-hero{background:linear-gradient(120deg,#073f43,#08766e);border-radius:14px;padding:20px;color:#fff}
    .store-feature-page .feature-card{border:1px solid #e8edef;border-radius:12px;overflow:hidden}
    .store-feature-page .feature-row{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:14px 16px;border-bottom:1px solid #edf0f2}
    .store-feature-page .feature-row:last-child{border-bottom:0}
    .store-feature-page .feature-name{font-weight:700;color:#193f40}
    .store-feature-page .feature-desc{font-size:12px;color:#718084;margin-top:3px}
    .store-feature-page .feature-switch{width:2.2rem;height:1.1rem}
    .store-feature-page .locked-note{font-size:11px;color:#a95729;margin-top:4px}
    .store-feature-page .tag{border-radius:30px;padding:4px 8px;font-size:11px;font-weight:700;background:#edf5f4;color:#165c56}
    @media(max-width:767px){.store-feature-page .feature-row{padding:12px;align-items:flex-start}.store-feature-page .feature-hero{padding:16px}}
</style>
@endpush

@section('content')
<div class="content container-fluid store-feature-page">
    <div class="page-header d-flex flex-wrap justify-content-between align-items-center">
        <div>
            <h1 class="page-header-title">Store Business Features</h1>
            <p class="text-muted mb-0">Choose which subscription-entitled capabilities your Store will use.</p>
        </div>
        <a href="{{ route('store-panel.inventory.branches.index') }}" class="btn btn-outline-secondary mt-2">Branches & Warehouses</a>
    </div>

    <div class="feature-hero mb-3">
        <div class="small text-uppercase">Current Store Workspace</div>
        <h3 class="text-white mb-1">{{ $store->name }}</h3>
        <div class="d-flex flex-wrap align-items-center" style="gap:8px">
            <span class="tag">{{ $store->store_category ?: 'Business Category not set' }}</span>
            <span class="tag">{{ strtoupper((string) $store->country_code) }}</span>
            <span class="tag">{{ strtoupper((string) $store->currency_code) }}</span>
            <span class="small">Module access, subscription and Global/Country/Zone policies are checked on the server.</span>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="alert alert-info">
        <strong>Authority order:</strong> Global → Country → State/City → Zone → Module → Subscription Plan → Store preference → Staff Role/User.
        The Store Admin can turn off a feature or turn on a feature already included in the plan and allowed by all upper policies. The Store cannot add a paid feature to the plan or reopen a capability disabled above.
    </div>

    <form method="POST" action="{{ route('store-panel.store-settings.business-features.update') }}">
        @csrf
        @method('PUT')

        @php $featureIndex = 0; @endphp
        @foreach ($groups as $group => $features)
            <div class="card feature-card mb-3">
                <div class="card-header bg-white"><h5 class="mb-0">{{ $group }}</h5></div>
                <div class="card-body p-0">
                    @foreach ($features as $feature)
                        <div class="feature-row">
                            <div class="flex-grow-1">
                                <div class="feature-name">{{ $feature['label'] }}</div>
                                <div class="feature-desc">{{ $feature['description'] }}</div>
                                <code class="small">{{ $feature['key'] }}</code>
                                @if (!$feature['can_configure'])
                                    <div class="locked-note"><i class="tio-lock"></i> {{ $feature['locked_reason'] }}</div>
                                @else
                                    <div class="text-muted small mt-1">
                                        @if ($feature['store_preference'] === false)
                                            Disabled by this Store
                                        @elseif ($feature['store_preference'] === true)
                                            Enabled by this Store
                                        @else
                                            Inherited from subscription default
                                        @endif
                                    </div>
                                @endif
                            </div>
                            <div class="text-nowrap">
                                @if ($feature['can_configure'])
                                    <input type="hidden" name="features[{{ $featureIndex }}][key]" value="{{ $feature['key'] }}">
                                    <input type="hidden" name="features[{{ $featureIndex }}][enabled]" value="0">
                                    <label class="mb-0 d-inline-flex align-items-center">
                                        <input class="feature-switch" type="checkbox" role="switch" name="features[{{ $featureIndex }}][enabled]" value="1" {{ $feature['enabled'] ? 'checked' : '' }}>
                                        <span class="ml-2 small font-weight-bold">{{ $feature['enabled'] ? 'Enabled' : 'Disabled' }}</span>
                                    </label>
                                    @php $featureIndex++; @endphp
                                @else
                                    <span class="badge badge-secondary">Locked</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach

        <div class="form-group">
            <label for="reason">Reason / Internal note</label>
            <input id="reason" name="reason" class="form-control" maxlength="500" placeholder="Optional note for Store audit history">
        </div>
        <div class="text-right mb-4">
            @if ($featureIndex > 0)
                <button class="btn btn-primary btn-lg">Save Store Feature Preferences</button>
            @else
                <button class="btn btn-secondary btn-lg" disabled>No plan-entitled features can be configured</button>
            @endif
        </div>
    </form>
</div>
@endsection
