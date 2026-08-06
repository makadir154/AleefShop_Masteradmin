<?php $__env->startSection('title', $module->module_name . ' Stores'); ?>

<?php $__env->startSection('content'); ?>
<div class="content container-fluid">
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col-sm mb-2 mb-sm-0">
                <h1 class="page-header-title"><?php echo e($module->module_name); ?> Stores</h1>
                <p class="text-muted mb-0">Only stores assigned to the <?php echo e($module->module_type); ?> module are shown.</p>
            </div>
            <div class="col-sm-auto">
                <a href="<?php echo e(route('admin.store-panel.modules')); ?>" class="btn btn-outline-primary">Change module</a>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Store</th>
                        <th>Vendor</th>
                        <th>Phone</th>
                        <th>Currency</th>
                        <th>Status</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $stores; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $store): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td>
                            <strong><?php echo e($store->name); ?></strong>
                            <div class="small text-muted">ID: <?php echo e($store->id); ?></div>
                        </td>
                        <td><?php echo e(trim(($store->vendor?->f_name ?? '') . ' ' . ($store->vendor?->l_name ?? '')) ?: ($store->vendor?->email ?? '-')); ?></td>
                        <td><?php echo e($store->phone ?: '-'); ?></td>
                        <td><?php echo e($store->currency_code ?: 'BDT'); ?></td>
                        <td><span class="badge badge-soft-success">Active</span></td>
                        <td class="text-right">
                            <form method="POST" action="<?php echo e(route('admin.store-panel.enter', [$module, $store])); ?>">
                                <?php echo csrf_field(); ?>
                                <button class="btn btn--primary" type="submit">Enter Store Panel</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="6" class="text-center py-5 text-muted">No active store belongs to this module.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if($stores->hasPages()): ?>
            <div class="card-footer"><?php echo e($stores->links()); ?></div>
        <?php endif; ?>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-upgrade\resources\views/admin-views/store-panel/stores.blade.php ENDPATH**/ ?>