<?php

use App\Http\Controllers\StorePanel\ActivityLogController;
use App\Http\Controllers\StorePanel\AccountCashController;
use App\Http\Controllers\StorePanel\AccountController;
use App\Http\Controllers\StorePanel\AccountingJournalController;
use App\Http\Controllers\StorePanel\AccountingReportController;
use App\Http\Controllers\StorePanel\AccountStatementController;
use App\Http\Controllers\StorePanel\AddOnController;
use App\Http\Controllers\StorePanel\AssetValueReportController;
use App\Http\Controllers\StorePanel\AttributeController;
use App\Http\Controllers\StorePanel\BalanceSheetController;
use App\Http\Controllers\StorePanel\BarcodeLabelController;
use App\Http\Controllers\StorePanel\BrandController;
use App\Http\Controllers\StorePanel\CategoryController;
use App\Http\Controllers\StorePanel\ClosingReportController;
use App\Http\Controllers\StorePanel\CustomerController;
use App\Http\Controllers\StorePanel\CustomerPaymentController;
use App\Http\Controllers\StorePanel\CustomerProfitReportController;
use App\Http\Controllers\StorePanel\CustomerStatementController;
use App\Http\Controllers\StorePanel\DesignationController;
use App\Http\Controllers\StorePanel\ExpenseController;
use App\Http\Controllers\StorePanel\ExpenseReportController;
use App\Http\Controllers\StorePanel\GenericController;
use App\Http\Controllers\StorePanel\HomeController;
use App\Http\Controllers\StorePanel\IncomeReportController;
use App\Http\Controllers\StorePanel\KitchenProductionController;
use App\Http\Controllers\StorePanel\MedicinFormController;
use App\Http\Controllers\StorePanel\OpeningStockController;
use App\Http\Controllers\StorePanel\PaymentMethodController;
use App\Http\Controllers\StorePanel\PharmacyPosController;
use App\Http\Controllers\StorePanel\POSController;
use App\Http\Controllers\StorePanel\OnlineOrderController;
use App\Http\Controllers\StorePanel\SubscriptionController;
use App\Http\Controllers\StorePanel\OrderRewardSettlementController;
use App\Http\Controllers\StorePanel\PosReturnController;
use App\Http\Controllers\StorePanel\ProductController;
use App\Http\Controllers\StorePanel\ProductionReportController;
use App\Http\Controllers\StorePanel\ProductQuickPriceController;
use App\Http\Controllers\StorePanel\ProductUnitController;
use App\Http\Controllers\StorePanel\ProfitReportController;
use App\Http\Controllers\StorePanel\GrnController;
use App\Http\Controllers\StorePanel\PurchaseController;
use App\Http\Controllers\StorePanel\PurchasePosController;
use App\Http\Controllers\StorePanel\PurchaseReportController;
use App\Http\Controllers\StorePanel\RapidReportController;
use App\Http\Controllers\StorePanel\PurchaseReturnController;
use App\Http\Controllers\StorePanel\RestaurantSettingController;
use App\Http\Controllers\StorePanel\RestaurantMenuController;
use App\Http\Controllers\StorePanel\RestaurantReportController;
use App\Http\Controllers\StorePanel\ResturentOrderController;
use App\Http\Controllers\StorePanel\ResturentPosController;
use App\Http\Controllers\StorePanel\ResturentTableController;
use App\Http\Controllers\StorePanel\SalaryPaymentController;
use App\Http\Controllers\StorePanel\SalaryReportController;
use App\Http\Controllers\StorePanel\SalarySheetController;
use App\Http\Controllers\StorePanel\SaleController;
use App\Http\Controllers\StorePanel\SaleReportController;
use App\Http\Controllers\StorePanel\SaleReturnController;
use App\Http\Controllers\StorePanel\StaffAdvanceController;
use App\Http\Controllers\StorePanel\StaffController;
use App\Http\Controllers\StorePanel\StaffReportController;
use App\Http\Controllers\StorePanel\StockAdjustmentController;
use App\Http\Controllers\StorePanel\StockReportController;
use App\Http\Controllers\StorePanel\StoreSettingController;
use App\Http\Controllers\StorePanel\StoreBusinessFeatureController;
use App\Http\Controllers\StorePanel\StoreServiceCoverageController;
use App\Http\Controllers\StorePanel\StorePointWalletController;
use App\Http\Controllers\StorePanel\SupplierController;
use App\Http\Controllers\StorePanel\SupplierPaymentController;
use App\Http\Controllers\StorePanel\SupplierStatementController;
use App\Http\Middleware\StorePanel\CheckPermission;
use App\Http\Middleware\StorePanel\LogStoreActivity;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StorePanel\CourierBranchController;
use App\Http\Controllers\StorePanel\CourierPaymentController;
use App\Http\Controllers\StorePanel\CourierServiceController;
use App\Http\Controllers\StorePanel\CourierShipmentController;
use App\Http\Controllers\StorePanel\EcommerceAdminController;
use App\Http\Controllers\StorePanel\EcommerceOrderController;
use App\Http\Controllers\StorePanel\EcommerceShipmentController;
use App\Http\Controllers\StorePanel\ProductBundleController;
use App\Http\Controllers\StorePanel\DeliveryManController;
use App\Http\Controllers\StorePanel\SaleDeliveryController;
use App\Http\Controllers\StorePanel\VehicleController;
use App\Http\Controllers\StorePanel\VatSettingController;
use App\Http\Controllers\StorePanel\EcommerceDeliveryAssignmentController;
use App\Http\Controllers\StorePanel\PosRegisterController;
use App\Http\Controllers\StorePanel\PosNegativeStockPolicyController;
use App\Http\Controllers\StorePanel\PosReconciliationController;
use App\Http\Controllers\StorePanel\CourierCargoController;
use App\Http\Controllers\StorePanel\CourierDeliveryController;
use App\Http\Controllers\StorePanel\Inventory\WarehouseController as InventoryWarehouseController;
use App\Http\Controllers\StorePanel\Inventory\BranchController as InventoryBranchController;
use App\Http\Controllers\StorePanel\Inventory\InventoryController;
use App\Http\Controllers\StorePanel\Inventory\StockTransferController as InventoryStockTransferController;
use App\Http\Controllers\StorePanel\Vendor\StoreContextController;


