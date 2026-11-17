<?php
    $r = restaurant();
    $user = \App\StorePanel\Helpers\storeConfigHelper::actor();
    $currentStore = \App\StorePanel\Helpers\storeConfigHelper::store();
    $availableStores = \App\StorePanel\Helpers\storeConfigHelper::vendorStores();
    $moduleLabel = \App\StorePanel\Helpers\storeConfigHelper::moduleLabel();
    $currencyCode = \App\StorePanel\Helpers\storeConfigHelper::currencyCode();
    $isAdminContext = \App\StorePanel\Helpers\storeConfigHelper::isAdmin();
    $storePointBalance = (float) ($currentStore?->coin ?? 0);
    $moduleType = \App\StorePanel\Helpers\storeConfigHelper::moduleType();
    $storeCategory = strtolower((string) ($currentStore?->store_category ?? ''));
    $isRestaurantContext = in_array($moduleType, ['restaurant','food'], true) || str_contains($storeCategory, 'food');
    if ($moduleType === 'ecommerce') {
        $quickPosRoute = 'store-panel.ecommerce.orders.create';
        $quickPosLabel = 'New Order';
    } elseif ($moduleType === 'pharmacy') {
        $quickPosRoute = 'store-panel.pos-register-flow.start';
        $quickPosLabel = 'Pharmacy POS';
    } elseif ($isRestaurantContext) {
        $quickPosRoute = 'store-panel.pos-register-flow.start';
        $quickPosLabel = 'Order';
    } else {
        $quickPosRoute = \App\StorePanel\Helpers\storeConfigHelper::posRouteName() ?: 'store-panel.pos.index';
        $quickPosLabel = 'POS';
    }

    $countries = [
        ['name' => 'All Countries', 'code' => '', 'flag' => '🌐'],
        ['name' => 'Bangladesh (BDT)', 'code' => 'BD', 'flag' => '🇧🇩'],
        ['name' => 'India (INR)', 'code' => 'IN', 'flag' => '🇮🇳'],
        ['name' => 'Pakistan (PKR)', 'code' => 'PK', 'flag' => '🇵🇰'],
        ['name' => 'United Arab Emirates (AED)', 'code' => 'AE', 'flag' => '🇦🇪'],
        ['name' => 'United States (USD)', 'code' => 'US', 'flag' => '🇺🇸'],
    ];

    $languages = [['name' => 'En', 'code' => 'en']];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>" />

    <title><?php echo e($currentStore?->name ?? 'Store'); ?> - <?php echo e($moduleLabel); ?> ERP</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?php echo e(asset('store-panel/assets/style.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('store-panel/assets/compact-theme.css')); ?>">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="<?php echo e(asset('store-panel/assets/js/jquery.min.js')); ?>"></script>

    <?php echo $__env->yieldPushContent('style'); ?>
    <?php echo $__env->make('store-panel::layouts.partials.suggestion-readability', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</head>

<body class="app-shell min-h-screen flex">

    
    <div id="mobile-overlay" class="mobile-overlay"></div>

    
    <aside id="mobile-sidebar" class="mobile-sidebar lg:hidden flex flex-col">
        <div class="flex-1 overflow-y-auto">
            <?php echo $__env->make('store-panel::layouts.partials.sidebar-nav', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    </aside>

    
    <aside class="app-sidebar w-64 hidden lg:flex flex-col flex-shrink-0">
        <div class="flex-1 overflow-y-auto">
            <?php echo $__env->make('store-panel::layouts.partials.sidebar-nav', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    </aside>

    
    <main class="app-main flex-1 flex flex-col min-w-0 overflow-hidden">

        
        <header class="app-topbar flex items-center justify-between px-4 lg:px-6">

            
            <div class="flex items-center gap-3 min-w-0">
                <button id="mobile-menu-button" class="lg:hidden p-2 rounded-lg hover:bg-slate-100">
                    <i data-lucide="menu" class="h-5 w-5"></i>
                </button>

               
            </div>

            
            <div class="flex items-center gap-2 lg:gap-4">

                <div class="hidden lg:flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 h-10 text-sm font-bold text-slate-700">
                    <span><?php echo e($moduleLabel); ?></span>
                    <span class="text-slate-300">|</span>
                    <span><?php echo e($currencyCode); ?></span>
                </div>

                <?php if(\Illuminate\Support\Facades\Route::has('store-panel.point-wallet.index')): ?>
                    <a href="<?php echo e(route('store-panel.point-wallet.index')); ?>"
                        class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                            'hidden sm:inline-flex h-10 items-center gap-2 rounded-xl border px-3 text-sm font-black',
                            'border-rose-300 bg-rose-50 text-rose-800 hover:bg-rose-100' => $storePointBalance < 0,
                            'border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100' => $storePointBalance >= 0,
                        ]); ?>"
                        title="Open point wallet history">
                        <i data-lucide="coins" class="h-4 w-4"></i>
                        <span><?php echo e(number_format($storePointBalance, 3)); ?> Points</span>
                    </a>
                <?php endif; ?>

                
                <?php if(($availableStores ?? collect())->count() > 1): ?>
                    <form method="POST" action="<?php echo e(route('store-panel.store-context.switch')); ?>" class="hidden sm:block">
                        <?php echo csrf_field(); ?>
                        <select name="store_id" onchange="this.form.submit()"
                            class="h-10 rounded-xl border border-slate-200 bg-white px-3 text-sm font-bold text-slate-700">
                            <?php $__currentLoopData = $availableStores; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $storeOption): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($storeOption->id); ?>" <?php if(($currentStore?->id ?? null) == $storeOption->id): echo 'selected'; endif; ?>>
                                    <?php echo e($storeOption->name); ?>

                                </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </form>
                <?php endif; ?>

                
              

                
              

                
             

                <?php if($isAdminContext): ?>
                    <form method="POST" action="<?php echo e(route('admin.store-panel.leave')); ?>">
                        <?php echo csrf_field(); ?>
                        <button type="submit" class="h-10 rounded-xl border border-slate-300 bg-white px-3 text-sm font-bold text-slate-700 hover:bg-slate-50">
                            Back to Admin
                        </button>
                    </form>
                <?php endif; ?>

                <?php if($quickPosRoute && \Illuminate\Support\Facades\Route::has($quickPosRoute)): ?>
                    <a href="<?php echo e(route($quickPosRoute)); ?>" <?php if($moduleType !== 'ecommerce'): ?> target="_blank" rel="noopener noreferrer" <?php endif; ?> class="sp-top-pos-btn" title="<?php echo e($moduleType === 'ecommerce' ? 'Create a new order' : 'Open '.$quickPosLabel.' in new tab'); ?>">
                        <i data-lucide="external-link" class="h-4 w-4"></i><span><?php echo e($quickPosLabel); ?></span>
                    </a>
                <?php endif; ?>

                
                <div class="hidden md:flex top-user">
                    <div class="min-w-0 text-right">
                        <div class="top-user-name">
                            <?php echo e($user?->name ?? 'User Name'); ?>

                        </div>
                        <div class="top-user-email">
                            <?php echo e($user?->email ?? 'user@email.com'); ?>

                        </div>
                    </div>

                    <div class="top-avatar">
                        <i data-lucide="user-round" class="h-5 w-5"></i>
                    </div>
                </div>

            </div>
        </header>

        
        <div class="flex-1 overflow-y-auto flex flex-col">
            <div class="flex-1"><?php echo $__env->yieldContent('content'); ?></div>
            <?php echo $__env->make('store-panel::layouts.partials.footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>

    </main>

    
    <script src="<?php echo e(asset('store-panel/assets/menu.js')); ?>"></script>
    <script src="<?php echo e(asset('store-panel/assets/compact-ui.js')); ?>"></script>

    <script>
        lucide.createIcons();

        document.querySelectorAll('.top-dropdown-btn').forEach((btn) => {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();

                const wrapper = this.closest('.top-dropdown-wrap');
                const menu = wrapper.querySelector('.control-dropdown');

                document.querySelectorAll('.control-dropdown').forEach((dropdown) => {
                    if (dropdown !== menu) dropdown.classList.add('hidden');
                });

                menu.classList.toggle('hidden');
            });
        });

        document.addEventListener('click', function() {
            document.querySelectorAll('.control-dropdown').forEach((dropdown) => {
                dropdown.classList.add('hidden');
            });
        });
    </script>

    <?php echo $__env->yieldPushContent('script'); ?>
</body>

</html>
<?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/layouts/app.blade.php ENDPATH**/ ?>