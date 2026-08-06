@extends('layouts.admin.app')

@section('title', 'Country Selector Test')

@section('content')
<div class="content container-fluid">
    <div class="page-header">
        <h1 class="page-header-title">Country Selector Test</h1>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5>Available Countries</h5>
                </div>
                <div class="card-body">
                    <div id="countriesList">Loading...</div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5>Current Selection</h5>
                </div>
                <div class="card-body">
                    <div id="currentSelection">Loading...</div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5>Currency Formatting Test</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <strong>Sample Amounts:</strong>
                    </div>
                    <div class="mb-2">
                        <span class="text-muted">100.00:</span> 
                        <strong>{{\App\CentralLogics\Helpers::format_currency_by_country(100.00)}}</strong>
                    </div>
                    <div class="mb-2">
                        <span class="text-muted">1,250.50:</span> 
                        <strong>{{\App\CentralLogics\Helpers::format_currency_by_country(1250.50)}}</strong>
                    </div>
                    <div class="mb-2">
                        <span class="text-muted">15,000.75:</span> 
                        <strong>{{\App\CentralLogics\Helpers::format_currency_by_country(15000.75)}}</strong>
                    </div>
                    <div class="mt-3">
                        <small class="text-muted">
                            Currency Symbol: <strong>{{\App\CentralLogics\Helpers::selected_currency_symbol()}}</strong><br>
                            Selected Currency: <strong>{{session('selected_currency', 'AED')}}</strong><br>
                            Selected Country: <strong>{{session('selected_country', 'AE')}}</strong>
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    loadTestData();
});

function loadTestData() {
    // Load available countries
    $.ajax({
        url: '{{ route("admin.country.list") }}',
        method: 'GET',
        success: function(countries) {
            let html = '<ul class="list-group">';
            countries.forEach(function(country) {
                html += `
                    <li class="list-group-item d-flex align-items-center">
                        <img src="${country.flag_url}" alt="${country.name}" style="width: 30px; height: 20px; margin-right: 10px;">
                        <div>
                            <strong>${country.name}</strong><br>
                            <small>${country.currency_code} - ${country.currency_symbol}</small>
                        </div>
                    </li>
                `;
            });
            html += '</ul>';
            $('#countriesList').html(html);
        },
        error: function() {
            $('#countriesList').html('<div class="alert alert-danger">Failed to load countries</div>');
        }
    });

    // Load current selection
    $.ajax({
        url: '{{ route("admin.country.current") }}',
        method: 'GET',
        success: function(country) {
            if (country) {
                let html = `
                    <div class="d-flex align-items-center">
                        <img src="${country.flag_url}" alt="${country.name}" style="width: 40px; height: 30px; margin-right: 15px;">
                        <div>
                            <h6>${country.name}</h6>
                            <p class="mb-0">${country.currency_code} - ${country.currency_symbol}</p>
                            <small class="text-muted">${country.iso2} | ${country.region}</small>
                        </div>
                    </div>
                `;
                $('#currentSelection').html(html);
            } else {
                $('#currentSelection').html('<div class="alert alert-warning">No country selected</div>');
            }
        },
        error: function() {
            $('#currentSelection').html('<div class="alert alert-danger">Failed to load current country</div>');
        }
    });
}
</script>
@endsection