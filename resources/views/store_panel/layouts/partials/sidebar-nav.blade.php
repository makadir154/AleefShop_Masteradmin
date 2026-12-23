@php
    use Illuminate\Support\Facades\Route;
    use App\Http\Middleware\StorePanel\CheckPermission;
    use App\StorePanel\Support\RapidReportCatalog;
    use App\Services\EffectiveCapabilityResolver;
    use App\Services\ScopePolicyResolver;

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
     * Hide links that do not exist or that the current employee cannot read.
     * Permission metadata is read directly from each named route so sidebar ACLs
     * stay in sync with CheckPermission middleware instead of duplicating a map.
     */
    $routeIsAllowed = static function (string $name): bool {
        $name = str_starts_with($name, 'store-panel.') ? $name : 'store-panel.' . $name;
        if (! Route::has($name)) {
            return false;
        }

        if (\App\StorePanel\Helpers\storeConfigHelper::isAdmin() || \App\StorePanel\Helpers\storeConfigHelper::vendor()) {
            return true;
        }

        $route = Route::getRoutes()->getByName($name);
        if (! $route) {
            return false;
        }

        // Do not call gatherMiddleware() while rendering the sidebar. It can
        // instantiate route controllers and turn one optional/broken controller
        // into a 500 error on every StorePanel page. Group/route middleware is
        // already available in the route action without controller resolution.
        try {
            $middlewareList = (array) ($route->getAction('middleware') ?? []);
            foreach ($middlewareList as $middleware) {
                $prefix = CheckPermission::class . ':';
                if (is_string($middleware) && str_starts_with($middleware, $prefix)) {
                    $permissions = array_values(array_filter(explode(',', substr($middleware, strlen($prefix)))));
                    if (! method_exists(CheckPermission::class, 'canViewCurrentActor')) {
                        return false;
                    }
                    return app(CheckPermission::class)->canViewCurrentActor($permissions);
                }
            }
        } catch (\Throwable $e) {
            // Navigation must never make the entire StorePanel unavailable.
            return false;
        }

        return true;
    };

    $sidebarStoreContext = \App\StorePanel\Helpers\storeConfigHelper::store();
    $sidebarStoreId = (int) ($sidebarStoreContext?->id ?? 0);
    $sidebarScopeChain = [];
    $sidebarCapabilityResolver = null;
    try {
        if ($sidebarStoreId > 0) {
            $sidebarScopeChain = app(ScopePolicyResolver::class)->scopesForEntity('store', $sidebarStoreId);
            $sidebarCapabilityResolver = app(EffectiveCapabilityResolver::class);
        }
    } catch (\Throwable $e) {
        $sidebarScopeChain = [];
        $sidebarCapabilityResolver = null;
    }

    $sidebarCapabilityCache = [];
    $capabilityIsAllowed = static function (string $key) use (
        $sidebarStoreId,
        $sidebarScopeChain,
        $sidebarCapabilityResolver,
        &$sidebarCapabilityCache
    ): bool {
        if ($sidebarStoreId < 1 || ! $sidebarCapabilityResolver) {
            return false;
        }
        if (! array_key_exists($key, $sidebarCapabilityCache)) {
            try {
                $sidebarCapabilityCache[$key] = (bool) $sidebarCapabilityResolver
                    ->resolve($key, $sidebarScopeChain, $sidebarStoreId)['allowed'];
            } catch (\Throwable $e) {
                $sidebarCapabilityCache[$key] = false;
            }
        }

        return $sidebarCapabilityCache[$key];
    };

    $visibleItems = static function (array $items) use ($routeIsAllowed, $capabilityIsAllowed): array {
        return array_values(array_filter($items, static function (array $item) use ($routeIsAllowed, $capabilityIsAllowed): bool {
            if (! ($item['enabled'] ?? true) || ! isset($item['route']) || ! $routeIsAllowed($item['route'])) {
                return false;
            }

            foreach ((array) ($item['capabilities'] ?? []) as $capabilityKey) {
                if (! $capabilityIsAllowed((string) $capabilityKey)) {
                    return false;
                }
            }

            return true;
        }));
    };

    $restaurantKitchenEnabled = (bool) restaurant('kitchen_screen_enabled', true);
    $restaurantOngoingEnabled = (bool) restaurant('ongoing_orders_enabled', true);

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
                ['label' => 'Batch & Expiry Products', 'route' => 'batch-expiry-products.index', 'active' => 'batch-expiry-products.*', 'capabilities' => ['inventory.batch_expiry', 'button.batch_management']],
                ['label' => 'Product Categories', 'route' => 'categories.index', 'active' => 'categories.*'],
                ['label' => 'Brands', 'route' => 'brands.index', 'active' => ['brands.*', 'ecommerce.brands.*']],
                ['label' => 'Product Units', 'route' => 'product_units.index', 'active' => 'product_units.*'],
                ['label' => 'Product Attributes', 'route' => 'attributes.index', 'active' => 'attributes.*'],
                ['label' => 'Add-ons', 'route' => 'addons.index', 'active' => 'addons.*'],
                ['label' => 'Product Bundles', 'route' => 'product-bundles.index', 'active' => 'product-bundles.*'],
                ['label' => 'Quick Price Update', 'route' => 'products-quick.quick_price.index', 'active' => ['products-quick.*', 'products.quick_price.*']],
                ['label' => 'Barcode Labels', 'route' => 'barcode_labels.index', 'active' => 'barcode_labels.*'],
                ['label' => 'Opening Stock', 'route' => 'opening.stock.screen', 'active' => 'opening.stock.*', 'target' => '_blank', 'capabilities' => ['inventory.direct_stock_update', 'button.direct_stock_update']],
                ['label' => 'Stock Adjustments', 'route' => 'stock_adjustments.index', 'active' => 'stock_adjustments.*', 'capabilities' => ['inventory.stock_adjustment', 'button.stock_adjustment']],
            ],
        ],
        [
            'label' => 'Warehouse',
            'icon' => 'warehouse',
            'items' => [
                ['label' => 'Branches', 'route' => 'inventory.branches.index', 'active' => 'inventory.branches.*'],
                ['label' => 'Warehouses', 'route' => 'inventory.warehouses.index', 'active' => 'inventory.warehouses.*'],
                ['label' => 'Warehouse Stock', 'route' => 'inventory.stocks.index', 'active' => 'inventory.stocks.*'],
                ['label' => 'Stock Movements', 'route' => 'inventory.movements.index', 'active' => 'inventory.movements.*'],
                ['label' => 'Stock Transfers', 'route' => 'inventory.stock-transfers.index', 'active' => 'inventory.stock-transfers.*', 'capabilities' => ['inventory.stock_transfer', 'button.stock_transfer']],
                ['label' => 'Stock Receive', 'route' => 'inventory.stock-receives.index', 'active' => 'inventory.stock-receives.*'],
                ['label' => 'Inventory Alerts', 'route' => 'inventory.alerts.index', 'active' => 'inventory.alerts.*'],
            ],
        ],
        [
            'label' => 'Suppliers',
            'icon' => 'truck',
            'items' => [
                ['label' => 'Supplier List', 'route' => 'suppliers.index', 'active' => 'suppliers.*'],
            ],
        ],
        [
            'label' => 'Payments',
            'icon' => 'badge-dollar-sign',
            'items' => [
                ['label' => 'Supplier Payment', 'route' => 'supplier_payments.index', 'active' => 'supplier_payments.*'],
                ['label' => 'Customer Payment', 'route' => 'customer_payments.index', 'active' => 'customer_payments.*'],
            ],
        ],
        [
            'label' => 'Purchase',
            'icon' => 'receipt',
            'items' => [
                ['label' => 'Purchase List', 'route' => 'purchases.index', 'active' => 'purchases.*', 'capabilities' => ['workflow.purchase_orders', 'button.purchase_order']],
                ['label' => 'New Purchase', 'route' => 'purchase.pos', 'active' => 'purchase.*', 'target' => '_blank', 'capabilities' => ['workflow.purchase_orders', 'button.purchase_order']],
                ['label' => 'GRN', 'route' => 'grn.index', 'active' => ['grn.index', 'grn.create', 'grn.show'], 'capabilities' => ['workflow.grn', 'button.grn']],
                ['label' => 'Purchase Returns', 'route' => 'purchase_returns.index', 'active' => 'purchase_returns.*'],
            ],
        ],
        [
            'label' => 'Sales & POS',
            'icon' => 'shopping-bag',
            'items' => [
                ['label' => 'POS', 'route' => 'pos.index', 'active' => 'pos.*', 'capabilities' => ['pos.registers']],
                ['label' => 'Online Orders', 'route' => 'online-orders.index', 'active' => 'online-orders.*'],
                ['label' => 'Sales List', 'route' => 'sales.index', 'active' => 'sales.*'],
                ['label' => 'POS Register', 'route' => 'pos-register-flow.start', 'active' => 'pos-register-flow.start', 'capabilities' => ['pos.registers']],
                ['label' => 'Register Setup', 'route' => 'pos-registers.index', 'active' => 'pos-registers.index', 'capabilities' => ['pos.registers']],
                ['label' => 'Register Sessions', 'route' => 'pos-registers.sessions', 'active' => 'pos-registers.sessions', 'capabilities' => ['pos.registers']],
                ['label' => 'Negative Stock Policy', 'route' => 'pos-settings.negative-stock-policy.manage', 'active' => 'pos-settings.negative-stock-policy.*', 'enabled' => (\App\StorePanel\Helpers\storeConfigHelper::isAdmin() || \App\StorePanel\Helpers\storeConfigHelper::vendor()), 'capabilities' => ['inventory.negative_stock_sale', 'button.negative_stock']],
                ['label' => 'POS Return', 'route' => 'pos_return.screen', 'active' => 'pos_return.*', 'target' => '_blank'],
                ['label' => 'Sale Returns', 'route' => 'sale_returns.index', 'active' => 'sale_returns.*'],
            ],
        ],
        [
            'label' => 'Restaurant',
            'icon' => 'utensils',
            'items' => [
                ['label' => 'Restaurant Menus', 'route' => 'restaurant.menus.index', 'active' => 'restaurant.menus.*'],
                [
                    'label' => 'Order POS',
                    'route' => 'pos-register-flow.start',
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
                ['label' => 'POS Register', 'route' => 'pos-register-flow.start', 'active' => 'pos-register-flow.*'],
                ['label' => 'Kitchen Screen', 'route' => 'restaurant.pos.kitchen', 'active' => ['restaurant.pos.kitchen', 'restaurant.pos.kitchen.*'], 'enabled' => $restaurantKitchenEnabled],
                ['label' => 'Ongoing Orders', 'route' => 'restaurant.pos.ongoing', 'active' => ['restaurant.pos.ongoing', 'restaurant.pos.ongoing.*'], 'enabled' => $restaurantOngoingEnabled],
                ['label' => 'Online Orders', 'route' => 'online-orders.index', 'active' => 'online-orders.*'],
                ['label' => 'Food Orders', 'route' => 'restaurant.orders.index', 'active' => 'restaurant.orders.*'],
                ['label' => 'Restaurant Tables', 'route' => 'restaurant.tables.index', 'active' => 'restaurant.tables.*'],
                ['label' => 'Kitchen Production', 'route' => 'kitchen_production.index', 'active' => 'kitchen_production.*'],
                ['label' => 'Restaurant Settings', 'route' => 'restaurant-settings.edit', 'active' => 'restaurant-settings.*'],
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
            'label' => 'Delivery',
            'icon' => 'bike',
            'items' => [
                ['label' => 'Delivery Orders', 'route' => 'delivery-orders.index', 'active' => 'delivery-orders.*'],
                ['label' => 'Delivery Men', 'route' => 'delivery-men.index', 'active' => 'delivery-men.*'],
                ['label' => 'Vehicles', 'route' => 'vehicles.index', 'active' => 'vehicles.*'],
            ],
        ],
        [
            'label' => 'E-commerce',
            'icon' => 'shopping-cart',
            'items' => [
                ['label' => 'Dashboard', 'route' => 'ecommerce.dashboard', 'active' => 'ecommerce.dashboard'],
                ['label' => 'Orders', 'route' => 'ecommerce.orders.index', 'active' => 'ecommerce.orders.*'],
                ['label' => 'Coupons', 'route' => 'ecommerce.coupons.index', 'active' => 'ecommerce.coupons.*'],
                ['label' => 'Banners', 'route' => 'ecommerce.banners.index', 'active' => 'ecommerce.banners.*'],
                ['label' => 'Shipments', 'route' => 'ecommerce.shipments.index', 'active' => 'ecommerce.shipments.*'],
                ['label' => 'Delivery Assignments', 'route' => 'ecommerce.delivery_assignments.index', 'active' => 'ecommerce.delivery_assignments.*', 'enabled' => \App\StorePanel\Helpers\storeConfigHelper::onlineDeliveryEnabled()],
                ['label' => 'Delivery Men', 'route' => 'delivery-men.index', 'active' => 'delivery-men.*'],
                ['label' => 'Vehicles', 'route' => 'vehicles.index', 'active' => 'vehicles.*'],
            ],
        ],
        [
            'label' => 'Accounts',
            'icon' => 'wallet',
            'items' => [
                ['label' => 'Chart of Accounts', 'route' => 'accounts.index', 'active' => 'accounts.*'],
                ['label' => 'Journal / Voucher', 'route' => 'accounting.journals.index', 'active' => 'accounting.journals.*'],
                ['label' => 'Cash Ledger', 'route' => 'cash.ledger', 'active' => 'cash.ledger'],
                ['label' => 'Deposit (Cash/Mobile → Bank)', 'route' => 'cash.deposits.index', 'active' => 'cash.deposits.*'],
                ['label' => 'Withdraw (Bank → Cash/Mobile)', 'route' => 'cash.withdraws.index', 'active' => 'cash.withdraws.*'],
                ['label' => 'Bank Transfers', 'route' => 'cash.transfers.index', 'active' => 'cash.transfers.*'],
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
                ['label' => 'Seller Rank & Reward', 'route' => 'rank-workspace.index', 'active' => 'rank-workspace.*'],
                ['label' => 'Subscription', 'route' => 'subscription.index', 'active' => 'subscription.*'],
                ['label' => 'Store Configuration', 'route' => 'store-settings.edit', 'active' => 'store-settings.edit'],
                ['label' => 'Business Features', 'route' => 'store-settings.business-features.index', 'active' => 'store-settings.business-features.*'],
                ['label' => 'VAT Configuration', 'route' => 'vat-settings.edit', 'active' => 'vat-settings.*'],
                ['label' => 'Switch Store', 'route' => 'store-context.index', 'active' => 'store-context.*'],
                ['label' => 'Activity Log', 'route' => 'activity-logs.index', 'active' => 'activity-logs.*'],
            ],
        ],
        [
            'label' => 'Reports',
            'icon' => 'bar-chart-3',
            'items' => [
                ['label' => 'All Rapid Reports', 'route' => 'rapid_reports.show', 'active' => 'rapid_reports.*'],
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
                ['label' => 'Financial Reports', 'route' => 'accounting.reports.index', 'active' => 'accounting.reports.*'],
                ['label' => 'Balance Sheet', 'route' => 'reports.balance_sheet.index', 'active' => 'reports.balance_sheet.*'],
            ],
        ],
    ];

    $moduleType = \App\StorePanel\Helpers\storeConfigHelper::moduleType();

    // Pharmacy-specific product master data should be available directly from
    // the Product sidebar, but must stay hidden for every other store type.
    if ($moduleType === 'pharmacy') {
        foreach ($sidebarGroups as &$pharmacyProductGroup) {
            if (($pharmacyProductGroup['key'] ?? null) !== 'product') {
                continue;
            }

            $insertAfter = null;
            foreach ($pharmacyProductGroup['items'] as $index => $item) {
                if (($item['label'] ?? '') === 'Product Attributes') {
                    $insertAfter = $index;
                    break;
                }
            }

            $pharmacyItems = [
                ['label' => 'Medicine Forms', 'route' => 'medicin-forms.index', 'active' => 'medicin-forms.*'],
                ['label' => 'Generics', 'route' => 'generics.index', 'active' => 'generics.*'],
            ];

            if ($insertAfter === null) {
                $pharmacyProductGroup['items'] = array_merge($pharmacyProductGroup['items'], $pharmacyItems);
            } else {
                array_splice($pharmacyProductGroup['items'], $insertAfter + 1, 0, $pharmacyItems);
            }

            break;
        }
        unset($pharmacyProductGroup);
    }

    // Retail sale navigation must open the POS designed for the active module.
    // Keep the Sales List/POS Register workflow shared between grocery and pharmacy.
    if (in_array($moduleType, ['grocery', 'food', 'b2b', 'pharmacy'], true)) {
        $modulePosRoute = 'pos-register-flow.start';
        $modulePosActive = $moduleType === 'pharmacy' ? 'pharmacy.*' : 'pos.*';

        foreach ($sidebarGroups as &$salesGroup) {
            if (($salesGroup['label'] ?? '') !== 'Sales & POS') {
                continue;
            }

            foreach ($salesGroup['items'] as &$salesItem) {
                if (($salesItem['label'] ?? '') === 'POS') {
                    $salesItem['route'] = $modulePosRoute;
                    $salesItem['active'] = $modulePosActive;
                }
            }
            unset($salesItem);
        }
        unset($salesGroup);
    }

    // Restaurant stores use Menu/Order/Kitchen workflows, not the generic retail Sales/POS workflow.
    if ($moduleType === 'restaurant') {
        foreach ($sidebarGroups as &$restaurantGroup) {
            if (($restaurantGroup['key'] ?? null) === 'product') {
                $restaurantGroup['label'] = 'Ingredients & Products';
            }
            if (($restaurantGroup['label'] ?? '') === 'Reports') {
                $restaurantGroup['items'] = [
                    ['label' => 'Restaurant Reports', 'route' => 'restaurant.reports.index', 'active' => 'restaurant.reports.*'],
                ];
            }
        }
        unset($restaurantGroup);
        $sidebarGroups = array_values(array_filter($sidebarGroups, static fn (array $group): bool => ($group['label'] ?? '') !== 'Sales & POS'));
    }

    if ($moduleType === 'ecommerce') {
        $sidebarGroups = array_values(array_filter(
            $sidebarGroups,
            static fn (array $group): bool => ($group['label'] ?? '') !== 'Sales & POS'
        ));
    }

    $onlineDeliveryEnabled = \App\StorePanel\Helpers\storeConfigHelper::onlineDeliveryEnabled();

    if ($moduleType !== 'ecommerce' && $onlineDeliveryEnabled) {
        foreach ($sidebarGroups as &$sidebarGroup) {
            if (($sidebarGroup['label'] ?? '') === 'E-commerce') {
                $sidebarGroup['items'] = [
                    ['label' => 'Online Delivery Assignments', 'route' => 'ecommerce.delivery_assignments.index', 'active' => 'ecommerce.delivery_assignments.*'],
                ];
            }
        }
        unset($sidebarGroup);
    }

    $specialGroups = [
        'Restaurant' => ['restaurant'],
        'Courier Service' => ['courier'],
    ];
    $posEnabled = \App\StorePanel\Helpers\storeConfigHelper::posEnabled();
    $itemManagementEnabled = \App\StorePanel\Helpers\storeConfigHelper::itemManagementEnabled();

    $sidebarGroups = array_values(array_filter($sidebarGroups, static function (array $group) use ($specialGroups, $moduleType, $itemManagementEnabled, $onlineDeliveryEnabled): bool {
        if (!$itemManagementEnabled && ($group['key'] ?? null) === 'product') {
            return false;
        }

        if (($group['label'] ?? '') === 'E-commerce') {
            return $moduleType === 'ecommerce' || $onlineDeliveryEnabled;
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
                    'pos-register-flow.start',
                    'pos-registers.index',
                    'pos_return.screen',
                    'pharmacy.pos',
                    'restaurant.pos.order',
                ], true);
            }));
        }
        unset($group);
    }

    try {
        $rapidReportGroups = class_exists(RapidReportCatalog::class) ? RapidReportCatalog::groups() : [];
    } catch (\Throwable $e) {
        $rapidReportGroups = [];
    }
    $activeRapidReport = (string) request()->route('report', '');

    $sidebarUser = \App\StorePanel\Helpers\storeConfigHelper::actor();
    $sidebarStore = \App\StorePanel\Helpers\storeConfigHelper::store();
    $sidebarLoggedIn = \App\StorePanel\Helpers\storeConfigHelper::authenticated();
