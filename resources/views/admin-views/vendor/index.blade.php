@extends('layouts.admin.app')

@section('title', translate('messages.add_new_store'))

@php
    $oldNames = (array) old('name', []);
    $oldAddresses = (array) old('address', []);
    $selectedZoneId = (string) old('zone_id', '');
    $latitudeValue = old('latitude', $defaultLocation['lat'] ?? 23.757989);
    $longitudeValue = old('longitude', $defaultLocation['lng'] ?? 90.360587);
    $minimumDeliveryTime = old('minimum_delivery_time', 30);
    $maximumDeliveryTime = old('maximum_delivery_time', 60);
    $deliveryTimeType = old('delivery_time_type', 'min');
    $createDefaultWarehouse = (bool) old('create_default_warehouse', 1);
    $createDefaultCashAccount = (bool) old('create_default_cash_account', 1);
    $selectedModuleId = (int) old('module_id', $currentModule?->id ?? $modules->first()?->id ?? 0);
    $selectedCurrencyCode = strtoupper((string) old('currency_code', $defaultCurrency ?? 'BDT'));
    $selectedModule = $modules->firstWhere('id', $selectedModuleId);
@endphp

@push('css_or_js')
    <style>
        .store-create-page .card {
            border: 1px solid #e5e9ef;
            border-radius: 10px;
            box-shadow: none !important;
        }
        .store-create-page .card-header {
            background: transparent;
            border-bottom: 1px solid #edf0f4;
            padding: 16px 20px;
        }
        .store-create-page .card-body {
            padding: 20px;
        }
        .store-create-page .required-mark {
            color: #e74c3c;
        }
        .store-create-page .module-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            border: 1px solid #d7e8e5;
            border-radius: 8px;
            background: #f3fbf9;
            color: #006a5b;
            font-weight: 600;
        }
        .store-create-page .upload-box {
            display: block;
            position: relative;
            border: 1px dashed #b8c2cc;
            border-radius: 10px;
            padding: 12px;
            text-align: center;
            cursor: pointer;
            min-height: 210px;
            background: #fafbfc;
        }
        .store-create-page .upload-box:hover,
        .store-create-page .upload-box:focus-within {
            border-color: #008b76;
            background: #f7fffd;
        }
        .store-create-page .upload-box img {
            width: 100%;
            height: 145px;
            object-fit: contain;
            border-radius: 7px;
            background: #fff;
        }
        .store-create-page .upload-box input[type="file"] {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }
        .store-create-page .upload-help {
            display: block;
            margin-top: 8px;
            color: #6c757d;
            font-size: 12px;
        }
        .store-create-page #map {
            min-height: 360px;
            border: 1px solid #dfe5eb;
            border-radius: 10px;
            background: #f7f8fa;
        }
        .store-create-page .map-placeholder {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 360px;
            padding: 30px;
            text-align: center;
            color: #6c757d;
        }
        .store-create-page .location-search {
            position: relative;
        }
        .store-create-page .location-search .form-control {
            padding-right: 42px;
        }
        .store-create-page .location-status {
            min-height: 20px;
            font-size: 12px;
        }
        .store-create-page .password-action {
            white-space: nowrap;
        }
        .store-create-page .form-control.is-invalid,
        .store-create-page .custom-select.is-invalid {
            border-color: #ed4c78;
        }
        .store-create-page .save-bar {
            position: sticky;
            bottom: 0;
            z-index: 5;
            padding: 14px 0;
            background: rgba(255, 255, 255, .96);
            border-top: 1px solid #e5e9ef;
        }
        .store-create-page .section-note {
            color: #677788;
            font-size: 13px;
        }
        .store-create-page .setup-option {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 14px;
            border: 1px solid #e5e9ef;
            border-radius: 9px;
            background: #fff;
            cursor: pointer;
            transition: border-color .15s ease, background-color .15s ease;
        }
        .store-create-page .setup-option + .setup-option {
            margin-top: 12px;
        }
        .store-create-page .setup-option:hover {
            border-color: #9fd8cf;
            background: #f8fffd;
        }
        .store-create-page .setup-option .form-check-input {
            position: static;
            margin: 3px 0 0;
            flex: 0 0 auto;
        }
        .store-create-page .setup-option-title {
            display: block;
            color: #1e2022;
            font-weight: 600;
            line-height: 1.35;
        }
        .store-create-page .setup-option-help {
            display: block;
            margin-top: 3px;
            color: #677788;
            font-size: 12px;
            line-height: 1.45;
        }
        .store-create-page .translation-panel {
            border: 1px solid #edf0f4;
            border-radius: 8px;
            padding: 16px;
        }
        @media (max-width: 767.98px) {
            .store-create-page #map,
            .store-create-page .map-placeholder {
                min-height: 280px;
            }
            .store-create-page .save-bar {
                position: static;
            }
        }
    </style>
