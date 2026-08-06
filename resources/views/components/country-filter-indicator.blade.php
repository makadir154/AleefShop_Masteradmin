@php
    $selectedCountry = session('selected_country', 'all');
    $isFiltered = $selectedCountry !== 'all';
    $countryName = \App\Services\CountryFilterService::getSelectedCountryName();
    $country = \App\Services\CountryFilterService::getSelectedCountryModel();
@endphp

@if($isFiltered && $country)
<div class="alert alert-soft-info alert-dismissible fade show mb-3" role="alert">
    <div class="d-flex align-items-center">
        <img src="{{ $country->flag_url }}" alt="{{ $country->name }}" style="width: 24px; height: 18px; margin-right: 10px;">
        <div class="flex-grow-1">
            <strong><i class="tio-filter-list"></i> {{ translate('Country Filter Active') }}:</strong>
            {{ translate('Showing data for') }} <strong>{{ $countryName }}</strong>
        </div>
        <a href="javascript:void(0)" onclick="selectCountry('all', 'All Countries', '{{ public_asset('public/assets/admin/img/all.png') }}')" 
           class="btn btn-sm btn-soft-secondary">
            <i class="tio-clear"></i> {{ translate('Show All Countries') }}
        </a>
    </div>
</div>
@endif
