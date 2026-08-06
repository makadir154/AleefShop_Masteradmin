@extends('layouts.admin.app')

@section('title', translate('messages.level_poin_setup'))

@push('css_or_js')

@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col-sm mb-sm-0">
                    <h1 class="page-header-title">{{translate('Level Point Configuration')}}</h1>
                </div>
            </div>
        </div>

        <!-- End Page Header -->
        <div class="card">

            <div class="card-body">
                
                <div class="row">
                        <div class="col-md-6">
                            <form action="{{env('APP_MODE')!='demo'?route('admin.business-settings.level-point-update'):'javascript:'}}" method="post"
                                        enctype="multipart/form-data">
                                        <input hidden name="type" value="shopping" /> 
                                    @csrf
                                <div class="card">
                                    <div class="card-header bg-primary text-white">
                                        <h4>Shopping Level Points</h4>
                                    </div>
                                    <div class="card-body">
                                        @for ($i = 1; $i <= 10; $i++)
                                            <div class="form-group row mb-3">
                                                <label for="shopping_level_{{ $i }}" class="col-sm-4 col-form-label">Level {{ $i }} Points:</label>
                                                <div class="col-sm-8">
                                                    <input 
                                                        type="text" 
                                                        class="form-control" 
                                                        id="shopping_level_{{ $i }}" 
                                                        name="level_{{ $i }}" 
                                                        value="{{ $shoppingLevels['level_'.$i] ?? old('shopping_levels.level_'.$i) }}"
                                                        placeholder="Enter Level {{ $i }} Points"
                                                    >
                                                </div>
                                            </div>
                                        @endfor

                                        <div class="row mt-4">
                                            <div class="col-12 text-center">
                                                <button type="submit" class="btn btn-primary btn-lg">Update Shopping Points</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>

                        <div class="col-md-6">

                            <form action="{{env('APP_MODE')!='demo'?route('admin.business-settings.level-point-update'):'javascript:'}}" method="post"
                                    enctype="multipart/form-data">
                                    <input hidden name="type" value="account_upgrade" /> 
                                    @csrf
                            <div class="card">
                                <div class="card-header bg-success text-white">
                                    <h4>Account Upgrade Level Points</h4>
                                </div>
                                <div class="card-body">
                                    @for ($i = 1; $i <= 10; $i++)
                                        <div class="form-group row mb-3">
                                            <label for="account_level_{{ $i }}" class="col-sm-4 col-form-label">Level {{ $i }} Points:</label>
                                            <div class="col-sm-8">
                                                <input 
                                                    type="text" 
                                                    class="form-control" 
                                                    id="account_level_{{ $i }}" 
                                                    name="level_{{ $i }}" 
                                                    value="{{ $accountLevels['level_'.$i] ?? old('account_levels.level_'.$i) }}"
                                                    placeholder="Enter Level {{ $i }} Points"
                                                >
                                            </div>
                                        </div>
                                    @endfor

                                    <div class="row mt-4">
                                        <div class="col-12 text-center">
                                            <button type="submit" class="btn btn-success btn-lg">Update Account Points</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            </form>
                        </div>
                </div>
                
                </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('script_2')

@endpush
