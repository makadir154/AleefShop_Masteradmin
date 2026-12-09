<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AleefShopPosSchemaTest extends TestCase
{
    public function test_blind_pos_reconciliation_and_location_columns_are_migrated(): void
    {
        $this->assertTrue(Schema::hasTable('branches'));
        $this->assertTrue(Schema::hasTable('cash_counters'));
        $this->assertTrue(Schema::hasTable('pos_session_reconciliations'));
        $this->assertTrue(Schema::hasTable('aleefshop_audit_events'));
        $this->assertTrue(Schema::hasTable('pos_negative_stock_policies'));
        $this->assertTrue(Schema::hasTable('pos_negative_stock_access'));
        $this->assertTrue(Schema::hasColumn('pos_registers', 'allow_negative_stock'));
        $this->assertTrue(Schema::hasColumn('stock_adjustments', 'warehouse_id'));

        $this->assertTrue(Schema::hasColumn('pos_register_sessions', 'branch_id'));
        $this->assertTrue(Schema::hasColumn('pos_register_sessions', 'cash_counter_id'));
        $this->assertTrue(Schema::hasColumn('pos_register_sessions', 'warehouse_id'));
        $this->assertTrue(Schema::hasColumn('pos_register_sessions', 'cashier_declared_cash'));
        $this->assertTrue(Schema::hasColumn('pos_register_sessions', 'finance_review_status'));
        $this->assertTrue(Schema::hasColumn('pos_register_sessions', 'finance_approved_cash'));
        $this->assertTrue(Schema::hasColumn('sales', 'branch_id'));
        $this->assertTrue(Schema::hasColumn('sales', 'cash_counter_id'));
        $this->assertTrue(Schema::hasColumn('sales', 'warehouse_id'));
        $this->assertTrue(Schema::hasColumn('pos_session_reconciliations', 'approved_variance'));
    }
}
