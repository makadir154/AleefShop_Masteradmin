<?php $__env->startSection('title', translate('messages.add_new_store')); ?>

<?php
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
?>

<?php $__env->startPush('css_or_js'); ?>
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
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
    <div class="content container-fluid store-create-page">
        <div class="page-header d-flex flex-wrap justify-content-between align-items-start gap-2">
            <div>
                <h1 class="page-header-title mb-1">
                    <span class="page-header-icon">
                        <img src="<?php echo e(public_asset('assets/admin/img/store.png')); ?>" class="w--26" alt="">
                    </span>
                    <span><?php echo e(translate('messages.add_new_store')); ?></span>
                </h1>
                <p class="mb-0 text-muted">
                    <?php echo e(translate('Create the store, owner login, delivery settings, and location in one step.')); ?>

                </p>
            </div>

            <div class="module-badge">
                <i class="tio-apps"></i>
                <span id="selected-module-badge"><?php echo e($selectedModule?->module_name ?? translate('Choose a module')); ?></span>
            </div>
        </div>

        <?php if($errors->any()): ?>
            <div class="alert alert-danger" role="alert" id="validation-summary">
                <div class="d-flex align-items-start">
                    <i class="tio-error-outlined mr-2 mt-1"></i>
                    <div>
                        <strong><?php echo e(translate('Please correct the highlighted fields.')); ?></strong>
                        <ul class="mb-0 mt-2 pl-3">
                            <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <li><?php echo e($error); ?></li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <form action="<?php echo e(route('admin.store.store')); ?>"
              method="post"
              enctype="multipart/form-data"
              id="vendor_form"
              autocomplete="off">
            <?php echo csrf_field(); ?>

            <div class="row">
                <div class="col-xl-8">
                    <div class="card mb-3">
                        <div class="card-header">
                            <div>
                                <h4 class="card-title mb-1">
                                    <i class="tio-shop mr-1"></i>
                                    <?php echo e(translate('Store Information')); ?>

                                </h4>
                                <p class="section-note mb-0">
                                    <?php echo e(translate('Default language fields are required. Other translations are optional.')); ?>

                                </p>
                            </div>
                        </div>
                        <div class="card-body">
                            <ul class="nav nav-tabs mb-4" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active language-tab" href="#store-language-default" data-language-panel="default">
                                        <?php echo e(translate('Default')); ?>

                                    </a>
                                </li>
                                <?php $__currentLoopData = $languages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $language): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <li class="nav-item">
                                        <a class="nav-link language-tab" href="#store-language-<?php echo e($language); ?>" data-language-panel="<?php echo e($language); ?>">
                                            <?php echo e(\App\CentralLogics\Helpers::get_language_name($language)); ?> (<?php echo e(strtoupper($language)); ?>)
                                        </a>
                                    </li>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </ul>

                            <div class="translation-panel language-panel" id="store-language-default" data-language="default">
                                <input type="hidden" name="lang[]" value="default">
                                <div class="form-group">
                                    <label class="input-label" for="default_name">
                                        <?php echo e(translate('Store Name')); ?> <span class="required-mark">*</span>
                                    </label>
                                    <input type="text"
                                           name="name[]"
                                           id="default_name"
                                           class="form-control <?php $__errorArgs = ['name.0'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                           maxlength="191"
                                           value="<?php echo e($oldNames[0] ?? ''); ?>"
                                           placeholder="<?php echo e(translate('Enter the store name')); ?>"
                                           required>
                                    <?php $__errorArgs = ['name.0'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                        <div class="invalid-feedback"><?php echo e($message); ?></div>
                                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>
                                <div class="form-group mb-0">
                                    <label class="input-label" for="default_address">
                                        <?php echo e(translate('Store Address')); ?> <span class="required-mark">*</span>
                                    </label>
                                    <textarea name="address[]"
                                              id="default_address"
                                              class="form-control <?php $__errorArgs = ['address.0'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                              rows="3"
                                              maxlength="1000"
                                              placeholder="<?php echo e(translate('Enter the complete store address')); ?>"
                                              required><?php echo e($oldAddresses[0] ?? ''); ?></textarea>
                                    <?php $__errorArgs = ['address.0'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                        <div class="invalid-feedback"><?php echo e($message); ?></div>
                                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>
                            </div>

                            <?php $__currentLoopData = $languages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $languageIndex => $language): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php ($inputIndex = $languageIndex + 1); ?>
                                <div class="translation-panel language-panel d-none"
                                     id="store-language-<?php echo e($language); ?>"
                                     data-language="<?php echo e($language); ?>">
                                    <input type="hidden" name="lang[]" value="<?php echo e($language); ?>">
                                    <div class="form-group">
                                        <label class="input-label" for="name_<?php echo e($language); ?>">
                                            <?php echo e(translate('Store Name')); ?> (<?php echo e(strtoupper($language)); ?>)
                                        </label>
                                        <input type="text"
                                               name="name[]"
                                               id="name_<?php echo e($language); ?>"
                                               class="form-control <?php $__errorArgs = ['name.' . $inputIndex];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                               maxlength="191"
                                               value="<?php echo e($oldNames[$inputIndex] ?? ''); ?>"
                                               placeholder="<?php echo e(translate('Optional translated store name')); ?>">
                                        <?php $__errorArgs = ['name.' . $inputIndex];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                            <div class="invalid-feedback"><?php echo e($message); ?></div>
                                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                    </div>
                                    <div class="form-group mb-0">
                                        <label class="input-label" for="address_<?php echo e($language); ?>">
                                            <?php echo e(translate('Store Address')); ?> (<?php echo e(strtoupper($language)); ?>)
                                        </label>
                                        <textarea name="address[]"
                                                  id="address_<?php echo e($language); ?>"
                                                  class="form-control <?php $__errorArgs = ['address.' . $inputIndex];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                                  rows="3"
                                                  maxlength="1000"
                                                  placeholder="<?php echo e(translate('Optional translated store address')); ?>"><?php echo e($oldAddresses[$inputIndex] ?? ''); ?></textarea>
                                        <?php $__errorArgs = ['address.' . $inputIndex];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                            <div class="invalid-feedback"><?php echo e($message); ?></div>
                                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                    </div>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">
                            <div>
                                <h4 class="card-title mb-1">
                                    <i class="tio-location-search mr-1"></i>
                                    <?php echo e(translate('Zone and Store Location')); ?>

                                </h4>
                                <p class="section-note mb-0">
                                    <?php echo e(translate('Select a zone, then click the map or enter valid coordinates inside that zone.')); ?>

                                </p>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-lg-4">
                                    <div class="form-group">
                                        <label class="input-label" for="choice_zones">
                                            <?php echo e(translate('messages.zone')); ?> <span class="required-mark">*</span>
                                        </label>
                                        <select name="zone_id"
                                                id="choice_zones"
                                                class="form-control js-select2-custom <?php $__errorArgs = ['zone_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                                data-placeholder="<?php echo e(translate('messages.select_zone')); ?>"
                                                required>
                                            <option value=""><?php echo e(translate('messages.select_zone')); ?></option>
                                            <?php $__currentLoopData = $zones; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $zone): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <option value="<?php echo e($zone->id); ?>" <?php if($selectedZoneId === (string) $zone->id): echo 'selected'; endif; ?>>
                                                    <?php echo e($zone->display_name ?: $zone->name); ?>

                                                </option>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </select>
                                        <?php $__errorArgs = ['zone_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                            <div class="invalid-feedback d-block"><?php echo e($message); ?></div>
                                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                    </div>

                                    <div class="form-group">
                                        <label class="input-label" for="latitude">
                                            <?php echo e(translate('messages.latitude')); ?> <span class="required-mark">*</span>
                                        </label>
                                        <input type="number"
                                               step="any"
                                               min="-90"
                                               max="90"
                                               name="latitude"
                                               id="latitude"
                                               class="form-control <?php $__errorArgs = ['latitude'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                               value="<?php echo e($latitudeValue); ?>"
                                               required>
                                        <?php $__errorArgs = ['latitude'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                            <div class="invalid-feedback"><?php echo e($message); ?></div>
                                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                    </div>

                                    <div class="form-group">
                                        <label class="input-label" for="longitude">
                                            <?php echo e(translate('messages.longitude')); ?> <span class="required-mark">*</span>
                                        </label>
                                        <input type="number"
                                               step="any"
                                               min="-180"
                                               max="180"
                                               name="longitude"
                                               id="longitude"
                                               class="form-control <?php $__errorArgs = ['longitude'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                               value="<?php echo e($longitudeValue); ?>"
                                               required>
                                        <?php $__errorArgs = ['longitude'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                            <div class="invalid-feedback"><?php echo e($message); ?></div>
                                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                    </div>

                                    <button type="button" class="btn btn-outline-primary btn-block" id="use-current-location">
                                        <i class="tio-my-location mr-1"></i>
                                        <?php echo e(translate('Use Current Location')); ?>

                                    </button>
                                    <div class="location-status mt-2" id="location-status"></div>
                                </div>

                                <div class="col-lg-8 mt-3 mt-lg-0">
                                    <?php if($mapApiKey !== ''): ?>
                                        <div class="location-search mb-2">
                                            <input type="text"
                                                   id="pac-input"
                                                   class="form-control"
                                                   placeholder="<?php echo e(translate('Search a location')); ?>"
                                                   autocomplete="off">
                                        </div>
                                        <div id="map"></div>
                                    <?php else: ?>
                                        <div id="map" class="map-placeholder">
                                            <div>
                                                <i class="tio-warning-outlined font-size-2xl mb-2"></i>
                                                <p class="mb-1 font-weight-bold"><?php echo e(translate('Google Map is not configured.')); ?></p>
                                                <p class="mb-0"><?php echo e(translate('You can still add the store by entering latitude and longitude manually.')); ?></p>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">
                            <div>
                                <h4 class="card-title mb-1">
                                    <i class="tio-time mr-1"></i>
                                    <?php echo e(translate('Tax and Delivery Time')); ?>

                                </h4>
                                <p class="section-note mb-0">
                                    <?php echo e(translate('Delivery time is shown directly to customers and StorePanel orders.')); ?>

                                </p>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group mb-md-0">
                                        <label class="input-label" for="tax">
                                            <?php echo e(translate('messages.vat/tax')); ?> (%) <span class="required-mark">*</span>
                                        </label>
                                        <input type="number"
                                               name="tax"
                                               id="tax"
                                               class="form-control <?php $__errorArgs = ['tax'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                               min="0"
                                               max="100"
                                               step="0.01"
                                               value="<?php echo e(old('tax', 0)); ?>"
                                               required>
                                        <?php $__errorArgs = ['tax'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                            <div class="invalid-feedback"><?php echo e($message); ?></div>
                                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mb-md-0">
                                        <label class="input-label" for="minimum_delivery_time">
                                            <?php echo e(translate('Minimum Time')); ?> <span class="required-mark">*</span>
                                        </label>
                                        <input type="number"
                                               name="minimum_delivery_time"
                                               id="minimum_delivery_time"
                                               class="form-control <?php $__errorArgs = ['minimum_delivery_time'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                               min="1"
                                               max="10080"
                                               value="<?php echo e($minimumDeliveryTime); ?>"
                                               required>
                                        <?php $__errorArgs = ['minimum_delivery_time'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                            <div class="invalid-feedback"><?php echo e($message); ?></div>
                                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mb-md-0">
                                        <label class="input-label" for="maximum_delivery_time">
                                            <?php echo e(translate('Maximum Time')); ?> <span class="required-mark">*</span>
                                        </label>
                                        <input type="number"
                                               name="maximum_delivery_time"
                                               id="maximum_delivery_time"
                                               class="form-control <?php $__errorArgs = ['maximum_delivery_time'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                               min="1"
                                               max="10080"
                                               value="<?php echo e($maximumDeliveryTime); ?>"
                                               required>
                                        <?php $__errorArgs = ['maximum_delivery_time'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                            <div class="invalid-feedback"><?php echo e($message); ?></div>
                                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mb-0">
                                        <label class="input-label" for="delivery_time_type">
                                            <?php echo e(translate('Time Unit')); ?> <span class="required-mark">*</span>
                                        </label>
                                        <select name="delivery_time_type"
                                                id="delivery_time_type"
                                                class="custom-select <?php $__errorArgs = ['delivery_time_type'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                                required>
                                            <option value="min" <?php if($deliveryTimeType === 'min'): echo 'selected'; endif; ?>><?php echo e(translate('messages.minutes')); ?></option>
                                            <option value="hours" <?php if($deliveryTimeType === 'hours'): echo 'selected'; endif; ?>><?php echo e(translate('messages.hours')); ?></option>
                                            <option value="days" <?php if($deliveryTimeType === 'days'): echo 'selected'; endif; ?>><?php echo e(translate('messages.days')); ?></option>
                                        </select>
                                        <?php $__errorArgs = ['delivery_time_type'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                            <div class="invalid-feedback"><?php echo e($message); ?></div>
                                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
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
                                    <?php echo e(translate('Store Images')); ?>

                                </h4>
                                <p class="section-note mb-0">JPG, PNG or WEBP. Maximum 5 MB for logo.</p>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="form-group">
                                <label class="input-label">
                                    <?php echo e(translate('Store Logo')); ?> <span class="required-mark">*</span>
                                    <small class="text-muted">(1:1)</small>
                                </label>
                                <label class="upload-box <?php $__errorArgs = ['logo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-danger <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" for="store-logo-input">
                                    <img id="store-logo-preview"
                                         src="<?php echo e(public_asset('assets/admin/img/upload-img.png')); ?>"
                                         data-default-src="<?php echo e(public_asset('assets/admin/img/upload-img.png')); ?>"
                                         alt="<?php echo e(translate('Store logo preview')); ?>">
                                    <strong class="d-block mt-2"><?php echo e(translate('Click to upload logo')); ?></strong>
                                    <span class="upload-help"><?php echo e(translate('Recommended square image')); ?></span>
                                    <input type="file"
                                           name="logo"
                                           id="store-logo-input"
                                           accept="image/jpeg,image/png,image/webp"
                                           required>
                                </label>
                                <?php $__errorArgs = ['logo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                    <div class="text-danger mt-1 small"><?php echo e($message); ?></div>
                                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>

                            <div class="form-group mb-0">
                                <label class="input-label">
                                    <?php echo e(translate('Store Cover')); ?>

                                    <small class="text-muted">(2:1)</small>
                                </label>
                                <label class="upload-box <?php $__errorArgs = ['cover_photo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-danger <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" for="store-cover-input">
                                    <img id="store-cover-preview"
                                         src="<?php echo e(public_asset('assets/admin/img/upload-img.png')); ?>"
                                         data-default-src="<?php echo e(public_asset('assets/admin/img/upload-img.png')); ?>"
                                         alt="<?php echo e(translate('Store cover preview')); ?>">
                                    <strong class="d-block mt-2"><?php echo e(translate('Click to upload cover')); ?></strong>
                                    <span class="upload-help"><?php echo e(translate('Optional wide image, maximum 8 MB')); ?></span>
                                    <input type="file"
                                           name="cover_photo"
                                           id="store-cover-input"
                                           accept="image/jpeg,image/png,image/webp">
                                </label>
                                <?php $__errorArgs = ['cover_photo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                    <div class="text-danger mt-1 small"><?php echo e($message); ?></div>
                                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">
                            <div>
                                <h4 class="card-title mb-1">
                                    <i class="tio-apps mr-1"></i>
                                    <?php echo e(translate('Store Module & Currency')); ?>

                                </h4>
                                <p class="section-note mb-0">
                                    <?php echo e(translate('Choose exactly which business module this store will use. The Store Panel will automatically open the matching Grocery, Pharmacy, Restaurant, Ecommerce, Courier or other workflow.')); ?>

                                </p>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="form-group">
                                <label class="input-label"><?php echo e(translate('Store Module')); ?> <span class="required-mark">*</span></label>
                                <div class="row mx-n1">
                                    <?php $__empty_1 = true; $__currentLoopData = $modules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $moduleOption): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                        <div class="col-6 px-1 mb-2">
                                            <label class="module-choice w-100 h-100 mb-0 p-2 border rounded" style="cursor:pointer;">
                                                <div class="d-flex align-items-start">
                                                    <input type="radio" name="module_id" value="<?php echo e($moduleOption->id); ?>" class="mt-1 mr-2 store-module-radio" data-module-name="<?php echo e($moduleOption->module_name); ?>" <?php if($selectedModuleId === (int)$moduleOption->id): echo 'checked'; endif; ?> required>
                                                    <span>
                                                        <strong class="d-block"><?php echo e($moduleOption->module_name); ?></strong>
                                                        <small class="text-muted text-uppercase"><?php echo e($moduleOption->module_type); ?></small>
                                                    </span>
                                                </div>
                                            </label>
                                        </div>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                        <div class="col-12"><div class="alert alert-danger mb-0"><?php echo e(translate('No active modules are available. Create or activate a module first.')); ?></div></div>
                                    <?php endif; ?>
                                </div>
                                <?php $__errorArgs = ['module_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="text-danger small mt-1"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>

                            <div class="form-group mb-0">
                                <label class="input-label" for="store_currency_code"><?php echo e(translate('Store Currency')); ?> <span class="required-mark">*</span></label>
                                <select name="currency_code" id="store_currency_code" class="form-control" required>
                                    <?php $__currentLoopData = $currencies; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $currency): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($currency->currency_code); ?>" <?php if($selectedCurrencyCode === strtoupper((string)$currency->currency_code)): echo 'selected'; endif; ?>>
                                            <?php echo e($currency->currency_code); ?> <?php if($currency->currency_symbol): ?> - <?php echo e($currency->currency_symbol); ?> <?php endif; ?> <?php echo e($currency->country ? '(' . $currency->country . ')' : ''); ?>

                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                                <small class="text-muted d-block mt-1"><?php echo e(translate('All Store Panel prices, POS sales, purchases, accounts and reports use this store currency.')); ?></small>
                                <?php $__errorArgs = ['currency_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="text-danger small mt-1"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">
                            <div>
                                <h4 class="card-title mb-1">
                                    <i class="tio-tune mr-1"></i>
                                    <?php echo e(translate('Initial Store Setup')); ?>

                                </h4>
                                <p class="section-note mb-0">
                                    <?php echo e(translate('Create the records normally required before the StorePanel can start selling and purchasing.')); ?>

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
                                       <?php if($createDefaultWarehouse): echo 'checked'; endif; ?>>
                                <span>
                                    <span class="setup-option-title">
                                        <i class="tio-home-outlined mr-1"></i>
                                        <?php echo e(translate('Create Default Warehouse')); ?>

                                    </span>
                                    <span class="setup-option-help">
                                        <?php echo e(translate('Creates an active Main Warehouse and marks it as the default warehouse for this store.')); ?>

                                    </span>
                                </span>
                            </label>
                            <?php $__errorArgs = ['create_default_warehouse'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <div class="text-danger small mt-1"><?php echo e($message); ?></div>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

                            <input type="hidden" name="create_default_cash_account" value="0">
                            <label class="setup-option" for="create_default_cash_account">
                                <input type="checkbox"
                                       class="form-check-input"
                                       name="create_default_cash_account"
                                       id="create_default_cash_account"
                                       value="1"
                                       <?php if($createDefaultCashAccount): echo 'checked'; endif; ?>>
                                <span>
                                    <span class="setup-option-title">
                                        <i class="tio-money-vs mr-1"></i>
                                        <?php echo e(translate('Create Default Cash Account')); ?>

                                    </span>
                                    <span class="setup-option-help">
                                        <?php echo e(translate('Creates an active primary Cash Account with a zero opening balance for StorePanel transactions.')); ?>

                                    </span>
                                </span>
                            </label>
                            <?php $__errorArgs = ['create_default_cash_account'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <div class="text-danger small mt-1"><?php echo e($message); ?></div>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

                            <div class="alert alert-soft-info py-2 px-3 mt-3 mb-0">
                                <small>
                                    <?php echo e(translate('Both options are enabled by default. Uncheck an option when you prefer to configure it manually later.')); ?>

                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">
                            <div>
                                <h4 class="card-title mb-1">
                                    <i class="tio-user mr-1"></i>
                                    <?php echo e(translate('Owner and Login Information')); ?>

                                </h4>
                                <p class="section-note mb-0">
                                    <?php echo e(translate('These credentials will be used to log in to the store account.')); ?>

                                </p>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 col-xl-12">
                                    <div class="form-group">
                                        <label class="input-label" for="f_name">
                                            <?php echo e(translate('messages.first_name')); ?> <span class="required-mark">*</span>
                                        </label>
                                        <input type="text"
                                               name="f_name"
                                               id="f_name"
                                               class="form-control <?php $__errorArgs = ['f_name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                               maxlength="100"
                                               value="<?php echo e(old('f_name')); ?>"
                                               required>
                                        <?php $__errorArgs = ['f_name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                            <div class="invalid-feedback"><?php echo e($message); ?></div>
                                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                    </div>
                                </div>
                                <div class="col-md-6 col-xl-12">
                                    <div class="form-group">
                                        <label class="input-label" for="l_name"><?php echo e(translate('messages.last_name')); ?></label>
                                        <input type="text"
                                               name="l_name"
                                               id="l_name"
                                               class="form-control <?php $__errorArgs = ['l_name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                               maxlength="100"
                                               value="<?php echo e(old('l_name')); ?>">
                                        <?php $__errorArgs = ['l_name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                            <div class="invalid-feedback"><?php echo e($message); ?></div>
                                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="input-label" for="phone">
                                    <?php echo e(translate('messages.phone')); ?> <span class="required-mark">*</span>
                                </label>
                                <input type="tel"
                                       name="phone"
                                       id="phone"
                                       class="form-control <?php $__errorArgs = ['phone'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                       maxlength="20"
                                       value="<?php echo e(old('phone')); ?>"
                                       placeholder="+8801XXXXXXXXX"
                                       required>
                                <?php $__errorArgs = ['phone'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                    <div class="invalid-feedback"><?php echo e($message); ?></div>
                                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>

                            <div class="form-group">
                                <label class="input-label" for="email">
                                    <?php echo e(translate('messages.email')); ?> <span class="required-mark">*</span>
                                </label>
                                <input type="email"
                                       name="email"
                                       id="email"
                                       class="form-control <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                       maxlength="100"
                                       value="<?php echo e(old('email')); ?>"
                                       placeholder="owner@example.com"
                                       required>
                                <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                    <div class="invalid-feedback"><?php echo e($message); ?></div>
                                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="input-label mb-0" for="password">
                                    <?php echo e(translate('messages.password')); ?> <span class="required-mark">*</span>
                                </label>
                                <button type="button" class="btn btn-sm btn-outline-primary password-action" id="generate-password">
                                    <i class="tio-key mr-1"></i><?php echo e(translate('Generate')); ?>

                                </button>
                            </div>
                            <div class="input-group input-group-merge mb-3">
                                <input type="password"
                                       name="password"
                                       id="password"
                                       class="form-control <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                       minlength="8"
                                       autocomplete="new-password"
                                       required>
                                <div class="input-group-append">
                                    <button type="button" class="input-group-text password-toggle" data-target="password" aria-label="<?php echo e(translate('Show password')); ?>">
                                        <i class="tio-visible-outlined"></i>
                                    </button>
                                </div>
                                <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                    <div class="invalid-feedback d-block"><?php echo e($message); ?></div>
                                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>

                            <div class="form-group">
                                <label class="input-label" for="password_confirmation">
                                    <?php echo e(translate('messages.confirm_password')); ?> <span class="required-mark">*</span>
                                </label>
                                <div class="input-group input-group-merge">
                                    <input type="password"
                                           name="password_confirmation"
                                           id="password_confirmation"
                                           class="form-control <?php $__errorArgs = ['password_confirmation'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                           minlength="8"
                                           autocomplete="new-password"
                                           required>
                                    <div class="input-group-append">
                                        <button type="button" class="input-group-text password-toggle" data-target="password_confirmation" aria-label="<?php echo e(translate('Show password')); ?>">
                                            <i class="tio-visible-outlined"></i>
                                        </button>
                                    </div>
                                </div>
                                <?php $__errorArgs = ['password_confirmation'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                    <div class="invalid-feedback d-block"><?php echo e($message); ?></div>
                                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                <small class="form-text text-muted">
                                    <?php echo e(translate('Use at least 8 characters with uppercase, lowercase, number, and symbol.')); ?>

                                </small>
                            </div>

                            <div class="form-group mb-0">
                                <label class="form-check form--check-2">
                                    <input type="checkbox"
                                           class="form-check-input"
                                           name="is_affiliate_enable"
                                           value="1"
                                           <?php if(old('is_affiliate_enable')): echo 'checked'; endif; ?>>
                                    <span class="form-check-label"><?php echo e(translate('affiliate_enable_for_pro')); ?></span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="save-bar">
                <div class="d-flex flex-wrap justify-content-end gap-2">
                    <button type="reset" id="reset_btn" class="btn btn--reset">
                        <i class="tio-refresh mr-1"></i><?php echo e(translate('messages.reset')); ?>

                    </button>
                    <button type="submit" id="save-store-button" class="btn btn--primary px-4" <?php if($modules->isEmpty() || $currencies->isEmpty()): echo 'disabled'; endif; ?>>
                        <span class="save-button-text">
                            <i class="tio-save mr-1"></i><?php echo e(translate('Save Store')); ?>

                        </span>
                        <span class="saving-button-text d-none">
                            <span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span>
                            <?php echo e(translate('Saving...')); ?>

                        </span>
                    </button>
                </div>
            </div>
        </form>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('script_2'); ?>
    <script>
        'use strict';

        let storeMap = null;
        let storeMarker = null;
        let zonePolygon = null;
        let mapBounds = null;

        const defaultMapLocation = <?php echo json_encode($defaultLocation, 15, 512) ?>;
        const zoneCoordinatesUrlTemplate = <?php echo json_encode(route('admin.zone.get-coordinates', ['id' => '__ZONE_ID__']), 512) ?>;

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
            setLocationStatus(<?php echo json_encode(translate('Loading zone boundary...'), 15, 512) ?>, 'info');

            $.get({url, dataType: 'json'})
                .done(function (data) {
                    if (zonePolygon) zonePolygon.setMap(null);

                    const coordinates = Array.isArray(data.coordinates) ? data.coordinates : [];
                    if (!coordinates.length) {
                        setLocationStatus(<?php echo json_encode(translate('Zone boundary is not available. Enter coordinates manually.'), 15, 512) ?>, 'warning');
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
                        setLocationStatus(<?php echo json_encode(translate('Store location selected.'), 15, 512) ?>, 'success');
                    });

                    setLocationStatus(<?php echo json_encode(translate('Click inside the zone to select the store location.'), 15, 512) ?>, 'muted');
                })
                .fail(function () {
                    setLocationStatus(<?php echo json_encode(translate('Could not load the zone boundary. Enter coordinates manually.'), 15, 512) ?>, 'danger');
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
                setLocationStatus(<?php echo json_encode(translate('Store location selected.'), 15, 512) ?>, 'success');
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
                    setLocationStatus(<?php echo json_encode(translate('Location selected from search.'), 15, 512) ?>, 'success');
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
                toastr.error(<?php echo json_encode(translate('Only JPG, PNG, and WEBP images are allowed.')) ?>);
                return;
            }

            if (file.size > maxSizeMb * 1024 * 1024) {
                input.value = '';
                toastr.error(<?php echo json_encode(translate('The selected image is too large.'), 15, 512) ?>);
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
                <?php echo json_encode(translate('Customer delivery estimate:'), 15, 512) ?> + ' ' + min + ' - ' + max + ' ' + unit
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
                    setLocationStatus(<?php echo json_encode(translate('Geolocation is not supported by this browser.'), 15, 512) ?>, 'danger');
                    return;
                }

                setLocationStatus(<?php echo json_encode(translate('Finding your current location...'), 15, 512) ?>, 'info');
                navigator.geolocation.getCurrentPosition(
                    function (position) {
                        setStoreCoordinates(position.coords.latitude, position.coords.longitude);
                        setLocationStatus(<?php echo json_encode(translate('Current location selected.'), 15, 512) ?>, 'success');
                    },
                    function () {
                        setLocationStatus(<?php echo json_encode(translate('Current location permission was denied or unavailable.'), 15, 512) ?>, 'danger');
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
                toastr.success(<?php echo json_encode(translate('A strong password was generated. Copy it before saving.'), 15, 512) ?>);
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
                    password.value === confirmation.value ? '' : <?php echo json_encode(translate('Passwords do not match.'), 15, 512) ?>
                );

                if (maxTime < minTime) {
                    document.getElementById('maximum_delivery_time').setCustomValidity(
                        <?php echo json_encode(translate('Maximum delivery time must not be less than minimum delivery time.'), 15, 512) ?>
                    );
                } else {
                    document.getElementById('maximum_delivery_time').setCustomValidity('');
                }

                if (!form.checkValidity()) {
                    event.preventDefault();
                    form.classList.add('was-validated');
                    const firstInvalid = form.querySelector(':invalid');
                    firstInvalid?.focus();
                    toastr.error(<?php echo json_encode(translate('Please complete all required fields correctly.'), 15, 512) ?>);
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

            <?php if($errors->any()): ?>
                document.getElementById('validation-summary')?.scrollIntoView({behavior: 'smooth', block: 'start'});
            <?php endif; ?>
        });
    </script>

    <?php if($mapApiKey !== ''): ?>
        <script async
                src="https://maps.googleapis.com/maps/api/js?key=<?php echo e(urlencode($mapApiKey)); ?>&libraries=places&callback=initStoreMap&v=weekly&loading=async">
        </script>
    <?php endif; ?>
<?php $__env->stopPush(); ?>

<?php $__env->startPush('script_2'); ?>
<script>
    document.addEventListener('change', function (event) {
        if (event.target.classList.contains('store-module-radio')) {
            const badge = document.getElementById('selected-module-badge');
            if (badge) badge.textContent = event.target.dataset.moduleName || 'Selected Module';
        }
    });
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.admin.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/admin-views/vendor/index.blade.php ENDPATH**/ ?>