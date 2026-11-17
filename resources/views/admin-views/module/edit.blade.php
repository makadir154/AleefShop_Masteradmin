@extends('layouts.admin.app')

@section('title', translate('Update_Business_Module'))

@push('css_or_js')
    <link rel="stylesheet" href="{{ public_asset('assets/admin/css/radio-image.css') }}">
@endpush

@section('content')
@php
    $moduleLanguages = is_array($language ?? null) ? $language : [];
    $moduleTypes = array_values((array) config('module.module_type', []));
    $hasLanguages = count($moduleLanguages) > 0;
    $moduleImagePlaceholder = public_asset('assets/admin/img/upload-img.png');
    $baseName = $module->getRawOriginal('module_name') ?? '';
    $baseDescription = $module->getRawOriginal('description') ?? '';
    $moduleTranslations = [];
    foreach ($module->translations as $translation) {
        $moduleTranslations[$translation->locale][$translation->key] = $translation->value;
    }
@endphp

<div class="content container-fluid module-page">
    <div class="page-header module-page-header">
        <div>
            <h1 class="page-header-title">
                <span class="page-header-icon"><img src="{{ public_asset('assets/admin/img/module.png') }}" alt=""></span>
                <span>{{ translate('Edit_Business_Module') }}</span>
            </h1>
            <p class="module-page-subtitle">Update the module name, descriptions and images. The module type cannot be changed after creation.</p>
        </div>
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

    <form id="business-module-form" action="{{ route('admin.business-settings.module.update', [$module->id]) }}" method="post" enctype="multipart/form-data">
        @method('PUT')
        @csrf

        <section class="module-section">
            <div class="module-section-heading">
                <div class="module-section-number">01</div>
                <div>
                    <h5>{{ translate('basic_setup') }}</h5>
                    <p>Edit the default module name and its translations.</p>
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
                            <input id="module-name-default" type="text" name="module_name[]" class="form-control" maxlength="100" value="{{ old('module_name.0', $baseName) }}" required>
                            @if ($errors->has('module_name.0'))<small class="text-danger">{{ $errors->first('module_name.0') }}</small>@endif
                        </div>
                        <div class="form-group mb-0">
                            <label class="module-field-label" for="module-description-default">{{ translate('Business_Module_description') }} <span class="text-danger">*</span> <small>({{ translate('messages.default') }})</small></label>
                            <textarea id="module-description-default" class="ckeditor form-control" name="description[]" data-initial="{{ e(old('description.0', $baseDescription)) }}" required>{{ old('description.0', $baseDescription) }}</textarea>
                            @if ($errors->has('description.0'))<small class="text-danger">{{ $errors->first('description.0') }}</small>@endif
                        </div>
                    </div>
                    <input type="hidden" name="lang[]" value="default">

                    @foreach ($moduleLanguages as $lang)
                        @php
                            $langIndex = $loop->iteration;
                            $translatedName = $moduleTranslations[$lang]['module_name'] ?? '';
                            $translatedDescription = $moduleTranslations[$lang]['description'] ?? '';
                        @endphp
                        <div class="d-none lang_form module-language-panel" id="{{ $lang }}-form">
                            <div class="form-group">
                                <label class="module-field-label" for="module-name-{{ $lang }}">{{ translate('Business_Module_name') }} <small>({{ strtoupper($lang) }})</small></label>
                                <input id="module-name-{{ $lang }}" type="text" name="module_name[]" class="form-control" maxlength="100" value="{{ old('module_name.'.$langIndex, $translatedName) }}">
                                @if ($errors->has('module_name.'.$langIndex))<small class="text-danger">{{ $errors->first('module_name.'.$langIndex) }}</small>@endif
                            </div>
                            <div class="form-group mb-0">
                                <label class="module-field-label" for="module-description-{{ $lang }}">{{ translate('Business_Module_description') }} <small>({{ strtoupper($lang) }})</small></label>
                                <textarea id="module-description-{{ $lang }}" class="ckeditor form-control" name="description[]" data-initial="{{ e(old('description.'.$langIndex, $translatedDescription)) }}">{{ old('description.'.$langIndex, $translatedDescription) }}</textarea>
                                @if ($errors->has('description.'.$langIndex))<small class="text-danger">{{ $errors->first('description.'.$langIndex) }}</small>@endif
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
                    <p>Review the module type and replace its icon or thumbnail if required.</p>
                </div>
            </div>

            <div class="card module-section-card">
                <div class="card-body">
                    <div class="row module-setup-grid">
                        <div class="col-lg-6">
                            <div class="module-subheading-row">
                                <h6>{{ translate('business_module_type') }}</h6>
                                <span class="badge badge-secondary">{{ translate('not_editable') }}</span>
                            </div>
                            <div class="module-type-grid module-type-grid-readonly">
                                @foreach ($moduleTypes as $key)
                                    <div class="module-type-option {{ $key === $module->module_type ? 'is-selected' : '' }}">
                                        <span class="module-type-option-content">
                                            <span class="module-type-radio-mark"></span>
                                            <span class="module-type-name">{{ translate($key) }}</span>
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                            @php
                                $currentTypeConfig = config('module.'.$module->module_type, []);
                                $currentTypeDescription = is_array($currentTypeConfig) ? ($currentTypeConfig['description'] ?? '') : '';
                            @endphp
                            @if ($currentTypeDescription)
                                <div class="module-type-description">{{ strip_tags((string) $currentTypeDescription) }}</div>
                            @endif
                        </div>

                        <div class="col-lg-6">
                            <div class="module-subheading-row">
                                <h6>{{ translate('Chose related images') }}</h6>
                                <span class="module-help-text">Leave unchanged to keep the current image</span>
                            </div>
                            <div class="module-image-grid">
                                <div class="module-image-card">
                                    <label class="module-image-title" for="module-icon-input">{{ translate('messages.icon') }}</label>
                                    <div class="module-image-preview-wrap">
                                        <img class="module-image-preview" id="module-icon-preview" src="{{ $module->icon_full_url }}" data-original-src="{{ $module->icon_full_url }}" alt="Module icon preview" onerror="this.src='{{ $moduleImagePlaceholder }}'">
                                    </div>
                                    <label class="module-upload-button" for="module-icon-input"><i class="tio-edit"></i> Change icon</label>
                                    <input class="module-file-input" type="file" name="icon" id="module-icon-input" accept="image/png,image/jpeg,image/webp,image/gif">
                                    <small class="module-file-hint">PNG, JPG, WEBP or GIF · Max 5 MB</small>
                                    @if ($errors->has('icon'))<small class="text-danger">{{ $errors->first('icon') }}</small>@endif
                                </div>
                                <div class="module-image-card">
                                    <label class="module-image-title" for="module-thumbnail-input">{{ translate('messages.thumbnail') }}</label>
                                    <div class="module-image-preview-wrap">
                                        <img class="module-image-preview" id="module-thumbnail-preview" src="{{ $module->thumbnail_full_url }}" data-original-src="{{ $module->thumbnail_full_url }}" alt="Module thumbnail preview" onerror="this.src='{{ $moduleImagePlaceholder }}'">
                                    </div>
                                    <label class="module-upload-button" for="module-thumbnail-input"><i class="tio-edit"></i> Change thumbnail</label>
                                    <input class="module-file-input" type="file" name="thumbnail" id="module-thumbnail-input" accept="image/png,image/jpeg,image/webp,image/gif">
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
            <button type="submit" class="btn btn--primary"><i class="tio-save"></i> {{ translate('messages.Save_changes') }}</button>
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

            function initializeEditors() {
                if (!window.CKEDITOR) return;
                form.querySelectorAll('textarea.ckeditor').forEach(function (textarea) {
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
                    const panel = document.getElementById(this.id.replace(/-link$/, '-form'));
                    if (panel) panel.classList.remove('d-none');
                });
            });

            bindPreview('module-icon-input', 'module-icon-preview');
            bindPreview('module-thumbnail-input', 'module-thumbnail-preview');
            initializeEditors(document.getElementById('default-form'));

            form.addEventListener('submit', function () {
                if (window.CKEDITOR) {
                    Object.keys(CKEDITOR.instances).forEach(function (key) { CKEDITOR.instances[key].updateElement(); });
                }
            });

            form.addEventListener('reset', function () {
                window.setTimeout(function () {
                    if (window.CKEDITOR) {
                        Object.keys(CKEDITOR.instances).forEach(function (key) {
                            const textarea = document.getElementById(key);
                            const initial = textarea ? textarea.getAttribute('data-initial') : '';
                            CKEDITOR.instances[key].setData(initial || '');
                        });
                    }
                    ['module-icon-preview', 'module-thumbnail-preview'].forEach(function (id) {
                        const preview = document.getElementById(id);
                        if (preview && preview.dataset.originalSrc) preview.src = preview.dataset.originalSrc;
                    });
                }, 0);
            });
        })();
    </script>
@endpush
