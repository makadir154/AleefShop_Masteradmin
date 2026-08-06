@extends('layouts.admin.app')

@section('title', translate('messages.react_site_setup'))

@push('css_or_js')

@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col-sm mb-sm-0">
                    <h1 class="page-header-title">{{translate('Website Action Coin Setup')}}</h1>
                </div>
            </div>
        </div>
        <!-- End Page Header -->
        <div class="card">

            <div class="card-body">
                <form action="{{env('APP_MODE')!='demo'?route('admin.business-settings.coin-setup-update'):'javascript:'}}" method="post"
                      enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        @foreach($coinData as $data)
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="react_license_code" class="form-label text-capitalize">{{translate(strtoupper($data['action'].' Coin'))}}</label>
                                <input id="react_license_code" type="text" placeholder="ex: 10" class="form-control h--45px" name="{{$data['action']}}"
                                    value="{{$data['value']}}" required>
                            </div>
                        </div>

                        @endforeach
                    </div>
                    <div class="text-right">
                        <button type="{{env('APP_MODE')!='demo'?'submit':'button'}}"  class="btn btn--primary mb-2 call-demo">{{translate('messages.save')}}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('script_2')

@endpush
