@extends('layouts.vendor.app')
@section('title', translate('messages.Supplier Add'))
@push('css_or_js')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Heading -->
        <div class="page-header">
            <h1 class="page-header-title">
                <span class="page-header-icon">
                    <img src="{{ public_asset('assets/admin/img/role.png') }}" class="w--26" alt="">
                </span>
                <span>
                    {{ translate('messages.add_new_supplier') }}
                </span>
            </h1>
        </div>

        <!-- Content Row -->

        <form action="{{ route('vendor.supplier.add-new') }}" method="post" enctype="multipart/form-data" class="js-validate">
            @csrf
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title">
                        <span class="card-header-icon"><i class="tio-user"></i></span>
                        <span>{{ translate('messages.general_information') }}</span>
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="input-label text-capitalize"
                                    for="name">{{ translate('messages.name') }}</label>
                                <input type="text" name="name" class="form-control" id="name"
                                    placeholder="{{ translate('messages.Ex:') }} Sakeef Ameer" value="{{ old('name') }}"
                                    required>
                            </div>
                            <div class="form-group">
                                <label class="input-label text-capitalize"
                                    for="email">{{ translate('messages.email') }}</label>
                                <input type="email" name="email" class="form-control" id="email"
                                    value="{{ old('email') }}" placeholder="{{ translate('messages.Ex:') }} test@gmail.com"
                                    >
                            </div>
                            <div class="form-group">
                                <label class="input-label text-capitalize"
                                    for="phone">{{ translate('messages.phone') }}</label>
                                <input type="tel" name="phone" value="{{ old('phone') }}" class="form-control"
                                    id="phone" placeholder="{{ translate('messages.Ex:') }} +88017********">
                            </div>

                                <div class="form-group">
                                <label class="input-label text-capitalize"
                                    for="address">{{ translate('messages.address') }}</label>
                                <input type="text" name="address" value="{{ old('address') }}" class="form-control"
                                    id="address" placeholder="{{ translate('messages.Ex:') }} " >
                            </div>
                        </div>
                    
                      
                        <div class="col-md-12">
                            <div class="btn--container">
                                <button type="reset" id="reset_btn"
                                    class="btn btn--reset">{{ translate('messages.reset') }}</button>
                                <button type="submit"
                                    class="btn btn--primary">{{ translate('messages.submit') }}</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>


@endsection

@push('script_2')
    <script>
        "use strict";
        $('#reset_btn').click(function() {
            $('#viewer').attr('src', '{{ public_asset('assets/admin/img/160x160/img1.jpg') }}');
        })
        $("#customFileUpload").change(function () {
    readURL(this, 'viewer');
});

    </script>
@endpush
