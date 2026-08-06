

<?php $__env->startSection('title', translate('Affilaite List')); ?>

<?php $__env->startPush('css_or_js'); ?>
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title mr-3">
                <span class="page-header-icon">
                    <img src="<?php echo e(public_asset('assets/admin/img/people.png')); ?>" class="w--26" alt="">
                </span>
                <span>
                     <?php echo e(translate('messages.affilite_list')); ?>

                </span>
            </h1>
        </div>
        <!-- End Page Header -->

        <!-- Card -->
        <div class="card">
            <!-- Header -->
            <div class="card-header border-0  py-2">
                <h3>
                    <?php echo e(translate('messages.affilite_list')); ?> <span class="badge badge-soft-dark ml-2" id="count"><?php echo e($customers->total()); ?></span>
                </h3>
                <div class="search--button-wrapper justify-content-end">


                    <form class="search-form">
                        <!-- Search -->
                        <div class="input-group input--group">
                            <input id="datatableSearch_" type="search" name="search" class="form-control min-height-40"
                                value="<?php echo e(request()->get('search')); ?>" placeholder="<?php echo e(translate('ex:_name_email_or_phone')); ?>"
                                aria-label="Search" >
                            <button type="submit" class="btn btn--secondary min-height-40"><i class="tio-search"></i></button>

                        </div>
                        <!-- End Search -->
                    </form>
                    <?php if(request()->get('search')): ?>
                    <button type="reset" class="btn btn--primary ml-2 location-reload-to-base" data-url="<?php echo e(url()->full()); ?>"><?php echo e(translate('messages.reset')); ?></button>
                    <?php endif; ?>

                    <!-- Unfold -->
                    <div class="hs-unfold mr-2">
                        <a class="js-hs-unfold-invoker btn btn-sm btn-white dropdown-toggle min-height-40" href="javascript:;"
                            data-hs-unfold-options='{
                                    "target": "#usersExportDropdown",
                                    "type": "css-animation"
                                }'>
                            <i class="tio-download-to mr-1"></i> <?php echo e(translate('messages.export')); ?>

                        </a>

                        <div id="usersExportDropdown"
                            class="hs-unfold-content dropdown-unfold dropdown-menu dropdown-menu-sm-right">
                            <span class="dropdown-header"><?php echo e(translate('messages.download_options')); ?></span>
                            <a id="export-excel" class="dropdown-item" href="<?php echo e(route('admin.customer.export', ['type'=>'excel',request()->getQueryString()])); ?>">
                                <img class="avatar avatar-xss avatar-4by3 mr-2"
                                    src="<?php echo e(public_asset('assets/admin')); ?>/svg/components/excel.svg"
                                    alt="Image Description">
                                <?php echo e(translate('messages.excel')); ?>

                            </a>
                            <a id="export-csv" class="dropdown-item" href="<?php echo e(route('admin.customer.export', ['type'=>'csv',request()->getQueryString()])); ?>">
                                <img class="avatar avatar-xss avatar-4by3 mr-2"
                                    src="<?php echo e(public_asset('assets/admin')); ?>/svg/components/placeholder-csv-format.svg"
                                    alt="Image Description">
                                .<?php echo e(translate('messages.csv')); ?>

                            </a>
                        </div>
                    </div>
                </div>
                <!-- End Row -->
            </div>
            <!-- End Header -->

            <div class="card-body p-0">
                <!-- Table -->
                <div class="table-responsive datatable-custom">
                    <table id="datatable"
                        class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table" data-hs-datatables-options='{
                            "columnDefs": [{
                                "targets": [0],
                                "orderable": false
                            }],
                            "order": [],
                            "info": {
                            "totalQty": "#datatableWithPaginationInfoTotalQty"
                            },
                            "search": "#datatableSearch",
                            "entries": "#datatableEntries",
                            "pageLength": 25,
                            "isResponsive": false,
                            "isShowPaging": false,
                            "paging":false
                        }'>
                        <thead class="thead-light">
                            <tr>
                                <th class="border-0">
                                    <?php echo e(translate('sl')); ?>

                                </th>
                                <th class="table-column-pl-0 border-0"><?php echo e(translate('messages.name')); ?></th>
                                <th class="border-0"><?php echo e(translate('messages.contact_information')); ?></th>
                                <th class="border-0"><?php echo e(translate('messages.coin')); ?></th>
                                <th class="border-0"><?php echo e(translate('messages.pro_coin')); ?></th>
                                <th class="border-0"><?php echo e(translate('messages.pro_active_at')); ?></th>
                                <th class="border-0"><?php echo e(translate('messages.affiliate_request')); ?></th>
                                <th class="border-0"><?php echo e(translate('messages.status')); ?></th>
                                <th class="border-0"><?php echo e(translate('messages.actions')); ?></th>
                            </tr>
                        </thead>
                        <?php
                            $count= 0;
                        ?>
                        <tbody id="set-rows">
                            <?php $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $customer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

                                <tr class="">
                                    <td class="">
                                        <?php echo e((request()->get('show_limit') ?  $count++ : $key  )+ $customers->firstItem()); ?>

                                    </td>
                                    <td class="table-column-pl-0">
                                        <div class="d-flex align-items-center gap-2">
                                            <img class="rounded aspect-1-1 object-cover" width="40" data-onerror-image="<?php echo e(public_asset('assets/admin/img/160x160/img1.jpg')); ?>" src="<?php echo e($customer->image_full_url); ?>" alt="Image Description">
                                            <a href="<?php echo e(route('admin.users.customer.view', [$customer['id']])); ?>" class="text--hover">
                                                <?php echo e($customer['f_name'] ?  $customer['f_name'] . ' ' . $customer['l_name'] : translate('messages.Incomplete_Profile')); ?>

                                            </a>
                                        </div>
                                    </td>
                                    <td>
                                        <div>
                                            <a href="mailto:<?php echo e($customer['email']); ?>">
                                                <?php echo e($customer['email']); ?>

                                            </a>
                                        </div>
                                        <div>
                                            <a href="tel:<?php echo e($customer['phone']); ?>">
                                                <?php echo e($customer['phone']); ?>

                                            </a>
                                        </div>
                                    </td>
                                    <td>
                                        <label class="badge">
                                            <?php echo e($customer->loyalty_point); ?>

                                        </label>
                                    </td>
                                    <td>
                                        <label class="badge">
                                            <?php echo e($customer->pro_account_coin); ?>

                                        </label>
                                    </td>
                                    <td>
                                        <label class="badge">
                                            <?php if($customer->pro_activated_at): ?>
                                            <span class="badge bg-success rounded-pill">Pro</span>
                                            <?php echo e(\App\CentralLogics\Helpers::date_format( $customer->pro_activated_at)); ?>

                                            <?php endif; ?>
                                        </label>
                                    </td>
                                    <td>
                                        <label class="toggle-switch toggle-switch-sm ml-xl-4" for="stocksCheckbox<?php echo e($customer->id); ?>">
                                            <?php if($customer->affiliate_requested_at && !$customer->affiliate_request_approved_at): ?>
                                            <input type="checkbox" data-url="<?php echo e(route('admin.users.customer.affiliate.approve', [$customer->id, $customer->status ? 0 : 1])); ?>" data-message="<?php echo e(translate('messages.you_want_to_accept_affiliate_request_this_customer')); ?>"
                                                class="toggle-switch-input status_change_alert" id="stocksCheckbox<?php echo e($customer->id); ?>"
                                                >
                                            <span class="toggle-switch-label">
                                                <span class="toggle-switch-indicator"></span>
                                            </span>

                                           
                                            <?php endif; ?>
                                        </label>
                                    </td>
                                    <td>
                                        <label class="badge">
                                            <?php if($customer->affiliate_request_approved_at): ?>
                                            <span class="badge rounded-pill">Request Approved</span>
                                            <?php echo e(\App\CentralLogics\Helpers::date_format( $customer->affiliate_request_approved_at)); ?>

                                           

                                            <?php endif; ?>

                                            <?php if($customer->affiliate_requested_at && !$customer->affiliate_request_approved_at): ?>

                                            <span class="badge badge-warning rounded-pill">New Affiliate Request</span>

                                            <?php endif; ?>
                                        </label>
                                    </td>
                                    <td>
                                        <a class="btn action-btn btn--warning btn-outline-warning"
                                            href="<?php echo e(route('admin.users.customer.view', [$customer['id']])); ?>"
                                            title="<?php echo e(translate('messages.view_customer')); ?>"><i
                                                class="tio-visible-outlined"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
                <!-- End Table -->
            </div>

            <?php if(count($customers) !== 0): ?>
            <hr>
            <?php endif; ?>
            <div class="page-area">
                <?php echo $customers->withQueryString()->links(); ?>

            </div>
            <?php if(count($customers) === 0): ?>
            <div class="empty--data">
                <img src="<?php echo e(public_asset('assets/admin/svg/illustrations/sorry.svg')); ?>" alt="public">
                <h5>
                    <?php echo e(translate('no_data_found')); ?>

                </h5>
            </div>
            <?php endif; ?>

        </div>
        <!-- End Card -->
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('script_2'); ?>
    <script src="<?php echo e(public_asset('assets/admin')); ?>/js/view-pages/customer-list.js"></script>
    <script>
        "use strict";

        $('.status_change_alert').on('click', function (event) {
            let url = $(this).data('url');
            let message = $(this).data('message');
            status_change_alert(url, message, event)
        })

        function status_change_alert(url, message, e) {
            e.preventDefault();
            Swal.fire({
                title: '<?php echo e(translate('messages.Are you sure?')); ?>',
                text: message,
                type: 'warning',
                showCancelButton: true,
                cancelButtonColor: 'default',
                confirmButtonColor: '#FC6A57',
                cancelButtonText: '<?php echo e(translate('messages.no')); ?>',
                confirmButtonText: '<?php echo e(translate('messages.Yes')); ?>',
                reverseButtons: true
            }).then((result) => {
                if (result.value) {
                    location.href = url;
                }
            })
        }

    </script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.admin.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/admin-views/customer/affiliate-list.blade.php ENDPATH**/ ?>