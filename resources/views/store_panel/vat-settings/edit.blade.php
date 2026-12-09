@extends('store-panel::layouts.app')

@section('content')
<div class="sp-compact-page max-w-[900px] mx-auto">
    <div class="sp-page-head">
        <h1 class="font-black">VAT Configuration</h1>
        <p class="text-gray-500">Store VAT settings operate within the published Country VAT Policy. Final POS VAT is recalculated by Laravel, not trusted from the browser.</p>
    </div>

    @if(session('success'))
        <div class="border bg-green-50 p-2 text-green-700 mb-2">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="border bg-red-50 p-2 text-red-700 mb-2">{{ $errors->first() }}</div>
    @endif

    @php
        $vatEnabled = (bool) old('vat_enabled', $vatProfile['vat_enabled'] ? 1 : 0);
        $vatRate = old('vat_rate', $vatProfile['vat_rate']);
        $vatName = old('vat_name', $vatProfile['vat_name']);
        $vatMode = old('vat_price_mode', $vatProfile['vat_price_mode']);
        $vatRounding = (int) old('vat_rounding', $vatProfile['vat_rounding']);
        $registrationNo = old('vat_registration_no', $vatProfile['vat_registration_no']);
        $rateLocked = (bool) $vatProfile['store_rate_locked'];
        $enabledLocked = (bool) $vatProfile['store_enabled_locked'];
    @endphp

    @if ($countryPolicy)
        <div class="sp-form-panel mb-3">
            <div class="font-black mb-2">Published Country VAT Policy · Version {{ $countryPolicy['version'] }}</div>
            <div class="grid md:grid-cols-3 gap-2 text-sm">
                <div><span class="text-gray-500">Country standard rate</span><div class="font-bold">{{ number_format((float) $countryPolicy['vat_rate'], 3) }}%</div></div>
                <div><span class="text-gray-500">Country policy</span><div class="font-bold">{{ $countryPolicy['vat_enabled'] ? 'VAT enabled' : 'VAT disabled' }}</div></div>
                <div><span class="text-gray-500">Store eligibility</span><div class="font-bold">{{ $countryPolicy['vat_mandatory'] ? 'Mandatory' : 'Optional' }}</div></div>
                <div><span class="text-gray-500">Store rate override</span><div class="font-bold">{{ $countryPolicy['store_override_allowed'] ? 'Allowed' : 'Locked to Country rate' }}</div></div>
                <div><span class="text-gray-500">Maximum Store rate</span><div class="font-bold">{{ number_format((float) $countryPolicy['store_max_rate'], 3) }}%</div></div>
                <div><span class="text-gray-500">Price mode</span><div class="font-bold">{{ ucfirst($countryPolicy['vat_price_mode']) }}</div></div>
            </div>
            @if (!$countryPolicy['vat_enabled'])
                <p class="mt-2 text-sm font-semibold text-red-700">VAT is disabled for this Country. Store Admin cannot enable it.</p>
            @elseif ($countryPolicy['vat_mandatory'])
                <p class="mt-2 text-sm font-semibold text-amber-700">VAT is mandatory for this Country. Store Admin cannot turn it off.</p>
            @endif
        </div>
    @else
        <div class="border border-amber-300 bg-amber-50 p-3 mb-3 text-sm text-amber-900">
            No published Country VAT policy is configured for this Store yet. Legacy Store VAT settings remain effective until a Country policy is published.
        </div>
    @endif

    <div class="sp-form-panel">
        <form method="POST" action="{{ route('store-panel.vat-settings.update') }}">
            @csrf
            @method('PUT')

            <div class="grid md:grid-cols-2 gap-3">
                <div>
                    <label class="sp-label">VAT Name *</label>
                    @if ($rateLocked)
                        <input type="hidden" name="vat_name" value="{{ $vatName }}">
                    @endif
                    <input name="vat_name" value="{{ $vatName }}" class="sp-input" required maxlength="60" {{ $rateLocked ? 'disabled' : '' }}>
                    @if ($rateLocked)
                        <small class="text-gray-500">Controlled by Country VAT Policy.</small>
                    @endif
                </div>

                <div>
                    <label class="sp-label">VAT / BIN Registration No.</label>
                    <input name="vat_registration_no" value="{{ $registrationNo }}" class="sp-input" maxlength="120"
                        {{ $vatEnabled && $vatProfile['registration_required'] ? 'required' : '' }}>
                    @if ($vatProfile['registration_required'])
                        <small class="text-amber-700">Required by the published Country VAT Policy when VAT is enabled.</small>
                    @endif
                </div>

                <div>
                    <label class="sp-label">VAT Rate (%) *</label>
                    @if ($rateLocked)
                        <input type="hidden" name="vat_rate" value="{{ $vatProfile['vat_rate'] }}">
                    @endif
                    <input type="number" step="0.001" min="{{ $countryPolicy && $countryPolicy['vat_mandatory'] ? $countryPolicy['vat_rate'] : 0 }}" max="100" name="vat_rate"
                        value="{{ $vatRate }}" class="sp-input" required {{ $rateLocked ? 'disabled' : '' }}>
                    @if ($vatProfile['store_override_allowed'] && $countryPolicy)
                        <small class="text-gray-500">Store rate may not exceed {{ number_format((float) $countryPolicy['store_max_rate'], 3) }}%.</small>
                    @elseif ($rateLocked)
                        <small class="text-gray-500">Rate is fixed by the Country VAT Policy.</small>
                    @endif
                </div>

                <div>
                    <label class="sp-label">Price Mode *</label>
                    @if ($rateLocked)
                        <input type="hidden" name="vat_price_mode" value="{{ $vatProfile['vat_price_mode'] }}">
                    @endif
                    <select name="vat_price_mode" class="sp-input" {{ $rateLocked ? 'disabled' : '' }}>
                        <option value="exclusive" {{ $vatMode === 'exclusive' ? 'selected' : '' }}>VAT Exclusive</option>
                        <option value="inclusive" {{ $vatMode === 'inclusive' ? 'selected' : '' }}>VAT Inclusive</option>
                    </select>
                    @if ($rateLocked)
                        <small class="text-gray-500">Price mode is fixed by the Country VAT Policy.</small>
                    @endif
                </div>

                <div>
                    <label class="sp-label">Decimal Rounding</label>
                    @if ($rateLocked)
                        <input type="hidden" name="vat_rounding" value="{{ $vatProfile['vat_rounding'] }}">
                    @endif
                    <select name="vat_rounding" class="sp-input" {{ $rateLocked ? 'disabled' : '' }}>
                        @foreach ([0,1,2,3,4] as $d)
                            <option value="{{ $d }}" {{ $vatRounding === $d ? 'selected' : '' }}>{{ $d }} decimal</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end pb-1">
                    @if ($enabledLocked)
                        <input type="hidden" name="vat_enabled" value="{{ $vatProfile['vat_enabled'] ? 1 : 0 }}">
                    @else
                        <input type="hidden" name="vat_enabled" value="0">
                    @endif
                    <label class="inline-flex items-center gap-2 font-bold">
                        <input type="checkbox" name="{{ $enabledLocked ? 'vat_enabled_display_only' : 'vat_enabled' }}" value="1"
                            {{ $vatEnabled ? 'checked' : '' }} {{ $enabledLocked ? 'disabled' : '' }}>
                        Enable VAT for this Store
                    </label>
                </div>
            </div>

            <div class="mt-3 border p-3 bg-slate-50 text-sm">
                <div><b>Effective VAT:</b> {{ $vatProfile['vat_enabled'] ? number_format((float) $vatProfile['vat_rate'], 3).'%' : 'Disabled' }} · {{ ucfirst($vatProfile['vat_price_mode']) }}</div>
                <div class="text-gray-600 mt-1">
                    {{ $vatProfile['vat_price_mode'] === 'inclusive' ? 'VAT is included in the entered taxable price.' : 'VAT is added to the taxable amount.' }}
                    Final VAT amount is calculated server-side for each POS sale.
                </div>
            </div>

            <div class="flex justify-end mt-3">
                <button class="sp-btn">Save VAT Configuration</button>
            </div>
        </form>
    </div>
</div>
@endsection
