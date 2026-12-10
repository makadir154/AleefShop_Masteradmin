@extends('store-panel::layouts.app')

@section('content')
<div class="flex-1 overflow-auto p-4 lg:p-6">
    <div class="mx-auto max-w-7xl space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-black tracking-tight text-gray-900">Store Business Features</h1>
                <p class="mt-1 text-sm text-gray-500">Configure only the capabilities included in this Store subscription and permitted by higher-level administration.</p>
            </div>
            <a href="{{ route('store-panel.inventory.branches.index') }}" class="inline-flex h-10 items-center border border-gray-200 bg-white px-4 text-sm font-bold text-gray-700">Branches & Warehouses</a>
            <a href="{{ route('store-panel.store-settings.service-coverage.index') }}" class="inline-flex h-10 items-center border border-indigo-200 bg-indigo-50 px-4 text-sm font-bold text-indigo-800">Service Coverage</a>
        </div>

        <section class="border border-gray-200 bg-white p-4">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-800">{{ $store->store_category ?: 'Business category not set' }}</span>
                <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-bold text-gray-700">{{ strtoupper((string) $store->country_code) }}</span>
                <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-bold text-gray-700">{{ strtoupper((string) $store->currency_code) }}</span>
            </div>
            <h2 class="mt-3 text-xl font-black text-gray-900">{{ $store->name }}</h2>
            <p class="mt-1 text-sm text-gray-500">Global → Country → State / City → Zone → Module → Subscription Plan → Store Preference → Staff Role / User.</p>
        </section>

        @if (session('success'))
            <div class="border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
            <strong>Control rule:</strong> Store Admin can turn off an entitled feature or enable one that is included in the subscription and allowed by every parent policy. Store Admin cannot purchase/unlock paid capabilities, change subscription entitlement status, or re-enable a capability disabled by a higher administrator.
        </section>

        <form method="POST" action="{{ route('store-panel.store-settings.business-features.update') }}" class="space-y-4">
            @csrf
            @method('PUT')
            @php $featureIndex = 0; @endphp

            @foreach ($groups as $group => $features)
                <section class="border border-gray-200 bg-white">
                    <div class="border-b border-gray-200 px-4 py-3">
                        <h2 class="font-black text-gray-900">{{ $group }}</h2>
                    </div>
                    <div>
                        @foreach ($features as $feature)
                            <div class="flex flex-col gap-3 border-b border-gray-100 px-4 py-4 last:border-b-0 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <div class="font-bold text-gray-900">{{ $feature['label'] }}</div>
                                    <p class="mt-1 text-sm text-gray-500">{{ $feature['description'] }}</p>
                                    <code class="mt-1 inline-block text-xs text-gray-500">{{ $feature['key'] }}</code>
                                    @if (!$feature['can_configure'])
                                        <p class="mt-1 text-xs font-semibold text-amber-700">{{ $feature['locked_reason'] }}</p>
                                    @elseif ($feature['store_preference'] === false)
                                        <p class="mt-1 text-xs text-gray-500">Currently turned off by this Store.</p>
                                    @elseif ($feature['store_preference'] === true)
                                        <p class="mt-1 text-xs text-emerald-700">Enabled by this Store.</p>
                                    @else
                                        <p class="mt-1 text-xs text-gray-500">Using the subscription default.</p>
                                    @endif
                                </div>

                                <div class="shrink-0">
                                    @if ($feature['can_configure'])
                                        <input type="hidden" name="features[{{ $featureIndex }}][key]" value="{{ $feature['key'] }}">
                                        <input type="hidden" name="features[{{ $featureIndex }}][enabled]" value="0">
                                        <label class="inline-flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 px-3 py-2">
                                            <input type="checkbox" name="features[{{ $featureIndex }}][enabled]" value="1" class="h-5 w-5 accent-emerald-800" {{ $feature['enabled'] ? 'checked' : '' }}>
                                            <span class="text-sm font-bold text-gray-800">{{ $feature['enabled'] ? 'Enabled' : 'Disabled' }}</span>
                                        </label>
                                        @php $featureIndex++; @endphp
                                    @else
                                        <span class="inline-flex rounded-full bg-gray-100 px-3 py-2 text-xs font-bold text-gray-500">Locked by Plan / Master</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach

            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <label class="block w-full sm:max-w-xl">
                    <span class="mb-1 block text-sm font-bold text-gray-700">Reason / Internal note</span>
                    <input name="reason" maxlength="500" class="h-10 w-full border border-gray-200 px-3 text-sm" placeholder="Optional note for Store audit history">
                </label>
                <button class="inline-flex h-11 items-center justify-center bg-gray-900 px-5 text-sm font-black text-white hover:bg-gray-800" {{ $featureIndex === 0 ? 'disabled' : '' }}>
                    Save Store Feature Preferences
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
