@extends('layouts.admin.app')

@section('title',translate('messages.user_coin_report'))

@push('css_or_js')

@endpush

@section('content')

    @php
        $from = session('from_date');
        $to = session('to_date');
    @endphp
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title">
                <span class="page-header-icon">
                    <img src="{{public_asset('assets/admin/img/report.png')}}" class="w--22" alt="">
                </span>
                <span>
                    {{translate('messages.user_coin_report')}}
                    @if (isset($filter) && $filter != 'all_time')
                    <span class="mb-0 h6 badge badge-soft-success ml-2"
                        id="itemCount">( {{ session('from_date') }} - {{ session('to_date') }} )</span>
                        @endif
                </span>
            </h1>
        </div>
        <!-- End Page Header -->

        <div class="card mb-20">
            <div class="card-body">
                <h4 class="">{{translate('Search Data')}}</h4>
                <form action="{{route('admin.transactions.report.set-date')}}" method="post">
                    @csrf
                <div class="row g-3">

                    <div class="col-sm-6 col-md-3">
                        <select name="user_id" data-placeholder="{{translate('messages.select_user')}}" class="js-data-example-ajax form-control set-filter" data-url="{{ url()->full() }}" data-filter="user_id" >
                            @if(isset($user))
                            <option value="{{$user->id}}" selected>{{$user->full_name}}</option>
                            @else
                            <option value="all" selected>{{translate('messages.all_users')}}</option>
                            @endif
                        </select>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <select class="form-control set-filter" data-url="{{ url()->full() }}" data-filter="filter"  name="filter">
                            <option value="all_time" {{ isset($filter) && $filter == "all_time" ? 'selected' : '' }}>{{ translate('messages.All Time') }}</option>
                            <option value="this_year" {{ isset($filter) && $filter == "this_year" ? 'selected' : '' }}>{{ translate('messages.This Year') }}</option>
                            <option value="previous_year" {{ isset($filter) && $filter == "previous_year" ? 'selected' : '' }}>{{ translate('messages.Previous Year') }}</option>
                            <option value="this_month" {{ isset($filter) && $filter == "this_month" ? 'selected' : '' }}>{{ translate('messages.This Month') }}</option>
                            <option value="this_week" {{ isset($filter) && $filter == "this_week" ? 'selected' : '' }}>{{ translate('messages.This Week') }}</option>
                            <option value="custom" {{ isset($filter) && $filter == 'custom' ? 'selected' : '' }}>
                                {{ translate('messages.Custom') }}</option>
                        </select>
                    </div>
                    @if (isset($filter) && $filter == 'custom')
                    <div class="col-sm-6 col-md-3">

                            <input type="date" name="from" id="from_date" class="form-control" placeholder="{{ translate('Start Date') }}" {{session()->has('from_date')?'value='.session('from_date'):''}} required>

                    </div>
                    <div class="col-sm-6 col-md-3">

                            <input type="date" name="to" id="to_date" class="form-control" placeholder="{{ translate('End Date') }}" {{session()->has('to_date')?'value='.session('to_date'):''}} required>

                    </div>
                    @endif
                    <div class="col-sm-6 col-md-3 ml-auto">
                        <button type="submit" class="btn btn-primary btn-block h--45px">{{translate('Filter')}}</button>
                    </div>
                </div>
            </form>
            </div>
        </div>

        @if(isset($user))
        <div class="row justify-content-center align-items-center">
            <div class="__card-3 rebursement-item">
                <img src="http://localhost:8888/aleef-admin/public/assets/admin/img/report/new/trx1.png" class="icon" alt="report/new">
                <h3 class="title text-008958">{{$user->loyalty_point}}
                </h3>
                <h6 class="subtitle">COIN</h6>
            
        </div>

        <div class="__card-3 rebursement-item ml-2">
            <img src="http://localhost:8888/aleef-admin/public/assets/admin/img/report/new/trx5.png" class="icon" alt="report/new">
            <h3 class="title text-008958">{{$user->pro_account_coin}}
            </h3>
            <h6 class="subtitle">AleefMart Pro Coin</h6>
           
        </div>
    </div>

        
        @endIf
    
        <!-- Card -->
        <div class="row card mt-4">
            <!-- Header -->
            <div class="card-header border-0 py-2">
                <div class="search--button-wrapper">
                    <h3 class="card-title">
                        {{translate('User Coin Report table')}}<span class="badge badge-soft-secondary" id="countItems">{{ $transactions->total() }}</span>
                    </h3>
                    {{-- <form class="search-form">
                    <!-- Search -->
                    <div class="input--group input-group">
                        <input id="datatableSearch" name="search" type="search" class="form-control" placeholder="{{translate('ex_:_search_item_name')}}" value="{{ request()?->search ?? null}}" aria-label="{{translate('messages.search_here')}}">
                        <button type="submit" class="btn btn--secondary"><i class="tio-search"></i></button>
                    </div>
                    <!-- End Search -->
                    </form> --}}
                    @if(request()->get('search'))
                        <button type="reset" class="btn btn--primary ml-2 location-reload-to-base" data-url="{{url()->full()}}">{{translate('messages.reset')}}</button>
                    @endif<!-- Unfold -->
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
                            <a id="export-excel" class="dropdown-item" href="{{route('admin.transactions.report.user-coin-export', ['type'=>'excel',request()->getQueryString()])}}">
                                <img class="avatar avatar-xss avatar-4by3 mr-2"
                                    src="{{ public_asset('assets/admin') }}/svg/components/excel.svg"
                                    alt="Image Description">
                                {{ translate('messages.excel') }}
                            </a>
                            <a id="export-csv" class="dropdown-item" href="{{route('admin.transactions.report.user-coin-export', ['type'=>'csv',request()->getQueryString()])}}">
                                <img class="avatar avatar-xss avatar-4by3 mr-2"
                                    src="{{ public_asset('assets/admin') }}/svg/components/placeholder-csv-format.svg"
                                    alt="Image Description">
                                .{{ translate('messages.csv') }}
                            </a>
                        </div>
                    </div>
                    <!-- End Unfold -->
                </div>
                <!-- End Row -->
            </div>
            <!-- End Header -->

            <!-- Table -->
            <div class="table-responsive datatable-custom" id="table-div">
                <table id="datatable" class="table table-borderless table-thead-bordered table-nowrap card-table"
                    data-hs-datatables-options='{
                        "columnDefs": [{
                            "targets": [],
                            "width": "5%",
                            "orderable": false
                        }],
                        "order": [],
                        "info": {
                        "totalQty": "#datatableWithPaginationInfoTotalQty"
                        },

                        "entries": "#datatableEntries",

                        "isResponsive": false,
                        "isShowPaging": false,
                        "paging":false
                    }'>
                    <thead class="thead-light">
                    <tr>
                        <th>{{translate('sl')}}</th>
                        <th class="w--2">{{translate('messages.user')}}</th>
                        <th class="w--2">{{translate('messages.credit')}}</th>
                        <th>{{translate('messages.debit')}}</th>
                        <th>{{translate('messages.type')}}</th>
                        <th>{{translate('messages.created')}}</th>
                        <th>{{translate('messages.extra_information')}}</th>
                        <th>{{translate('messages.status')}}</th>
                    </tr>
                    </thead>

                    <tbody id="set-rows">

                    @foreach($transactions as $key=>$item)
                        <tr>
                            <td>{{$key+$transactions->firstItem()}}</td>
                            <td>
                                {{ $item->user->full_name }}
                            </td>
                            <td>
                                @if($item->credit > 0)

                                    <span style="color:green;font-weight:bold"> +{{ $item->credit }} </span>
                                @else
                                {{ $item->credit }}
                                @endif
                            </td>
                            <td>
                                @if($item->debit > 0)

                                    <span style="color:red;font-weight:bold"> -{{ $item->debit }} </span>
                                @else
                                {{ $item->debit }}
                                @endif
                               
                            </td>
                            <td>
                                {{ strtoupper($item->transaction_type) }}
                            </td>
                            <td>
                                {{ strtoupper($item->created_at) }}
                            </td>

                            <td>
                                @if($item->payload)
                                <ul class="list-unstyled mb-0">
                                    @foreach($item->payload as $key => $value)
                                        <li class="d-flex justify-content-between">
                                            <small class="text-muted me-2">{{ ucfirst(str_replace('_', ' ', $key)) }}:</small>
                                            <small>{{ $value }}</small>
                                        </li>
                                    @endforeach
                                </ul>
                                @endif
                            </td>
                            <td>
                                {{ $item->status == 0 ? 'HOLD' : 'Done' }}
                            </td>
                            
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if(count($transactions) !== 0)
            <hr>
            @endif
            <div class="page-area">
                {!! $transactions->links() !!}
            </div>
            @if(count($transactions) === 0)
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

