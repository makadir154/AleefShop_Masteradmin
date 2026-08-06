@extends('layouts.admin.app')

@section('title',translate('Store List'))

@push('css_or_js')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        .store-action-buttons {
            gap: 8px !important;
            min-width: 158px;
        }

        .store-action-buttons form:not(.d-none) {
            display: inline-flex;
            margin: 0;
        }

        .store-action-buttons form.d-none {
            display: none !important;
        }

        .store-action-buttons .action-btn {
            display: inline-flex !important;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            padding: 0 !important;
            line-height: 1;
        }

        .store-action-buttons .action-btn svg {
            display: block;
            width: 17px;
            height: 17px;
            fill: none;
            stroke: currentColor;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
            pointer-events: none;
        }

        .store-action-buttons .store-erp-btn:not(:hover) {
            color: #00a67e !important;
            border-color: #00a67e !important;
            background: rgba(0, 166, 126, .06) !important;
        }

        .store-action-buttons .store-erp-btn:hover,
        .store-action-buttons .store-erp-btn:focus {
            color: #fff !important;
            border-color: #00a67e !important;
            background: #00a67e !important;
        }
    </style>
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title">
                <i class="tio-filter-list"></i> {{translate('messages.stores')}} 
                <span class="badge badge-soft-dark ml-2" id="itemCount">{{$stores->total()}}</span>
                @php
                    $selectedCurrency = session('selected_currency', 'AED');
                    $selectedCountry = session('selected_country', 'all');
                @endphp
                @if ($selectedCountry !== 'all')
                    <span class="badge badge-soft-info ml-2">
                        {{translate('Viewing in')}}: {{ $selectedCurrency }}
                    </span>
                @endif
            </h1>
            <div class="page-header-select-wrapper">
            </div>
        </div>
        <!-- End Page Header -->


        <!-- Resturent Card Wrapper -->
        <div class="row g-3 mb-3">
            <div class="col-xl-3 col-sm-6">
                <div class="resturant-card card--bg-1">
                    @php($total_store = \App\Models\Store::whereHas('vendor', function($query){
                        return $query->where('status', 1);
                    })->where('module_id', Config::get('module.current_module_id'))->count())
                    @php($total_store = isset($total_store) ? $total_store : 0)
                    <h4 class="title">{{$total_store}}</h4>
                    <span class="subtitle">{{translate('messages.total_stores')}}</span>
                    <img class="resturant-icon" src="{{public_asset('assets/admin/img/total-store.png')}}" alt="store">
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="resturant-card card--bg-2">
                    @php($active_stores = \App\Models\Store::where(['status'=>1])->where('module_id', Config::get('module.current_module_id'))->count())
                    @php($active_stores = isset($active_stores) ? $active_stores : 0)
                    <h4 class="title">{{$active_stores}}</h4>
                    <span class="subtitle">{{translate('messages.active_stores')}}</span>
                    <img class="resturant-icon" src="{{public_asset('assets/admin/img/active-store.png')}}" alt="store">
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="resturant-card card--bg-3">
                    @php($inactive_stores = \App\Models\Store::whereHas('vendor', function($query){
                        return $query->where('status', 1);
                    })->where(['status'=>0])->where('module_id', Config::get('module.current_module_id'))->count())
                    @php($inactive_stores = isset($inactive_stores) ? $inactive_stores : 0)
                    <h4 class="title">{{$inactive_stores}}</h4>
                    <span class="subtitle">{{translate('messages.inactive_stores')}}</span>
                    <img class="resturant-icon" src="{{public_asset('assets/admin/img/close-store.png')}}" alt="store">
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="resturant-card card--bg-4">
                    @php($data = \App\Models\Store::where('created_at', '>=', now()->subDays(30)->toDateTimeString())->where('module_id', Config::get('module.current_module_id'))->count())
                    <h4 class="title">{{$data}}</h4>
                    <span class="subtitle">{{translate('messages.newly_joined_stores')}}</span>
                    <img class="resturant-icon" src="{{public_asset('assets/admin/img/add-store.png')}}" alt="store">
                </div>
            </div>
        </div>
        <!-- Resturent Card Wrapper -->
        <!-- Transaction Information -->
        <?php
            // Get selected currency for all calculations
            $selectedCurrency = session('selected_currency', 'AED');
            $selectedCountry = session('selected_country', 'all');
            $conversionService = app(\App\Services\CurrencyConversionService::class);
            
            // Calculate total transactions
            $total_transaction = \App\Models\OrderTransaction::where('module_id', Config::get('module.current_module_id'))->count();
            $total_transaction = $total_transaction ?? 0;
            
            // Calculate commission earned from order transactions with currency conversion
            $orderTransactions = \App\Models\OrderTransaction::with('order.store')
                ->where('module_id', Config::get('module.current_module_id'))
                ->notRefunded()
                ->get();
            
            $comission_earned = 0;
            
            foreach ($orderTransactions as $transaction) {
                $originalCurrency = optional(optional($transaction->order)->store)->currency_code ?? 'AED';
                $amount = $transaction->admin_commission ?? 0;
                
                // Convert to selected currency
                if ($originalCurrency === $selectedCurrency) {
                    $comission_earned += $amount;
                } else {
                    try {
                        $converted = $conversionService->convert($amount, $originalCurrency, $selectedCurrency);
                        $comission_earned += $converted;
                    } catch (\Exception $e) {
                        $comission_earned += $amount;
                    }
                }
            }
            
            // Calculate store withdraws with currency conversion
            $withdrawRequests = \App\Models\WithdrawRequest::with('vendor.stores')
                ->where(['approved'=>1])
                ->get();
            
            $store_withdraws = 0;
            
            foreach ($withdrawRequests as $withdraw) {
                $store = optional(optional($withdraw->vendor)->stores)->first();
                $originalCurrency = optional($store)->currency_code ?? 'AED';
                $amount = $withdraw->amount ?? 0;
                
                // Convert to selected currency
                if ($originalCurrency === $selectedCurrency) {
                    $store_withdraws += $amount;
                } else {
                    try {
                        $converted = $conversionService->convert($amount, $originalCurrency, $selectedCurrency);
                        $store_withdraws += $converted;
                    } catch (\Exception $e) {
                        $store_withdraws += $amount;
                    }
                }
            }
        ?>
        <ul class="transaction--information text-uppercase">
            <li class="text--info">
                <i class="tio-document-text-outlined"></i>
                <div>
                    <span>{{translate('messages.total_transactions')}}</span> <strong>{{ $total_transaction }}</strong>
                </div>
            </li>
            <li class="seperator"></li>
            <li class="text--success">
                <i class="tio-checkmark-circle-outlined success--icon"></i>
                <div>
                    <span>{{translate('messages.commission_earned')}}</span> <strong>{{\App\CentralLogics\Helpers::format_currency($comission_earned, $selectedCurrency)}}</strong>
                </div>
            </li>
            <li class="seperator"></li>
            <li class="text--danger">
                <i class="tio-atm"></i>
                <div>
                    <span>{{translate('messages.total_store_withdraws')}}</span> <strong>{{\App\CentralLogics\Helpers::format_currency($store_withdraws, $selectedCurrency)}}</strong>
                </div>
            </li>
        </ul>
        <!-- Transaction Information -->

        <!-- Card -->
        <div class="card">
            <!-- Header -->
            <div class="card-header py-2">
                <div class="search--button-wrapper">
                    <h5 class="card-title">{{translate('messages.stores_list')}}</h5>

                @if(!isset(auth('admin')->user()->zone_id))
                <div class="select-item min--280">
                    <select name="zone_id" class="form-control js-select2-custom set-filter" data-url="{{url()->full()}}" data-filter="zone_id">
                        <option value="" {{!request('zone_id')?'selected':''}}>{{ translate('messages.All_Zones') }}</option>
                        @foreach(\App\Models\Zone::byCountry(session('selected_country'))->orderBy('name')->get() as $z)
                            <option
                                value="{{$z['id']}}" {{isset($zone) && $zone->id == $z['id']?'selected':''}}>
                                {{$z['name']}}
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif
                    <form class="search-form">
                                    <!-- Search -->
                        <div class="input-group input--group">
                            <input id="datatableSearch_" type="search" value="{{ request()?->search ?? null }}" name="search" class="form-control"
                                    placeholder="{{translate('ex_:_Search_Store_Name')}}" aria-label="{{translate('messages.search')}}" >
                            <button type="submit" class="btn btn--secondary"><i class="tio-search"></i></button>

                        </div>
                        <!-- End Search -->
                    </form>
                    @if(request()->get('search'))
                    <button type="reset" class="btn btn--primary ml-2 location-reload-to-base" data-url="{{url()->full()}}">{{translate('messages.reset')}}</button>
                    @endif


                    <!-- Unfold -->
                    <div class="hs-unfold mr-2">
                        <a class="js-hs-unfold-invoker btn btn-sm btn-white dropdown-toggle min-height-40" href="javascript:;"
                            data-hs-unfold-options='{
                                    "target": "#usersExportDropdown",
                                    "type": "css-animation"
                                }'>
                            <i class="tio-download-to mr-1"></i> {{ translate('messages.export') }}
                        </a>

                        <div id="usersExportDropdown"
                            class="hs-unfold-content dropdown-unfold dropdown-menu dropdown-menu-sm-right">

                            <span class="dropdown-header">{{ translate('messages.download_options') }}</span>
                            <a id="export-excel" class="dropdown-item" href="{{route('admin.store.export', ['type'=>'excel',request()->getQueryString()])}}">
                                <img class="avatar avatar-xss avatar-4by3 mr-2"
                                    src="{{ public_asset('assets/admin') }}/svg/components/excel.svg"
                                    alt="Image Description">
                                {{ translate('messages.excel') }}
                            </a>
                            <a id="export-csv" class="dropdown-item" href="{{route('admin.store.export', ['type'=>'csv',request()->getQueryString()])}}">
                                <img class="avatar avatar-xss avatar-4by3 mr-2"
                                    src="{{ public_asset('assets/admin') }}/svg/components/placeholder-csv-format.svg"
                                    alt="Image Description">
                                .{{ translate('messages.csv') }}
                            </a>

                        </div>
                    </div>
                    <!-- End Unfold -->
                </div>
            </div>
            <!-- End Header -->

            <!-- Table -->
            <div class="table-responsive datatable-custom">
                <table id="columnSearchDatatable"
                        class="table table-borderless table-thead-bordered table-nowrap table-align-middle card-table"
                        data-hs-datatables-options='{
                            "order": [],
                            "orderCellsTop": true,
                            "paging":false

                        }'>
                    <thead class="thead-light">
                    <tr>
                        <th class="border-0">{{translate('sl')}}</th>
                        <th class="border-0">{{translate('messages.store_information')}}</th>
                        <th class="border-0">{{translate('messages.owner_information')}}</th>
                        <th class="border-0">{{translate('messages.zone')}}</th>
                        <th class="text-uppercase border-0">{{translate('messages.featured')}}</th>
                        <th class="text-uppercase border-0">{{translate('messages.status')}}</th>
                        <th class="text-center border-0">{{translate('messages.action')}}</th>
                    </tr>
                    </thead>

                    <tbody id="set-rows">
                    @foreach($stores as $key=>$store)
                        <tr>
                            <td>{{$key+$stores->firstItem()}}</td>
                            <td>
                                <div>
                                    <a href="{{route('admin.store.view', $store->id)}}" class="table-rest-info" alt="view store">
                                    <img class="img--60 circle onerror-image" data-onerror-image="{{public_asset('assets/admin/img/160x160/img1.jpg')}}"

                                            src="{{ $store['logo_full_url'] ?? public_asset('assets/admin/img/160x160/img1.jpg') }}"

                                            >
                                        <div class="info"><div title="{{ $store?->name }}" class="text--title">
                                            {{Str::limit($store->name,20,'...')}}
                                            </div>
                                            <div class="font-light">
                                                {{translate('messages.id')}}:{{$store->id}}
                                            </div>
                                        </div>
                                    </a>
                                </div>
                            </td>

                            <td>
                                <span title="{{ $store?->vendor?->f_name.' '.$store?->vendor?->l_name }}" class="d-block font-size-sm text-body">
                                    {{Str::limit($store->vendor->f_name.' '.$store->vendor->l_name,20,'...')}}
                                </span>
                                <div>
                                    <a href="tel:{{ $store['phone'] }}">
                                        {{$store['phone']}}
                                    </a>
                                </div>
                            </td>
                            <td>
                                {{$store->zone?$store->zone->name:translate('messages.zone_deleted')}}
                            </td>
                            <td>
                                <label class="toggle-switch toggle-switch-sm" for="featuredCheckbox{{$store->id}}">
                                    <input type="checkbox" data-url="{{route('admin.store.featured',[$store->id,$store->featured?0:1])}}" class="toggle-switch-input redirect-url" id="featuredCheckbox{{$store->id}}" {{$store->featured?'checked':''}}>
                                    <span class="toggle-switch-label">
                                        <span class="toggle-switch-indicator"></span>
                                    </span>
                                </label>
                            </td>

                            <td>
                                @if(isset($store->vendor->status))
                                    @if($store->vendor->status)
                                    <label class="toggle-switch toggle-switch-sm" for="stocksCheckbox{{$store->id}}">
                                        <input type="checkbox" data-url="{{route('admin.store.status',[$store->id,$store->status?0:1])}}" data-message="{{translate('messages.you_want_to_change_this_store_status')}}" class="toggle-switch-input status_change_alert" id="stocksCheckbox{{$store->id}}" {{$store->status?'checked':''}}>
                                        <span class="toggle-switch-label">
                                            <span class="toggle-switch-indicator"></span>
                                        </span>
                                    </label>
                                    @else
                                    <span class="badge badge-soft-danger">{{translate('messages.denied')}}</span>
                                    @endif
                                @else
                                    <span class="badge badge-soft-danger">{{translate('messages.pending')}}</span>
                                @endif
                            </td>

                            <td>
                                <div class="btn--container justify-content-center store-action-buttons">
                                    <form action="{{ route('admin.store-panel.open', ['store' => $store->id]) }}" method="POST">
                                        @csrf
                                        <button type="submit"
                                                class="btn action-btn btn-outline-success store-erp-btn"
                                                title="{{ translate('Open Store ERP') }}"
                                                aria-label="{{ translate('Open Store ERP') }}">
                                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                                <rect x="3" y="3" width="18" height="18" rx="2"></rect>
                                                <path d="M8 3v18M3 9h18"></path>
                                                <path d="m14 14 3 3m0 0v-3m0 3h-3"></path>
                                            </svg>
                                        </button>
                                    </form>

                                    <a class="btn action-btn btn-outline-warning"
                                       href="{{ route('admin.store.view', $store->id) }}"
                                       title="{{ translate('messages.view') }}"
                                       aria-label="{{ translate('messages.view') }}">
                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                    </a>

                                    <a class="btn action-btn btn-outline-primary"
                                       href="{{ route('admin.store.edit', [$store->id]) }}"
                                       title="{{ translate('messages.edit_store') }}"
                                       aria-label="{{ translate('messages.edit_store') }}">
                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M12 20h9"></path>
                                            <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                                        </svg>
                                    </a>

                                    <a class="btn action-btn btn-outline-danger form-alert"
                                       href="javascript:"
                                       data-id="vendor-{{ $store->id }}"
                                       data-message="{{ translate('You want to remove this store') }}"
                                       title="{{ translate('messages.delete_store') }}"
                                       aria-label="{{ translate('messages.delete_store') }}">
                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M3 6h18"></path>
                                            <path d="M8 6V4h8v2"></path>
                                            <path d="M19 6l-1 14H6L5 6"></path>
                                            <path d="M10 11v5M14 11v5"></path>
                                        </svg>
                                    </a>

                                    <form action="{{ route('admin.store.delete', [$store->id]) }}"
                                          method="POST"
                                          id="vendor-{{ $store->id }}"
                                          class="d-none">
                                        @csrf
                                        @method('delete')
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>

            </div>
                @if(count($stores) !== 0)
                <hr>
                @endif
                <div class="page-area">
                    {!! $stores->withQueryString()->links() !!}
                </div>
                @if(count($stores) === 0)
                <div class="empty--data">
                    <img src="{{public_asset('assets/admin/svg/illustrations/sorry.svg')}}" alt="public">
                    <h5>
                        {{translate('no_data_found')}}
                    </h5>
                </div>
                @endif
            <!-- End Table -->
        </div>
        <!-- End Card -->
    </div>

