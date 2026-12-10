<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('aleefshop_subscription_component_catalog')) {
            return;
        }

        $components = [
            ['module.grocery_supermarket', 'Grocery / Supermarket ERP', 'module_addon', 'grocery_supermarket'],
            ['module.food_restaurant', 'Food / Restaurant ERP', 'module_addon', 'food_restaurant'],
            ['module.pharmacy', 'Pharmacy ERP', 'module_addon', 'pharmacy'],
            ['module.fish_seafood_marination', 'Fish-Seafood & Marination ERP', 'module_addon', 'fish_seafood_marination'],
            ['module.meat_marination', 'Meat & Marination ERP', 'module_addon', 'meat_marination'],
            ['module.vegetables_fruits', 'Vegetables & Fruits ERP', 'module_addon', 'vegetables_fruits'],
            ['module.ecommerce_shopping', 'Ecommerce Shopping ERP', 'module_addon', 'ecommerce_shopping'],
            ['module.parcel_courier', 'Parcel & Courier ERP', 'module_addon', 'parcel_courier'],
            ['module.delivery_rider', 'Delivery Rider ERP', 'module_addon', 'delivery_rider'],
            ['module.personal_shopper', 'Personal Shopper ERP', 'module_addon', 'personal_shopper'],
            ['module.passenger_rider', 'Passenger Rider ERP', 'module_addon', 'passenger_rider'],
            ['module.car_rental', 'Car Rental ERP', 'module_addon', 'car_rental'],
            ['module.services_provider', 'Services Provider ERP', 'module_addon', 'services_provider'],
            ['module.b2b', 'B2B ERP', 'module_addon', 'b2b'],
            ['module.buy_sell', 'Buy & Sell ERP', 'module_addon', 'buy_sell'],
            ['module.auction', 'Auction ERP', 'module_addon', 'auction'],
            ['module.appointment', 'Appointment ERP', 'module_addon', 'appointment'],
            ['module.booking', 'Booking ERP', 'module_addon', 'booking'],
            ['module.digital_products', 'Digital Products ERP', 'module_addon', 'digital_products'],
            ['module.library_book_shop', 'Library / Book Shop ERP', 'module_addon', 'library_book_shop'],
            ['feature.po_grn', 'PO / GRN Workflow', 'feature_pack', 'workflow.grn'],
            ['feature.multi_branch', 'Multi-Branch Management', 'feature_pack', 'store.multi_branch'],
            ['feature.multi_warehouse', 'Multi-Warehouse Management', 'feature_pack', 'inventory.multi_warehouse'],
            ['feature.offline_pos', 'Offline-First POS', 'feature_pack', 'pos.offline_first'],
            ['feature.advanced_reports', 'Advanced Reports', 'feature_pack', 'shared.reports'],
            ['feature.staff_seat', 'Additional Staff Seats', 'capacity_upgrade', 'capacity.staff_users'],
            ['feature.extra_cash_counter', 'Additional Cash Counters', 'capacity_upgrade', 'capacity.cash_counters'],
            ['feature.extra_warehouse', 'Additional Warehouses', 'capacity_upgrade', 'capacity.warehouses'],
            ['feature.extra_branch', 'Additional Branches', 'capacity_upgrade', 'capacity.branches'],
            ['service.zone', 'Zone Service Coverage', 'service_mode', 'commerce.service_mode.zone'],
            ['service.nearby_zone', 'Nearby Zone Service Coverage', 'service_mode', 'commerce.service_mode.nearby'],
            ['service.global', 'Global Storefront & Shipping', 'service_mode', 'commerce.service_mode.global'],
        ];

        foreach ($components as $index => [$key, $label, $type, $referenceKey]) {
            DB::table('aleefshop_subscription_component_catalog')->insertOrIgnore([
                'component_key' => $key,
                'label' => $label,
                'component_type' => $type,
                'charge_model' => 'flat',
                'default_price' => 0,
                'currency_code' => null,
                'billing_unit' => 'per_period',
                'reference_key' => $referenceKey,
                // Master Admin must set the price and explicitly enable each item.
                'is_active' => false,
                'sort_order' => ($index + 1) * 10,
                'configuration' => json_encode(['requires_master_admin_pricing' => true]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Registry values are operational catalogue history; keep them on rollback.
    }
};
