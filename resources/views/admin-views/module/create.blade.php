@extends('layouts.admin.app')

@section('title', translate('messages.business_modules'))

@push('css_or_js')
    <link rel="stylesheet" href="{{ public_asset('assets/admin/css/radio-image.css') }}">
@endpush

@section('content')
@php
    $moduleLanguages = is_array($language ?? null) ? $language : [];
    $moduleTypes = array_values((array) config('module.module_type', []));
    $hasLanguages = count($moduleLanguages) > 0;
    $moduleImagePlaceholder = public_asset('assets/admin/img/upload-img.png');
@endphp

<div class="content container-fluid module-page">
    <div class="page-header module-page-header">
        <div>
            <h1 class="page-header-title">
                <span class="page-header-icon"><img src="{{ public_asset('assets/admin/img/module.png') }}" alt=""></span>
                <span>{{ translate('Add_New_Business_Module') }}</span>
            </h1>
            <p class="module-page-subtitle">Create a business module, choose its operating type and upload its images.</p>
        </div>
    </div>

    <div class="alert alert-soft-primary alert-dismissible fade show module-info-alert" role="alert">
        <i class="tio-info-outined mr-2" aria-hidden="true"></i>
        <div><strong>{{ translate('Attention!') }}</strong> {{ translate('Don’t_forget_to_click_the_‘Add_Module’_button_below_to_save_the_new_business_module') }}</div>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger module-validation-summary" role="alert">
            <strong>Please correct the following fields:</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="business-module-form" action="{{ route('admin.business-settings.module.store') }}" method="post" enctype="multipart/form-data">
        @csrf

        <section class="module-section">
            <div class="module-section-heading">
                <div class="module-section-number">01</div>
                <div>
                    <h5>{{ translate('basic_setup') }}</h5>
                    <p>Enter the name and a short description for this business module.</p>
                </div>
            </div>

            <div class="card module-section-card">
                <div class="card-body">
                    @if ($hasLanguages)
                        <ul class="nav nav-tabs module-language-tabs" role="tablist">
                            <li class="nav-item"><a class="nav-link lang_link active" href="#" id="default-link" role="tab" aria-selected="true">{{ translate('messages.default') }}</a></li>
                            @foreach ($moduleLanguages as $lang)
                                <li class="nav-item"><a class="nav-link lang_link" href="#" id="{{ $lang }}-link" role="tab" aria-selected="false">{{ \App\CentralLogics\Helpers::get_language_name($lang) }} ({{ strtoupper($lang) }})</a></li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="lang_form module-language-panel" id="default-form">
                        <div class="form-group">
                            <label class="module-field-label" for="module-name-default">{{ translate('Business_Module_name') }} <span class="text-danger">*</span> <small>({{ translate('messages.default') }})</small></label>
                            <input id="module-name-default" type="text" name="module_name[]" class="form-control" maxlength="100" value="{{ old('module_name.0') }}" placeholder="e.g. Grocery, Pharmacy, Fashion" required>
                            @if ($errors->has('module_name.0'))<small class="text-danger">{{ $errors->first('module_name.0') }}</small>@endif
                        </div>
                        <div class="form-group mb-0">
                            <label class="module-field-label" for="module-description-default">{{ translate('Business_Module_description') }} <span class="text-danger">*</span> <small>({{ translate('messages.default') }})</small></label>
                            <textarea id="module-description-default" class="ckeditor form-control" name="description[]" required>{{ old('description.0') }}</textarea>
                            @if ($errors->has('description.0'))<small class="text-danger">{{ $errors->first('description.0') }}</small>@endif
                        </div>
                    </div>
                    <input type="hidden" name="lang[]" value="default">

                    @foreach ($moduleLanguages as $lang)
                        <div class="d-none lang_form module-language-panel" id="{{ $lang }}-form">
                            <div class="form-group">
                                <label class="module-field-label" for="module-name-{{ $lang }}">{{ translate('Business_Module_name') }} <small>({{ strtoupper($lang) }})</small></label>
                                <input id="module-name-{{ $lang }}" type="text" name="module_name[]" class="form-control" maxlength="100" value="{{ old('module_name.'.$loop->iteration) }}" placeholder="Module name in {{ strtoupper($lang) }}">
                                @if ($errors->has('module_name.'.$loop->iteration))<small class="text-danger">{{ $errors->first('module_name.'.$loop->iteration) }}</small>@endif
                            </div>
                            <div class="form-group mb-0">
                                <label class="module-field-label" for="module-description-{{ $lang }}">{{ translate('Business_Module_description') }} <small>({{ strtoupper($lang) }})</small></label>
                                <textarea id="module-description-{{ $lang }}" class="ckeditor form-control" name="description[]">{{ old('description.'.$loop->iteration) }}</textarea>
                                @if ($errors->has('description.'.$loop->iteration))<small class="text-danger">{{ $errors->first('description.'.$loop->iteration) }}</small>@endif
                            </div>
                        </div>
                        <input type="hidden" name="lang[]" value="{{ $lang }}">
                    @endforeach
                </div>
            </div>
        </section>

        <section class="module-section">
            <div class="module-section-heading">
                <div class="module-section-number">02</div>
                <div>
                    <h5>{{ translate('module_setup') }}</h5>
                    <p>Select the module's operating type and upload its icon and thumbnail.</p>
                </div>
            </div>

            <div class="card module-section-card">
                <div class="card-body">
                    <div class="row module-setup-grid">
                        <div class="col-lg-6">
                            <div class="module-subheading-row">
                                <h6>{{ translate('select_business_module_type') }} <span class="text-danger">*</span></h6>
                                <span class="module-help-text">Choose one type</span>
                            </div>
                            <div class="module-type-grid" role="radiogroup" aria-label="Business module type">
                                @forelse ($moduleTypes as $key)
                                    @php
                                        $typeConfig = config('module.'.$key, []);
                                        $typeDescription = is_array($typeConfig) ? ($typeConfig['description'] ?? '') : '';
                                    @endphp
                                    <label class="module-type-option">
                                        <input type="radio" name="module_type" value="{{ $key }}" data-description="{{ strip_tags((string) $typeDescription) }}" {{ old('module_type') === $key ? 'checked' : '' }} required>
                                        <span class="module-type-option-content">
                                            <span class="module-type-radio-mark"></span>
                                            <span class="module-type-name">{{ translate($key) }}</span>
                                        </span>
                                    </label>
                                @empty
                                    <div class="alert alert-warning mb-0">No business module types are configured. Check config/module.php before creating a module.</div>
                                @endforelse
                            </div>
                            @if ($errors->has('module_type'))<small class="text-danger d-block mt-2">{{ $errors->first('module_type') }}</small>@endif
                            <div id="module-type-description" class="module-type-description" hidden></div>
                        </div>

                        <div class="col-lg-6">
                            <div class="module-subheading-row">
                                <h6>{{ translate('Chose related images') }}</h6>
                                <span class="module-help-text">Square images recommended</span>
                            </div>
                            <div class="module-image-grid">
                                <div class="module-image-card">
                                    <label class="module-image-title" for="module-icon-input">{{ translate('messages.icon') }} <span class="text-danger">*</span></label>
                                    <div class="module-image-preview-wrap">
                                        <img class="module-image-preview" id="module-icon-preview" src="{{ $moduleImagePlaceholder }}" alt="Module icon preview">
                                    </div>
                                    <label class="module-upload-button" for="module-icon-input"><i class="tio-upload"></i> Choose icon</label>
                                    <input class="module-file-input" type="file" name="icon" id="module-icon-input" accept="image/png,image/jpeg,image/webp,image/gif" required>
                                    <small class="module-file-hint">PNG, JPG, WEBP or GIF · Max 5 MB</small>
                                    @if ($errors->has('icon'))<small class="text-danger">{{ $errors->first('icon') }}</small>@endif
                                </div>
                                <div class="module-image-card">
                                    <label class="module-image-title" for="module-thumbnail-input">{{ translate('messages.thumbnail') }} <span class="text-danger">*</span></label>
                                    <div class="module-image-preview-wrap">
                                        <img class="module-image-preview" id="module-thumbnail-preview" src="{{ $moduleImagePlaceholder }}" alt="Module thumbnail preview">
                                    </div>
                                    <label class="module-upload-button" for="module-thumbnail-input"><i class="tio-upload"></i> Choose thumbnail</label>
                                    <input class="module-file-input" type="file" name="thumbnail" id="module-thumbnail-input" accept="image/png,image/jpeg,image/webp,image/gif" required>
                                    <small class="module-file-hint">PNG, JPG, WEBP or GIF · Max 5 MB</small>
                                    @if ($errors->has('thumbnail'))<small class="text-danger">{{ $errors->first('thumbnail') }}</small>@endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="module-form-actions">
            <button type="reset" id="module-reset" class="btn btn--reset">{{ translate('messages.reset') }}</button>
            <button type="submit" class="btn btn--primary"><i class="tio-add"></i> {{ translate('messages.Add_Module') }}</button>
        </div>
    </form>
