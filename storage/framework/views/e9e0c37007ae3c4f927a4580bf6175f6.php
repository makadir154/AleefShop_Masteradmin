<div id="headerMain" class="d-none">
    <header id="header"
            class="navbar navbar-expand-lg navbar-fixed navbar-height navbar-flush navbar-container navbar-bordered pr-0">
        <div class="navbar-nav-wrap">

            <div class="navbar-nav-wrap-content-left d-xl-none admin-mobile-nav-toggle">
                <!-- Navbar Vertical Toggle -->
                <button type="button"
                        class="js-navbar-vertical-aside-toggle-invoker close admin-mobile-sidebar-toggle"
                        aria-label="Toggle admin sidebar"
                        title="Toggle sidebar">
                    <svg class="admin-mobile-menu-icon" width="22" height="22" viewBox="0 0 24 24"
                         fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M4 6H20M4 12H20M4 18H20"
                              stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </button>
                <!-- End Navbar Vertical Toggle -->
            </div>

            <!-- Secondary Content -->
            <div class="navbar-nav-wrap-content-right flex-grow-1 w-0">
                <!-- Navbar -->
                <ul class="navbar-nav align-items-center flex-row flex-grow-1 __navbar-nav">

                    <li class="nav-item __nav-item">
                        <a href="<?php echo e(route('admin.users.dashboard')); ?>" id="tourb-6"
                           class="__nav-link <?php echo e(Request::is('admin/users*') ? 'active' : ''); ?>">
                            <img src="<?php echo e(public_asset('assets/admin/img/new-img/user.svg')); ?>" alt="public/img">
                            <span><?php echo e(translate('Users')); ?></span>
                        </a>
                    </li>

                    <li class="nav-item __nav-item">
                        <a href="<?php echo e(route('admin.transactions.store.withdraw_list')); ?>" id="tourb-7"
                           class="__nav-link <?php echo e(Request::is('admin/transactions*') ? 'active' : ''); ?>">
                            <img src="<?php echo e(public_asset('assets/admin/img/new-img/transaction-and-report.svg')); ?>"
                                 alt="public/img">
                            <span><?php echo e(translate('Transactions & Reports')); ?></span>
                        </a>
                    </li>

                    <li class="nav-item __nav-item">
                        <a href="<?php echo e(route('admin.business-settings.business-setup')); ?>" id="tourb-3"
                           class="__nav-link <?php echo e(Request::is('admin/business-settings*') ? 'active' : ''); ?>">
                            <img src="<?php echo e(public_asset('assets/admin/img/new-img/setting-icon.svg')); ?>" alt="public/img">
                            <span><?php echo e(translate('messages.Settings')); ?></span>
                            <svg width="14" viewBox="0 0 14 14" fill="none">
                                <path d="M2.33325 5.25L6.99992 9.91667L11.6666 5.25" stroke="#006161" stroke-width="1.5"
                                      stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </a>
                        <div class="__nav-module" id="tourb-4">
                            <div class="__nav-module-header">
                                <div class="inner">
                                    <h4><?php echo e(translate('Settings')); ?></h4>
                                    <p>
                                        <?php echo e(translate('Monitor your business general settings from here')); ?>

                                    </p>
                                </div>
                            </div>
                            <div class="__nav-module-body">
                                <ul>
                                    <?php if(\App\CentralLogics\Helpers::module_permission_check('module')): ?>
                                        <li>
                                            <a href="<?php echo e(route('admin.business-settings.module.index')); ?>"
                                               class="next-tour">
                                                <img
                                                    src="<?php echo e(public_asset('assets/admin/img/navbar-setting-icon/module.svg')); ?>"
                                                    alt="">
                                                <span><?php echo e(translate('System Module Setup')); ?></span>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                    <?php if(\App\CentralLogics\Helpers::module_permission_check('zone')): ?>
                                        <li>
                                            <a href="<?php echo e(route('admin.business-settings.zone.home')); ?>"
                                               class="next-tour">
                                                <img
                                                    src="<?php echo e(public_asset('assets/admin/img/navbar-setting-icon/location.svg')); ?>"
                                                    alt="">
                                                <span><?php echo e(translate('Zone Setup')); ?></span>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                    <?php if(\App\CentralLogics\Helpers::module_permission_check('settings')): ?>
                                        <li>
                                            <a href="<?php echo e(route('admin.business-settings.business-setup')); ?>"
                                               class="next-tour">
                                                <img
                                                    src="<?php echo e(public_asset('assets/admin/img/navbar-setting-icon/business.svg')); ?>"
                                                    alt="">
                                                <span><?php echo e(translate('Business Settings')); ?></span>
                                            </a>
                                        </li>
                                    <?php endif; ?>











                                    <?php if(\App\CentralLogics\Helpers::module_permission_check('settings')): ?>
                                        <li>
                                            <a href="<?php echo e(route('admin.business-settings.third-party.payment-method')); ?>"
                                               class="next-tour">
                                                <img
                                                    src="<?php echo e(public_asset('assets/admin/img/navbar-setting-icon/third-party.svg')); ?>"
                                                    alt="">
                                                <span><?php echo e(translate('3rd Party')); ?></span>
                                            </a>
                                        </li>
                                        <li>
                                            <a href="<?php echo e(route('admin.business-settings.social-media.index')); ?>"
                                               class="next-tour">
                                                <img
                                                    src="<?php echo e(public_asset('assets/admin/img/navbar-setting-icon/social.svg')); ?>"
                                                    alt="">
                                                <span><?php echo e(translate('Social Media and Page Setup')); ?></span>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                                <div class="text-center mt-2">
                                    <a href="<?php echo e(route('admin.business-settings.business-setup')); ?>"
                                       class="next-tour"><?php echo e(translate('View All')); ?></a>
                                </div>
                            </div>
                        </div>
                    </li>
                    <?php if(\App\CentralLogics\Helpers::module_permission_check('order')): ?>
                        <li class="nav-item __nav-item">
                            <a href="<?php echo e(route('admin.dispatch.dashboard')); ?>" id="tourb-8"
                               class="__nav-link <?php echo e(Request::is('admin/dispatch*') ? 'active' : ''); ?>">
                                <img src="<?php echo e(public_asset('assets/admin/img/new-img/dispatch.svg')); ?>" alt="public/img">
                                <span><?php echo e(translate('Dispatch Management')); ?></span>
                            </a>
                        </li>
                    <?php endif; ?>

                    <li class="nav-item max-sm-m-0 ml-auto mr-lg-3 admin-country-nav">
                        <!-- Country Selector -->
                        <div class="hs-unfold">
                            <div class="topbar-text dropdown disable-autohide text-capitalize d-flex">
                                <?php
                                    $selectedCountryCode = session('selected_country', 'AE');
                                    if ($selectedCountryCode === 'all') {
                                        $selectedCountry = null;
                                    } else {
                                        $selectedCountry = \App\Models\Country::where('iso2', $selectedCountryCode)->first();
                                        if (!$selectedCountry) {
                                            $selectedCountry = \App\Models\Country::where('is_default', true)->first();
                                            if (!$selectedCountry) {
                                                $selectedCountry = \App\Models\Country::where('iso2', 'AE')->first();
                                            }
                                        }
                                    }
                                ?>
                                <a class="topbar-link dropdown-toggle d-flex align-items-center justify-content-center title-color country-selector-btn"
                                   href="#"
                                   onclick="openCountryDropdown(event)"
                                   id="countrySelector"
                                   data-country-code="<?php echo e($selectedCountry ? $selectedCountry->iso2 : 'all'); ?>"
                                   aria-label="<?php echo e(translate('Select country')); ?>"
                                   title="<?php echo e($selectedCountry ? $selectedCountry->name : translate('All Countries')); ?>"
                                   aria-haspopup="true"
                                   aria-expanded="false">
                                    <img id="selectedCountryFlag"
                                         src="<?php echo e($selectedCountry ? $selectedCountry->flag_url : public_asset('assets/admin/img/all.png')); ?>"
                                         alt="<?php echo e($selectedCountry ? $selectedCountry->name : translate('All Countries')); ?>"
                                         class="admin-country-flag">
                                    <span id="selectedCountryName" class="admin-country-label"><?php echo e($selectedCountry ? $selectedCountry->name : translate('All Countries')); ?></span>
                                    <svg class="admin-country-caret" width="12" height="12" viewBox="0 0 12 12" fill="none" aria-hidden="true">
                                        <path d="M3 4.5L6 7.5L9 4.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </a>
                                <div class="dropdown-menu country-menu admin-country-menu" id="countryDropdown" aria-labelledby="countrySelector">
                                    <!-- Countries will be loaded here -->
                                </div>
                            </div>
                        </div>
                    </li>
                    
                    <li class="nav-item max-sm-m-0 mr-lg-3 admin-message-nav">
                        <a class="btn btn-icon rounded-circle nav-msg-icon"
                           href="<?php echo e(route('admin.message.list')); ?>">
                            <img src="<?php echo e(public_asset('assets/admin/img/new-img/message-icon.svg')); ?>" alt="public/img">
                            <?php ($message=\App\Models\Conversation::whereUserType('admin')->whereHas('last_message', function($query) {
                                $query->whereColumn('conversations.sender_id', 'messages.sender_id');
                            })->where('unread_message_count', '>', 0)->count()); ?>
                            <?php if($message!=0): ?>
                                <span class="btn-status btn-status-danger"><?php echo e($message); ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item max-sm-m-0 admin-language-nav">
                        <div class="hs-unfold">
                            <div>
                                <?php ( $local = session()->has('local')?session('local'): null); ?>
                                <?php ($lang = \App\Models\BusinessSetting::where('key', 'system_language')->first()); ?>
                                <?php if($lang): ?>
                                    <div
                                        class="topbar-text dropdown disable-autohide text-capitalize d-flex">
                                        <a class="topbar-link dropdown-toggle d-flex align-items-center justify-content-center title-color admin-language-btn"
                                           href="#" data-toggle="dropdown" aria-label="<?php echo e(translate('Change language')); ?>">
                                            <?php $__currentLoopData = json_decode($lang['value'],true); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $data): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <?php if($data['code']==$local): ?>
                                                    <span class="admin-language-code"><?php echo e(strtoupper($data['code'])); ?></span>

                                                <?php elseif(!$local &&  $data['default'] == true): ?>
                                                    <span class="admin-language-code"><?php echo e(strtoupper($data['code'])); ?></span>
                                                <?php endif; ?>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </a>
                                        <ul class="dropdown-menu lang-menu">
                                            <?php $__currentLoopData = json_decode($lang['value'],true); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key =>$data): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <?php if($data['status']==1): ?>
                                                    <li>
                                                        <a class="dropdown-item py-1"
                                                           href="<?php echo e(route('admin.lang',[$data['code']])); ?>">
                                                            <span class="text-capitalize"><?php echo e($data['code']); ?></span>
                                                        </a>
                                                    </li>
                                                <?php endif; ?>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </li>
                    <?php ($mod = \App\Models\Module::find(Config::get('module.current_module_id'))); ?>
                    <li class="nav-item __nav-item admin-module-nav">
                        <a href="javascript:void(0)" class="__nav-link module--nav-icon admin-module-selector" id="tourb-0" aria-label="<?php echo e(translate('Select module')); ?>">
                            <?php if($mod): ?>
                                <img src="<?php echo e($mod->icon_full_url); ?>"
                                     class="onerror-image admin-module-desktop-icon"
                                     data-onerror-image="<?php echo e(public_asset('assets/admin/img/new-img/module-icon.svg')); ?>"
                                     width="20px" alt="public/img">
                            <?php else: ?>
                                <img src="<?php echo e(public_asset('assets/admin/img/new-img/module-icon.svg')); ?>"
                                     class="admin-module-desktop-icon"
                                     alt="public/img">
                            <?php endif; ?>
                            <svg class="admin-module-mobile-icon" width="18" height="18" viewBox="0 0 24 24"
                                 fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                <rect x="3.5" y="3.5" width="6" height="6" rx="1.25" stroke="currentColor" stroke-width="1.8"/>
                                <rect x="14.5" y="3.5" width="6" height="6" rx="1.25" stroke="currentColor" stroke-width="1.8"/>
                                <rect x="3.5" y="14.5" width="6" height="6" rx="1.25" stroke="currentColor" stroke-width="1.8"/>
                                <rect x="14.5" y="14.5" width="6" height="6" rx="1.25" stroke="currentColor" stroke-width="1.8"/>
                            </svg>
                            <span class="text-white admin-module-label"><?php echo e($mod ? $mod->module_name : translate('modules')); ?></span>
                            <img src="<?php echo e(public_asset('assets/admin/img/new-img/angle-white.svg')); ?>"
                                 class="d-none d-lg-block ml-xl-2 admin-module-angle" alt="public/img">
                        </a>
                        <div class="__nav-module style-2" id="tourb-1">
                            <?php ($modules = \App\Models\Module::when(auth('admin')->user()->zone_id, function($query){
                                $query->whereHas('zones',function($query){
                                    $query->where('zone_id',auth('admin')->user()->zone_id);
                                });
                            })->Active()->get()); ?>
                            <?php if(isset($modules) && ($modules->count()>0)): ?>
                                <div class="__nav-module-header">
                                    <div class="inner">
                                        <div class="row g-3 align-items-center">
                                            <div class="col-6">
                                                <h5><?php echo e(translate('Modules Section')); ?></h5>
                                                <p class="m-0">
                                                    <?php echo e(translate('Select Module & Monitor your business module wise')); ?>

                                                </p>
                                            </div>























                                        </div>
                                    </div>
                                </div>
                                <div class="__nav-module-body">
                                    <div class="__nav-module-items">
                                        <?php $__currentLoopData = $modules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $module): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <a href="<?php echo e(route('admin.store-panel.stores', ['module' => $module->id, 'module_id' => $module->id])); ?>"
                                               class="__nav-module-item <?php echo e(Config::get('module.current_module_id') == $module->id?'active':''); ?>">
                                                <div class="img w--70px ">
                                                    <img src="<?php echo e($module?->icon_full_url); ?>"

                                                         data-onerror-image="<?php echo e(public_asset('assets/admin/img/new-img/module/e-shop.svg')); ?>"
                                                         alt="new-img" class="mw-100 onerror-image">
                                                </div>
                                                <div>
                                                    <?php echo e($module->module_name); ?>

                                                </div>
                                            </a>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        <?php if(\App\CentralLogics\Helpers::module_permission_check('module')): ?>
                                            <a href="<?php echo e(route('admin.business-settings.module.create')); ?>"
                                               class="__nav-module-item" data-toggle="tooltip"
                                               data-placement="top" title="<?php echo e(translate('add_new_module')); ?>">
                                                <i class="tio-add display-3"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="__nav-module-body text-center py-5">
                                    <img class="w--120px" src="<?php echo e(public_asset('assets/admin/img/empty-box.png')); ?>"
                                         alt="">
                                    <h2 class="my-4"><?php echo e(translate('Please, Enable or Create Module First')); ?></h2>
                                    <a href="<?php echo e(route('admin.business-settings.module.index')); ?>"
                                       class="btn btn--primary"><?php echo e(translate('messages.Module Setup')); ?></a>
                                </div>
                            <?php endif; ?>
                        </div>
                        </li>
                </ul>
                <!-- End Navbar -->
            </div>
            <!-- End Secondary Content -->
        </div>
    </header>
</div>
<div id="headerFluid" class="d-none"></div>
<div id="headerDouble" class="d-none"></div>

<div class="toggle-tour">
    <a href="https://youtube.com/playlist?list=PLLFMbDpKMZBxgtX3n3rKJvO5tlU8-ae2Y" target="_blank"
       class="d-flex align-items-center gap-10px">
        <img src="<?php echo e(public_asset('assets/admin/img/tutorial.svg')); ?>" alt="">
        <span>
            <span class="text-capitalize"><?php echo e(translate('Turotial')); ?></span>
        </span>
    </a>
    <div class="d-flex align-items-center gap-10px restart-Tour">
        <img src="<?php echo e(public_asset('assets/admin/img/tour.svg')); ?>" alt="">
        <span>
            <span class="text-capitalize"><?php echo e(translate('Tour')); ?></span>
        </span>
    </div>
</div>
<?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/layouts/admin/partials/_header.blade.php ENDPATH**/ ?>