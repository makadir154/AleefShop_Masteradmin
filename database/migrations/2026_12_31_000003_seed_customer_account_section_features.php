<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('customer_feature_catalog')) {
            return;
        }

        $features = [
            ['customer.collaboration', 'Growth', 'Collaboration Team', 'Customer collaboration team tree, performance and access.', 19],
            ['customer.vendor_subscriptions', 'Finance', 'Vendor Subscriptions', 'Vendor-wise subscription plans, renewals and payment history.', 20],
            ['customer.khatabook', 'Finance', 'Digital Ledger (Khatabook)', 'Vendor-wise credit, due, partial payments and statements.', 21],
            ['customer.returns', 'Shopping', 'Returns & Refunds', 'Return, exchange, refund timeline and refund ledger.', 22],
        ];

        foreach ($features as [$key, $group, $label, $description, $order]) {
            DB::table('customer_feature_catalog')->updateOrInsert(
                ['feature_key' => $key],
                ['group_key' => $group, 'label' => $label, 'description' => $description,
                    'default_enabled' => true, 'default_required' => false, 'is_active' => true,
                    'display_order' => $order, 'updated_at' => now(), 'created_at' => now()]
            );
        }
    }

    public function down(): void
    {
        // Keep catalog rows: admin may have overridden their enabled state.
    }
};
