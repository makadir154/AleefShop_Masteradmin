@extends('layouts.vendor.app')

@section('title', translate('messages.coin_report'))

@push('css_or_js')
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title">
                <span class="page-header-icon">
                    {{-- <img src="{{ asset('public/assets/admin/img/report.png') }}" class="w--22" alt=""> --}}
                </span>
                <span>
                    {{ translate('messages.coin_report') }}
                </span>
            </h1>


        </div>
        <!-- End Page Header -->

        <div class="card mb-20">
            <div class="card-body">
                <h4 class="">{{ translate('Search Data') }}</h4>
                <form method="get">
                    <div class="row g-3">
                        <div class="col-sm-6 col-md-3">
                            <select class="form-control set-filter" name="filter"
                                    data-url="{{ url()->full() }}" data-filter="filter">
                                <option value="all_time" {{ isset($filter) && $filter == 'all_time' ? 'selected' : '' }}>
                                    {{ translate('messages.All Time') }}</option>
                                <option value="this_year" {{ isset($filter) && $filter == 'this_year' ? 'selected' : '' }}>
                                    {{ translate('messages.This Year') }}</option>
                                <option value="previous_year"
                                    {{ isset($filter) && $filter == 'previous_year' ? 'selected' : '' }}>
                                    {{ translate('messages.Previous Year') }}</option>
                                <option value="this_month"
                                    {{ isset($filter) && $filter == 'this_month' ? 'selected' : '' }}>
                                    {{ translate('messages.This Month') }}</option>
                                <option value="this_week" {{ isset($filter) && $filter == 'this_week' ? 'selected' : '' }}>
                                    {{ translate('messages.This Week') }}</option>
                                <option value="custom" {{ isset($filter) && $filter == 'custom' ? 'selected' : '' }}>
                                    {{ translate('messages.Custom') }}</option>
                            </select>
                        </div>
                        @if (isset($filter) && $filter == 'custom')
                            <div class="col-sm-6 col-md-3">
                                <input type="date" name="from" id="from_date" class="form-control"
                                    placeholder="{{ translate('Start Date') }}"
                                    value={{ $from ? $from  : '' }} required>
                            </div>
                            <div class="col-sm-6 col-md-3">
                                <input type="date" name="to" id="to_date" class="form-control"
                                    placeholder="{{ translate('End Date') }}"
                                    value={{ $to ? $to  : '' }}  required>
                            </div>
                        @endif
                        <div class="col-sm-6 col-md-3 ml-auto">
                            <button type="submit"
                                class="btn btn-primary btn-block h--45px">{{ translate('Filter') }}</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <!-- End Stats -->

        <div class="row justify-content-center align-items-center">
            <div class="__card-3 rebursement-item">
                <img src="http://localhost:8888/aleef-admin/public/assets/admin/img/report/new/trx1.png" class="icon" alt="report/new">
                <h3 class="title text-008958">{{$coin}}
                </h3>
                <h6 class="subtitle">CURRENT COIN</h6>
            </div>
            
        </div>
        <!-- Card -->
        <div class="card mt-3">
            <!-- Header -->
            <div class="card-header border-0 py-2">
                <div class="search--button-wrapper">
                    <h3 class="card-title">
                        {{ translate('messages.expense_lists') }} <span
                            class="badge badge-soft-secondary" id="countItems">{{ $transactions->total() }}</span>
                    </h3>
                    {{-- <form  class="search-form">
                        <!-- Search -->
                        <div class="input--group input-group input-group-merge input-group-flush">
                            <input name="search" value="{{ request()->search ?? null }}"   type="search" class="form-control" placeholder="{{ translate('Search by Order ID') }}">
                            <button type="submit" class="btn btn--secondary"><i class="tio-search"></i></button>
                        </div>
                        <!-- End Search -->
                    </form> --}}
                    <!-- Static Export Button -->
                    <div class="hs-unfold ml-3">
                        <a class="js-hs-unfold-invoker btn btn-sm btn-white dropdown-toggle btn export-btn font--sm"
                            href="javascript:;"
                            data-hs-unfold-options="{
                                &quot;target&quot;: &quot;#usersExportDropdown&quot;,
                                &quot;type&quot;: &quot;css-animation&quot;
                            }"
                            data-hs-unfold-target="#usersExportDropdown" data-hs-unfold-invoker="">
                            <i class="tio-download-to mr-1"></i> {{ translate('export') }}
                        </a>

                        <div id="usersExportDropdown"
                            class="hs-unfold-content dropdown-unfold dropdown-menu dropdown-menu-sm-right hs-unfold-content-initialized hs-unfold-css-animation animated hs-unfold-reverse-y hs-unfold-hidden">

                            <span class="dropdown-header">{{ translate('download_options') }}</span>
                            <a id="export-excel" class="dropdown-item" href="{{route('vendor.report.coin-report-export', ['type'=>'excel',request()->getQueryString()])}}">
                                <img class="avatar avatar-xss avatar-4by3 mr-2"
                                    src="{{ asset('public/assets/admin') }}/svg/components/excel.svg"
                                    alt="Image Description">
                                {{ translate('messages.excel') }}
                            </a>
                            <a id="export-csv" class="dropdown-item" href="{{route('vendor.report.coin-report-export', ['type'=>'csv',request()->getQueryString()])}}">
                                <img class="avatar avatar-xss avatar-4by3 mr-2"
                                    src="{{ asset('public/assets/admin') }}/svg/components/placeholder-csv-format.svg"
                                    alt="Image Description">
                                .{{ translate('messages.csv') }}
                            </a>
                        </div>
                    </div>
                    <!-- Static Export Button -->
                </div>
            </div>
            <!-- End Header -->

            <!-- Body -->
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-borderless middle-align __txt-14px">
                        <thead class="thead-light white--space-false">
                            <tr>
                                <th >{{translate('sl')}}</th>
                                <th >{{translate('messages.user')}}</th>
                                <th >{{translate('credit')}}</th>
                                <th >{{ translate('debit') }}</th>
                                <th >{{ translate('action') }}</th>
                                <th >{{ translate('created_at') }}</th>
                                <th >{{ translate('extra_information') }}</th>
                                <th >{{ translate('status') }}</th>
                            </tr>
                        </thead>
                        <tbody id="set-rows">
                            @foreach($transactions as $key=>$item)
                            <tr>
                                <td>{{$key+$transactions->firstItem()}}</td>
                                <td>
                                    {{ $item?->user?->full_name }}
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
                                    {{ strtoupper($item->action) }}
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
                                        @endif
                                    </ul>
                                </td>
                                <td>
                                    {{ $item->status == 0 ? 'HOLD' : 'Done' }}
                                </td>
                                
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <!-- End Table -->


                @if (count($transactions) !== 0)
                    <hr>
                    <div class="page-area">
                        {!! $transactions->withQueryString()->links() !!}
                    </div>
                @endif
                @if (count($transactions) === 0)
                    <div class="empty--data">
                        <img src="{{ asset('/public/assets/admin/svg/illustrations/sorry.svg') }}" alt="public">
                        <h5>
                            {{ translate('no_data_found') }}
                        </h5>
                    </div>
                @endif
            </div>            <!-- End Body -->
        </div>
        <!-- End Card -->
    </div>
@endsection

@push('script')
@endpush

@push('script_2')
    <script src="{{asset('public/assets/admin')}}/js/view-pages/vendor/report.js"></script>
@endpush

