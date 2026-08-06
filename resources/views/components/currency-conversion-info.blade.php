@php
    use App\Services\CurrencyConversionService;
    
    $selectedCurrency = CurrencyConversionService::getSelectedCurrency();
    $selectedCountry = \App\Services\CountryFilterService::getSelectedCountryModel();
    $isFiltered = \App\Services\CountryFilterService::isFilterActive();
@endphp

@if($isFiltered && $selectedCurrency && $selectedCountry)
<div class="card mb-3">
    <div class="card-body py-2">
        <div class="row align-items-center">
            <div class="col-md-6">
                <div class="d-flex align-items-center">
                    <img src="{{ $selectedCountry->flag_url }}" alt="{{ $selectedCountry->name }}" 
                         style="width: 24px; height: 18px; margin-right: 10px;">
                    <div>
                        <strong>{{ translate('Viewing in') }}: {{ $selectedCountry->name }}</strong>
                        <br>
                        <small class="text-muted">
                            {{ translate('All amounts shown in') }} 
                            <strong>{{ $selectedCurrency->currency_code }}</strong> 
                            ({{ $selectedCurrency->currency_symbol }})
                        </small>
                    </div>
                </div>
            </div>
            <div class="col-md-6 text-md-right">
                <small class="text-muted">
                    <i class="tio-info-outined"></i>
                    {{ translate('Amounts are automatically converted from store currency') }}
                </small>
            </div>
        </div>
    </div>
</div>
@endif
