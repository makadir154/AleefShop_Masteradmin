<?php if(session('success')): ?> <div class="p-4 rounded-xl bg-emerald-50 text-emerald-700 font-bold"><?php echo e(session('success')); ?></div> <?php endif; ?>
<?php if(session('error')): ?> <div class="p-4 rounded-xl bg-red-50 text-red-700 font-bold"><?php echo e(session('error')); ?></div> <?php endif; ?>
<?php if($errors->any()): ?> <div class="p-4 rounded-xl bg-red-50 text-red-700"><b>Validation error:</b> <?php echo e($errors->first()); ?></div> <?php endif; ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/store_panel/inventory/_flash.blade.php ENDPATH**/ ?>