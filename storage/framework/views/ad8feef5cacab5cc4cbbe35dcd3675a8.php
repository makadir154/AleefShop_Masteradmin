<?php $__env->startPush('style'); ?>
<style>
    .restaurant-menu-editor .rm-title { font-size: 18px !important; }
    .restaurant-menu-editor .rm-subtitle { font-size: 13px !important; }
    .restaurant-menu-editor label,
    .restaurant-menu-editor .rm-help,
    .restaurant-menu-editor li { font-size: 12.5px !important; }
    .restaurant-menu-editor input:not([type="checkbox"]):not([type="radio"]),
    .restaurant-menu-editor select,
    .restaurant-menu-editor textarea {
        font-size: 13px !important;
    }
    .restaurant-menu-editor table,
    .restaurant-menu-editor table th,
    .restaurant-menu-editor table td { font-size: 12px !important; }
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<div class="restaurant-menu-editor p-4 space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="rm-title font-bold">Create Restaurant Menu</h1>
            <p class="rm-subtitle text-gray-500">Create a prepared menu, variations and ingredient recipe for Restaurant POS.</p>
        </div>
        <a href="<?php echo e(route('store-panel.restaurant.menus.index')); ?>" class="btn-primary">Back to Menus</a>
    </div>

    <?php if($errors->any()): ?>
        <div class="border border-red-300 bg-red-50 text-red-700 rounded-lg p-3">
            <div class="font-bold mb-1">Please fix the following:</div>
            <ul class="list-disc pl-5 space-y-1">
                <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li><?php echo e($error); ?></li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php echo $__env->make('store-panel::restaurant_menus.partials.form', [
        'action' => route('store-panel.restaurant.menus.store'),
        'method' => 'POST',
        'menu' => null,
    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/restaurant_menus/create.blade.php ENDPATH**/ ?>