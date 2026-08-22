<?php $__env->startSection('content'); ?>
<div class="sp-compact-page max-w-[1500px] mx-auto">
    <div class="sp-page-head flex flex-wrap items-center justify-between gap-2 mb-2">
        <div><h1 class="font-black">Store Subscription</h1><p class="text-gray-500">Request, renew or change subscription without leaving Store Panel.</p></div>
    </div>

    <?php if(session('success')): ?><div class="border bg-green-50 p-2 text-green-800 mb-2"><?php echo e(session('success')); ?></div><?php endif; ?>
    <?php if($errors->any()): ?><div class="border bg-red-50 p-2 text-red-800 mb-2"><?php echo e($errors->first()); ?></div><?php endif; ?>

    <div class="grid lg:grid-cols-3 gap-2 mb-2">
        <section class="sp-form-panel lg:col-span-2">
            <div class="font-black mb-1">Current Plan</div>
            <table class="w-full">
                <tbody>
                <tr><th class="text-left">Store</th><td><?php echo e($store->name); ?></td></tr>
                <tr><th class="text-left">Business Model</th><td><?php echo e(ucfirst($store->store_business_model ?? 'commission')); ?></td></tr>
                <tr><th class="text-left">Package</th><td><?php echo e($activeSubscription?->package?->package_name ?? 'No active package'); ?></td></tr>
                <tr><th class="text-left">Expiry</th><td><?php echo e($activeSubscription?->expiry_date ?? '-'); ?></td></tr>
                <tr><th class="text-left">Products / Orders</th><td><?php echo e($activeSubscription?->max_product ?? '-'); ?> / <?php echo e($activeSubscription?->max_order ?? '-'); ?></td></tr>
                </tbody>
            </table>
        </section>
        <section class="sp-form-panel">
            <div class="font-black mb-1">Request Status</div>
            <?php if($pendingRequest): ?>
                <div class="border bg-amber-50 p-2 mb-2"><b>Pending:</b> <?php echo e(ucfirst($pendingRequest->request_type)); ?> <?php if($pendingRequest->package): ?> · <?php echo e($pendingRequest->package->package_name); ?> <?php endif; ?></div>
                <form method="POST" action="<?php echo e(route('store-panel.subscription.request.cancel',$pendingRequest)); ?>"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button class="sp-btn">Cancel Pending Request</button></form>
            <?php else: ?>
                <div class="text-gray-500">No pending request.</div>
                <?php if($activeSubscription): ?>
                    <form method="POST" action="<?php echo e(route('store-panel.subscription.request')); ?>" class="mt-2"><?php echo csrf_field(); ?><input type="hidden" name="request_type" value="cancel"><button class="sp-btn">Request Subscription Cancellation</button></form>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </div>

    <section class="sp-table-card mb-2">
        <div class="border-b px-2 py-1.5 font-black">Available Packages</div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead><tr><th>Package</th><th>Price</th><th>Validity</th><th>Max Products</th><th>Max Orders</th><th>POS</th><th>Action</th></tr></thead>
                <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $packages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $package): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><b><?php echo e($package->package_name); ?></b><div class="text-gray-500"><?php echo e($package->text); ?></div></td>
                        <td><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::formatAmount($package->price)); ?></td>
                        <td><?php echo e($package->validity); ?> days</td><td><?php echo e($package->max_product); ?></td><td><?php echo e($package->max_order); ?></td><td><?php echo e($package->pos ? 'Yes' : 'No'); ?></td>
                        <td>
                            <?php if($activeSubscription && (int)$activeSubscription->package_id === (int)$package->id): ?>
                                <form method="POST" action="<?php echo e(route('store-panel.subscription.request')); ?>"><?php echo csrf_field(); ?><input type="hidden" name="package_id" value="<?php echo e($package->id); ?>"><input type="hidden" name="request_type" value="renew"><button class="sp-btn" <?php if($pendingRequest): echo 'disabled'; endif; ?>>Request Renewal</button></form>
                            <?php else: ?>
                                <form method="POST" action="<?php echo e(route('store-panel.subscription.request')); ?>"><?php echo csrf_field(); ?><input type="hidden" name="package_id" value="<?php echo e($package->id); ?>"><input type="hidden" name="request_type" value="<?php echo e($activeSubscription ? 'change' : 'subscribe'); ?>"><button class="sp-btn" <?php if($pendingRequest): echo 'disabled'; endif; ?>><?php echo e($activeSubscription ? 'Request Plan Change' : 'Request Plan'); ?></button></form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="7" class="text-center text-gray-500">No active packages found.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="sp-table-card">
        <div class="border-b px-2 py-1.5 font-black">Subscription Request History</div>
        <div class="overflow-x-auto"><table class="w-full"><thead><tr><th>Date</th><th>Request</th><th>Package</th><th>Status</th><th>Note</th><th>Processed</th></tr></thead><tbody>
        <?php $__empty_1 = true; $__currentLoopData = $requests; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><tr><td><?php echo e($r->created_at?->format('Y-m-d H:i')); ?></td><td><?php echo e(ucfirst($r->request_type)); ?></td><td><?php echo e($r->package?->package_name ?? '-'); ?></td><td><?php echo e(ucfirst($r->status)); ?></td><td><?php echo e($r->note ?? '-'); ?></td><td><?php echo e($r->processed_at?->format('Y-m-d H:i') ?? '-'); ?></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="6" class="text-center text-gray-500">No subscription request yet.</td></tr><?php endif; ?>
        </tbody></table></div>
    </section>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/subscription/index.blade.php ENDPATH**/ ?>