Route::middleware(['store-panel.auth', 'store-panel.context', 'store-panel.module', LogStoreActivity::class])->name('store-panel.')->group(function () {
    Route::get('/', [HomeController::class, 'index'])->middleware(CheckPermission::class . ':dashboard.view')->name('home');
    Route::get('/point-wallet', [StorePointWalletController::class, 'index'])->middleware(CheckPermission::class . ':points.view')->name('point-wallet.index');
    Route::get('/rank-workspace', [\\App\\Http\\Controllers\\StorePanel\\SellerRankWorkspaceController::class, 'index'])
        ->middleware(CheckPermission::class . ':dashboard.view')->name('rank-workspace.index');
    Route::get('/subscription', [SubscriptionController::class, 'index'])->name('subscription.index');
    Route::get('/subscription/manage', [SubscriptionController::class, 'manage'])->name('subscription.manage');
    Route::post('/subscription/request', [SubscriptionController::class, 'requestPlan'])->name('subscription.request');
    Route::delete('/subscription/request/{subscriptionRequest}', [SubscriptionController::class, 'cancelRequest'])->name('subscription.request.cancel');

    Route::prefix('order-reward-settlements')->name('order-reward-settlements.')->middleware(CheckPermission::class . ':sales.view')->group(function () {
        Route::get('/', [OrderRewardSettlementController::class, 'index'])->name('index');
        Route::post('/{sourceType}/{sourceId}/hold', [OrderRewardSettlementController::class, 'hold'])->whereNumber('sourceId')->name('hold');
        Route::post('/{sourceType}/{sourceId}/release-hold', [OrderRewardSettlementController::class, 'releaseHold'])->whereNumber('sourceId')->name('release-hold');
    });
    Route::prefix('activity-logs')->name('activity-logs.')->middleware(CheckPermission::class . ':accounts.view')->group(function () {
        Route::get('/', [ActivityLogController::class, 'index'])->name('index');
        Route::get('/fetch', [ActivityLogController::class, 'fetch'])->name('fetch');
    });
    Route::prefix('vat-settings')->name('vat-settings.')->middleware(CheckPermission::class . ':accounts.manage')->group(function () {
        Route::get('/', [VatSettingController::class, 'edit'])->name('edit');
        Route::put('/', [VatSettingController::class, 'update'])->name('update');
    });
    Route::prefix('store-context')->name('store-context.')->group(function () {
        Route::get('/', [StoreContextController::class, 'index'])->name('index');
        Route::post('/switch', [StoreContextController::class, 'switch'])->name('switch');
    });
    Route::prefix('restaurant-settings')->name('restaurant-settings.')->middleware(CheckPermission::class . ':restaurant.manage')->group(function () {
        Route::get('/edit', [RestaurantSettingController::class, 'edit'])->name('edit');
        Route::put('/', [RestaurantSettingController::class, 'update'])->name('update');
    });
    Route::prefix('restaurant-menus')->name('restaurant.menus.')->middleware(CheckPermission::class . ':restaurant.manage')->group(function () {
        Route::get('/', [RestaurantMenuController::class, 'index'])->name('index');
        Route::get('/fetch', [RestaurantMenuController::class, 'fetch'])->name('fetch');
        Route::get('/create', [RestaurantMenuController::class, 'create'])->name('create');
        Route::post('/', [RestaurantMenuController::class, 'store'])->name('store');
        Route::get('/{menu}/edit', [RestaurantMenuController::class, 'edit'])->name('edit');
        Route::put('/{menu}', [RestaurantMenuController::class, 'update'])->name('update');
        Route::delete('/{menu}', [RestaurantMenuController::class, 'destroy'])->name('destroy');
    });
    Route::prefix('restaurant-reports')->name('restaurant.reports.')->middleware(CheckPermission::class . ':restaurant.manage')->group(function () {
        Route::get('/', [RestaurantReportController::class, 'index'])->name('index');
        Route::get('/data/{report}', [RestaurantReportController::class, 'data'])->name('data');
        Route::get('/print/{report}', [RestaurantReportController::class, 'print'])->name('print');
        Route::get('/export/{report}', [RestaurantReportController::class, 'export'])->name('export');
    });
    Route::prefix('product-units')->name('product_units.')->middleware(CheckPermission::class . ':product_units.view')->group(function () {
        Route::get('/', [ProductUnitController::class, 'index'])->name('index');
        Route::get('/fetch', [ProductUnitController::class, 'fetch'])->name('fetch');
        Route::post('/', [ProductUnitController::class, 'store'])->name('store');
        Route::put('/{product_unit}', [ProductUnitController::class, 'update'])->name('update');
        Route::delete('/{product_unit}', [ProductUnitController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('product-categories')->name('categories.')->middleware(CheckPermission::class . ':categories.view')->group(function () {
        Route::get('/', [CategoryController::class, 'index'])->name('index');
        Route::get('/fetch', [CategoryController::class, 'fetch'])->name('fetch');
        Route::post('/', [CategoryController::class, 'store'])->name('store');
        Route::put('/{category}', [CategoryController::class, 'update'])->name('update');
        Route::delete('/{category}', [CategoryController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('attributes')->name('attributes.')->middleware(CheckPermission::class . ':products.view')->group(function () {
        Route::get('/', [AttributeController::class, 'index'])->name('index');
        Route::get('/fetch', [AttributeController::class, 'fetch'])->name('fetch');
        Route::post('/', [AttributeController::class, 'store'])->name('store');
        Route::put('/{attribute}', [AttributeController::class, 'update'])->name('update');
        Route::delete('/{attribute}', [AttributeController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('addons')->name('addons.')->middleware(CheckPermission::class . ':products.view')->group(function () {
        Route::get('/', [AddOnController::class, 'index'])->name('index');
        Route::get('/fetch', [AddOnController::class, 'fetch'])->name('fetch');
        Route::post('/', [AddOnController::class, 'store'])->name('store');
        Route::put('/{add_on}', [AddOnController::class, 'update'])->name('update');
        Route::delete('/{add_on}', [AddOnController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('brands')->name('brands.')->middleware(CheckPermission::class . ':products.view')->group(function () {
        Route::get('/', [BrandController::class, 'brands'])->name('index');
        Route::get('/fetch', [BrandController::class, 'brandFetch'])->name('fetch');
        Route::post('/', [BrandController::class, 'brandStore'])->name('store');
        Route::put('/{brand}', [BrandController::class, 'brandUpdate'])->name('update');
        Route::delete('/{brand}', [BrandController::class, 'brandDestroy'])->name('destroy');
    });

    Route::prefix('products-list')->name('products.')->middleware(CheckPermission::class . ':products.view')->group(function () {
        Route::get('/', [ProductController::class, 'index'])->name('index');
        Route::get('/fetch', [ProductController::class, 'fetch'])->name('fetch');
        Route::get('/create', [ProductController::class, 'create'])->name('create');
        Route::post('/', [ProductController::class, 'store'])->name('store');
        Route::post('/video-chunk', [ProductController::class, 'uploadVideoChunk'])->name('video_chunk');
        Route::get('/{product}/edit', [ProductController::class, 'edit'])->name('edit');
        Route::get('/{product}/price-preview', [ProductController::class, 'pricePreview'])->name('price.preview');
        Route::post('/{product}/price-tiers', [ProductController::class, 'updatePriceTiers'])->name('price_tiers.update');
        Route::put('/{product}', [ProductController::class, 'update'])->name('update');
        Route::delete('/{product}', [ProductController::class, 'destroy'])->name('destroy');
        Route::get('/{product}', [ProductController::class, 'show'])->name('show');
    });

    Route::prefix('product-bundles')->name('product-bundles.')->middleware(CheckPermission::class . ':products.view')->group(function () {
        Route::get('/fetch', [ProductBundleController::class, 'fetch'])->name('fetch');
        Route::get('/products/search', [ProductBundleController::class, 'searchProducts'])->name('products.search');

        Route::get('/', [ProductBundleController::class, 'index'])->name('index');
        Route::get('/create', [ProductBundleController::class, 'create'])->name('create');
        Route::post('/', [ProductBundleController::class, 'store'])->name('store');
        Route::get('/{productBundle}', [ProductBundleController::class, 'show'])->name('show');
        Route::get('/{productBundle}/edit', [ProductBundleController::class, 'edit'])->name('edit');
        Route::put('/{productBundle}', [ProductBundleController::class, 'update'])->name('update');
        Route::delete('/{productBundle}', [ProductBundleController::class, 'destroy'])->name('destroy');
    });


    Route::prefix('suppliers')->name('suppliers.')->middleware(CheckPermission::class . ':suppliers.view')->group(function () {
        Route::get('/', [SupplierController::class, 'index'])->name('index');
        Route::get('/fetch', [SupplierController::class, 'fetch'])->name('fetch');

        Route::get('/create', [SupplierController::class, 'create'])->name('create');
        Route::post('/', [SupplierController::class, 'store'])->name('store');

        Route::get('/{supplier}', [SupplierController::class, 'show'])->name('show');
        Route::get('/{supplier}/ledger/fetch', [SupplierController::class, 'ledgerFetch'])->name('ledger.fetch');
        Route::get('/{supplier}/ledger/print', [SupplierController::class, 'ledgerPrint'])->name('ledger.print');

        Route::get('/{supplier}/edit', [SupplierController::class, 'edit'])->name('edit');
        Route::put('/{supplier}', [SupplierController::class, 'update'])->name('update');
        Route::delete('/{supplier}', [SupplierController::class, 'destroy'])->name('destroy');
    });



    Route::prefix('batch-expiry-products')->name('batch-expiry-products.')->middleware(CheckPermission::class . ':products.view')->group(function () {
        Route::get('/', [GrnController::class, 'expiryProducts'])->name('index');
        Route::get('/{product}', [GrnController::class, 'expiryProductDetails'])->name('show');
    });

    Route::prefix('grn')->name('grn.')->middleware(CheckPermission::class . ':purchases.view')->group(function () {
        Route::get('/', [GrnController::class, 'index'])->name('index');
        Route::get('/create', [GrnController::class, 'create'])->name('create');
        Route::get('/expiry-products', [GrnController::class, 'expiryProducts'])->name('expiry-products');
        Route::post('/', [GrnController::class, 'store'])->name('store');
        Route::get('/{grn}/print', [GrnController::class, 'print'])->name('print');
        Route::get('/{grn}', [GrnController::class, 'show'])->name('show');
    });

    Route::prefix('purchases')->name('purchases.')->middleware(CheckPermission::class . ':purchases.view')->group(function () {
        Route::get('/', [PurchaseController::class, 'index'])->name('index');
        Route::get('/fetch', [PurchaseController::class, 'fetch'])->name('fetch');
        Route::get('/create', [PurchaseController::class, 'create'])->name('create');
        Route::post('/', [PurchaseController::class, 'store'])->name('store');
        Route::get('/{purchase}', [PurchaseController::class, 'show'])->name('show');
        Route::get('/{purchase}/edit', [PurchaseController::class, 'edit'])->name('edit');
        Route::put('/{purchase}', [PurchaseController::class, 'update'])->name('update');
        Route::delete('/{purchase}', [PurchaseController::class, 'destroy'])->name('destroy');
        Route::get('/{purchase}/print', [PurchaseController::class, 'print'])->name('print');
    });

    Route::prefix('kitchen-production')->name('kitchen_production.')->middleware(CheckPermission::class . ':restaurant.manage')->group(function () {
        Route::get('/', [KitchenProductionController::class, 'index'])->name('index');
        Route::get('/fetch', [KitchenProductionController::class, 'fetch'])->name('fetch');
        Route::post('/', [KitchenProductionController::class, 'store'])->name('store');
        Route::put('/{kitchenProduction}', [KitchenProductionController::class, 'update'])->name('update');
        Route::delete('/{kitchenProduction}', [KitchenProductionController::class, 'destroy'])->name('destroy');
    });

    // Kept as compatibility routes so old links do not fail. The middleware
    // prevents customer management from being exposed inside StorePanel.
    Route::prefix('customers')->name('customers.')
        ->middleware([CheckPermission::class . ':customers.view', \App\Http\Middleware\StorePanel\DisableCustomerManagement::class])
        ->group(function () {
            Route::get('/', [CustomerController::class, 'index'])->name('index');
            Route::get('/fetch', [CustomerController::class, 'fetch'])->name('fetch');
            Route::get('/create', [CustomerController::class, 'create'])->name('create');
            Route::post('/', [CustomerController::class, 'store'])->name('store');
            Route::get('/{customer}/edit', [CustomerController::class, 'edit'])->name('edit');
            Route::put('/{customer}', [CustomerController::class, 'update'])->name('update');
            Route::delete('/{customer}', [CustomerController::class, 'destroy'])->name('destroy');
            Route::get('/{customer}', [CustomerController::class, 'show'])->name('show');
            Route::get('/{customer}/ledger/fetch', [CustomerController::class, 'ledgerFetch'])->name('ledger.fetch');
            Route::get('/{customer}/ledger/print', [CustomerController::class, 'ledgerPrint'])->name('ledger.print');
        });

    Route::prefix('customer-payments')->name('customer_payments.')
        ->middleware(CheckPermission::class . ':customer_payments.view')
        ->group(function () {
            Route::get('/', [CustomerPaymentController::class, 'index'])->name('index');
            Route::get('/create', [CustomerPaymentController::class, 'create'])->name('create');
            Route::get('/documents', [CustomerPaymentController::class, 'documents'])->name('documents');
            Route::get('/fetch', [CustomerPaymentController::class, 'fetch'])->name('fetch');
            Route::get('/sales', [CustomerPaymentController::class, 'sales'])->name('sales');
            Route::get('/accounts', [CustomerPaymentController::class, 'accounts'])->name('accounts');
            Route::post('/', [CustomerPaymentController::class, 'store'])->name('store');
            Route::get('/{customerPayment}/edit', [CustomerPaymentController::class, 'edit'])->name('edit');
            Route::put('/{customerPayment}', [CustomerPaymentController::class, 'update'])->name('update');
            Route::delete('/{customerPayment}', [CustomerPaymentController::class, 'destroy'])->name('destroy');
            Route::get('/{customerPayment}/print', [CustomerPaymentController::class, 'print'])->name('print');
        });

    Route::prefix('sales')->name('sales.')->middleware(CheckPermission::class . ':sales.view')->group(function () {
        Route::get('/', [SaleController::class, 'index'])->name('index');
        Route::get('/fetch', [SaleController::class, 'fetch'])->name('fetch');
        Route::get('/create', [SaleController::class, 'create'])->name('create');
        Route::post('/', [SaleController::class, 'store'])->name('store');
        Route::get('/{sale}', [SaleController::class, 'show'])->name('show');
        Route::get('/{sale}/edit', [SaleController::class, 'edit'])->name('edit');
        Route::put('/{sale}', [SaleController::class, 'update'])->name('update');
        Route::delete('/{sale}', [SaleController::class, 'destroy'])->name('destroy');
        Route::get('/{sale}/print', [SaleController::class, 'print'])->name('print');
    });

    Route::prefix('expenses-list')->name('expenses.')->middleware(CheckPermission::class . ':expenses.view')->group(function () {

        Route::get('/', [ExpenseController::class, 'index'])->name('index');
        Route::get('/fetch', [ExpenseController::class, 'fetch'])->name('fetch');

        Route::get('/create', [ExpenseController::class, 'create'])->name('create');
        Route::get('/{expense}/edit', [ExpenseController::class, 'edit'])->name('edit');

        Route::post('/', [ExpenseController::class, 'store'])->name('store');
        Route::put('/{expense}', [ExpenseController::class, 'update'])->name('update');
        Route::delete('/{expense}', [ExpenseController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('designations')->name('designations.')->middleware(CheckPermission::class . ':designations.view')->group(function () {
        Route::get('/', [DesignationController::class, 'index'])->name('index');
        Route::get('/fetch', [DesignationController::class, 'fetch'])->name('fetch');

        Route::post('/', [DesignationController::class, 'store'])->name('store');
        Route::put('/{designation}', [DesignationController::class, 'update'])->name('update');
        Route::delete('/{designation}', [DesignationController::class, 'destroy'])->name('destroy');
    });


    Route::prefix('staff')->name('staff.')->middleware(CheckPermission::class . ':staff.view')->group(function () {

        Route::get('/', [StaffController::class, 'index'])->name('index');
        Route::get('/fetch', [StaffController::class, 'fetch'])->name('fetch');
        Route::get('/create', [StaffController::class, 'create'])->name('create');
        Route::get('/{staff}/edit', [StaffController::class, 'edit'])->name('edit');

        Route::post('/', [StaffController::class, 'store'])->name('store');
        Route::put('/{staff}', [StaffController::class, 'update'])->name('update');
        Route::delete('/{staff}', [StaffController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('salary-sheets')->name('salary-sheets.')->middleware(CheckPermission::class . ':salary_sheets.view')->group(function () {
        Route::get('/', [SalarySheetController::class, 'index'])->name('index');
        Route::get('/create', [SalarySheetController::class, 'create'])->name('create');
        Route::post('/', [SalarySheetController::class, 'store'])->name('store');
        Route::get('/{salary_sheet}', [SalarySheetController::class, 'show'])->name('show');
        Route::get('/{salary_sheet}/print', [SalarySheetController::class, 'print'])->name('print');
        Route::get('/{salary_sheet}/edit', [SalarySheetController::class, 'edit'])->name('edit');
        Route::put('/{salary_sheet}', [SalarySheetController::class, 'update'])->name('update');
        Route::delete('/{salary_sheet}', [SalarySheetController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('supplier-payments')->name('supplier_payments.')->middleware(CheckPermission::class . ':supplier_payments.view')->group(function () {
        Route::get('/', [SupplierPaymentController::class, 'index'])->name('index');
        Route::get('/create', [SupplierPaymentController::class, 'create'])->name('create');
        Route::get('/documents', [SupplierPaymentController::class, 'documents'])->name('documents');
        Route::get('/fetch', [SupplierPaymentController::class, 'fetch'])->name('fetch');
        Route::get('/accounts', [SupplierPaymentController::class, 'accounts'])->name('accounts');
        Route::post('/', [SupplierPaymentController::class, 'store'])->name('store');
        Route::get('/{supplierPayment}/attachment', [SupplierPaymentController::class, 'downloadAttachment'])->name('attachment');
        Route::get('/{supplierPayment}/edit', [SupplierPaymentController::class, 'edit'])->name('edit');
        Route::put('/{supplierPayment}', [SupplierPaymentController::class, 'update'])->name('update');
        Route::delete('/{supplierPayment}', [SupplierPaymentController::class, 'destroy'])->name('destroy');
        Route::get('/{supplierPayment}/print', [SupplierPaymentController::class, 'print'])->name('print');
    });



    Route::prefix('rapid-reports')->name('rapid_reports.')->middleware(CheckPermission::class . ':reports.sales,reports.purchase,reports.stock,reports.expense,reports.staff,reports.salary,reports.income,reports.account_statement,reports.balance_sheet,accounts.view')->group(function () {
        Route::get('/{report}/data', [RapidReportController::class, 'data'])->name('data');
        Route::get('/{report}/print', [RapidReportController::class, 'print'])->name('print');
        Route::get('/{report}/export', [RapidReportController::class, 'export'])->name('export');
        Route::get('/{report?}', [RapidReportController::class, 'show'])->name('show');
    });

    Route::prefix('purchase-report')->name('purchase-report.')->middleware(CheckPermission::class . ':reports.purchase')->group(function () {
        Route::get('/', [PurchaseReportController::class, 'index'])->name('index');
        Route::get('/print', [PurchaseReportController::class, 'print'])->name('print');
        Route::get('/export', [PurchaseReportController::class, 'export'])->name('export');
    });

    Route::prefix('production/report')->name('production.')->middleware(CheckPermission::class . ':restaurant.manage')->group(function () {
        Route::get('/report', [ProductionReportController::class, 'index'])->name('report');
        Route::get('/report/print', [ProductionReportController::class, 'print'])->name('print');
        Route::get('/report/export', [ProductionReportController::class, 'export'])->name('export');
    });


    Route::prefix('expense-report')->name('expense-report.')->middleware(CheckPermission::class . ':reports.expense')->group(function () {
        Route::get('/', [ExpenseReportController::class, 'index'])->name('index');
        Route::get('/print', [ExpenseReportController::class, 'print'])->name('print');
        Route::get('/export', [ExpenseReportController::class, 'export'])->name('export');
    });


    Route::prefix('staff-report')->name('staff-report.')->middleware(CheckPermission::class . ':reports.staff')->group(function () {
        Route::get('/', [StaffReportController::class, 'index'])->name('index');
        Route::get('/print', [StaffReportController::class, 'print'])->name('print');
        Route::get('/export', [StaffReportController::class, 'export'])->name('export');
    });


    Route::prefix('salary-report')->name('salary-report.')->middleware(CheckPermission::class . ':reports.salary')->group(function () {
        Route::get('/', [SalaryReportController::class, 'index'])->name('index');
        Route::get('/print', [SalaryReportController::class, 'print'])->name('print');
        Route::get('/export', [SalaryReportController::class, 'export'])->name('export');
    });



    Route::prefix('income-report')->name('income-report.')->middleware(CheckPermission::class . ':reports.income')->group(function () {
        Route::get('/', [IncomeReportController::class, 'index'])->name('index');
        Route::get('/print', [IncomeReportController::class, 'print'])->name('print');
        Route::get('/export', [IncomeReportController::class, 'export'])->name('export');
    });

    Route::prefix('profit-report')->name('profit-report.')->middleware(CheckPermission::class . ':reports.profit')->group(function () {
        Route::get('/', [ProfitReportController::class, 'index'])->name('index');
        Route::get('/print', [ProfitReportController::class, 'print'])->name('print');
        Route::get('/export', [ProfitReportController::class, 'export'])->name('export');
    });


    Route::prefix('reports')->name('reports.')->middleware(CheckPermission::class . ':reports.supplier_statement')->group(function () {
        Route::get('/supplier-statement', [SupplierStatementController::class, 'index'])->name('supplier_statement.index');
        Route::get('/supplier-statement/print', [SupplierStatementController::class, 'print'])->name('supplier_statement.print');
    });

    Route::prefix('reports')->name('reports.')->middleware(CheckPermission::class . ':reports.balance_sheet')->group(function () {
        Route::get('/asset-value', [AssetValueReportController::class, 'index'])->name('asset_value.index');
        Route::get('/asset-value/print', [AssetValueReportController::class, 'print'])->name('asset_value.print');
        Route::get('/balance-sheet', [BalanceSheetController::class, 'index'])->name('balance_sheet.index');
        Route::get('/balance-sheet/print', [BalanceSheetController::class, 'print'])->name('balance_sheet.print');
    });


    Route::prefix('reports')->name('reports.')
        ->middleware([CheckPermission::class . ':reports.customer_statement', \App\Http\Middleware\StorePanel\DisableCustomerManagement::class])
        ->group(function () {
            Route::get('/customer-statement', [CustomerStatementController::class, 'index'])->name('customer_statement.index');
            Route::get('/customer-statement/print', [CustomerStatementController::class, 'print'])->name('customer_statement.print');
        });

    Route::prefix('reports')->middleware([CheckPermission::class . ':reports.customer_profit', \App\Http\Middleware\StorePanel\DisableCustomerManagement::class])->group(function () {
        Route::get('/customer-profit', [CustomerProfitReportController::class, 'index'])->name('customer-profit.index');
        Route::get('/customer-profit/print', [CustomerProfitReportController::class, 'print'])->name('customer-profit.print');
    });

    Route::prefix('reports')->name('reports.')->middleware(CheckPermission::class . ':reports.account_statement')->group(function () {
        Route::get('/account-statement', [AccountStatementController::class, 'index'])->name('account_statement.index');
        Route::get('/account-statement/print', [AccountStatementController::class, 'print'])->name('account_statement.print');
    });

    Route::prefix('reports')->name('reports.')->middleware(CheckPermission::class . ':reports.daily_closing')->group(function () {
        Route::get('/closing', [ClosingReportController::class, 'index'])->name('closing.index');
        Route::get('/closing/print', [ClosingReportController::class, 'print'])->name('closing.print');
    });


    Route::prefix('reports')->name('reports.')->middleware(CheckPermission::class . ':reports.sales')->group(function () {
        Route::get('/sales', [SaleReportController::class, 'index'])->name('sales.index');
        Route::get('/sales/print', [SaleReportController::class, 'print'])->name('sales.print');
    });

    Route::prefix('stock-report')->name('stock-report.')->middleware(CheckPermission::class . ':reports.stock')->group(function () {
        Route::get('/', [StockReportController::class, 'index'])->name('index');
        Route::get('/print', [StockReportController::class, 'print'])->name('print');
        Route::get('/export', [StockReportController::class, 'export'])->name('export');
    });
    Route::prefix('payment-methods')->name('payment_methods.')->middleware(CheckPermission::class . ':payment_methods.view')->group(function () {
        Route::get('/', [PaymentMethodController::class, 'index'])->name('index');
        Route::get('/fetch', [PaymentMethodController::class, 'fetch'])->name('fetch');
        Route::post('/', [PaymentMethodController::class, 'store'])->name('store');
        Route::put('/{paymentMethod}', [PaymentMethodController::class, 'update'])->name('update');
        Route::delete('/{paymentMethod}', [PaymentMethodController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('accounts')->name('accounts.')->middleware(CheckPermission::class . ':accounts.view')->group(function () {
        Route::get('/', [AccountController::class, 'index'])->name('index');
        Route::get('/create', [AccountController::class, 'create'])->middleware(CheckPermission::class . ':accounts.manage')->name('create');
        Route::get('/fetch', [AccountController::class, 'fetch'])->name('fetch');
        Route::post('/', [AccountController::class, 'store'])->middleware(CheckPermission::class . ':accounts.manage')->name('store');
        Route::put('/{account}', [AccountController::class, 'update'])->name('update');
        Route::delete('/{account}', [AccountController::class, 'destroy'])->name('destroy');
        // ✅ NEW
        Route::get('/{account}/ledger', [AccountController::class, 'ledger'])->name('ledger');
        Route::get('/{account}/ledger/fetch', [AccountController::class, 'ledgerFetch'])->name('ledger.fetch');
        Route::get('/{account}/ledger/print', [AccountController::class, 'ledgerPrint'])->name('ledger.print');
    });


    Route::prefix('accounting')->name('accounting.')->middleware(CheckPermission::class . ':accounts.view')->group(function () {
        Route::get('/journals', [AccountingJournalController::class, 'index'])->name('journals.index');
        Route::post('/journals', [AccountingJournalController::class, 'store'])->middleware(CheckPermission::class . ':accounts.manage')->name('journals.store');
        Route::get('/journals/{journal}', [AccountingJournalController::class, 'show'])->name('journals.show');
        Route::get('/reports', [AccountingReportController::class, 'index'])->name('reports.index');
        Route::post('/reports/rebuild', [AccountingReportController::class, 'rebuild'])->middleware(CheckPermission::class . ':accounts.manage')->name('reports.rebuild');
    });

    Route::prefix('barcode-labels')->name('barcode_labels.')->middleware(CheckPermission::class . ':barcode_labels.view')->group(function () {
        Route::get('/', [BarcodeLabelController::class, 'index'])->name('index');
        Route::get('/search', [BarcodeLabelController::class, 'search'])->name('search');
        Route::post('/print', [BarcodeLabelController::class, 'print'])->name('print');
    });

    Route::prefix('online-orders')->name('online-orders.')->middleware(CheckPermission::class . ':sales.view,restaurant.manage,pharmacy.manage')->group(function () {
        Route::get('/', [OnlineOrderController::class, 'index'])->name('index');
        Route::get('/fetch', [OnlineOrderController::class, 'fetch'])->name('fetch');
        Route::get('/recent', [OnlineOrderController::class, 'recent'])->name('recent');
        Route::get('/{order}/pos-data', [OnlineOrderController::class, 'posData'])->name('pos-data');
    });

    Route::prefix('pos-register-flow')->name('pos-register-flow.')
        ->middleware(CheckPermission::class . ':sales.view,restaurant.manage,pharmacy.manage')
        ->group(function () {
            Route::get('/start', [PosRegisterController::class, 'start'])->name('start');
            Route::post('/open', [POSController::class, 'openRegister'])->name('open');
            Route::get('/preview', [POSController::class, 'registerPreview'])->name('preview');
            Route::post('/close', [POSController::class, 'closeRegister'])->name('close');
            Route::get('/sessions/{session}', [PosRegisterController::class, 'sessionReport'])->name('report');
            Route::get('/sessions/{session}/print', [PosRegisterController::class, 'sessionReport'])->name('report.print');
        });

    Route::prefix('pos-reconciliations')->name('pos-reconciliations.')
        ->middleware(CheckPermission::class . ':pos_reconciliation.review,accounting.manage,accounts.manage')
        ->group(function () {
            Route::get('/', [PosReconciliationController::class, 'index'])->name('index');
            Route::get('/{reconciliationId}', [PosReconciliationController::class, 'show'])->whereNumber('reconciliationId')->name('show');
            Route::post('/{reconciliationId}/review', [PosReconciliationController::class, 'review'])->whereNumber('reconciliationId')->name('review');
            Route::post('/{reconciliationId}/post', [PosReconciliationController::class, 'post'])->whereNumber('reconciliationId')->name('post');
        });

    Route::prefix('pos-settings')->name('pos-settings.')->group(function () {
        Route::get('/negative-stock-policy/manage', [PosNegativeStockPolicyController::class, 'index'])
            ->middleware(CheckPermission::class . ':pos.settings.view')
            ->name('negative-stock-policy.manage');
        Route::get('/negative-stock-policy', [PosNegativeStockPolicyController::class, 'show'])
            ->middleware(CheckPermission::class . ':pos.settings.view')
            ->name('negative-stock-policy.show');
        Route::put('/negative-stock-policy', [PosNegativeStockPolicyController::class, 'update'])
            ->middleware(CheckPermission::class . ':pos.settings.manage')
            ->name('negative-stock-policy.update');
    });

    Route::prefix('pos')->middleware(CheckPermission::class . ':sales.view')->group(function () {
        Route::get('/', [POSController::class, 'index'])->name('pos.index');

        // register
        Route::post('/register/open', [POSController::class, 'openRegister'])->name('pos.register.open');
        Route::post('/register/close', [POSController::class, 'closeRegister'])->name('pos.register.close');
        Route::get('/register/status', [POSController::class, 'registerStatus'])->name('pos.register.status');

        // product search
        Route::get('/products/search', [POSController::class, 'searchProducts'])->name('pos.products.search');

        // customers quick search
        Route::get('/customers/search', [POSController::class, 'searchCustomers'])->name('pos.customers.search');

        // holds
        Route::post('/hold', [POSController::class, 'holdOrder'])->name('pos.hold');
        Route::get('/holds', [POSController::class, 'holdsList'])->name('pos.holds');
        Route::post('/hold/{hold}/resume', [POSController::class, 'resumeHold'])->name('pos.hold.resume');
        Route::delete('/hold/{hold}', [POSController::class, 'deleteHold'])->name('pos.hold.delete');

        // sale save / edit / update / receipt / find / void
        Route::post('/sale', [POSController::class, 'storeSale'])->name('pos.sale.store');
        Route::get('/sale/find', [POSController::class, 'findSales'])->name('pos.sale.find');
        Route::get('/sale/{sale}/edit-data', [POSController::class, 'getSaleForEdit'])->name('pos.sale.edit_data');
        Route::post('/sale/{sale}/update', [POSController::class, 'updateSale'])->name('pos.sale.update');
        Route::get('/sale/{sale}/receipt', [POSController::class, 'receipt'])->name('pos.sale.receipt');
        Route::post('/sale/{sale}/void', [POSController::class, 'voidSale'])->name('pos.sale.void');

        // cash in/out
        Route::post('/cash', [POSController::class, 'cashTransaction'])->name('pos.cash');

        // method -> accounts dynamic
        Route::get('/payment-method/{method}/accounts', [POSController::class, 'accountsByMethod'])
            ->name('pos.method.accounts');

        Route::get('/accounts/by-method/{method}', [POSController::class, 'accountsByMethod'])
            ->name('pos.accounts.by_method');
    });


    Route::prefix('pos-return')->name('pos_return.')->middleware(CheckPermission::class . ':sale_returns.view')->group(function () {
        Route::get('/', [PosReturnController::class, 'screen'])->name('screen');
        // invoice lookup / autocomplete
        Route::get('/invoices/search', [PosReturnController::class, 'searchInvoices'])->name('invoices.search');
        Route::get('/invoice', [PosReturnController::class, 'findInvoice'])->name('invoice.find');
        // direct product search (no invoice)
        Route::get('/products/search', [PosReturnController::class, 'searchProducts'])->name('products.search');
        Route::get('/customers/search', [PosReturnController::class, 'searchCustomers'])->name('customers.search');
        // save return
        Route::post('/', [PosReturnController::class, 'store'])
            ->middleware(CheckPermission::class . ':sale_returns.create,sale_returns.manage')
            ->name('store');
        // thermal/print
        Route::get('/{sale_return}/print', [PosReturnController::class, 'print'])
            ->whereNumber('sale_return')
            ->name('print');
    });

    Route::prefix('sale-returns')->middleware(CheckPermission::class . ':sale_returns.view')->group(function () {
        Route::get('/', [SaleReturnController::class, 'index'])->name('sale_returns.index');
        Route::get('/fetch', [SaleReturnController::class, 'fetch'])->name('sale_returns.fetch');
        Route::get('/{saleReturn}/print', [SaleReturnController::class, 'print'])->name('sale_returns.print');
        Route::delete('/{saleReturn}/void', [SaleReturnController::class, 'void'])
            ->middleware(CheckPermission::class . ':sale_returns.delete,sale_returns.manage')
            ->name('sale_returns.void');
        Route::delete('/{saleReturn}', [SaleReturnController::class, 'destroy'])->name('sale_returns.destroy');
    });


    Route::prefix('purchase')->middleware(CheckPermission::class . ':purchases.view')->group(function () {
        Route::get('/pos', [PurchasePosController::class, 'screen'])->name('purchase.pos');
        Route::get('/find', [PurchasePosController::class, 'find'])->name('purchase.find'); // ✅ THIS ONE
        Route::get('/products/search', [PurchasePosController::class, 'searchProducts'])->name('purchase.products.search');
        Route::get('/suppliers/search', [PurchasePosController::class, 'searchSuppliers'])->name('purchase.suppliers.search');
        Route::post('/store', [PurchasePosController::class, 'store'])->name('purchase.store');
        Route::post('/receive/{purchase}', [PurchasePosController::class, 'receive'])->name('purchase.receive');
        Route::get('/{purchase}/print', [PurchasePosController::class, 'print'])->name('purchase.print');
        Route::post('/repair', [PurchasePosController::class, 'repairDuplicateStock'])->name('purchase.repair');
    });

    Route::prefix('opening-stock')
        ->middleware(CheckPermission::class . ':opening_stock.view')
        ->group(function () {

            // 📦 Opening Stock Fullscreen POS
            Route::get('/', [OpeningStockController::class, 'screen'])
                ->name('opening.stock.screen');

            // 🔍 Product search (AJAX)
            Route::get('/products/search', [OpeningStockController::class, 'searchProducts'])
                ->name('opening.stock.products.search');

            // 💾 Manual save (POS UI)
            Route::post('/store', [OpeningStockController::class, 'store'])
                ->name('opening.stock.store');

            // 📤 Excel upload → preview
            Route::post('/import/upload', [OpeningStockController::class, 'importUpload'])
                ->name('opening.stock.import.upload');

            // ✅ Commit preview → update stock + stock_movements
            Route::post('/import/commit', [OpeningStockController::class, 'importCommit'])
                ->name('opening.stock.import.commit');
        });

    Route::prefix('products')->middleware(CheckPermission::class . ':products_quick_update.view')->group(function () {
        Route::get('quick-price', [ProductQuickPriceController::class, 'index'])->name('products-quick.quick_price.index');
        Route::get('quick-price/fetch', [ProductQuickPriceController::class, 'fetch'])->name('products.quick_price.fetch');
        Route::post('quick-price/{product}/update', [ProductQuickPriceController::class, 'update'])->name('products.quick_price.update');
        Route::post('quick-price/bulk-update', [ProductQuickPriceController::class, 'bulkUpdate'])->name('products.quick_price.bulk');
    });



    Route::prefix('stock-adjustments')->name('stock_adjustments.')->middleware(CheckPermission::class . ':stock_adjustments.view')->group(function () {
        Route::get('/', [StockAdjustmentController::class, 'index'])->name('index');
        Route::get('/fetch', [StockAdjustmentController::class, 'fetch'])->name('fetch');
        Route::get('/products/search', [StockAdjustmentController::class, 'searchProducts'])->name('products.search');
        Route::get('/create', [StockAdjustmentController::class, 'create'])->name('create');
        Route::post('/', [StockAdjustmentController::class, 'store'])->name('store');
        Route::get('/{stock_adjustment}/edit', [StockAdjustmentController::class, 'edit'])->name('edit');
        Route::put('/{stock_adjustment}', [StockAdjustmentController::class, 'update'])->name('update');
        Route::get('/{stock_adjustment}', [StockAdjustmentController::class, 'show'])->name('show');
        Route::delete('/{stock_adjustment}', [StockAdjustmentController::class, 'destroy'])->name('destroy');
    });



    Route::prefix('purchase-returns')->name('purchase_returns.')->middleware(CheckPermission::class . ':purchase_returns.view')->group(function () {

        // ✅ List page
        Route::get('/', [PurchaseReturnController::class, 'index'])->name('index');
        Route::get('/fetch', [PurchaseReturnController::class, 'fetch'])->name('fetch');

        // ✅ POS screen
        Route::get('/pos', [PurchaseReturnController::class, 'screen'])->name('pos');

        // ✅ AJAX helpers
        Route::get('/products/search', [PurchaseReturnController::class, 'searchProducts'])->name('products.search');
        Route::get('/suppliers/search', [PurchaseReturnController::class, 'searchSuppliers'])->name('suppliers.search');

        // ✅ Load purchase by PO number (for "Return by Purchase")
        Route::get('/purchase/find', [PurchaseReturnController::class, 'findPurchase'])->name('purchase.find');

        // ✅ Store (create/update)
        Route::post('/store', [PurchaseReturnController::class, 'store'])->name('store');

        // ✅ Print
        Route::get('/{purchaseReturn}/print', [PurchaseReturnController::class, 'print'])->name('print');

        // (Optional) delete if you use delete button in index
        // Route::delete('/{purchaseReturn}', [PurchaseReturnController::class, 'destroy'])->name('destroy');
    });


    Route::prefix('cash')->name('cash.')->group(function () {
        Route::middleware(CheckPermission::class . ':cash.deposits.view')->group(function () {
            Route::get('/deposits', [AccountCashController::class, 'depositIndex'])->name('deposits.index');
            Route::get('/deposits/create', [AccountCashController::class, 'depositCreate'])->name('deposits.create');
            Route::post('/deposits', [AccountCashController::class, 'depositStore'])->name('deposits.store');
            Route::get('/deposits/{tx}/edit', [AccountCashController::class, 'depositEdit'])->name('deposits.edit');
            Route::put('/deposits/{tx}', [AccountCashController::class, 'depositUpdate'])->name('deposits.update');
            Route::delete('/deposits/{tx}', [AccountCashController::class, 'depositDestroy'])->name('deposits.destroy');
        });

        Route::middleware(CheckPermission::class . ':cash.withdraws.view')->group(function () {
            Route::get('/withdraws', [AccountCashController::class, 'withdrawIndex'])->name('withdraws.index');
            Route::get('/withdraws/create', [AccountCashController::class, 'withdrawCreate'])->name('withdraws.create');
            Route::post('/withdraws', [AccountCashController::class, 'withdrawStore'])->name('withdraws.store');
            Route::get('/withdraws/{tx}/edit', [AccountCashController::class, 'withdrawEdit'])->name('withdraws.edit');
            Route::put('/withdraws/{tx}', [AccountCashController::class, 'withdrawUpdate'])->name('withdraws.update');
            Route::delete('/withdraws/{tx}', [AccountCashController::class, 'withdrawDestroy'])->name('withdraws.destroy');
        });

        Route::middleware(CheckPermission::class . ':cash.transfers.view')->group(function () {
            Route::get('/transfers', [AccountCashController::class, 'transferIndex'])->name('transfers.index');
            Route::get('/transfers/create', [AccountCashController::class, 'transferCreate'])->name('transfers.create');
            Route::post('/transfers', [AccountCashController::class, 'transferStore'])->name('transfers.store');
            Route::get('/transfers/{group_uuid}/edit', [AccountCashController::class, 'transferEdit'])->name('transfers.edit');
            Route::put('/transfers/{group_uuid}', [AccountCashController::class, 'transferUpdate'])->name('transfers.update');
            Route::delete('/transfers/{group_uuid}', [AccountCashController::class, 'transferDestroy'])->name('transfers.destroy');
        });

        Route::get('/ledger', [AccountCashController::class, 'ledger'])
            ->middleware(CheckPermission::class . ':accounts.view')
            ->name('ledger');
    });


    Route::prefix('staff-advances')->name('staff_advances.')->middleware(CheckPermission::class . ':staff_advances.view')->group(function () {
        Route::get('/', [StaffAdvanceController::class, 'index'])->name('index');
        Route::get('/fetch', [StaffAdvanceController::class, 'fetch'])->name('fetch');
        Route::get('/create', [StaffAdvanceController::class, 'create'])->name('create');
        Route::post('/', [StaffAdvanceController::class, 'store'])->name('store');
        Route::get('/{advance}/edit', [StaffAdvanceController::class, 'edit'])->name('edit');
        Route::put('/{advance}', [StaffAdvanceController::class, 'update'])->name('update');
        Route::delete('/{advance}', [StaffAdvanceController::class, 'destroy'])->name('destroy');
    });


    Route::prefix('salary-payments')->name('salary-payments.')->middleware(CheckPermission::class . ':salary_payments.view')->group(function () {
        Route::get('/', [SalaryPaymentController::class, 'index'])->name('index');
        Route::get('/{salary_sheet}/create', [SalaryPaymentController::class, 'create'])->name('create');
        Route::post('/{salary_sheet}/store', [SalaryPaymentController::class, 'store'])->name('store');
        Route::get('/payment/{salary_payment}', [SalaryPaymentController::class, 'show'])->name('show');
    });

    Route::prefix('store-settings')->name('store-settings.')->middleware(CheckPermission::class . ':store_settings.manage')->group(function () {
        Route::get('/edit', [StoreSettingController::class, 'edit'])->name('edit');
        Route::put('/', [StoreSettingController::class, 'update'])->name('update');
        Route::get('/business-features', [StoreBusinessFeatureController::class, 'index'])->name('business-features.index');
        Route::put('/business-features', [StoreBusinessFeatureController::class, 'update'])->name('business-features.update');
        Route::get('/service-coverage', [StoreServiceCoverageController::class, 'index'])->name('service-coverage.index');
        Route::put('/service-coverage', [StoreServiceCoverageController::class, 'update'])->name('service-coverage.update');
    });


    Route::prefix('restaurant-tables')->name('restaurant.tables.')->middleware(CheckPermission::class . ':restaurant.manage')->group(function () {
        Route::get('/', [ResturentTableController::class, 'tables'])->name('index');
        Route::get('/fetch', [ResturentTableController::class, 'fetchTables'])->name('fetch');
        Route::post('/', [ResturentTableController::class, 'storeTable'])->name('store');
        Route::put('/{restaurant_table}', [ResturentTableController::class, 'updateTable'])->name('update');
        Route::delete('/{restaurant_table}', [ResturentTableController::class, 'destroyTable'])->name('destroy');
    });


    Route::prefix('restaurant-pos')->name('restaurant.pos.')->middleware(CheckPermission::class . ':restaurant.manage')->group(function () {
        Route::get('/order', [ResturentPosController::class, 'order'])->name('order');
        Route::get('/kitchen', [ResturentPosController::class, 'kitchen'])->name('kitchen');
        Route::get('/ongoing', [ResturentPosController::class, 'ongoing'])->name('ongoing');

        Route::get('/products', [ResturentPosController::class, 'products'])->name('products');
        Route::get('/customers/search', [ResturentPosController::class, 'customers'])->name('customers.search');
        Route::get('/accounts', [ResturentPosController::class, 'accounts'])->name('accounts');

        Route::post('/orders', [ResturentPosController::class, 'storeOrder'])->name('store');
        Route::get('/orders/ongoing', [ResturentPosController::class, 'ongoingOrders'])->name('ongoing.orders');
        Route::get('/orders/kitchen', [ResturentPosController::class, 'kitchenOrders'])->name('kitchen.orders');

        Route::get('/orders/{order}/kitchen-slip', [ResturentPosController::class, 'kitchenSlip'])->name('kitchen_slip');
        Route::get('/orders/{order}', [ResturentPosController::class, 'showOrder'])->name('show');
        Route::post('/orders/{order}/send-kitchen', [ResturentPosController::class, 'sendKitchen'])->name('send_kitchen');
        Route::post('/orders/{order}/kitchen-status', [ResturentPosController::class, 'updateKitchenStatus'])->name('kitchen_status');
        Route::post('/orders/{order}/pay', [ResturentPosController::class, 'payOrder'])->name('pay');
        Route::delete('/orders/{order}', [ResturentPosController::class, 'destroyOrder'])->name('destroy');
        Route::get('/orders/{order}/print', [ResturentPosController::class, 'print'])->name('print');
    });

    Route::prefix('restaurant-orders')->name('restaurant.orders.')->middleware(CheckPermission::class . ':restaurant.manage')->group(function () {
        Route::get('/', [ResturentOrderController::class, 'orderList'])->name('index');
        Route::get('/fetch', [ResturentOrderController::class, 'fetchOrderList'])->name('fetch');
        Route::delete('/{order}', [ResturentOrderController::class, 'deleteOrder'])->name('delete');
        Route::get('/{order}/print', [ResturentOrderController::class, 'print'])->name('print');
    });

    Route::prefix('medicin-forms')->name('medicin-forms.')->middleware(CheckPermission::class . ':pharmacy.manage')->group(function () {
        Route::get('/', [MedicinFormController::class, 'index'])->name('index');
        Route::get('/fetch', [MedicinFormController::class, 'fetch'])->name('fetch');
        Route::post('/', [MedicinFormController::class, 'store'])->name('store');
        Route::put('/{medicin_form}', [MedicinFormController::class, 'update'])->name('update');
        Route::delete('/{medicin_form}', [MedicinFormController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('generics')->name('generics.')->middleware(CheckPermission::class . ':pharmacy.manage')->group(function () {
        Route::get('/', [GenericController::class, 'index'])->name('index');
        Route::get('/fetch', [GenericController::class, 'fetch'])->name('fetch');
        Route::post('/', [GenericController::class, 'store'])->name('store');
        Route::put('/{generic}', [GenericController::class, 'update'])->name('update');
        Route::delete('/{generic}', [GenericController::class, 'destroy'])->name('destroy');
    });


    Route::prefix('pharmacy')->name('pharmacy.')->middleware(CheckPermission::class . ':pharmacy.manage')->group(function () {
        Route::get('/pos', [PharmacyPosController::class, 'index'])->name('pos');
        Route::get('/register/status', [POSController::class, 'registerStatus'])->name('register.status');
        Route::post('/register/open', [POSController::class, 'openRegister'])->name('register.open');
        Route::post('/register/close', [POSController::class, 'closeRegister'])->name('register.close');
        Route::get('/suggest', [POSController::class, 'searchProducts'])->name('suggest');
        Route::post('/sale', [POSController::class, 'storeSale'])->name('store');
        Route::get('/customers', [POSController::class, 'searchCustomers'])->name('customers');
        Route::post('/customers', [PharmacyPosController::class, 'storeCustomer'])->name('customers.store');
        Route::get('/accounts', [PharmacyPosController::class, 'accounts'])->name('accounts');
        Route::get('/accounts/by-method/{method}', [POSController::class, 'accountsByMethod'])->name('accounts.by_method');
        Route::post('/hold', [PharmacyPosController::class, 'hold'])->name('hold');
        Route::get('/holds', [PharmacyPosController::class, 'holds'])->name('holds');
        Route::post('/hold/{id}/resume', [PharmacyPosController::class, 'resumeHold'])->name('hold.resume');
        Route::delete('/hold/{id}', [PharmacyPosController::class, 'deleteHold'])->name('hold.delete');
        Route::get('/print/{sale}', [POSController::class, 'receipt'])->name('print');
    });

    Route::prefix('courier')->name('courier.')->middleware(CheckPermission::class . ':courier.manage')->group(function () {

        Route::get('/', fn() => redirect()->route('store-panel.courier.shipments.index'))->name('index');
        Route::prefix('branches')->name('branches.')->group(function () {
            Route::get('/', [CourierBranchController::class, 'index'])->name('index');
            Route::get('/fetch', [CourierBranchController::class, 'fetch'])->name('fetch');
            Route::post('/', [CourierBranchController::class, 'store'])->name('store');
            Route::put('/{branch}', [CourierBranchController::class, 'update'])->name('update');
            Route::delete('/{branch}', [CourierBranchController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('services')->name('services.')->group(function () {
            Route::get('/', [CourierServiceController::class, 'index'])->name('index');
            Route::get('/fetch', [CourierServiceController::class, 'fetch'])->name('fetch');
            Route::post('/', [CourierServiceController::class, 'store'])->name('store');
            Route::put('/{service}', [CourierServiceController::class, 'update'])->name('update');
            Route::delete('/{service}', [CourierServiceController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('shipments')->name('shipments.')->group(function () {
            Route::get('/', [CourierShipmentController::class, 'index'])->name('index');
            Route::get('/create', [CourierShipmentController::class, 'create'])->name('create');
            Route::get('/fetch', [CourierShipmentController::class, 'fetch'])->name('fetch');
            Route::get('/customers-search', [CourierShipmentController::class, 'customerSearch'])->name('customers.search');
            Route::get('/service-charge', [CourierShipmentController::class, 'serviceCharge'])->name('service_charge');
            Route::post('/', [CourierShipmentController::class, 'store'])->name('store');
            Route::get('/{shipment}', [CourierShipmentController::class, 'show'])->name('show');
            Route::get('/{shipment}/edit', [CourierShipmentController::class, 'edit'])->name('edit');
            Route::put('/{shipment}', [CourierShipmentController::class, 'update'])->name('update');
            Route::delete('/{shipment}', [CourierShipmentController::class, 'destroy'])->name('destroy');
            Route::get('/{shipment}/print', [CourierShipmentController::class, 'print'])->name('print');
            Route::post('/{shipment}/payment', [CourierShipmentController::class, 'payment'])->name('payment');
            Route::post('/{shipment}/status', [CourierShipmentController::class, 'updateStatus'])->name('status');
            Route::post('/{shipment}/tracking', [CourierShipmentController::class, 'trackingStore'])->name('tracking.store');
            Route::post('/{shipment}/inquiry', [CourierShipmentController::class, 'inquiryStore'])->name('inquiry.store');
        });

        Route::prefix('cargos')->name('cargos.')->group(function () {
            Route::get('/', [CourierCargoController::class, 'index'])->name('index');
            Route::get('/create', [CourierCargoController::class, 'create'])->name('create');
            Route::get('/eligible-shipments', [CourierCargoController::class, 'eligibleShipments'])->name('eligible_shipments');
            Route::post('/', [CourierCargoController::class, 'store'])->name('store');
            Route::get('/{cargo}', [CourierCargoController::class, 'show'])->name('show');
            Route::get('/{cargo}/print', [CourierCargoController::class, 'print'])->name('print');
            Route::get('/{cargo}/receive', [CourierCargoController::class, 'receive'])->name('receive');
            Route::post('/{cargo}/receive', [CourierCargoController::class, 'receiveStore'])->name('receive.store');
            Route::get('/{cargo}/receive-print', [CourierCargoController::class, 'receivePrint'])->name('receive.print');
            Route::delete('/{cargo}', [CourierCargoController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('delivery')->name('delivery.')->group(function () {
            Route::get('/', [CourierDeliveryController::class, 'index'])->name('index');
            Route::post('/{shipment}/out-for-delivery', [CourierDeliveryController::class, 'markOutForDelivery'])->name('out');
            Route::get('/{shipment}/complete', [CourierDeliveryController::class, 'completeForm'])->name('complete.form');
            Route::post('/{shipment}/complete', [CourierDeliveryController::class, 'complete'])->name('complete');
            Route::post('/{shipment}/hold', [CourierDeliveryController::class, 'hold'])->name('hold');
            Route::get('/{shipment}/receipt', [CourierDeliveryController::class, 'receipt'])->name('receipt');
        });

        Route::prefix('payments')->name('payments.')->group(function () {
            Route::get('/', [CourierPaymentController::class, 'index'])->name('index');
            Route::get('/fetch', [CourierPaymentController::class, 'fetch'])->name('fetch');
            Route::get('/shipments', [CourierPaymentController::class, 'shipments'])->name('shipments');
            Route::post('/', [CourierPaymentController::class, 'store'])->name('store');
            Route::put('/{payment}', [CourierPaymentController::class, 'update'])->name('update');
            Route::delete('/{payment}', [CourierPaymentController::class, 'destroy'])->name('destroy');
            Route::get('/{payment}/print', [CourierPaymentController::class, 'print'])->name('print');
        });
    });



    Route::prefix('ecommerce')->name('ecommerce.')->group(function () {
        Route::get('/', [EcommerceAdminController::class, 'dashboard'])->middleware(CheckPermission::class . ':ecommerce.view,ecommerce.manage')->name('dashboard');

        Route::get('categories', [EcommerceAdminController::class, 'categories'])->middleware(CheckPermission::class . ':ecommerce.catalog.view,ecommerce.manage')->name('categories.index');
        Route::get('categories/fetch', [EcommerceAdminController::class, 'categoryFetch'])->middleware(CheckPermission::class . ':ecommerce.catalog.view,ecommerce.manage')->name('categories.fetch');

        Route::get('products', [EcommerceAdminController::class, 'products'])->middleware(CheckPermission::class . ':ecommerce.catalog.view,ecommerce.manage')->name('products.index');
        Route::get('products/fetch', [EcommerceAdminController::class, 'productFetch'])->middleware(CheckPermission::class . ':ecommerce.catalog.view,ecommerce.manage')->name('products.fetch');

        Route::get('customers', [EcommerceAdminController::class, 'customers'])
            ->middleware(CheckPermission::class . ':ecommerce.customers.view,ecommerce.manage')
            ->middleware(\App\Http\Middleware\StorePanel\DisableCustomerManagement::class)
            ->name('customers.index');
        Route::get('customers/fetch', [EcommerceAdminController::class, 'customerFetch'])
            ->middleware(CheckPermission::class . ':ecommerce.customers.view,ecommerce.manage')
            ->middleware(\App\Http\Middleware\StorePanel\DisableCustomerManagement::class)
            ->name('customers.fetch');

        Route::get('orders', [EcommerceOrderController::class, 'index'])->middleware(CheckPermission::class . ':ecommerce.orders.view,ecommerce.manage')->name('orders.index');
        Route::get('orders/create', [EcommerceOrderController::class, 'create'])->middleware(CheckPermission::class . ':ecommerce.orders.create,ecommerce.manage')->name('orders.create');
        Route::get('orders/fetch', [EcommerceOrderController::class, 'fetch'])->middleware(CheckPermission::class . ':ecommerce.orders.view,ecommerce.manage')->name('orders.fetch');
        Route::get('orders/search-products', [EcommerceOrderController::class, 'productSearch'])->middleware(CheckPermission::class . ':ecommerce.orders.create,ecommerce.manage')->name('orders.search_products');
        Route::get('orders/search-customers', [EcommerceOrderController::class, 'customerSearch'])->middleware(CheckPermission::class . ':ecommerce.orders.create,ecommerce.manage')->name('orders.search_customers');
        Route::post('orders', [EcommerceOrderController::class, 'store'])->middleware(CheckPermission::class . ':ecommerce.orders.create,ecommerce.manage')->name('orders.store');

        Route::get('orders/{order}', [EcommerceOrderController::class, 'show'])->middleware(CheckPermission::class . ':ecommerce.orders.view,ecommerce.manage')->name('orders.show');
        Route::get('orders/{order}/print', [EcommerceOrderController::class, 'print'])->middleware(CheckPermission::class . ':ecommerce.orders.view,ecommerce.manage')->name('orders.print');
        Route::post('orders/{order}/status', [EcommerceOrderController::class, 'status'])->middleware(CheckPermission::class . ':ecommerce.orders.status,ecommerce.manage')->name('orders.status');
        Route::post('orders/{order}/note', [EcommerceOrderController::class, 'note'])->middleware(CheckPermission::class . ':ecommerce.orders.status,ecommerce.manage')->name('orders.note');
        Route::post('orders/{order}/payment', [EcommerceOrderController::class, 'payment'])->middleware(CheckPermission::class . ':ecommerce.orders.payment,ecommerce.manage')->name('orders.payment');
        Route::post('orders/{order}/assign-delivery-man', [EcommerceOrderController::class, 'assignDeliveryMan'])->middleware(CheckPermission::class . ':ecommerce.orders.delivery,ecommerce.manage')->name('orders.assign_delivery_man');

        Route::get('delivery-assignments', [EcommerceDeliveryAssignmentController::class, 'index'])->middleware(CheckPermission::class . ':delivery.manage,ecommerce.orders.delivery,ecommerce.manage')->name('delivery_assignments.index');
        Route::get('delivery-assignments/fetch', [EcommerceDeliveryAssignmentController::class, 'fetch'])->middleware(CheckPermission::class . ':delivery.manage,ecommerce.orders.delivery,ecommerce.manage')->name('delivery_assignments.fetch');
        Route::get('delivery-assignments/delivery-men-search', [EcommerceDeliveryAssignmentController::class, 'deliveryMenSearch'])->middleware(CheckPermission::class . ':delivery.manage,ecommerce.orders.delivery,ecommerce.manage')->name('delivery_assignments.delivery_men_search');
        Route::post('delivery-assignments/{order}/assign', [EcommerceDeliveryAssignmentController::class, 'assign'])->middleware(CheckPermission::class . ':delivery.manage,ecommerce.orders.delivery,ecommerce.manage')->name('delivery_assignments.assign');

        Route::get('coupons', [EcommerceAdminController::class, 'coupons'])->middleware(CheckPermission::class . ':ecommerce.coupons.manage,ecommerce.manage')->name('coupons.index');
        Route::get('coupons/fetch', [EcommerceAdminController::class, 'couponFetch'])->middleware(CheckPermission::class . ':ecommerce.coupons.manage,ecommerce.manage')->name('coupons.fetch');
        Route::post('coupons', [EcommerceAdminController::class, 'couponStore'])->middleware(CheckPermission::class . ':ecommerce.coupons.manage,ecommerce.manage')->name('coupons.store');
        Route::put('coupons/{coupon}', [EcommerceAdminController::class, 'couponUpdate'])->middleware(CheckPermission::class . ':ecommerce.coupons.manage,ecommerce.manage')->name('coupons.update');
        Route::delete('coupons/{coupon}', [EcommerceAdminController::class, 'couponDestroy'])->middleware(CheckPermission::class . ':ecommerce.coupons.manage,ecommerce.manage')->name('coupons.destroy');

        Route::get('banners', [EcommerceAdminController::class, 'banners'])->middleware(CheckPermission::class . ':ecommerce.banners.manage,ecommerce.manage')->name('banners.index');
        Route::get('banners/fetch', [EcommerceAdminController::class, 'bannerFetch'])->middleware(CheckPermission::class . ':ecommerce.banners.manage,ecommerce.manage')->name('banners.fetch');
        Route::post('banners', [EcommerceAdminController::class, 'bannerStore'])->middleware(CheckPermission::class . ':ecommerce.banners.manage,ecommerce.manage')->name('banners.store');
        Route::put('banners/{banner}', [EcommerceAdminController::class, 'bannerUpdate'])->middleware(CheckPermission::class . ':ecommerce.banners.manage,ecommerce.manage')->name('banners.update');
        Route::delete('banners/{banner}', [EcommerceAdminController::class, 'bannerDestroy'])->middleware(CheckPermission::class . ':ecommerce.banners.manage,ecommerce.manage')->name('banners.destroy');

        Route::get('shipments', [EcommerceShipmentController::class, 'index'])->middleware(CheckPermission::class . ':ecommerce.shipments.manage,ecommerce.manage')->name('shipments.index');
        Route::get('shipments/fetch', [EcommerceShipmentController::class, 'fetch'])->middleware(CheckPermission::class . ':ecommerce.shipments.manage,ecommerce.manage')->name('shipments.fetch');
        Route::get('shipments/orders-search', [EcommerceShipmentController::class, 'orderSearch'])->middleware(CheckPermission::class . ':ecommerce.shipments.manage,ecommerce.manage')->name('shipments.orders_search');
        Route::post('shipments', [EcommerceShipmentController::class, 'store'])->middleware(CheckPermission::class . ':ecommerce.shipments.manage,ecommerce.manage')->name('shipments.store');
        Route::put('shipments/{shipment}', [EcommerceShipmentController::class, 'update'])->middleware(CheckPermission::class . ':ecommerce.shipments.manage,ecommerce.manage')->name('shipments.update');
        Route::delete('shipments/{shipment}', [EcommerceShipmentController::class, 'destroy'])->middleware(CheckPermission::class . ':ecommerce.shipments.manage,ecommerce.manage')->name('shipments.destroy');
        Route::get('shipments/{shipment}/print', [EcommerceShipmentController::class, 'print'])->middleware(CheckPermission::class . ':ecommerce.shipments.manage,ecommerce.manage')->name('shipments.print');
    });

    Route::prefix('delivery-orders')->name('delivery-orders.')->middleware(CheckPermission::class . ':delivery.manage')->group(function () {
        Route::get('/', [SaleDeliveryController::class, 'index'])->name('index');
        Route::post('/{sale}/assign', [SaleDeliveryController::class, 'assign'])->name('assign');
        Route::post('/{sale}/status', [SaleDeliveryController::class, 'updateStatus'])->name('status');
    });

    Route::prefix('delivery-men')->name('delivery-men.')->middleware(CheckPermission::class . ':delivery.manage')->group(function () {
        Route::get('/', [DeliveryManController::class, 'index'])->name('index');
        Route::get('/create', [DeliveryManController::class, 'create'])->name('create');
        Route::post('/', [DeliveryManController::class, 'store'])->name('store');

        Route::get('/{deliveryMan}', [DeliveryManController::class, 'show'])->name('show');
        Route::get('/{deliveryMan}/edit', [DeliveryManController::class, 'edit'])->name('edit');
        Route::put('/{deliveryMan}', [DeliveryManController::class, 'update'])->name('update');
        Route::delete('/{deliveryMan}', [DeliveryManController::class, 'destroy'])->name('destroy');

        Route::post('/{deliveryMan}/toggle-status', [DeliveryManController::class, 'toggleStatus'])->name('toggle-status');
        Route::post('/{deliveryMan}/toggle-active', [DeliveryManController::class, 'toggleActive'])->name('toggle-active');
    });


    Route::prefix('vehicles')->name('vehicles.')->middleware(CheckPermission::class . ':delivery.manage')->group(function () {
        Route::get('/', [VehicleController::class, 'index'])->name('index');
        Route::get('/create', [VehicleController::class, 'create'])->name('create');
        Route::post('/', [VehicleController::class, 'store'])->name('store');
        Route::get('/{vehicle}', [VehicleController::class, 'show'])->name('show');
        Route::get('/{vehicle}/edit', [VehicleController::class, 'edit'])->name('edit');
        Route::put('/{vehicle}', [VehicleController::class, 'update'])->name('update');
        Route::delete('/{vehicle}', [VehicleController::class, 'destroy'])->name('destroy');
    });


    Route::prefix('pos-registers')->name('pos-registers.')->middleware(CheckPermission::class . ':pos_registers.manage')->group(function () {
        Route::get('/', [PosRegisterController::class, 'index'])->name('index');
        Route::get('/fetch', [PosRegisterController::class, 'fetch'])->name('fetch');
        Route::get('/sessions', [PosRegisterController::class, 'sessions'])->name('sessions');
        Route::get('/{posRegister}', [PosRegisterController::class, 'show'])->name('show');
        Route::post('/', [PosRegisterController::class, 'store'])->name('store');
        Route::put('/{posRegister}', [PosRegisterController::class, 'update'])->name('update');
        Route::delete('/{posRegister}', [PosRegisterController::class, 'destroy'])->name('destroy');
        Route::post('/{posRegister}/toggle-status', [PosRegisterController::class, 'toggleStatus'])->name('toggle_status');
    });

    /*
    |--------------------------------------------------------------------------
    | Advanced Inventory / Warehouse Module
    |--------------------------------------------------------------------------
    */
    Route::prefix('inventory')->name('inventory.')->group(function () {
        Route::get('/stocks', [InventoryController::class, 'stocks'])->middleware(CheckPermission::class . ':warehouse_stocks.view')->name('stocks.index');
        Route::get('/stocks/{stock}/ledger', [InventoryController::class, 'stockLedger'])->whereNumber('stock')->middleware([CheckPermission::class . ':warehouse_stocks.view', CheckPermission::class . ':stock_movements.view'])->name('stocks.ledger');
        Route::get('/stock-movements', [InventoryController::class, 'movements'])->middleware(CheckPermission::class . ':stock_movements.view')->name('movements.index');
        Route::post('/adjust', [InventoryController::class, 'adjust'])->middleware(CheckPermission::class . ':inventory.adjust')->name('adjust');
        Route::get('/alerts', [InventoryController::class, 'alerts'])->middleware(CheckPermission::class . ':inventory_alerts.view')->name('alerts.index');
        Route::post('/alerts/{alert}/resolve', [InventoryController::class, 'resolveAlert'])->middleware(CheckPermission::class . ':inventory_alerts.view')->name('alerts.resolve');
        Route::post('/alerts/scan-expiry', [InventoryController::class, 'scanExpiry'])->middleware(CheckPermission::class . ':inventory_alerts.view')->name('alerts.scan-expiry');
        Route::resource('warehouses', InventoryWarehouseController::class)->middleware(CheckPermission::class . ':warehouses.manage');
        Route::resource('branches', InventoryBranchController::class)->except(['show'])->middleware(CheckPermission::class . ':warehouses.manage');
        Route::get('/stock-receives', [InventoryStockTransferController::class, 'receivingIndex'])->middleware(CheckPermission::class . ':stock_transfers.view')->name('stock-receives.index');
        Route::get('/stock-receives/{stockTransfer}', [InventoryStockTransferController::class, 'receivingShow'])->middleware(CheckPermission::class . ':stock_transfers.view')->name('stock-receives.show');
        Route::get('/stock-transfers', [InventoryStockTransferController::class, 'index'])->middleware(CheckPermission::class . ':stock_transfers.view')->name('stock-transfers.index');
        Route::get('/stock-transfers/fetch', [InventoryStockTransferController::class, 'fetch'])->middleware(CheckPermission::class . ':stock_transfers.view')->name('stock-transfers.fetch');
        Route::get('/stock-transfers/create', [InventoryStockTransferController::class, 'create'])->middleware(CheckPermission::class . ':stock_transfers.view')->name('stock-transfers.create');
        Route::get('/stock-transfers/products/search', [InventoryStockTransferController::class, 'searchProducts'])->middleware(CheckPermission::class . ':stock_transfers.view')->name('stock-transfers.products.search');
        Route::post('/stock-transfers', [InventoryStockTransferController::class, 'store'])->middleware(CheckPermission::class . ':stock_transfers.manage')->name('stock-transfers.store');
        Route::get('/stock-transfers/{stockTransfer}', [InventoryStockTransferController::class, 'show'])->middleware(CheckPermission::class . ':stock_transfers.view')->name('stock-transfers.show');
        Route::get('/stock-transfers/{stockTransfer}/edit', [InventoryStockTransferController::class, 'edit'])->middleware(CheckPermission::class . ':stock_transfers.view')->name('stock-transfers.edit');
        Route::put('/stock-transfers/{stockTransfer}', [InventoryStockTransferController::class, 'update'])->middleware(CheckPermission::class . ':stock_transfers.manage')->name('stock-transfers.update');
        Route::delete('/stock-transfers/{stockTransfer}', [InventoryStockTransferController::class, 'destroy'])->middleware(CheckPermission::class . ':stock_transfers.manage')->name('stock-transfers.destroy');
        Route::get('/stock-transfers/{stockTransfer}/print', [InventoryStockTransferController::class, 'print'])->middleware(CheckPermission::class . ':stock_transfers.view')->name('stock-transfers.print');
        Route::post('/stock-transfers/{stockTransfer}/approve', [InventoryStockTransferController::class, 'approve'])->middleware(CheckPermission::class . ':stock_transfers.manage')->name('stock-transfers.approve');
        Route::post('/stock-transfers/{stockTransfer}/ship', [InventoryStockTransferController::class, 'ship'])->middleware(CheckPermission::class . ':stock_transfers.manage')->name('stock-transfers.ship');
        Route::post('/stock-transfers/{stockTransfer}/receive', [InventoryStockTransferController::class, 'receive'])->middleware(CheckPermission::class . ':stock_transfers.manage')->name('stock-transfers.receive');
    });

});
