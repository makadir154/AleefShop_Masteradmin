<div class="r-topnav">
    <a href="<?php echo e(route('store-panel.restaurant.pos.order')); ?>" class="<?php echo e(request()->routeIs('store-panel.restaurant.pos.order') ? 'active' : ''); ?>">🍽 Order POS</a>
    <a href="<?php echo e(route('store-panel.restaurant.pos.kitchen')); ?>" class="<?php echo e(request()->routeIs('store-panel.restaurant.pos.kitchen') ? 'active' : ''); ?>">👨‍🍳 Kitchen</a>
    <a href="<?php echo e(route('store-panel.restaurant.pos.ongoing')); ?>" class="<?php echo e(request()->routeIs('store-panel.restaurant.pos.ongoing') ? 'active' : ''); ?>">🧾 Ongoing Orders</a>
    <a href="<?php echo e(route('store-panel.online-orders.index')); ?>" class="<?php echo e(request()->routeIs('store-panel.online-orders.*') ? 'active' : ''); ?>">🌐 Online Orders</a>
</div><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/restaurant_pos/nav.blade.php ENDPATH**/ ?>