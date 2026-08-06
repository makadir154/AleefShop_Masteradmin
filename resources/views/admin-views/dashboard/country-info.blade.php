<!-- Country Information Widget -->
<div class="card country-info-widget mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="tio-globe mr-2"></i>
            {{ translate('Country Information') }}
        </h5>
        <button class="btn btn-sm btn-outline-primary" onclick="refreshCountryData()">
            <i class="tio-refresh"></i>
            {{ translate('Refresh') }}
        </button>
    </div>
    <div class="card-body" id="countryInfoContent">
        <div class="text-center">
            <div class="spinner-border" role="status">
                <span class="sr-only">Loading...</span>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    loadCountryInfo();
});

function loadCountryInfo() {
    $.ajax({
        url: '{{ route("admin.country.data") }}',
        method: 'GET',
        success: function(data) {
            displayCountryInfo(data);
        },
        error: function() {
            $('#countryInfoContent').html(`
                <div class="alert alert-danger">
                    <i class="tio-warning"></i>
                    {{ translate('Failed to load country information') }}
                </div>
            `);
        }
    });
}

function refreshCountryData() {
    $('#countryInfoContent').html(`
        <div class="text-center">
            <div class="spinner-border" role="status">
                <span class="sr-only">Loading...</span>
            </div>
        </div>
    `);
    loadCountryInfo();
}

function displayCountryInfo(data) {
    const content = `
        <div class="row">
            <div class="col-md-6">
                <div class="d-flex align-items-center mb-3">
                    <img src="${data.country.flag_url}" alt="${data.country.name}" 
                         class="mr-3" style="width: 40px; height: 30px;">
                    <div>
                        <h6 class="mb-0">${data.country.name}</h6>
                        <small class="text-muted">${data.country.iso2} - ${data.country.region}</small>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="d-flex align-items-center mb-3">
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mr-3" 
                         style="width: 40px; height: 40px;">
                        <i class="tio-money"></i>
                    </div>
                    <div>
                        <h6 class="mb-0">${data.currency ? data.currency.currency_code : 'N/A'}</h6>
                        <small class="text-muted">
                            ${data.currency ? data.currency.currency_symbol : 'N/A'} - 
                            Rate: ${data.currency ? data.currency.exchange_rate : 'N/A'}
                        </small>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row mt-3">
            <div class="col-md-12">
                <div class="bg-light p-3 rounded">
                    <div class="row text-center">
                        <div class="col-4">
                            <div class="h4 mb-0 text-primary">${data.store_count || 0}</div>
                            <small class="text-muted">{{ translate('Active Stores') }}</small>
                        </div>
                        <div class="col-4">
                            <div class="h4 mb-0 text-success">${data.currency ? data.currency.currency_code : 'N/A'}</div>
                            <small class="text-muted">{{ translate('Currency') }}</small>
                        </div>
                        <div class="col-4">
                            <div class="h4 mb-0 text-info">${data.country.phone_code ? '+' + data.country.phone_code : 'N/A'}</div>
                            <small class="text-muted">{{ translate('Phone Code') }}</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    $('#countryInfoContent').html(content);
}
</script>

<style>
.country-info-widget .card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

.country-info-widget .bg-light {
    background-color: #f8f9fa !important;
}
</style>