<?php $__env->startSection('content'); ?>
<div class="sp-rapid-report-page">
    <div class="sp-page-head">
        <div>
            <h1>All Reports</h1>
            <p>Trader, sales, order, purchase, financial, inventory and tax reports.</p>
        </div>
    </div>

    <div class="sp-report-catalog">
        <?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group => $reports): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <section class="sp-report-catalog-group">
                <h3><?php echo e($group); ?></h3>
                <div class="sp-report-catalog-links">
                    <?php $__currentLoopData = $reports; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $slug => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <a href="<?php echo e(route('store-panel.rapid_reports.show', $slug)); ?>"><?php echo e($label); ?></a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </section>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/reports/rapid/index.blade.php ENDPATH**/ ?>