@endpush

@section('content')
    <div class="content container-fluid store-create-page">
        <div class="page-header d-flex flex-wrap justify-content-between align-items-start gap-2">
            <div>
                <h1 class="page-header-title mb-1">
                    <span class="page-header-icon">
                        <img src="{{ public_asset('assets/admin/img/store.png') }}" class="w--26" alt="">
                    </span>
                    <span>{{ translate('messages.add_new_store') }}</span>
                </h1>
                <p class="mb-0 text-muted">
                    {{ translate('Create the store, owner login, delivery settings, and location in one step.') }}
                </p>
            </div>

            <div class="module-badge">
                <i class="tio-apps"></i>
                <span id="selected-module-badge">{{ $selectedModule?->module_name ?? translate('Choose a module') }}</span>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert" id="validation-summary">
                <div class="d-flex align-items-start">
                    <i class="tio-error-outlined mr-2 mt-1"></i>
                    <div>
                        <strong>{{ translate('Please correct the highlighted fields.') }}</strong>
                        <ul class="mb-0 mt-2 pl-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <form action="{{ route('admin.store.store') }}"
              method="post"
              enctype="multipart/form-data"
              id="vendor_form"
              autocomplete="off">
            @csrf

            <div class="row">
                <div class="col-xl-8">
                    <div class="card mb-3">
                        <div class="card-header">
                            <div>
                                <h4 class="card-title mb-1">
                                    <i class="tio-shop mr-1"></i>
                                    {{ translate('Store Information') }}
                                </h4>
                                <p class="section-note mb-0">
                                    {{ translate('Default language fields are required. Other translations are optional.') }}
                                </p>
                            </div>
                        </div>
                        <div class="card-body">
                            <ul class="nav nav-tabs mb-4" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active language-tab" href="#store-language-default" data-language-panel="default">
                                        {{ translate('Default') }}
                                    </a>
                                </li>
                                @foreach ($languages as $language)
                                    <li class="nav-item">
                                        <a class="nav-link language-tab" href="#store-language-{{ $language }}" data-language-panel="{{ $language }}">
                                            {{ \App\CentralLogics\Helpers::get_language_name($language) }} ({{ strtoupper($language) }})
                                        </a>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="translation-panel language-panel" id="store-language-default" data-language="default">
                                <input type="hidden" name="lang[]" value="default">
                                <div class="form-group">
                                    <label class="input-label" for="default_name">
                                        {{ translate('Store Name') }} <span class="required-mark">*</span>
                                    </label>
                                    <input type="text"
                                           name="name[]"
                                           id="default_name"
                                           class="form-control @error('name.0') is-invalid @enderror"
                                           maxlength="191"
                                           value="{{ $oldNames[0] ?? '' }}"
                                           placeholder="{{ translate('Enter the store name') }}"
                                           required>
                                    @error('name.0')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="form-group mb-0">
                                    <label class="input-label" for="default_address">
                                        {{ translate('Store Address') }} <span class="required-mark">*</span>
                                    </label>
                                    <textarea name="address[]"
                                              id="default_address"
                                              class="form-control @error('address.0') is-invalid @enderror"
                                              rows="3"
                                              maxlength="1000"
                                              placeholder="{{ translate('Enter the complete store address') }}"
                                              required>{{ $oldAddresses[0] ?? '' }}</textarea>
                                    @error('address.0')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            @foreach ($languages as $languageIndex => $language)
                                @php($inputIndex = $languageIndex + 1)
                                <div class="translation-panel language-panel d-none"
                                     id="store-language-{{ $language }}"
                                     data-language="{{ $language }}">
                                    <input type="hidden" name="lang[]" value="{{ $language }}">
                                    <div class="form-group">
                                        <label class="input-label" for="name_{{ $language }}">
                                            {{ translate('Store Name') }} ({{ strtoupper($language) }})
                                        </label>
                                        <input type="text"
                                               name="name[]"
                                               id="name_{{ $language }}"
                                               class="form-control @error('name.' . $inputIndex) is-invalid @enderror"
                                               maxlength="191"
                                               value="{{ $oldNames[$inputIndex] ?? '' }}"
                                               placeholder="{{ translate('Optional translated store name') }}">
                                        @error('name.' . $inputIndex)
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="form-group mb-0">
                                        <label class="input-label" for="address_{{ $language }}">
                                            {{ translate('Store Address') }} ({{ strtoupper($language) }})
                                        </label>
                                        <textarea name="address[]"
                                                  id="address_{{ $language }}"
                                                  class="form-control @error('address.' . $inputIndex) is-invalid @enderror"
                                                  rows="3"
                                                  maxlength="1000"
                                                  placeholder="{{ translate('Optional translated store address') }}">{{ $oldAddresses[$inputIndex] ?? '' }}</textarea>
                                        @error('address.' . $inputIndex)
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">
                            <div>
                                <h4 class="card-title mb-1">
                                    <i class="tio-location-search mr-1"></i>
                                    {{ translate('Zone and Store Location') }}
                                </h4>
                                <p class="section-note mb-0">
                                    {{ translate('Select a zone, then click the map or enter valid coordinates inside that zone.') }}
                                </p>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-lg-4">
                                    <div class="form-group">
                                        <label class="input-label" for="choice_zones">
                                            {{ translate('messages.zone') }} <span class="required-mark">*</span>
                                        </label>
                                        <select name="zone_id"
                                                id="choice_zones"
                                                class="form-control js-select2-custom @error('zone_id') is-invalid @enderror"
                                                data-placeholder="{{ translate('messages.select_zone') }}"
                                                required>
                                            <option value="">{{ translate('messages.select_zone') }}</option>
                                            @foreach ($zones as $zone)
                                                <option value="{{ $zone->id }}" @selected($selectedZoneId === (string) $zone->id)>
                                                    {{ $zone->display_name ?: $zone->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('zone_id')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="form-group">
                                        <label class="input-label" for="latitude">
                                            {{ translate('messages.latitude') }} <span class="required-mark">*</span>
                                        </label>
                                        <input type="number"
                                               step="any"
                                               min="-90"
                                               max="90"
                                               name="latitude"
                                               id="latitude"
                                               class="form-control @error('latitude') is-invalid @enderror"
                                               value="{{ $latitudeValue }}"
                                               required>
                                        @error('latitude')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="form-group">
                                        <label class="input-label" for="longitude">
                                            {{ translate('messages.longitude') }} <span class="required-mark">*</span>
                                        </label>
                                        <input type="number"
                                               step="any"
                                               min="-180"
                                               max="180"
                                               name="longitude"
                                               id="longitude"
                                               class="form-control @error('longitude') is-invalid @enderror"
                                               value="{{ $longitudeValue }}"
                                               required>
                                        @error('longitude')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <button type="button" class="btn btn-outline-primary btn-block" id="use-current-location">
                                        <i class="tio-my-location mr-1"></i>
                                        {{ translate('Use Current Location') }}
                                    </button>
                                    <div class="location-status mt-2" id="location-status"></div>
                                </div>

                                <div class="col-lg-8 mt-3 mt-lg-0">
                                    @if ($mapApiKey !== '')
                                        <div class="location-search mb-2">
                                            <input type="text"
                                                   id="pac-input"
                                                   class="form-control"
                                                   placeholder="{{ translate('Search a location') }}"
                                                   autocomplete="off">
                                        </div>
                                        <div id="map"></div>
                                    @else
                                        <div id="map" class="map-placeholder">
                                            <div>
                                                <i class="tio-warning-outlined font-size-2xl mb-2"></i>
                                                <p class="mb-1 font-weight-bold">{{ translate('Google Map is not configured.') }}</p>
                                                <p class="mb-0">{{ translate('You can still add the store by entering latitude and longitude manually.') }}</p>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">
                            <div>
                                <h4 class="card-title mb-1">
                                    <i class="tio-time mr-1"></i>
                                    {{ translate('Tax and Delivery Time') }}
                                </h4>
                                <p class="section-note mb-0">
                                    {{ translate('Delivery time is shown directly to customers and StorePanel orders.') }}
                                </p>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group mb-md-0">
                                        <label class="input-label" for="tax">
                                            {{ translate('messages.vat/tax') }} (%) <span class="required-mark">*</span>
                                        </label>
                                        <input type="number"
                                               name="tax"
                                               id="tax"
                                               class="form-control @error('tax') is-invalid @enderror"
                                               min="0"
                                               max="100"
                                               step="0.01"
                                               value="{{ old('tax', 0) }}"
                                               required>
                                        @error('tax')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mb-md-0">
                                        <label class="input-label" for="minimum_delivery_time">
                                            {{ translate('Minimum Time') }} <span class="required-mark">*</span>
                                        </label>
                                        <input type="number"
                                               name="minimum_delivery_time"
                                               id="minimum_delivery_time"
                                               class="form-control @error('minimum_delivery_time') is-invalid @enderror"
                                               min="1"
                                               max="10080"
                                               value="{{ $minimumDeliveryTime }}"
                                               required>
                                        @error('minimum_delivery_time')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mb-md-0">
                                        <label class="input-label" for="maximum_delivery_time">
                                            {{ translate('Maximum Time') }} <span class="required-mark">*</span>
                                        </label>
                                        <input type="number"
                                               name="maximum_delivery_time"
                                               id="maximum_delivery_time"
                                               class="form-control @error('maximum_delivery_time') is-invalid @enderror"
                                               min="1"
                                               max="10080"
                                               value="{{ $maximumDeliveryTime }}"
                                               required>
                                        @error('maximum_delivery_time')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mb-0">
                                        <label class="input-label" for="delivery_time_type">
                                            {{ translate('Time Unit') }} <span class="required-mark">*</span>
                                        </label>
                                        <select name="delivery_time_type"
                                                id="delivery_time_type"
                                                class="custom-select @error('delivery_time_type') is-invalid @enderror"
                                                required>
                                            <option value="min" @selected($deliveryTimeType === 'min')>{{ translate('messages.minutes') }}</option>
                                            <option value="hours" @selected($deliveryTimeType === 'hours')>{{ translate('messages.hours') }}</option>
                                            <option value="days" @selected($deliveryTimeType === 'days')>{{ translate('messages.days') }}</option>
                                        </select>
                                        @error('delivery_time_type')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                            <div class="alert alert-soft-info mt-3 mb-0 py-2" id="delivery-preview"></div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-4">
                    <div class="card mb-3">
                        <div class="card-header">
                            <div>
                                <h4 class="card-title mb-1">
                                    <i class="tio-image mr-1"></i>
                                    {{ translate('Store Images') }}
                                </h4>
                                <p class="section-note mb-0">JPG, PNG or WEBP. Maximum 5 MB for logo.</p>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="form-group">
                                <label class="input-label">
                                    {{ translate('Store Logo') }} <span class="required-mark">*</span>
                                    <small class="text-muted">(1:1)</small>
                                </label>
                                <label class="upload-box @error('logo') border-danger @enderror" for="store-logo-input">
                                    <img id="store-logo-preview"
                                         src="{{ public_asset('assets/admin/img/upload-img.png') }}"
                                         data-default-src="{{ public_asset('assets/admin/img/upload-img.png') }}"
                                         alt="{{ translate('Store logo preview') }}">
                                    <strong class="d-block mt-2">{{ translate('Click to upload logo') }}</strong>
                                    <span class="upload-help">{{ translate('Recommended square image') }}</span>
                                    <input type="file"
                                           name="logo"
                                           id="store-logo-input"
                                           accept="image/jpeg,image/png,image/webp"
                                           required>
                                </label>
                                @error('logo')
                                    <div class="text-danger mt-1 small">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group mb-0">
                                <label class="input-label">
                                    {{ translate('Store Cover') }}
                                    <small class="text-muted">(2:1)</small>
                                </label>
                                <label class="upload-box @error('cover_photo') border-danger @enderror" for="store-cover-input">
                                    <img id="store-cover-preview"
                                         src="{{ public_asset('assets/admin/img/upload-img.png') }}"
                                         data-default-src="{{ public_asset('assets/admin/img/upload-img.png') }}"
                                         alt="{{ translate('Store cover preview') }}">
                                    <strong class="d-block mt-2">{{ translate('Click to upload cover') }}</strong>
                                    <span class="upload-help">{{ translate('Optional wide image, maximum 8 MB') }}</span>
                                    <input type="file"
                                           name="cover_photo"
                                           id="store-cover-input"
                                           accept="image/jpeg,image/png,image/webp">
                                </label>
                                @error('cover_photo')
                                    <div class="text-danger mt-1 small">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">
                            <div>
                                <h4 class="card-title mb-1">
                                    <i class="tio-apps mr-1"></i>
                                    {{ translate('Store Module & Currency') }}
                                </h4>
                                <p class="section-note mb-0">
                                    {{ translate('Choose exactly which business module this store will use. The Store Panel will automatically open the matching Grocery, Pharmacy, Restaurant, Ecommerce, Courier or other workflow.') }}
                                </p>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="form-group">
                                <label class="input-label">{{ translate('Store Module') }} <span class="required-mark">*</span></label>
                                <div class="row mx-n1">
                                    @forelse($modules as $moduleOption)
                                        <div class="col-6 px-1 mb-2">
                                            <label class="module-choice w-100 h-100 mb-0 p-2 border rounded" style="cursor:pointer;">
                                                <div class="d-flex align-items-start">
                                                    <input type="radio" name="module_id" value="{{ $moduleOption->id }}" class="mt-1 mr-2 store-module-radio" data-module-name="{{ $moduleOption->module_name }}" @checked($selectedModuleId === (int)$moduleOption->id) required>
                                                    <span>
                                                        <strong class="d-block">{{ $moduleOption->module_name }}</strong>
                                                        <small class="text-muted text-uppercase">{{ $moduleOption->module_type }}</small>
                                                    </span>
                                                </div>
                                            </label>
                                        </div>
                                    @empty
                                        <div class="col-12"><div class="alert alert-danger mb-0">{{ translate('No active modules are available. Create or activate a module first.') }}</div></div>
                                    @endforelse
                                </div>
                                @error('module_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>

                            <div class="form-group mb-0">
                                <label class="input-label" for="store_currency_code">{{ translate('Store Currency') }} <span class="required-mark">*</span></label>
                                <select name="currency_code" id="store_currency_code" class="form-control" required>
                                    @foreach($currencies as $currency)
                                        <option value="{{ $currency->currency_code }}" @selected($selectedCurrencyCode === strtoupper((string)$currency->currency_code))>
                                            {{ $currency->currency_code }} @if($currency->currency_symbol) - {{ $currency->currency_symbol }} @endif {{ $currency->country ? '(' . $currency->country . ')' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted d-block mt-1">{{ translate('All Store Panel prices, POS sales, purchases, accounts and reports use this store currency.') }}</small>
                                @error('currency_code')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">
                            <div>
                                <h4 class="card-title mb-1">
                                    <i class="tio-tune mr-1"></i>
                                    {{ translate('Initial Store Setup') }}
                                </h4>
                                <p class="section-note mb-0">
                                    {{ translate('Create the records normally required before the StorePanel can start selling and purchasing.') }}
                                </p>
                            </div>
                        </div>
                        <div class="card-body">
                            <input type="hidden" name="create_default_warehouse" value="0">
                            <label class="setup-option" for="create_default_warehouse">
                                <input type="checkbox"
                                       class="form-check-input"
                                       name="create_default_warehouse"
                                       id="create_default_warehouse"
                                       value="1"
                                       @checked($createDefaultWarehouse)>
                                <span>
                                    <span class="setup-option-title">
                                        <i class="tio-home-outlined mr-1"></i>
                                        {{ translate('Create Default Warehouse') }}
                                    </span>
                                    <span class="setup-option-help">
                                        {{ translate('Creates an active Main Warehouse and marks it as the default warehouse for this store.') }}
                                    </span>
                                </span>
                            </label>
                            @error('create_default_warehouse')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror

                            <input type="hidden" name="create_default_cash_account" value="0">
                            <label class="setup-option" for="create_default_cash_account">
                                <input type="checkbox"
                                       class="form-check-input"
                                       name="create_default_cash_account"
                                       id="create_default_cash_account"
                                       value="1"
                                       @checked($createDefaultCashAccount)>
                                <span>
                                    <span class="setup-option-title">
                                        <i class="tio-money-vs mr-1"></i>
                                        {{ translate('Create Default Cash Account') }}
                                    </span>
                                    <span class="setup-option-help">
                                        {{ translate('Creates an active primary Cash Account with a zero opening balance for StorePanel transactions.') }}
                                    </span>
                                </span>
                            </label>
                            @error('create_default_cash_account')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror

                            <div class="alert alert-soft-info py-2 px-3 mt-3 mb-0">
                                <small>
                                    {{ translate('Both options are enabled by default. Uncheck an option when you prefer to configure it manually later.') }}
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">
                            <div>
                                <h4 class="card-title mb-1">
                                    <i class="tio-user mr-1"></i>
                                    {{ translate('Owner and Login Information') }}
                                </h4>
                                <p class="section-note mb-0">
                                    {{ translate('These credentials will be used to log in to the store account.') }}
                                </p>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 col-xl-12">
                                    <div class="form-group">
                                        <label class="input-label" for="f_name">
                                            {{ translate('messages.first_name') }} <span class="required-mark">*</span>
                                        </label>
                                        <input type="text"
                                               name="f_name"
                                               id="f_name"
                                               class="form-control @error('f_name') is-invalid @enderror"
                                               maxlength="100"
                                               value="{{ old('f_name') }}"
                                               required>
                                        @error('f_name')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6 col-xl-12">
                                    <div class="form-group">
                                        <label class="input-label" for="l_name">{{ translate('messages.last_name') }}</label>
                                        <input type="text"
                                               name="l_name"
                                               id="l_name"
                                               class="form-control @error('l_name') is-invalid @enderror"
                                               maxlength="100"
                                               value="{{ old('l_name') }}">
                                        @error('l_name')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="input-label" for="phone">
                                    {{ translate('messages.phone') }} <span class="required-mark">*</span>
                                </label>
                                <input type="tel"
                                       name="phone"
                                       id="phone"
                                       class="form-control @error('phone') is-invalid @enderror"
                                       maxlength="20"
                                       value="{{ old('phone') }}"
                                       placeholder="+8801XXXXXXXXX"
                                       required>
                                @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label class="input-label" for="email">
                                    {{ translate('messages.email') }} <span class="required-mark">*</span>
                                </label>
                                <input type="email"
                                       name="email"
                                       id="email"
                                       class="form-control @error('email') is-invalid @enderror"
                                       maxlength="100"
                                       value="{{ old('email') }}"
                                       placeholder="owner@example.com"
                                       required>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="input-label mb-0" for="password">
                                    {{ translate('messages.password') }} <span class="required-mark">*</span>
                                </label>
                                <button type="button" class="btn btn-sm btn-outline-primary password-action" id="generate-password">
                                    <i class="tio-key mr-1"></i>{{ translate('Generate') }}
                                </button>
                            </div>
                            <div class="input-group input-group-merge mb-3">
                                <input type="password"
                                       name="password"
                                       id="password"
                                       class="form-control @error('password') is-invalid @enderror"
                                       minlength="8"
                                       autocomplete="new-password"
                                       required>
                                <div class="input-group-append">
                                    <button type="button" class="input-group-text password-toggle" data-target="password" aria-label="{{ translate('Show password') }}">
                                        <i class="tio-visible-outlined"></i>
                                    </button>
                                </div>
                                @error('password')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label class="input-label" for="password_confirmation">
                                    {{ translate('messages.confirm_password') }} <span class="required-mark">*</span>
                                </label>
                                <div class="input-group input-group-merge">
                                    <input type="password"
                                           name="password_confirmation"
                                           id="password_confirmation"
                                           class="form-control @error('password_confirmation') is-invalid @enderror"
                                           minlength="8"
                                           autocomplete="new-password"
                                           required>
                                    <div class="input-group-append">
                                        <button type="button" class="input-group-text password-toggle" data-target="password_confirmation" aria-label="{{ translate('Show password') }}">
                                            <i class="tio-visible-outlined"></i>
                                        </button>
                                    </div>
                                </div>
                                @error('password_confirmation')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <small class="form-text text-muted">
                                    {{ translate('Use at least 8 characters with uppercase, lowercase, number, and symbol.') }}
                                </small>
                            </div>

                            <div class="form-group mb-0">
                                <label class="form-check form--check-2">
                                    <input type="checkbox"
                                           class="form-check-input"
                                           name="is_affiliate_enable"
                                           value="1"
                                           @checked(old('is_affiliate_enable'))>
                                    <span class="form-check-label">{{ translate('affiliate_enable_for_pro') }}</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="save-bar">
                <div class="d-flex flex-wrap justify-content-end gap-2">
                    <button type="reset" id="reset_btn" class="btn btn--reset">
                        <i class="tio-refresh mr-1"></i>{{ translate('messages.reset') }}
                    </button>
                    <button type="submit" id="save-store-button" class="btn btn--primary px-4" @disabled($modules->isEmpty() || $currencies->isEmpty())>
                        <span class="save-button-text">
                            <i class="tio-save mr-1"></i>{{ translate('Save Store') }}
                        </span>
                        <span class="saving-button-text d-none">
                            <span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span>
                            {{ translate('Saving...') }}
                        </span>
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('script_2')
    <script>
        'use strict';

        let storeMap = null;
        let storeMarker = null;
        let zonePolygon = null;
        let mapBounds = null;

        const defaultMapLocation = @json($defaultLocation);
        const zoneCoordinatesUrlTemplate = @json(route('admin.zone.get-coordinates', ['id' => '__ZONE_ID__']));

        function setLocationStatus(message, type = 'muted') {
            const element = document.getElementById('location-status');
            if (!element) return;
            element.className = 'location-status mt-2 text-' + type;
            element.textContent = message || '';
        }

        function setStoreCoordinates(latitude, longitude, centerMap = true) {
            const lat = Number(latitude);
            const lng = Number(longitude);

            if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

            $('#latitude').val(lat.toFixed(7));
            $('#longitude').val(lng.toFixed(7));

            if (storeMap && window.google?.maps) {
                const position = {lat, lng};
                if (!storeMarker) {
                    storeMarker = new google.maps.Marker({
                        map: storeMap,
                        position,
                        draggable: true,
                    });
                    storeMarker.addListener('dragend', function (event) {
                        setStoreCoordinates(event.latLng.lat(), event.latLng.lng(), false);
                    });
                } else {
                    storeMarker.setPosition(position);
                }

                if (centerMap) {
                    storeMap.panTo(position);
                    if (storeMap.getZoom() < 15) storeMap.setZoom(15);
                }
            }
        }

        function renderZonePolygon(zoneId) {
            if (!zoneId || !storeMap || !window.google?.maps) return;

            const url = zoneCoordinatesUrlTemplate.replace('__ZONE_ID__', encodeURIComponent(zoneId));
            setLocationStatus(@json(translate('Loading zone boundary...')), 'info');

            $.get({url, dataType: 'json'})
                .done(function (data) {
                    if (zonePolygon) zonePolygon.setMap(null);

                    const coordinates = Array.isArray(data.coordinates) ? data.coordinates : [];
                    if (!coordinates.length) {
                        setLocationStatus(@json(translate('Zone boundary is not available. Enter coordinates manually.')), 'warning');
                        return;
                    }

                    zonePolygon = new google.maps.Polygon({
                        paths: coordinates,
                        strokeColor: '#008b76',
                        strokeOpacity: 0.9,
                        strokeWeight: 2,
                        fillColor: '#008b76',
                        fillOpacity: 0.08,
                        map: storeMap,
                    });

                    mapBounds = new google.maps.LatLngBounds();
                    zonePolygon.getPaths().forEach(function (path) {
                        path.forEach(function (latLng) {
                            mapBounds.extend(latLng);
                        });
                    });
                    storeMap.fitBounds(mapBounds);

                    zonePolygon.addListener('click', function (event) {
                        setStoreCoordinates(event.latLng.lat(), event.latLng.lng());
                        setLocationStatus(@json(translate('Store location selected.')), 'success');
                    });

                    setLocationStatus(@json(translate('Click inside the zone to select the store location.')), 'muted');
                })
                .fail(function () {
                    setLocationStatus(@json(translate('Could not load the zone boundary. Enter coordinates manually.')), 'danger');
                });
        }

        window.initStoreMap = function () {
            const mapElement = document.getElementById('map');
            if (!mapElement || !window.google?.maps) return;

            const initialLat = Number($('#latitude').val()) || Number(defaultMapLocation.lat);
            const initialLng = Number($('#longitude').val()) || Number(defaultMapLocation.lng);
            const initialPosition = {lat: initialLat, lng: initialLng};

            storeMap = new google.maps.Map(mapElement, {
                center: initialPosition,
                zoom: 13,
                mapTypeControl: false,
                streetViewControl: false,
                fullscreenControl: true,
            });

            storeMap.addListener('click', function (event) {
                setStoreCoordinates(event.latLng.lat(), event.latLng.lng());
                setLocationStatus(@json(translate('Store location selected.')), 'success');
            });

            setStoreCoordinates(initialLat, initialLng, false);

            const searchInput = document.getElementById('pac-input');
            if (searchInput && google.maps.places) {
                const searchBox = new google.maps.places.SearchBox(searchInput);
                searchBox.addListener('places_changed', function () {
                    const places = searchBox.getPlaces();
                    const place = places && places[0];
                    if (!place?.geometry?.location) return;
                    setStoreCoordinates(place.geometry.location.lat(), place.geometry.location.lng());
                    setLocationStatus(@json(translate('Location selected from search.')), 'success');
                });
            }

            const selectedZone = $('#choice_zones').val();
            if (selectedZone) renderZonePolygon(selectedZone);
        };

        function previewImage(input, previewId, maxSizeMb) {
            const file = input.files && input.files[0];
            if (!file) return;

            const allowed = ['image/jpeg', 'image/png', 'image/webp'];
            if (!allowed.includes(file.type)) {
                input.value = '';
                toastr.error(@json(translate('Only JPG, PNG, and WEBP images are allowed.')));
                return;
            }

            if (file.size > maxSizeMb * 1024 * 1024) {
                input.value = '';
                toastr.error(@json(translate('The selected image is too large.')));
                return;
            }

            const reader = new FileReader();
            reader.onload = function (event) {
                document.getElementById(previewId).src = event.target.result;
            };
            reader.readAsDataURL(file);
        }

        function updateDeliveryPreview() {
            const min = $('#minimum_delivery_time').val() || 0;
            const max = $('#maximum_delivery_time').val() || 0;
            const unit = $('#delivery_time_type option:selected').text();
            $('#delivery-preview').text(
                @json(translate('Customer delivery estimate:')) + ' ' + min + ' - ' + max + ' ' + unit
            );
        }

        function generateStrongPassword(length = 14) {
            const upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
            const lower = 'abcdefghijkmnopqrstuvwxyz';
            const numbers = '23456789';
            const symbols = '!@#$%&*?';
            const all = upper + lower + numbers + symbols;
            const random = new Uint32Array(length);
            window.crypto.getRandomValues(random);

            const required = [
                upper[random[0] % upper.length],
                lower[random[1] % lower.length],
                numbers[random[2] % numbers.length],
                symbols[random[3] % symbols.length],
            ];

            for (let i = 4; i < length; i++) {
                required.push(all[random[i] % all.length]);
            }

            for (let i = required.length - 1; i > 0; i--) {
                const j = random[i] % (i + 1);
                [required[i], required[j]] = [required[j], required[i]];
            }

            return required.join('');
        }

        $(document).ready(function () {
            $('.language-tab').on('click', function (event) {
                event.preventDefault();
                const language = $(this).data('language-panel');
                $('.language-tab').removeClass('active');
                $(this).addClass('active');
                $('.language-panel').addClass('d-none');
                $('.language-panel[data-language="' + language + '"]').removeClass('d-none');
            });

            $('#store-logo-input').on('change', function () {
                previewImage(this, 'store-logo-preview', 5);
            });

            $('#store-cover-input').on('change', function () {
                previewImage(this, 'store-cover-preview', 8);
            });

            $('#choice_zones').on('change', function () {
                renderZonePolygon($(this).val());
            });

            $('#latitude, #longitude').on('change', function () {
                setStoreCoordinates($('#latitude').val(), $('#longitude').val());
            });

            $('#use-current-location').on('click', function () {
                if (!navigator.geolocation) {
                    setLocationStatus(@json(translate('Geolocation is not supported by this browser.')), 'danger');
                    return;
                }

                setLocationStatus(@json(translate('Finding your current location...')), 'info');
                navigator.geolocation.getCurrentPosition(
                    function (position) {
                        setStoreCoordinates(position.coords.latitude, position.coords.longitude);
                        setLocationStatus(@json(translate('Current location selected.')), 'success');
                    },
                    function () {
                        setLocationStatus(@json(translate('Current location permission was denied or unavailable.')), 'danger');
                    },
                    {enableHighAccuracy: true, timeout: 10000}
                );
            });

            $('.password-toggle').on('click', function () {
                const input = document.getElementById($(this).data('target'));
                const icon = $(this).find('i');
                const visible = input.type === 'text';
                input.type = visible ? 'password' : 'text';
                icon.toggleClass('tio-visible-outlined', visible);
                icon.toggleClass('tio-hidden-outlined', !visible);
            });

            $('#generate-password').on('click', function () {
                const password = generateStrongPassword();
                $('#password, #password_confirmation').val(password).attr('type', 'text');
                toastr.success(@json(translate('A strong password was generated. Copy it before saving.')));
            });

            $('#minimum_delivery_time, #maximum_delivery_time, #delivery_time_type').on('input change', updateDeliveryPreview);
            updateDeliveryPreview();

            $('#vendor_form').on('keydown', function (event) {
                if (event.key === 'Enter' && !$(event.target).is('textarea, button')) {
                    event.preventDefault();
                }
            });

            $('#vendor_form').on('submit', function (event) {
                const form = this;
                const password = document.getElementById('password');
                const confirmation = document.getElementById('password_confirmation');
                const minTime = Number($('#minimum_delivery_time').val());
                const maxTime = Number($('#maximum_delivery_time').val());

                confirmation.setCustomValidity(
                    password.value === confirmation.value ? '' : @json(translate('Passwords do not match.'))
                );

                if (maxTime < minTime) {
                    document.getElementById('maximum_delivery_time').setCustomValidity(
                        @json(translate('Maximum delivery time must not be less than minimum delivery time.'))
                    );
                } else {
                    document.getElementById('maximum_delivery_time').setCustomValidity('');
                }

                if (!form.checkValidity()) {
                    event.preventDefault();
                    form.classList.add('was-validated');
                    const firstInvalid = form.querySelector(':invalid');
                    firstInvalid?.focus();
                    toastr.error(@json(translate('Please complete all required fields correctly.')));
                    return;
                }

                const saveButton = $('#save-store-button');
                if (saveButton.prop('disabled')) {
                    event.preventDefault();
                    return;
                }

                saveButton.prop('disabled', true);
                saveButton.find('.save-button-text').addClass('d-none');
                saveButton.find('.saving-button-text').removeClass('d-none');
            });

            $('#reset_btn').on('click', function () {
                setTimeout(function () {
                    ['store-logo-preview', 'store-cover-preview'].forEach(function (id) {
                        const image = document.getElementById(id);
                        image.src = image.dataset.defaultSrc;
                    });
                    $('#choice_zones').val('').trigger('change');
                    setStoreCoordinates(defaultMapLocation.lat, defaultMapLocation.lng);
                    setLocationStatus('');
                    updateDeliveryPreview();
                }, 0);
            });

            @if ($errors->any())
                document.getElementById('validation-summary')?.scrollIntoView({behavior: 'smooth', block: 'start'});
            @endif
        });
    </script>

    @if ($mapApiKey !== '')
        <script async
                src="https://maps.googleapis.com/maps/api/js?key={{ urlencode($mapApiKey) }}&libraries=places&callback=initStoreMap&v=weekly&loading=async">
        </script>
    @endif
@endpush

@push('script_2')
<script>
    document.addEventListener('change', function (event) {
        if (event.target.classList.contains('store-module-radio')) {
            const badge = document.getElementById('selected-module-badge');
            if (badge) badge.textContent = event.target.dataset.moduleName || 'Selected Module';
        }
    });
</script>
@endpush
