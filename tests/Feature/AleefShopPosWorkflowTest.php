<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Store as CoreStore;
use App\Models\Vendor;
use App\Services\StoreDefaultSetupService;
use App\Models\StorePanel\StockMovement;
use App\StorePanel\Helpers\storeConfigHelper;
use App\StorePanel\Services\InventoryService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AleefShopPosWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_store_provisioning_is_idempotent_for_main_branch_warehouse_counter_and_register(): void
    {
        [$store, $vendor] = $this->createStoreFixture();

        $service = app(StoreDefaultSetupService::class);
        $first = $service->provision($store, $vendor, true, true);
        $second = $service->provision($store, $vendor, true, true);

        $this->assertNotNull($first['branch']);
        $this->assertNotNull($first['warehouse']);
        $this->assertNotNull($first['cash_counter']);
        $this->assertNotNull($first['pos_register']);

        $this->assertSame((int) $first['branch']->id, (int) $second['branch']->id);
        $this->assertSame((int) $first['warehouse']->id, (int) $second['warehouse']->id);
        $this->assertSame((int) $first['cash_counter']->id, (int) $second['cash_counter']->id);
        $this->assertSame((int) $first['pos_register']->id, (int) $second['pos_register']->id);

        $this->assertSame(1, DB::table('branches')->where('store_id', $store->id)->where('is_default', 1)->count());
        $this->assertSame(1, DB::table('warehouses')->where('store_id', $store->id)->where('is_default', 1)->count());
        $this->assertSame(1, DB::table('cash_counters')->where('store_id', $store->id)->where('is_default', 1)->count());
        $this->assertSame(1, DB::table('pos_registers')->where('store_id', $store->id)->where('cash_counter_id', $first['cash_counter']->id)->count());
    }

    public function test_cashier_blind_close_locks_session_without_returning_system_totals(): void
    {
        [$store, $vendor] = $this->createStoreFixture();
        $locations = app(StoreDefaultSetupService::class)->provision($store, $vendor, true, true);

        Auth::guard('vendor')->login($vendor);
        storeConfigHelper::setStore($store);

        $controller = app(\App\Http\Controllers\StorePanel\POSController::class);
        $opened = $controller->openRegister(\Illuminate\Http\Request::create('/store-erp/pos-register-flow/open', 'POST', [
            'pos_register_id' => (int) $locations['pos_register']->id,
            'opening_cash' => 50,
        ]));

        $this->assertSame(200, $opened->getStatusCode());
        $sessionId = (int) $opened->getData(true)['session']['id'];

        $preview = $controller->registerPreview(\Illuminate\Http\Request::create(
            '/store-erp/pos-register-flow/preview',
            'GET',
            ['session_id' => $sessionId]
        ));
        $previewSummary = $preview->getData(true)['summary'];
        $this->assertSame(200, $preview->getStatusCode());
        $this->assertSame(true, $previewSummary['finance_totals_hidden']);
        $this->assertArrayNotHasKey('sales_total', $previewSummary);
        $this->assertArrayNotHasKey('expected_cash', $previewSummary);
        $this->assertArrayNotHasKey('cash_sales_total', $previewSummary);
        $this->assertArrayNotHasKey('cash_in', $previewSummary);
        $this->assertArrayNotHasKey('cash_out', $previewSummary);

        $closed = $controller->closeRegister(\Illuminate\Http\Request::create('/store-erp/pos-register-flow/close', 'POST', [
            'session_id' => $sessionId,
            'closing_cash' => 50,
            'declared_tenders' => ['cash' => 50],
            'closing_note' => 'CI blind-close verification',
        ]));

        $response = $closed->getData(true);
        $this->assertSame(202, $closed->getStatusCode());
        $this->assertSame('pending', $response['finance_status']);
        $this->assertArrayNotHasKey('expected_cash', $response);
        $this->assertArrayNotHasKey('cash_difference', $response);
        $this->assertArrayNotHasKey('expected_tenders', $response);
        $this->assertArrayNotHasKey('summary', $response);

        $session = DB::table('pos_register_sessions')->where('id', $sessionId)->first();
        $reconciliation = DB::table('pos_session_reconciliations')
            ->where('pos_register_session_id', $sessionId)
            ->first();

        $this->assertSame('closed', $session->status);
        $this->assertNotNull($session->locked_at);
        $this->assertNotNull($session->blind_close_submitted_at);
        $this->assertSame('pending', $session->finance_review_status);
        $this->assertEquals(50.00, (float) $reconciliation->expected_cash);
        $this->assertEquals(50.00, (float) $reconciliation->declared_cash);
        $this->assertSame('pending', $reconciliation->status);
        $this->assertSame(1, DB::table('aleefshop_audit_events')
            ->where('subject_id', $sessionId)
            ->where('event_key', 'pos.cashier.blind_close_submitted')
            ->count());

        $reconciliationId = (int) $reconciliation->id;
        $reconciliationController = app(\App\Http\Controllers\StorePanel\PosReconciliationController::class);

        // The submitting cashier must not review their own reconciliation.
        try {
            $reconciliationController->review(
                \Illuminate\Http\Request::create('/store-erp/pos-reconciliations/' . $reconciliationId . '/review', 'POST', [
                    'decision' => 'approve',
                    'approved_cash' => 52,
                    'review_note' => 'Attempt by original cashier',
                ]),
                $reconciliationId
            );
            $this->fail('The submitting cashier unexpectedly reviewed their own reconciliation.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        // A different, authenticated Finance actor reviews the variance.
        $financeRoleId = DB::table('admin_roles')->insertGetId([
            'name' => 'CI Finance Review',
            'modules' => json_encode(['pos_reconciliation.review', 'accounting.manage']),
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $financeAdminId = DB::table('admins')->insertGetId([
            'f_name' => 'CI Finance',
            'l_name' => 'Reviewer',
            'phone' => '971' . random_int(1000000000, 9999999999),
            'email' => 'finance-' . Str::lower(Str::random(8)) . '@example.test',
            'password' => bcrypt('test-only-password'),
            'role_id' => $financeRoleId,
            'is_logged_in' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $financeAdmin = \App\Models\Admin::query()->findOrFail($financeAdminId);
        Auth::guard('admin')->login($financeAdmin);
        storeConfigHelper::setStore($store);

        $reviewResponse = $reconciliationController->review(
            \Illuminate\Http\Request::create('/store-erp/pos-reconciliations/' . $reconciliationId . '/review', 'POST', [
                'decision' => 'approve',
                'approved_cash' => 52,
                'review_note' => 'Finance verified a two-unit cash overage.',
            ]),
            $reconciliationId
        );

        $this->assertSame(302, $reviewResponse->getStatusCode());
        $approved = DB::table('pos_session_reconciliations')->where('id', $reconciliationId)->first();
        $approvedSession = DB::table('pos_register_sessions')->where('id', $sessionId)->first();
        $this->assertSame('approved', $approved->status);
        $this->assertEquals(2.00, (float) $approved->approved_variance);
        $this->assertSame('approved', $approvedSession->finance_review_status);
        $this->assertSame((int) $financeAdminId, (int) $approved->reviewed_by);

        $postResponse = $reconciliationController->post(
            $reconciliationId,
            app(\App\StorePanel\Services\Accounting\ChartOfAccountsService::class),
            app(\App\StorePanel\Services\Accounting\AccountingJournalService::class)
        );
        $this->assertSame(302, $postResponse->getStatusCode());

        $posted = DB::table('pos_session_reconciliations')->where('id', $reconciliationId)->first();
        $postedSession = DB::table('pos_register_sessions')->where('id', $sessionId)->first();
        $this->assertSame('posted', $posted->status);
        $this->assertNotNull($posted->posted_at);
        $this->assertSame('posted', $postedSession->finance_review_status);

        $journal = DB::table('store_journals')
            ->where('store_id', $store->id)
            ->where('source_type', 'pos_session_reconciliation')
            ->where('source_id', $reconciliationId)
            ->where('source_event', 'variance_adjustment')
            ->first();
        $this->assertNotNull($journal);
        $this->assertEquals(2.00, (float) $journal->total_debit);
        $this->assertEquals(2.00, (float) $journal->total_credit);
        $this->assertSame(1, DB::table('store_journals')
            ->where('store_id', $store->id)
            ->where('source_type', 'pos_session_reconciliation')
            ->where('source_id', $reconciliationId)
            ->where('source_event', 'variance_adjustment')
            ->count());

        try {
            $reconciliationController->post(
                $reconciliationId,
                app(\App\StorePanel\Services\Accounting\ChartOfAccountsService::class),
                app(\App\StorePanel\Services\Accounting\AccountingJournalService::class)
            );
            $this->fail('The same Finance reconciliation was posted more than once.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            $this->assertSame(409, $exception->getStatusCode());
        }
    }

    public function test_sale_movement_deducts_only_the_selected_warehouse_and_is_idempotent(): void
    {
        [$store, $vendor, $moduleId] = $this->createStoreFixture();

        $locations = app(StoreDefaultSetupService::class)->provision($store, $vendor, true, true);
        Auth::guard('vendor')->login($vendor);
        storeConfigHelper::setStore($store);

        $otherBranchId = DB::table('branches')->insertGetId([
            'store_id' => $store->id,
            'code' => 'BR-CI-' . $store->id,
            'name' => 'CI Other Branch',
            'branch_type' => 'retail',
            'is_default' => 0,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $otherWarehouseId = DB::table('warehouses')->insertGetId([
            'store_id' => $store->id,
            'vendor_id' => $vendor->id,
            'name' => 'Other Branch Warehouse',
            'code' => 'WH-CI-' . $store->id,
            'type' => 'branch',
            'branch_id' => $otherBranchId,
            'is_default' => 0,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $productId = DB::table('items')->insertGetId([
            'name' => 'CI Stock Test Product',
            'price' => 10,
            'tax' => 0,
            'tax_type' => 'percent',
            'discount' => 0,
            'discount_type' => 'percent',
            'status' => 1,
            'store_id' => $store->id,
            'module_id' => $moduleId,
            'stock' => 20,
            'track_stock' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ([(int) $locations['warehouse']->id, (int) $otherWarehouseId] as $warehouseId) {
            DB::table('warehouse_stocks')->insert([
                'warehouse_id' => $warehouseId,
                'product_id' => $productId,
                'qty' => 10,
                'reserved_qty' => 0,
                'available_qty' => 10,
                'avg_cost' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $movement = [
            'store_id' => (int) $store->id,
            'warehouse_id' => (int) $locations['warehouse']->id,
            'product_id' => (int) $productId,
            'movement_type' => 'sale',
            'qty' => 2,
            'source' => 'sale',
            'source_id' => 90001,
            'reference_type' => 'App\Models\StorePanel\SaleItem',
            'reference_id' => 90002,
            'user_id' => (int) $vendor->id,
            'note' => 'Automated branch-scoped POS stock test',
        ];

        $firstMovement = InventoryService::move($movement);
        $duplicateMovement = InventoryService::move($movement);

        $this->assertSame((int) $firstMovement->id, (int) $duplicateMovement->id);
        $this->assertSame(1, StockMovement::query()
            ->where('source', 'sale')
            ->where('source_id', 90001)
            ->where('reference_id', 90002)
            ->count());

        $this->assertEquals(8.0, (float) DB::table('warehouse_stocks')
            ->where('warehouse_id', $locations['warehouse']->id)
            ->where('product_id', $productId)
            ->value('qty'));

        $this->assertEquals(10.0, (float) DB::table('warehouse_stocks')
            ->where('warehouse_id', $otherWarehouseId)
            ->where('product_id', $productId)
            ->value('qty'));

        $this->assertEquals(18.0, (float) DB::table('items')->where('id', $productId)->value('stock'));

        $this->expectException(\InvalidArgumentException::class);
        InventoryService::move(array_merge($movement, ['qty' => 50, 'source_id' => 90003, 'reference_id' => 90004]));
    }

    public function test_negative_pos_stock_is_reconciled_by_later_grn_and_adjustment_movements(): void
    {
        [$store, $vendor, $moduleId] = $this->createStoreFixture();
        $locations = app(StoreDefaultSetupService::class)->provision($store, $vendor, true, true);

        Auth::guard('vendor')->login($vendor);
        storeConfigHelper::setStore($store);

        $productId = DB::table('items')->insertGetId([
            'name' => 'CI Negative Stock Replenishment Product',
            'price' => 10,
            'tax' => 0,
            'tax_type' => 'percent',
            'discount' => 0,
            'discount_type' => 'percent',
            'status' => 1,
            'store_id' => $store->id,
            'module_id' => $moduleId,
            'stock' => 0,
            'track_stock' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $warehouseId = (int) $locations['warehouse']->id;

        // POS completes the physical sale while the purchase receipt is delayed.
        $saleMovement = InventoryService::move([
            'store_id' => (int) $store->id,
            'warehouse_id' => $warehouseId,
            'product_id' => (int) $productId,
            'movement_type' => 'sale',
            'qty' => 5,
            'allow_negative' => true,
            'source' => 'sale',
            'source_id' => 91001,
            'reference_type' => 'App\\Models\\StorePanel\\SaleItem',
            'reference_id' => 91001,
            'user_id' => (int) $vendor->id,
            'note' => 'CI negative stock test [allow-negative]',
        ]);

        $this->assertSame(-5.0, (float) DB::table('warehouse_stocks')
            ->where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->value('qty'));

        // A posted GRN adds a separate inbound movement to the same PO warehouse.
        $grnMovement = InventoryService::move([
            'store_id' => (int) $store->id,
            'warehouse_id' => $warehouseId,
            'product_id' => (int) $productId,
            'movement_type' => 'purchase',
            'qty' => 8,
            'cost' => 2.50,
            'source' => 'grn',
            'source_id' => 91002,
            'reference_type' => 'App\\Models\\StorePanel\\GoodsReceivedNoteItem',
            'reference_id' => 91002,
            'user_id' => (int) $vendor->id,
            'note' => 'CI GRN receipt after negative stock',
        ]);

        $this->assertSame(3.0, (float) DB::table('warehouse_stocks')
            ->where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->value('qty'));
        $this->assertSame(2.5, (float) DB::table('warehouse_stocks')
            ->where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->value('avg_cost'));

        // An approved stock-in adjustment is another append-only movement.
        $adjustmentMovement = InventoryService::move([
            'store_id' => (int) $store->id,
            'warehouse_id' => $warehouseId,
            'product_id' => (int) $productId,
            'movement_type' => 'adjustment_in',
            'qty' => 2,
            'cost' => 2.50,
            'source' => 'adjustment',
            'source_id' => 91003,
            'reference_type' => 'App\\Models\\StorePanel\\StockAdjustment',
            'reference_id' => 91003,
            'user_id' => (int) $vendor->id,
            'note' => 'CI approved adjustment after GRN',
        ]);

        $this->assertSame(5.0, (float) DB::table('warehouse_stocks')
            ->where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->value('qty'));
        $this->assertSame(5.0, (float) DB::table('items')->where('id', $productId)->value('stock'));

        $this->assertSame(-5.0, (float) $saleMovement->fresh()->signed_qty);
        $this->assertSame(8.0, (float) $grnMovement->fresh()->signed_qty);
        $this->assertSame(2.0, (float) $adjustmentMovement->fresh()->signed_qty);
        $this->assertSame(3, StockMovement::query()
            ->where('store_id', $store->id)
            ->where('product_id', $productId)
            ->count());
    }

    /**
     * @return array{0: CoreStore, 1: Vendor, 2: int}
     */
    private function createStoreFixture(): array
    {
        $suffix = Str::lower(Str::random(8));

        $moduleId = DB::table('modules')->insertGetId([
            'module_name' => 'CI Grocery ' . $suffix,
            'module_type' => 'grocery',
            'status' => 1,
            'stores_count' => 0,
            'theme_id' => 1,
            'all_zone_service' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $vendorId = DB::table('vendors')->insertGetId([
            'f_name' => 'CI Vendor',
            'l_name' => $suffix,
            'phone' => '880' . random_int(1000000000, 9999999999),
            'email' => 'ci-' . $suffix . '@example.test',
            'password' => bcrypt('test-only-password'),
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // The shared Cash method is stored in the global (store_id=0) namespace.
        $paymentMethodId = DB::table('payment_methods')->insertGetId([
            'name' => 'Cash CI ' . $suffix,
            'code' => 'cash-ci-' . $suffix,
            'type' => 'cash',
            'is_active' => 1,
            'store_id' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // StoreDefaultSetupService resolves the standard Cash method by code/name.
        DB::table('payment_methods')->where('id', $paymentMethodId)->update([
            'name' => 'Cash',
            'code' => 'cash',
        ]);

        $storeId = DB::table('stores')->insertGetId([
            'name' => 'CI AleefShop Store ' . $suffix,
            'phone' => '971' . random_int(1000000000, 9999999999),
            'email' => 'store-' . $suffix . '@example.test',
            'vendor_id' => $vendorId,
            'module_id' => $moduleId,
            'country_code' => 'AE',
            'currency_code' => 'AED',
            'status' => 1,
            'active' => 1,
            'off_day' => ' ',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            CoreStore::query()->findOrFail($storeId),
            Vendor::query()->findOrFail($vendorId),
            (int) $moduleId,
        ];
    }
}