@endphp

@if ($sidebarLoggedIn)
    <nav class="p-4 space-y-1" aria-label="Main navigation">
        <div class="sidebar-store-name">
            {{ $sidebarStore?->name ?? 'Shop Name' }}

            @if ($sidebarUser)
                <div class="mt-1 text-xs font-normal">{{ $sidebarUser->email }}</div>
            @endif
        </div>

        @if (Route::has('store-panel.home'))
            <a href="{{ route('store-panel.home') }}"
                class="sidebar-link flex items-center gap-3 px-4 py-3 text-sm font-medium transition-colors rounded-md {{ $activeClass('home') }}"
                @if ($routeMatches('home')) aria-current="page" @endif>
                <i data-lucide="layout-dashboard" class="h-5 w-5"></i>
                Dashboard
            </a>
        @endif

        @foreach ($sidebarGroups as $group)
            @php
                $items = $visibleItems($group['items']);
                $isReportsGroup = ($group['label'] ?? '') === 'Reports';
                $showRapidReports = $isReportsGroup && $moduleType !== 'restaurant';
                $rapidOpen = $showRapidReports && request()->routeIs('store-panel.rapid_reports.*');
                $open = $groupIsOpen($items) || $rapidOpen;
            @endphp

            @if (count(($items) ?? []) > 0 || ($showRapidReports && $routeIsAllowed('rapid_reports.show')))
                <div class="sidebar-group {{ $open ? 'open' : '' }}" data-open="{{ $open ? 1 : 0 }}">
                    <button type="button"
                        class="sidebar-toggle w-full flex items-center justify-between gap-3 px-4 py-3 text-sm font-bold transition-colors rounded-md {{ $groupClass($open) }}"
                        aria-expanded="{{ $open ? 'true' : 'false' }}">
                        <span class="flex items-center gap-3">
                            <i data-lucide="{{ $group['icon'] }}" class="h-5 w-5"></i>
                            {{ $group['label'] }}
                        </span>
                        <i data-lucide="chevron-down" class="h-4 w-4"></i>
                    </button>

                    <div class="sidebar-sub space-y-1 mt-1 pl-2">
                        @if ($showRapidReports && $routeIsAllowed('rapid_reports.show'))
                            <a href="{{ route('store-panel.rapid_reports.show') }}"
                                class="sidebar-link flex items-center gap-3 px-4 py-2 text-sm font-medium transition-colors rounded-md {{ request()->routeIs('store-panel.rapid_reports.*') && !$activeRapidReport ? 'active bg-[var(--primary-soft)] text-white' : 'text-white/80 hover:bg-white/10' }}">
                                All Reports
                            </a>
                            @foreach ($rapidReportGroups as $reportGroup => $reports)
                                @php
                                    $reportGroupOpen = request()->routeIs('store-panel.rapid_reports.*')
                                        && array_key_exists($activeRapidReport, $reports);
                                @endphp
                                <div class="sidebar-report-subgroup {{ $reportGroupOpen ? 'open' : '' }}">
                                    <button type="button" data-report-subtoggle>
                                        <span>{{ $reportGroup }}</span><span>›</span>
                                    </button>
                                    <div class="report-sub-links">
                                        @foreach ($reports as $slug => $label)
                                            <a href="{{ route('store-panel.rapid_reports.show', $slug) }}" class="{{ $activeRapidReport === $slug ? 'active' : '' }}" @if($activeRapidReport === $slug) aria-current="page" @endif>{{ $label }}</a>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        @else
                            @foreach (($items ?? []) as $sidebarItem)
                                @php
                                    $itemRoute = $sidebarItem['route'] ?? null;
                                @endphp
                                @continue(blank($itemRoute))
                                @php
                                    $itemActive = $routeMatches($sidebarItem['active'] ?? $itemRoute);
                                    $target = $sidebarItem['target'] ?? null;
                                    $resolvedRoute = str_starts_with($itemRoute, 'store-panel.') ? $itemRoute : 'store-panel.' . $itemRoute;
                                @endphp
                                @if (Route::has($resolvedRoute))
                                    <a href="{{ route($resolvedRoute) }}"
                                        class="sidebar-link flex items-center gap-3 px-4 py-2 text-sm font-medium transition-colors rounded-md {{ $activeClass($sidebarItem['active'] ?? $itemRoute) }}"
                                        @if ($target) target="{{ $target }}" rel="noopener noreferrer" @endif
                                        @if ($itemActive) aria-current="page" @endif>
                                        {{ $sidebarItem['label'] ?? 'Menu' }}
                                    </a>
                                @endif
                            @endforeach
                        @endif
                    </div>
                </div>
            @endif
        @endforeach

        @if (Route::has('logout'))
            <div class="border-t border-white/20 my-2"></div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf

                <button type="submit"
                    class="w-full flex items-center gap-3 px-4 py-3 text-sm font-medium text-red-200 hover:bg-red-500/20 transition-colors rounded-md">
                    <i data-lucide="log-out" class="h-5 w-5"></i>
                    Logout
                </button>
            </form>
        @endif
    </nav>
@endif
