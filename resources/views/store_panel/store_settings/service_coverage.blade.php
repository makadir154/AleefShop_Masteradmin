@extends('store-panel::layouts.app')

@section('content')
<div class="flex-1 overflow-auto p-4 lg:p-6">
    <div class="mx-auto max-w-7xl space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-black tracking-tight text-gray-900">Service Coverage & Order Reach</h1>
                <p class="mt-1 text-sm text-gray-500">Choose where this Store can receive orders. Plan entitlement is controlled by AleefShop Master Admin.</p>
            </div>
            <a href="{{ route('store-panel.store-settings.business-features.index') }}" class="inline-flex h-10 items-center border border-gray-200 bg-white px-4 text-sm font-bold text-gray-700">Business Features</a>
        </div>

        <section class="border border-gray-200 bg-white p-4">
            <div class="flex flex-wrap gap-2 text-xs font-bold">
                <span class="rounded-full bg-gray-100 px-3 py-1 text-gray-700">{{ $store->name }}</span>
                <span class="rounded-full bg-gray-100 px-3 py-1 text-gray-700">{{ strtoupper((string) $store->country_code) }}</span>
                <span class="rounded-full bg-gray-100 px-3 py-1 text-gray-700">Zone #{{ $store->zone_id ?: 'Not assigned' }}</span>
            </div>
            <p class="mt-3 text-sm text-gray-600">The Store may enable more than one mode at the same time. A mode is effective only when the subscription includes it, higher-level policy allows it, and the Store Admin enables it.</p>
        </section>

        @if (session('success'))
            <div class="border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="grid gap-3 md:grid-cols-3">
            @foreach ([
                'zone' => ['Zone-Based', 'Orders within the Store’s assigned Zone polygon.'],
                'nearby' => ['Nearby Zones', 'Cross-Zone local discovery, sorted nearest to farthest.'],
                'global' => ['Global', 'Global product reach; checkout only in explicitly serviceable shipping destinations.'],
            ] as $mode => $copy)
                <article class="border border-gray-200 bg-white p-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-black text-gray-900">{{ $copy[0] }}</h2>
                        <span class="rounded-full px-2 py-1 text-xs font-bold {{ ($entitlements[$mode]['allowed'] ?? false) ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800' }}">
                            {{ ($entitlements[$mode]['allowed'] ?? false) ? 'Plan allowed' : 'Plan locked' }}
                        </span>
                    </div>
                    <p class="mt-2 min-h-12 text-sm text-gray-500">{{ $copy[1] }}</p>
                    <p class="mt-2 text-xs text-gray-500">Capability: <code>commerce.service_mode.{{ $mode }}</code></p>
                    <p class="mt-1 text-xs text-gray-500">Reason: {{ $entitlements[$mode]['reason'] ?? 'unavailable' }}</p>
                </article>
            @endforeach
        </section>

        <section class="border border-indigo-200 bg-indigo-50 p-4">
            <div class="flex items-center gap-2 font-black text-indigo-950">
                <span aria-hidden="true">✦</span> AleefShop Coverage Assistant
            </div>
            <p class="mt-1 text-sm text-indigo-900">Readiness checks use Store GPS, Zone assignment, delivery settings, subscription entitlement and shipping-country configuration. Suggestions are advisory; no service mode is switched on automatically.</p>
            <div class="mt-3 grid gap-3 md:grid-cols-3">
                @foreach ($recommendations as $mode => $recommendation)
                    <div class="border border-indigo-100 bg-white p-3">
                        <div class="flex items-center justify-between gap-2">
                            <strong class="text-sm text-gray-900">{{ ucfirst($mode) }}</strong>
                            <span class="text-xs font-bold {{ $recommendation['effective'] ? 'text-emerald-700' : 'text-gray-500' }}">
                                {{ $recommendation['effective'] ? 'Effective' : 'Needs action' }}
                            </span>
                        </div>
                        <p class="mt-2 text-xs text-gray-600">{{ $recommendation['suggestion'] }}</p>
                        @if (!$recommendation['plan_allowed'])
                            <p class="mt-2 text-xs font-bold text-amber-700">Ask Master Admin to add this service-mode entitlement to your subscription plan.</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        <form method="POST" action="{{ route('store-panel.store-settings.service-coverage.update') }}" class="space-y-4">
            @csrf
            @method('PUT')
            <section class="border border-gray-200 bg-white">
                <div class="border-b border-gray-200 px-4 py-3">
                    <h2 class="font-black text-gray-900">Seller Service Mode Controls</h2>
                    <p class="mt-1 text-xs text-gray-500">Turn on any combination that is included in your plan. Locked modes cannot be enabled here.</p>
                </div>
                <div class="grid gap-0 md:grid-cols-3">
                    @foreach (['zone' => 'Zone', 'nearby' => 'Nearby Zones', 'global' => 'Global'] as $mode => $label)
                        <div class="border-b border-gray-100 p-4 md:border-r">
                            <input type="hidden" name="{{ $mode }}_enabled" value="0">
                            <label class="flex items-center gap-3 font-bold text-gray-900">
                                <input type="checkbox" name="{{ $mode }}_enabled" value="1" class="h-5 w-5 accent-indigo-800"
                                    {{ $settings[$mode.'_enabled'] ? 'checked' : '' }}
                                    {{ !($entitlements[$mode]['allowed'] ?? false) ? 'disabled' : '' }}>
                                Enable {{ $label }} Orders
                            </label>
                            @if (!($entitlements[$mode]['allowed'] ?? false))
                                <p class="mt-2 text-xs text-amber-700">Master Admin must add this capability to the Store plan first.</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="border border-gray-200 bg-white p-4 space-y-4">
                <div>
                    <h2 class="font-black text-gray-900">Nearby Delivery Range</h2>
                    <p class="mt-1 text-sm text-gray-500">Leave blank for no AleefShop radius cap. Actual availability still depends on local delivery / carrier serviceability.</p>
                    <label class="mt-3 block max-w-sm">
                        <span class="mb-1 block text-sm font-bold text-gray-700">Maximum nearby distance (KM)</span>
                        <input type="number" step="0.1" min="0.1" max="20000" name="nearby_radius_km" value="{{ old('nearby_radius_km', $settings['nearby_radius_km']) }}" class="h-11 w-full border border-gray-200 px-3">
                    </label>
                </div>

                <div class="border-t border-gray-100 pt-4">
                    <h2 class="font-black text-gray-900">Global Shipping Coverage</h2>
                    <p class="mt-1 text-sm text-gray-500">Global storefront discovery does not mean every country is automatically deliverable. Configure your shipping provider and supported destination countries.</p>
                    <input type="hidden" name="international_shipping_enabled" value="0">
                    <label class="mt-3 inline-flex items-center gap-3 text-sm font-bold text-gray-800">
                        <input type="checkbox" name="international_shipping_enabled" value="1" class="h-5 w-5 accent-indigo-800" {{ $settings['international_shipping_enabled'] ? 'checked' : '' }}>
                        International shipping is available for this Store
                    </label>
                    <label class="mt-3 block max-w-xl">
                        <span class="mb-1 block text-sm font-bold text-gray-700">Shipping Provider / Carrier Adapter Key</span>
                        <input name="shipping_provider_key" maxlength="120" value="{{ old('shipping_provider_key', $settings['shipping_provider_key']) }}" class="h-11 w-full border border-gray-200 px-3" placeholder="e.g. carrier adapter identifier">
                    </label>
                    <div class="mt-4">
                        <div class="mb-2 text-sm font-bold text-gray-700">Serviceable Destination Countries</div>
                        <div class="grid max-h-64 grid-cols-2 gap-2 overflow-y-auto border border-gray-200 p-3 sm:grid-cols-3 lg:grid-cols-4">
                            @foreach ($countries as $country)
                                <label class="flex items-center gap-2 text-xs text-gray-700">
                                    <input type="checkbox" name="serviceable_countries[]" value="{{ strtoupper($country->iso2) }}" class="h-4 w-4 accent-indigo-800"
                                        {{ in_array(strtoupper($country->iso2), $settings['serviceable_countries'], true) ? 'checked' : '' }}>
                                    <span>{{ $country->name }} ({{ strtoupper($country->iso2) }})</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <label class="block w-full sm:max-w-xl">
                    <span class="mb-1 block text-sm font-bold text-gray-700">Reason / Internal Note</span>
                    <input name="reason" maxlength="500" class="h-10 w-full border border-gray-200 px-3 text-sm" placeholder="Why are you changing service reach?">
                </label>
                <button class="inline-flex h-11 items-center justify-center bg-gray-900 px-5 text-sm font-black text-white hover:bg-gray-800">Save Service Coverage</button>
            </div>
        </form>
    </div>
</div>
@endsection
