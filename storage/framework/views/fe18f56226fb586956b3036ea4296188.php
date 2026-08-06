<?php
    use Illuminate\Support\Facades\Route;

    /**
     * Match the current named route against one or more route patterns.
     */
    $routeMatches = static function (array|string|null $patterns): bool {
        foreach ((array) $patterns as $pattern) {
            if ($pattern === null || $pattern === '') {
                continue;
            }
            $pattern = str_starts_with($pattern, 'store-panel.') ? $pattern : 'store-panel.' . $pattern;
            if (request()->routeIs($pattern)) {
                return true;
            }
        }

        return false;
    };

    /**
     * Active/inactive state shared by root links and submenu links.
     * The `active` class is required because sidebar CSS overrides submenu backgrounds.
     */
    $activeClass = static function (array|string|null $patterns) use ($routeMatches): string {
        return $routeMatches($patterns)
            ? 'active bg-[var(--primary-soft)] text-white'
            : 'text-white/80 hover:bg-white/10';
    };

    $groupClass = static function (bool $open): string {
        return $open
            ? 'active bg-[var(--primary-soft)] text-white'
            : 'text-white/80 hover:bg-white/10';
    };

    /**
     * Return only links whose named route exists.
     * This prevents RouteNotFoundException when a module is disabled or not installed.
     */
    $visibleItems = static function (array $items): array {
        return array_values(array_filter(
            $items,
            static fn (array $item): bool => isset($item['route'])
                && Route::has(str_starts_with($item['route'], 'store-panel.') ? $item['route'] : 'store-panel.' . $item['route'])
        ));
    };

    $groupIsOpen = static function (array $items) use ($routeMatches): bool {
        foreach ($items as $item) {
            if ($routeMatches($item['active'] ?? $item['route'] ?? null)) {
                return true;
            }
        }

        return false;
    };

    $sidebarGroups = [
        [
            'key' => 'product',
            'label' => 'Product',
            'icon' => 'boxes',
            'items' => [
                ['label' => 'Products', 'route' => 'products.index', 'active' => 'products.*'],
                ['label' => 'Product Categories', 'route' => 'categories.index', 'active' => 'categories.*'],
                ['label' => 'Brands', 'route' => 'brands.index', 'active' => ['brands.*', 'ecommerce.brands.*']],
                ['label' => 'Product Units', 'route' => 'product_units.index', 'active' => 'product_units.*'],
                ['label' => 'Product Attributes', 'route' => 'attributes.index', 'active' => 'attributes.*'],
                ['label' => 'Add-ons', 'route' => 'addons.index', 'active' => 'addons.*'],
                ['label' => 'Product Bundles', 'route' => 'product-bundles.index', 'active' => 'product-bundles.*'],
                ['label' => 'Quick Price Update', 'route' => 'products-quick.quick_price.index', 'active' => ['products-quick.*', 'products.quick_price.*']],
                ['label' => 'Barcode Labels', 'route' => 'barcode_labels.index', 'active' => 'barcode_labels.*'],
                ['label' => 'Opening Stock', 'route' => 'opening.stock.screen', 'active' => 'opening.stock.*', 'target' => '_blank'],
                ['label' => 'Stock Adjustments', 'route' => 'stock_adjustments.index', 'active' => 'stock_adjustments.*'],
            ],
        ],
        [
            'label' => 'Warehouse',
            'icon' => 'warehouse',
            'items' => [
                ['label' => 'Warehouses', 'route' => 'inventory.warehouses.index', 'active' => 'inventory.warehouses.*'],
                ['label' => 'Warehouse Stock', 'route' => 'inventory.stocks.index', 'active' => 'inventory.stocks.*'],
                ['label' => 'Stock Movements', 'route' => 'inventory.movements.index', 'active' => 'inventory.movements.*'],
                ['label' => 'Stock Transfers', 'route' => 'inventory.stock-transfers.index', 'active' => 'inventory.stock-transfers.*'],
                ['label' => 'Inventory Alerts', 'route' => 'inventory.alerts.index', 'active' => 'inventory.alerts.*'],
            ],
        ],
        [
            'label' => 'Suppliers',
            'icon' => 'truck',
            'items' => [
                ['label' => 'Supplier List', 'route' => 'suppliers.index', 'active' => 'suppliers.*'],
                ['label' => 'Supplier Payments', 'route' => 'supplier_payments.index', 'active' => 'supplier_payments.*'],
            ],
        ],
        [
            'label' => 'Purchase',
            'icon' => 'receipt',
            'items' => [
                ['label' => 'Purchase List', 'route' => 'purchases.index', 'active' => 'purchases.*'],
                ['label' => 'Purchase POS', 'route' => 'purchase.pos', 'active' => 'purchase.*'],
                ['label' => 'Purchase Returns', 'route' => 'purchase_returns.index', 'active' => 'purchase_returns.*'],
            ],
        ],
        [
            'label' => 'Sales & POS',
            'icon' => 'shopping-bag',
            'items' => [
                ['label' => 'POS', 'route' => 'pos.index', 'active' => 'pos.*'],
                ['label' => 'Sales List', 'route' => 'sales.index', 'active' => 'sales.*'],
                ['label' => 'POS Registers', 'route' => 'pos-registers.index', 'active' => 'pos-registers.*'],
                ['label' => 'POS Return', 'route' => 'pos_return.screen', 'active' => 'pos_return.*'],
                ['label' => 'Sale Returns', 'route' => 'sale_returns.index', 'active' => 'sale_returns.*'],
            ],
        ],
        [
            'label' => 'Restaurant',
            'icon' => 'utensils',
            'items' => [
                [
                    'label' => 'POS',
                    'route' => 'restaurant.pos.order',
                    'active' => [
                        'restaurant.pos.order',
                        'restaurant.pos.show',
                        'restaurant.pos.store',
                        'restaurant.pos.send_kitchen',
                        'restaurant.pos.pay',
                        'restaurant.pos.destroy',
                        'restaurant.pos.print',
                    ],
                ],
                ['label' => 'Kitchen Screen', 'route' => 'restaurant.pos.kitchen', 'active' => ['restaurant.pos.kitchen', 'restaurant.pos.kitchen.*']],
                ['label' => 'Ongoing Orders', 'route' => 'restaurant.pos.ongoing', 'active' => ['restaurant.pos.ongoing', 'restaurant.pos.ongoing.*']],
                ['label' => 'Food Orders', 'route' => 'restaurant.orders.index', 'active' => 'restaurant.orders.*'],
                ['label' => 'Restaurant Tables', 'route' => 'restaurant.tables.index', 'active' => 'restaurant.tables.*'],
                ['label' => 'Kitchen Production', 'route' => 'kitchen_production.index', 'active' => 'kitchen_production.*'],
                ['label' => 'Restaurant Settings', 'route' => 'restaurant-settings.edit', 'active' => 'restaurant-settings.*'],
                ['label' => 'Production Report', 'route' => 'production.report', 'active' => 'production.*'],
            ],
        ],
        [
            'label' => 'Pharmacy',
            'icon' => 'pill',
            'items' => [
                ['label' => 'POS', 'route' => 'pharmacy.pos', 'active' => 'pharmacy.*'],
                ['label' => 'Medicine Forms', 'route' => 'medicin-forms.index', 'active' => 'medicin-forms.*'],
                ['label' => 'Generic Medicines', 'route' => 'generics.index', 'active' => 'generics.*'],
            ],
        ],
        [
            'label' => 'Courier Service',
            'icon' => 'package-check',
            'items' => [
                ['label' => 'Shipments', 'route' => 'courier.shipments.index', 'active' => 'courier.shipments.*'],
                [
                    'label' => 'Cargo List / Receive',
                    'route' => 'courier.cargos.index',
                    'active' => [
                        'courier.cargos.index',
                        'courier.cargos.show',
                        'courier.cargos.print',
                        'courier.cargos.receive',
                        'courier.cargos.receive.*',
                        'courier.cargos.destroy',
                    ],
                ],
                ['label' => 'Load New Cargo', 'route' => 'courier.cargos.create', 'active' => 'courier.cargos.create'],
                ['label' => 'Customer Receive / POD', 'route' => 'courier.delivery.index', 'active' => 'courier.delivery.*'],
                ['label' => 'Courier Payments', 'route' => 'courier.payments.index', 'active' => 'courier.payments.*'],
                ['label' => 'Courier Branches', 'route' => 'courier.branches.index', 'active' => 'courier.branches.*'],
                ['label' => 'Service Pricing', 'route' => 'courier.services.index', 'active' => 'courier.services.*'],
            ],
        ],
        [
            'label' => 'E-commerce',
            'icon' => 'shopping-cart',
            'items' => [
                ['label' => 'Dashboard', 'route' => 'ecommerce.dashboard', 'active' => 'ecommerce.dashboard'],
                ['label' => 'Products', 'route' => 'ecommerce.products.index', 'active' => 'ecommerce.products.*'],
                ['label' => 'Categories', 'route' => 'ecommerce.categories.index', 'active' => 'ecommerce.categories.*'],
                ['label' => 'Orders', 'route' => 'ecommerce.orders.index', 'active' => 'ecommerce.orders.*'],
                ['label' => 'Coupons', 'route' => 'ecommerce.coupons.index', 'active' => 'ecommerce.coupons.*'],
                ['label' => 'Banners', 'route' => 'ecommerce.banners.index', 'active' => 'ecommerce.banners.*'],
                ['label' => 'Shipments', 'route' => 'ecommerce.shipments.index', 'active' => 'ecommerce.shipments.*'],
                ['label' => 'Delivery Assignments', 'route' => 'ecommerce.delivery_assignments.index', 'active' => 'ecommerce.delivery_assignments.*'],
                ['label' => 'Delivery Men', 'route' => 'delivery-men.index', 'active' => 'delivery-men.*'],
                ['label' => 'Vehicles', 'route' => 'vehicles.index', 'active' => 'vehicles.*'],
            ],
        ],
        [
            'label' => 'Accounts',
            'icon' => 'wallet',
            'items' => [
                ['label' => 'Payment Methods', 'route' => 'payment_methods.index', 'active' => 'payment_methods.*'],
                ['label' => 'Accounts', 'route' => 'accounts.index', 'active' => 'accounts.*'],
                ['label' => 'Cash Ledger', 'route' => 'cash.ledger', 'active' => 'cash.ledger'],
                ['label' => 'Cash Deposits', 'route' => 'cash.deposits.index', 'active' => 'cash.deposits.*'],
                ['label' => 'Cash Withdrawals', 'route' => 'cash.withdraws.index', 'active' => 'cash.withdraws.*'],
                ['label' => 'Cash Transfers', 'route' => 'cash.transfers.index', 'active' => 'cash.transfers.*'],
                ['label' => 'Expense Types', 'route' => 'expense_types.index', 'active' => 'expense_types.*'],
                ['label' => 'Expenses', 'route' => 'expenses.index', 'active' => 'expenses.*'],
            ],
        ],
        [
            'label' => 'HR & Employees',
            'icon' => 'users-round',
            'items' => [
                ['label' => 'Designations', 'route' => 'designations.index', 'active' => 'designations.*'],
                ['label' => 'Employees', 'route' => 'staff.index', 'active' => 'staff.*'],
                ['label' => 'Employee Advances', 'route' => 'staff_advances.index', 'active' => 'staff_advances.*'],
                ['label' => 'Salary Sheets', 'route' => 'salary-sheets.index', 'active' => 'salary-sheets.*'],
                ['label' => 'Salary Payments', 'route' => 'salary-payments.index', 'active' => 'salary-payments.*'],
            ],
        ],
        [
            'label' => 'Administration',
            'icon' => 'shield',
            'items' => [
                ['label' => 'Point Wallet', 'route' => 'point-wallet.index', 'active' => 'point-wallet.*'],
                ['label' => 'Store Configuration', 'route' => 'store-settings.edit', 'active' => 'store-settings.*'],
                ['label' => 'Switch Store', 'route' => 'store-context.index', 'active' => 'store-context.*'],
            ],
        ],
        [
            'label' => 'Reports',
            'icon' => 'bar-chart-3',
            'items' => [
                ['label' => 'Stock Report', 'route' => 'stock-report.index', 'active' => 'stock-report.*'],
                ['label' => 'Sales Report', 'route' => 'reports.sales.index', 'active' => 'reports.sales.*'],
                ['label' => 'Purchase Report', 'route' => 'purchase-report.index', 'active' => 'purchase-report.*'],
                ['label' => 'Supplier Statement', 'route' => 'reports.supplier_statement.index', 'active' => 'reports.supplier_statement.*'],
                ['label' => 'Income Report', 'route' => 'income-report.index', 'active' => 'income-report.*'],
                ['label' => 'Expense Report', 'route' => 'expense-report.index', 'active' => 'expense-report.*'],
                ['label' => 'Employee Report', 'route' => 'staff-report.index', 'active' => 'staff-report.*'],
                ['label' => 'Salary Report', 'route' => 'salary-report.index', 'active' => 'salary-report.*'],
                ['label' => 'Account Statement', 'route' => 'reports.account_statement.index', 'active' => 'reports.account_statement.*'],
                ['label' => 'Daily Closing', 'route' => 'reports.closing.index', 'active' => 'reports.closing.*'],
                ['label' => 'Profit Report', 'route' => 'profit-report.index', 'active' => 'profit-report.*'],
                ['label' => 'Asset Value', 'route' => 'reports.asset_value.index', 'active' => 'reports.asset_value.*'],
                ['label' => 'Balance Sheet', 'route' => 'reports.balance_sheet.index', 'active' => 'reports.balance_sheet.*'],
            ],
        ],
    ];

    $moduleType = \App\StorePanel\Helpers\storeConfigHelper::moduleType();
    $specialGroups = [
        'Sales & POS' => ['grocery', 'food', 'b2b'],
        'Restaurant' => ['restaurant'],
        'Pharmacy' => ['pharmacy'],
        'Courier Service' => ['courier'],
        'E-commerce' => ['ecommerce'],
    ];
    $posEnabled = \App\StorePanel\Helpers\storeConfigHelper::posEnabled();
    $itemManagementEnabled = \App\StorePanel\Helpers\storeConfigHelper::itemManagementEnabled();

    $sidebarGroups = array_values(array_filter($sidebarGroups, static function (array $group) use ($specialGroups, $moduleType, $itemManagementEnabled): bool {
        if (!$itemManagementEnabled && ($group['key'] ?? null) === 'product') {
            return false;
        }

        return !isset($specialGroups[$group['label']])
            || in_array($moduleType, $specialGroups[$group['label']], true);
    }));

    if (!$posEnabled) {
        foreach ($sidebarGroups as &$group) {
            $group['items'] = array_values(array_filter($group['items'], static function (array $item): bool {
                $route = $item['route'] ?? '';

                return !in_array($route, [
                    'pos.index',
                    'pos-registers.index',
                    'pos_return.screen',
                    'pharmacy.pos',
                    'restaurant.pos.order',
                ], true);
            }));
        }
        unset($group);
    }

    $sidebarUser = \App\StorePanel\Helpers\storeConfigHelper::actor();
    $sidebarStore = \App\StorePanel\Helpers\storeConfigHelper::store();
    $sidebarLoggedIn = \App\StorePanel\Helpers\storeConfigHelper::authenticated();