@push('script')

@endpush

@push('script_2')

    <script src="{{public_asset('assets/admin')}}/vendor/chart.js/dist/Chart.min.js"></script>
    <script
        src="{{public_asset('assets/admin')}}/vendor/chartjs-chart-matrix/dist/chartjs-chart-matrix.min.js"></script>
    <script src="{{public_asset('assets/admin')}}/js/hs.chartjs-matrix.js"></script>
    <script src="{{ public_asset('assets/admin') }}/js/view-pages/admin-reports.js"></script>
    <script>
        "use strict";
        $(document).on('ready', function () {
            $('.js-data-example-ajax').select2({
                ajax: {
                    url: '{{url('/')}}/admin/pos/customers',
                    data: function (params) {
                        return {
                            q: params.term, // search term
                            // all:true,
                            page: params.page
                        }
                    },
                    processResults: function (data) {
                        return {
                        results: data
                        };
                    },
                    __port: function (params, success, failure) {
                        let $request = $.ajax(params);

                        $request.then(success);
                        $request.fail(failure);

                        return $request;
                    }
                }
            });

        });

        $('#search-form').on('submit', function (e) {
            e.preventDefault();
            let formData = new FormData(this);
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });
            $.post({
                url: '{{route('admin.transactions.report.item-wise-report-search')}}',
                data: formData,
                cache: false,
                contentType: false,
                processData: false,
                beforeSend: function () {
                    $('#loading').show();
                },
                success: function (data) {
                    $('#set-rows').html(data.view);
                    $('#countItems').html(data.count);
                    $('.page-area').hide();
                },
                complete: function () {
                    $('#loading').hide();
                },
            });
        });
    </script>
@endpush
