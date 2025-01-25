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
                    <img src="{{ asset('public/assets/admin/img/role.png') }}" class="w--26" alt="">
                </span>
                <span>
                    {{ translate('messages.add_new_supplier') }}
                </span>
            </h1>
        </div>

        <!-- Content Row -->

        <form action="{{ route('vendor.purchase.add-new') }}" method="post" enctype="multipart/form-data" class="js-validate">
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
                            <div class="input-group mb-4">
                                <label class="input-label text-capitalize"
                                for="quantity">{{ translate('messages.items') }}</label>
                                <select required name="item_id" id="item_id" class="form-control js-select2-custom"
                                    title="{{ translate('messages.select_item') }}"
                                        data-url="{{url()->full()}}"
                                        data-filter="item_id">
                                    @foreach ($items as $item)
                                        <option value="{{ $item->id }}">
                                            {{ Str::limit($item->name, 20, '...') }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="input-group mb-4">
                                <label class="input-label text-capitalize"
                                for="quantity">{{ translate('messages.supplier') }}</label>
                                <select required name="supplier_id" id="supplier_id" class="form-control js-select2-custom"
                                    title="{{ translate('messages.select_item') }}"
                                        data-url="{{url()->full()}}"
                                        data-filter="supplier_id">
                                    @foreach ($suppliers as $supplier)
                                        <option value="{{ $supplier->id }}">
                                            {{ Str::limit($supplier->name, 20, '...') }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="input-label text-capitalize"
                                    for="quantity">{{ translate('messages.quantity') }}</label>
                                <input type="number" name="quantity" class="form-control" id="quantity"
                                    value="{{ old('quantity') }}" placeholder="{{ translate('messages.Ex:') }} 23"required
                                    >
                            </div>

                            <div class="form-group">
                                <label class="input-label text-capitalize"
                                    for="unit_cost">{{ translate('messages.unit_cost') }}</label>
                                <input type="number" name="unit_cost" class="form-control" id="unit_cost"
                                    value="{{ old('unit_cost') }}" placeholder="{{ translate('messages.Ex:') }} test@gmail.com"
                                    >
                            </div>

                            <div class="form-group">
                                <label class="input-label text-capitalize"
                                    for="purchase_date">{{ translate('messages.purchase_date') }}</label>
                                <input type="date" name="purchase_date" class="form-control" id="purchase_date"
                                    value="{{ old('purchase_date') }}" placeholder="{{ translate('messages.Ex:') }} 234 "
                                    required
                                    >
                            </div>


                            <div class="form-group">
                                <label class="input-label text-capitalize"
                                    for="note">{{ translate('messages.note') }}</label>
                                <input type="text" name="note" value="{{ old('note') }}" class="form-control"
                                    id="note" placeholder="{{ translate('messages.Ex:') }} ABC">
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
        $(".js-select2-custom").each(function () {
    let select2 = $.HSCore.components.HSSelect2.init($(this));
});
        "use strict";
        $('#reset_btn').click(function() {
            $('#viewer').attr('src', '{{ asset('public/assets/admin/img/160x160/img1.jpg') }}');
        })
        $("#customFileUpload").change(function () {
    readURL(this, 'viewer');
});

    </script>
@endpush