@endsection

@push('script_2')
    <script>
        "use strict";
        $('.status_change_alert').on('click', function (event) {
            let url = $(this).data('url');
            let message = $(this).data('message');
            status_change_alert(url, message, event)
        })

        function status_change_alert(url, message, e) {
            e.preventDefault();
            Swal.fire({
                title: '{{ translate('Are you sure?') }}' ,
                text: message,
                type: 'warning',
                showCancelButton: true,
                cancelButtonColor: 'default',
                confirmButtonColor: '#FC6A57',
                cancelButtonText: '{{translate('messages.no')}}',
                confirmButtonText: '{{translate('messages.yes')}}',
                reverseButtons: true
            }).then((result) => {
                if (result.value) {
                    location.href=url;
                }
            })
        }
        $(document).on('ready', function () {
            // INITIALIZATION OF DATATABLES
            // =======================================================
            let datatable = $.HSCore.components.HSDatatables.init($('#columnSearchDatatable'));

            $('#column1_search').on('keyup', function () {
                datatable
                    .columns(1)
                    .search(this.value)
                    .draw();
            });

            $('#column2_search').on('keyup', function () {
                datatable
                    .columns(2)
                    .search(this.value)
                    .draw();
            });

            $('#column3_search').on('keyup', function () {
                datatable
                    .columns(3)
                    .search(this.value)
                    .draw();
            });

            $('#column4_search').on('keyup', function () {
                datatable
                    .columns(4)
                    .search(this.value)
                    .draw();
            });


            // INITIALIZATION OF SELECT2
            // =======================================================
            $('.js-select2-custom').each(function () {
                let select2 = $.HSCore.components.HSSelect2.init($(this));
            });
        });

        // Listen for country change event
        $(document).on('countryChanged', function(e, countryCode) {
            updateZoneDropdown(countryCode);
        });

        // Function to update zone dropdown based on selected country
        function updateZoneDropdown(countryCode) {
            const zoneSelect = $('select[name="zone_id"]');
            
            if (!zoneSelect.length) {
                return; // Zone dropdown doesn't exist on this page
            }

            const currentZoneId = zoneSelect.val();
            
            // Show loading state
            zoneSelect.prop('disabled', true);
            
            $.ajax({
                url: '{{ route('admin.zone.get-by-country') }}',
                type: 'GET',
                data: { country_code: countryCode },
                success: function(response) {
                    if (response.success) {
                        // Clear existing options except "All Zones"
                        zoneSelect.find('option:not(:first)').remove();
                        
                        // Add new zone options
                        response.zones.forEach(function(zone) {
                            const option = new Option(zone.name, zone.id, false, false);
                            zoneSelect.append(option);
                        });
                        
                        // Trigger select2 update
                        zoneSelect.trigger('change.select2');
                        
                        // If current zone is not in the new list, reset to "All Zones"
                        const zoneExists = response.zones.some(z => z.id == currentZoneId);
                        if (!zoneExists && currentZoneId) {
                            zoneSelect.val('').trigger('change');
                            
                            // Reload page to apply filter
                            const url = new URL(window.location.href);
                            url.searchParams.delete('zone_id');
                            window.location.href = url.toString();
                        }
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error loading zones:', error);
                    toastr.error('{{ translate('Failed to load zones') }}');
                },
                complete: function() {
                    zoneSelect.prop('disabled', false);
                }
            });
        }

        // Initialize on page load if country is already selected
        $(document).ready(function() {
            const selectedCountry = '{{ session('selected_country', 'all') }}';
            if (selectedCountry && selectedCountry !== 'all') {
                // Zones are already filtered server-side, no need to reload
                console.log('Zones filtered for country:', selectedCountry);
            }
        });
    </script>

@endpush
