<?php $__env->startSection('title', 'Store ERP Modules'); ?>

<?php $__env->startSection('content'); ?>
<div class="content container-fluid">
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col-sm mb-2 mb-sm-0">
                <h1 class="page-header-title">Store ERP Modules</h1>
                <p class="text-muted mb-0">Select a module to view and enter its stores.</p>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <?php $__empty_1 = true; $__currentLoopData = $modules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $module): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <div class="col-md-6 col-xl-4">
                <a class="card h-100 text-decoration-none" href="<?php echo e(route('admin.store-panel.stores', ['module' => $module->id, 'module_id' => $module->id])); ?>">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between gap-3">
                            <div>
                                <span class="badge badge-soft-primary text-uppercase mb-2"><?php echo e($module->module_type); ?></span>
                                <h3 class="mb-1 text-dark"><?php echo e($module->module_name); ?></h3>
                                <p class="text-muted mb-0"><?php echo e($module->stores_count); ?> active store(s)</p>
                            </div>
                            <span class="btn btn--primary text-white">Open stores</span>
                        </div>
                    </div>
                </a>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <div class="col-12">
                <div class="alert alert-warning">No active module is available.</div>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/admin-views/store-panel/modules.blade.php ENDPATH**/ ?>