</div>
@endsection

@push('script_2')
    <script src="{{ public_asset('assets/admin/ckeditor/ckeditor.js') }}"></script>
    <script>
        (function () {
            'use strict';

            const form = document.getElementById('business-module-form');
            if (!form) return;

            const placeholder = @json($moduleImagePlaceholder);

            function initializeEditors(panel) {
                if (!window.CKEDITOR || !panel) return;
                panel.querySelectorAll('textarea.ckeditor').forEach(function (textarea) {
                    if (!textarea.id || CKEDITOR.instances[textarea.id]) return;
                    CKEDITOR.replace(textarea, { height: 170, resize_enabled: true });
                });
            }

            function bindPreview(inputId, previewId) {
                const input = document.getElementById(inputId);
                const preview = document.getElementById(previewId);
                if (!input || !preview) return;

                input.addEventListener('change', function () {
                    const file = this.files && this.files[0];
                    if (!file) return;
                    if (!file.type || !file.type.startsWith('image/')) {
                        this.value = '';
                        alert('Please choose a valid image file.');
                        return;
                    }
                    if (file.size > 5 * 1024 * 1024) {
                        this.value = '';
                        alert('Image size must not exceed 5 MB.');
                        return;
                    }
                    const reader = new FileReader();
                    reader.onload = function (event) { preview.src = event.target.result; };
                    reader.readAsDataURL(file);
                });
            }

            form.querySelectorAll('.lang_link').forEach(function (link) {
                link.addEventListener('click', function (event) {
                    event.preventDefault();
                    form.querySelectorAll('.lang_link').forEach(function (tab) {
                        tab.classList.remove('active');
                        tab.setAttribute('aria-selected', 'false');
                    });
                    form.querySelectorAll('.lang_form').forEach(function (panel) { panel.classList.add('d-none'); });
                    this.classList.add('active');
                    this.setAttribute('aria-selected', 'true');
                    const panelId = this.id.replace(/-link$/, '-form');
                    const panel = document.getElementById(panelId);
                    if (panel) {
                        panel.classList.remove('d-none');
                        initializeEditors(panel);
                    }
                });
            });

            const descriptionPanel = document.getElementById('module-type-description');
            form.querySelectorAll('input[name="module_type"]').forEach(function (radio) {
                radio.addEventListener('change', function () {
                    const description = this.dataset.description || '';
                    if (!descriptionPanel) return;
                    descriptionPanel.textContent = description;
                    descriptionPanel.hidden = !description;
                });
            });
            const initiallySelectedType = form.querySelector('input[name="module_type"]:checked');
            if (initiallySelectedType && descriptionPanel) {
                descriptionPanel.textContent = initiallySelectedType.dataset.description || '';
                descriptionPanel.hidden = !descriptionPanel.textContent;
            }

            bindPreview('module-icon-input', 'module-icon-preview');
            bindPreview('module-thumbnail-input', 'module-thumbnail-preview');
            initializeEditors(document.getElementById('default-form'));

            form.addEventListener('submit', function (event) {
                if (window.CKEDITOR) {
                    Object.keys(CKEDITOR.instances).forEach(function (key) { CKEDITOR.instances[key].updateElement(); });
                }
                if (!form.querySelector('input[name="module_type"]:checked')) {
                    event.preventDefault();
                    alert('Please select a business module type.');
                    return;
                }
            });

            form.addEventListener('reset', function () {
                window.setTimeout(function () {
                    if (window.CKEDITOR) {
                        Object.keys(CKEDITOR.instances).forEach(function (key) { CKEDITOR.instances[key].setData(''); });
                    }
                    const iconPreview = document.getElementById('module-icon-preview');
                    const thumbnailPreview = document.getElementById('module-thumbnail-preview');
                    if (iconPreview) iconPreview.src = placeholder;
                    if (thumbnailPreview) thumbnailPreview.src = placeholder;
                    if (descriptionPanel) descriptionPanel.hidden = true;
                }, 0);
            });
        })();
    </script>
@endpush
