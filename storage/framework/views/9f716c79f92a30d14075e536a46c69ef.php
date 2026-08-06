<?php $__env->startSection('title', translate('messages.stores')); ?>

<?php $__env->startSection('content'); ?>
<div class="content container-fluid">
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col-sm mb-2 mb-sm-0">
                <h1 class="page-header-title">
                    <span class="page-header-icon"><img src="<?php echo e(public_asset('assets/admin/img/store.png')); ?>" class="w--26" alt=""></span>
                    <span><?php echo e(translate('messages.store_list')); ?></span>
                    <span class="badge badge-soft-dark ml-2"><?php echo e($stores->total()); ?></span>
                </h1>
                <p class="text-muted mb-0">Select a store to manage it or open its integrated Store ERP panel.</p>
            </div>
            <div class="col-sm-auto">
                <a href="<?php echo e(route('admin.store-panel.modules')); ?>" class="btn btn--primary">
                    <i class="tio-apps mr-1"></i> Store ERP Modules
                </a>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header border-0">
            <form action="<?php echo e(route('admin.store.list')); ?>" method="GET" class="w-100">
                <div class="row g-2 align-items-center">
                    <div class="col-md-8 col-lg-6">
                        <div class="input-group input--group">
                            <input type="search" name="search" class="form-control" value="<?php echo e(request('search')); ?>" placeholder="<?php echo e(translate('messages.search_by_store_name_email_or_phone')); ?>">
                            <div class="input-group-append">
                                <button type="submit" class="btn btn--secondary"><i class="tio-search"></i></button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 col-lg-3">
                        <select name="type" class="form-control" onchange="this.form.submit()">
                            <option value="all" <?php echo e(request('type', $type ?? 'all') === 'all' ? 'selected' : ''); ?>><?php echo e(translate('messages.all')); ?></option>
                            <option value="commission" <?php echo e(request('type', $type ?? 'all') === 'commission' ? 'selected' : ''); ?>><?php echo e(translate('messages.commission')); ?></option>
                            <option value="subscription" <?php echo e(request('type', $type ?? 'all') === 'subscription' ? 'selected' : ''); ?>><?php echo e(translate('messages.subscription')); ?></option>
                        </select>
                    </div>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table">
                <thead class="thead-light">
                    <tr>
                        <th><?php echo e(translate('messages.sl')); ?></th>
                        <th><?php echo e(translate('messages.store')); ?></th>
                        <th><?php echo e(translate('messages.vendor')); ?></th>
                        <th><?php echo e(translate('messages.module')); ?></th>
                        <th><?php echo e(translate('messages.currency')); ?></th>
                        <th><?php echo e(translate('messages.status')); ?></th>
                        <th class="text-center"><?php echo e(translate('messages.action')); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $stores; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $store): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php
                        $vendorName = trim(($store->vendor?->f_name ?? '') . ' ' . ($store->vendor?->l_name ?? ''));
                        $module = $store->module;
                    ?>
                    <tr>
                        <td><?php echo e($stores->firstItem() + $key); ?></td>
                        <td>
                            <strong class="text-dark"><?php echo e($store->name); ?></strong>
                            <div class="small text-muted"><?php echo e($store->email ?: $store->phone); ?></div>
                        </td>
                        <td>
                            <div><?php echo e($vendorName ?: ($store->vendor?->email ?? '-')); ?></div>
                            <div class="small text-muted"><?php echo e($store->vendor?->phone ?? '-'); ?></div>
                        </td>
                        <td>
                            <span class="badge badge-soft-primary"><?php echo e($module?->module_name ?? '-'); ?></span>
                        </td>
                        <td><?php echo e($store->currency_code ?: config('currency.default', 'BDT')); ?></td>
                        <td>
                            <?php if((int) $store->status === 1): ?>
                                <span class="badge badge-soft-success"><?php echo e(translate('messages.active')); ?></span>
                            <?php else: ?>
                                <span class="badge badge-soft-danger"><?php echo e(translate('messages.inactive')); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="btn--container justify-content-center">
                                <?php if($module): ?>
                                    <form method="POST" action="<?php echo e(route('admin.store-panel.enter', [$module->id, $store->id])); ?>">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="btn btn-sm btn--primary" title="Open Store ERP">
                                            <i class="tio-launch"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>

                            </div>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5">
                            <img class="mb-3" src="<?php echo e(public_asset('assets/admin/svg/illustrations/sorry.svg')); ?>" alt="" style="width: 7rem;">
                            <p class="mb-0 text-muted"><?php echo e(translate('messages.no_data_found')); ?></p>
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if($stores->hasPages()): ?>
            <div class="card-footer border-0">
                <?php echo e($stores->appends(request()->query())->links()); ?>

            </div>
        <?php endif; ?>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-upgrade\resources\views/admin-views/vendor/list.blade.php ENDPATH**/ ?>