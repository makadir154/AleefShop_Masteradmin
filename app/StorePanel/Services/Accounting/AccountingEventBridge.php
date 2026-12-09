<?php

namespace App\StorePanel\Services\Accounting;

use App\Models\StorePanel\AccountTransaction;
use App\Models\StorePanel\CourierPayment;
use App\Models\StorePanel\CourierShipment;
use App\Models\StorePanel\CustomerPayment;
use App\Models\StorePanel\EcommerceOrder;
use App\Models\StorePanel\EcommerceOrderPayment;
use App\Models\StorePanel\EcommerceOrderItem;
use App\Models\StorePanel\RestaurantOrderItem;
use App\Models\StorePanel\EcommerceOrderRefund;
use App\Models\StorePanel\Expense;
use App\Models\StorePanel\Purchase;
use App\Models\StorePanel\PurchaseItem;
use App\Models\StorePanel\PurchaseReturn;
use App\Models\StorePanel\PurchaseReturnItem;
use App\Models\StorePanel\RestaurantOrder;
use App\Models\StorePanel\SalaryPayment;
use App\Models\StorePanel\Sale;
use App\Models\StorePanel\SaleItem;
use App\Models\StorePanel\SalePayment;
use App\Models\StorePanel\SaleReturn;
use App\Models\StorePanel\SaleReturnItem;
use App\Models\StorePanel\SaleReturnPayment;
use App\Models\StorePanel\StaffAdvance;
use App\Models\StorePanel\StockAdjustment;
use App\Models\StorePanel\StockAdjustmentItem;
use App\Models\StorePanel\SupplierPayment;
use App\Models\Order as ApiOrder;
use App\Models\OrderDetail as ApiOrderDetail;
use App\Models\OrderPayment as ApiOrderPayment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class AccountingEventBridge
{
    private static bool $registered = false;
    private static bool $posting = false;

    public static function register(): void
    {
        if (self::$registered) return;
        self::$registered = true;

        self::direct(Sale::class, 'syncSale', 'sale');
        self::child(SalePayment::class, Sale::class, 'sale_id', 'syncSale');
        self::child(SaleItem::class, Sale::class, 'sale_id', 'syncSale');

        self::direct(SaleReturn::class, 'syncSaleReturn', 'sale_return');
        self::child(SaleReturnPayment::class, SaleReturn::class, 'sale_return_id', 'syncSaleReturn');
        self::child(SaleReturnItem::class, SaleReturn::class, 'sale_return_id', 'syncSaleReturn');

        self::direct(Purchase::class, 'syncPurchase', 'purchase');
        self::child(PurchaseItem::class, Purchase::class, 'purchase_id', 'syncPurchase');

        self::direct(PurchaseReturn::class, 'syncPurchaseReturn', 'purchase_return');
        self::child(PurchaseReturnItem::class, PurchaseReturn::class, 'purchase_return_id', 'syncPurchaseReturn');

        self::direct(Expense::class, 'syncExpense', 'expense');
        self::direct(SupplierPayment::class, 'syncSupplierPayment', 'supplier_payment');
        self::direct(CustomerPayment::class, 'syncCustomerPayment', 'customer_payment');
        self::direct(CourierShipment::class, 'syncCourierShipment', 'courier_shipment');
        self::direct(CourierPayment::class, 'syncCourierPayment', 'courier_payment');
        self::direct(EcommerceOrder::class, 'syncEcommerceOrder', 'ecommerce_order');
        self::child(EcommerceOrderItem::class, EcommerceOrder::class, 'order_id', 'syncEcommerceOrder');
        self::child(EcommerceOrderPayment::class, EcommerceOrder::class, 'order_id', 'syncEcommerceOrder');

        // Public Storefront checkout uses App\\Models\\Order, while the
        // Store ERP uses EcommerceOrder for the same physical orders table.
        // Bridge both entry paths to one idempotent journal source key.
        ApiOrder::updated(function (ApiOrder $order): void {
            self::syncOrderTableRecord((int) $order->id);
        });
        ApiOrder::deleted(function (ApiOrder $order): void {
            if (! self::ready() || (int) $order->store_id < 1) return;
            app(AccountingJournalService::class)->void(
                'ecommerce_order',
                (int) $order->id,
                'posted',
                (int) $order->store_id
            );
        });
        self::child(ApiOrderDetail::class, EcommerceOrder::class, 'order_id', 'syncEcommerceOrder');
        self::child(ApiOrderPayment::class, EcommerceOrder::class, 'order_id', 'syncEcommerceOrder');
        self::direct(EcommerceOrderRefund::class, 'syncEcommerceRefund', 'ecommerce_refund_transfer');
        self::direct(RestaurantOrder::class, 'syncRestaurantOrder', 'restaurant_order');
        self::child(RestaurantOrderItem::class, RestaurantOrder::class, 'restaurant_order_id', 'syncRestaurantOrder');
        self::direct(SalaryPayment::class, 'syncSalaryPayment', 'salary_payment');
        self::direct(StaffAdvance::class, 'syncStaffAdvance', 'staff_advance');
        self::direct(StockAdjustment::class, 'syncStockAdjustment', 'stock_adjustment');
        self::child(StockAdjustmentItem::class, StockAdjustment::class, 'stock_adjustment_id', 'syncStockAdjustment');

        AccountTransaction::saved(function (AccountTransaction $tx): void {
            if (! self::ready()) return;
            self::$posting = true;
            try {
                $service = app(AccountingJournalService::class);
                $service->syncAccountCashTransaction($tx);

                // Restaurant partial tenders are stored in the existing
                // account_transactions table. Rebuild the parent Restaurant
                // journal whenever one of those tender rows changes.
                if (
                    $tx->reference_table === 'restaurant_orders'
                    && (int) $tx->reference_id > 0
                ) {
                    $restaurantOrder = RestaurantOrder::withoutStore()->find((int) $tx->reference_id);
                    if ($restaurantOrder) {
                        $service->syncRestaurantOrder($restaurantOrder);
                    }
                }
            } finally {
                self::$posting = false;
            }
        });
        AccountTransaction::deleted(function (AccountTransaction $tx): void {
            if (! self::ready()) return;
            $service = app(AccountingJournalService::class);
            if ($tx->type === 'cash_withdraw') $service->void('cash_withdraw', (int)$tx->id, 'posted', (int)$tx->store_id);
            if ($tx->type === 'cash_deposit') $service->void('cash_deposit', (int)$tx->id, 'posted', (int)$tx->store_id);

            if (
                $tx->reference_table === 'restaurant_orders'
                && (int) $tx->reference_id > 0
            ) {
                $restaurantOrder = RestaurantOrder::withoutStore()->find((int) $tx->reference_id);
                if ($restaurantOrder) {
                    self::$posting = true;
                    try { $service->syncRestaurantOrder($restaurantOrder); }
                    finally { self::$posting = false; }
                }
            }
        });
    }


    /**
     * Explicit post-checkout bridge for API orders. The API bulk-inserts
     * OrderDetail rows, which do not fire Eloquent child events; calling this
     * after all order lines and payments exist ensures COGS and tenders are
     * included in the first journal snapshot.
     */
    public static function syncOrderTableRecord(int $orderId): void
    {
        if (! self::ready() || $orderId < 1) return;

        $order = EcommerceOrder::withoutStore()->find($orderId);
        if (! $order || (int) $order->store_id < 1) return;
        if ((string) ($order->order_type ?? '') === 'parcel') return;

        $source = strtolower(trim((string) ($order->order_source ?? '')));
        if (in_array($source, ['parcel', 'courier', 'parcel_courier'], true)) {
            return;
        }

        // Do not allowlist customer channels: website, Flutter/mobile,
        // customer-app and future Storefront sources must all be journaled.
        self::invoke('syncEcommerceOrder', $order);
    }

    /**
     * Explicit completion hook for supplier returns. The PurchaseReturn row
     * and all return-item rows are written before this is called, avoiding an
     * early journal snapshot with missing return inventory lines.
     */
    public static function syncPurchaseReturnRecord(int $returnId): void
    {
        if (! self::ready() || $returnId < 1) return;

        $return = PurchaseReturn::withoutStore()->find($returnId);
        if (! $return) return;

        self::invoke('syncPurchaseReturn', $return);
        PurchaseReturn::saved(function (PurchaseReturn $return): void {
            if (! self::ready()) return;
            self::$posting = true;
            try {
                app(AccountingJournalService::class)->syncPurchaseReturn($return);
            } finally {
                self::$posting = false;
            }
        });
        PurchaseReturn::deleted(function (PurchaseReturn $return): void {
            if (! self::ready()) return;
            app(AccountingJournalService::class)->void(
                'purchase_return',
                (int) $return->id,
                'posted',
                (int) $return->store_id
            );
        });
        PurchaseReturnItem::saved(function (PurchaseReturnItem $item): void {
            if (! self::ready() || (int) $item->purchase_return_id < 1) return;
            $return = PurchaseReturn::withoutStore()->find((int) $item->purchase_return_id);
            if (! $return) return;
            self::$posting = true;
            try {
                app(AccountingJournalService::class)->syncPurchaseReturn($return);
            } finally {
                self::$posting = false;
            }
        });
        PurchaseReturnItem::deleted(function (PurchaseReturnItem $item): void {
            if (! self::ready() || (int) $item->purchase_return_id < 1) return;
            $return = PurchaseReturn::withoutStore()->find((int) $item->purchase_return_id);
            if (! $return) return;
            self::$posting = true;
            try {
                app(AccountingJournalService::class)->syncPurchaseReturn($return);
            } finally {
                self::$posting = false;
            }
        });

    }

    private static function ready(): bool
    {
        return ! self::$posting && Schema::hasTable('store_journals') && Schema::hasTable('store_journal_entries');
    }

    private static function invoke(string $method, Model $model): void
    {
        if (! self::ready()) return;
        self::$posting = true;
        try {
            app(AccountingJournalService::class)->{$method}($model);
        } finally {
            self::$posting = false;
        }
    }

    private static function direct(string $modelClass, string $method, string $sourceType): void
    {
        $modelClass::saved(fn (Model $model) => self::invoke($method, $model));
        $modelClass::deleted(function (Model $model) use ($sourceType): void {
            if (! self::ready()) return;
            self::$posting = true;
            try {
                app(AccountingJournalService::class)->void($sourceType, (int) $model->getKey(), 'posted', (int) $model->getAttribute('store_id'));
            } finally {
                self::$posting = false;
            }
        });
    }

    private static function child(string $childClass, string $parentClass, string $foreignKey, string $method): void
    {
        $callback = function (Model $child) use ($parentClass, $foreignKey, $method): void {
            if (! self::ready()) return;
            $parentId = (int) $child->getAttribute($foreignKey);
            if (! $parentId) return;
            $parent = method_exists($parentClass, 'withoutStore')
                ? $parentClass::withoutStore()->find($parentId)
                : $parentClass::query()->find($parentId);
            if ($parent) self::invoke($method, $parent);
        };
        $childClass::saved($callback);
        $childClass::deleted($callback);
    }
}