?>

<?php if($sidebarLoggedIn): ?>
    <nav class="p-4 space-y-1" aria-label="Main navigation">
        <div class="sidebar-store-name">
            <?php echo e($sidebarStore?->name ?? 'Shop Name'); ?>


            <?php if($sidebarUser): ?>
                <div class="mt-1 text-xs font-normal"><?php echo e($sidebarUser->email); ?></div>
            <?php endif; ?>
        </div>

        <?php if(Route::has('store-panel.home')): ?>
            <a href="<?php echo e(route('store-panel.home')); ?>"
                class="sidebar-link flex items-center gap-3 px-4 py-3 text-sm font-medium transition-colors rounded-md <?php echo e($activeClass('home')); ?>"
                <?php if($routeMatches('home')): ?> aria-current="page" <?php endif; ?>>
                <i data-lucide="layout-dashboard" class="h-5 w-5"></i>
                Dashboard
            </a>
        <?php endif; ?>

        <?php $__currentLoopData = $sidebarGroups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php
                $items = $visibleItems($group['items']);
                $open = $groupIsOpen($items);
            ?>

            <?php if(count(($items) ?? []) > 0): ?>
                <div class="sidebar-group <?php echo e($open ? 'open' : ''); ?>" data-open="<?php echo e($open ? 1 : 0); ?>">
                    <button type="button"
                        class="sidebar-toggle w-full flex items-center justify-between gap-3 px-4 py-3 text-sm font-bold transition-colors rounded-md <?php echo e($groupClass($open)); ?>"
                        aria-expanded="<?php echo e($open ? 'true' : 'false'); ?>">
                        <span class="flex items-center gap-3">
                            <i data-lucide="<?php echo e($group['icon']); ?>" class="h-5 w-5"></i>
                            <?php echo e($group['label']); ?>

                        </span>

                        <i data-lucide="chevron-down" class="h-4 w-4"></i>
                    </button>

                    <div class="sidebar-sub space-y-1 mt-1 pl-2">
                        <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php
                                $itemActive = $routeMatches($item['active'] ?? $item['route']);
                                $target = $item['target'] ?? null;
                            ?>

                            <a href="<?php echo e(route(str_starts_with($item['route'], 'store-panel.') ? $item['route'] : 'store-panel.' . $item['route'])); ?>"
                                class="sidebar-link flex items-center gap-3 px-4 py-2 text-sm font-medium transition-colors rounded-md <?php echo e($activeClass($item['active'] ?? $item['route'])); ?>"
                                <?php if($target): ?> target="<?php echo e($target); ?>" rel="noopener noreferrer" <?php endif; ?>
                                <?php if($itemActive): ?> aria-current="page" <?php endif; ?>>
                                <?php echo e($item['label']); ?>

                            </a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

        <?php if(Route::has('logout')): ?>
            <div class="border-t border-white/20 my-2"></div>

            <form method="POST" action="<?php echo e(route('logout')); ?>">
                <?php echo csrf_field(); ?>

                <button type="submit"
                    class="w-full flex items-center gap-3 px-4 py-3 text-sm font-medium text-red-200 hover:bg-red-500/20 transition-colors rounded-md">
                    <i data-lucide="log-out" class="h-5 w-5"></i>
                    Logout
                </button>
            </form>
        <?php endif; ?>
    </nav>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/store_panel/layouts/partials/sidebar-nav.blade.php ENDPATH**/ ?>