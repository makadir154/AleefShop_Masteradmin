<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        DB::statement(<<<'SQL_1'
CREATE TABLE IF NOT EXISTS `accounts` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `payment_method_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `account_no` varchar(80) DEFAULT NULL,
  `provider` varchar(80) DEFAULT NULL,
  `opening_balance` decimal(14,2) NOT NULL DEFAULT 0.00,
  `branch` varchar(80) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `accounts_payment_method_id_is_active_index` (`payment_method_id`,`is_active`),
  KEY `accounts_name_index` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_1
        );
        DB::statement(<<<'SQL_2'
CREATE TABLE IF NOT EXISTS `courier_branches` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(40) NOT NULL,
  `phone` varchar(40) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `courier_branches_code_unique` (`code`),
  KEY `courier_branches_is_active_name_index` (`is_active`,`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_2
        );
        DB::statement(<<<'SQL_3'
CREATE TABLE IF NOT EXISTS `courier_cargo_items` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `courier_cargo_id` bigint(20) UNSIGNED NOT NULL,
  `courier_shipment_id` bigint(20) UNSIGNED NOT NULL,
  `tracking_no` varchar(60) DEFAULT NULL,
  `loaded_at` timestamp NULL DEFAULT NULL,
  `received_at` timestamp NULL DEFAULT NULL,
  `received_condition` enum('pending','good','damaged','missing') NOT NULL DEFAULT 'pending',
  `received_note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cargo_item_unique` (`courier_cargo_id`,`courier_shipment_id`),
  KEY `courier_cargo_items_courier_cargo_id_index` (`courier_cargo_id`),
  KEY `courier_cargo_items_courier_shipment_id_index` (`courier_shipment_id`),
  KEY `courier_cargo_items_tracking_no_index` (`tracking_no`),
  KEY `courier_cargo_items_received_condition_index` (`received_condition`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_3
        );
        DB::statement(<<<'SQL_4'
CREATE TABLE IF NOT EXISTS `courier_cargos` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED DEFAULT NULL,
  `cargo_no` varchar(60) NOT NULL,
  `cargo_date` date NOT NULL,
  `source_branch_id` bigint(20) UNSIGNED DEFAULT NULL,
  `destination_branch_id` bigint(20) UNSIGNED DEFAULT NULL,
  `vehicle_no` varchar(80) DEFAULT NULL,
  `driver_name` varchar(120) DEFAULT NULL,
  `driver_phone` varchar(40) DEFAULT NULL,
  `status` enum('draft','loaded','in_transit','received','cancelled') NOT NULL DEFAULT 'loaded',
  `loaded_at` timestamp NULL DEFAULT NULL,
  `received_at` timestamp NULL DEFAULT NULL,
  `loaded_by` bigint(20) UNSIGNED DEFAULT NULL,
  `received_by` bigint(20) UNSIGNED DEFAULT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `courier_cargos_cargo_no_unique` (`cargo_no`),
  KEY `courier_cargos_store_id_index` (`store_id`),
  KEY `courier_cargos_cargo_date_index` (`cargo_date`),
  KEY `courier_cargos_source_branch_id_index` (`source_branch_id`),
  KEY `courier_cargos_destination_branch_id_index` (`destination_branch_id`),
  KEY `courier_cargos_status_index` (`status`),
  KEY `courier_cargos_loaded_by_index` (`loaded_by`),
  KEY `courier_cargos_received_by_index` (`received_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_4
        );
        DB::statement(<<<'SQL_5'
CREATE TABLE IF NOT EXISTS `courier_inquiries` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `courier_shipment_id` bigint(20) UNSIGNED NOT NULL,
  `customer_name` varchar(255) DEFAULT NULL,
  `customer_phone` varchar(40) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `status` enum('open','processing','resolved','closed') NOT NULL DEFAULT 'open',
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `courier_inquiries_courier_shipment_id_foreign` (`courier_shipment_id`),
  KEY `courier_inquiries_created_by_foreign` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_5
        );
        DB::statement(<<<'SQL_6'
CREATE TABLE IF NOT EXISTS `courier_payment_allocations` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `courier_payment_id` bigint(20) UNSIGNED NOT NULL,
  `sender_id` bigint(20) UNSIGNED NOT NULL,
  `courier_shipment_id` bigint(20) UNSIGNED NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `alloc_date` date NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `courier_payment_allocations_courier_payment_id_foreign` (`courier_payment_id`),
  KEY `courier_payment_allocations_courier_shipment_id_foreign` (`courier_shipment_id`),
  KEY `courier_payment_allocations_sender_id_courier_shipment_id_index` (`sender_id`,`courier_shipment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_6
        );
        DB::statement(<<<'SQL_7'
CREATE TABLE IF NOT EXISTS `courier_payments` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `payment_no` varchar(40) NOT NULL,
  `sender_id` bigint(20) UNSIGNED NOT NULL,
  `courier_shipment_id` bigint(20) UNSIGNED DEFAULT NULL,
  `apply_mode` enum('shipment','fifo') NOT NULL DEFAULT 'shipment',
  `payment_date` date NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_method` enum('cash','bank','bkash','nagad','card','other') NOT NULL DEFAULT 'cash',
  `reference` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `courier_payments_payment_no_unique` (`payment_no`),
  KEY `courier_payments_sender_id_payment_date_index` (`sender_id`,`payment_date`),
  KEY `courier_payments_courier_shipment_id_index` (`courier_shipment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_7
        );
        DB::statement(<<<'SQL_8'
CREATE TABLE IF NOT EXISTS `courier_services` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(40) NOT NULL,
  `base_charge` decimal(12,2) NOT NULL DEFAULT 0.00,
  `per_kg_charge` decimal(12,2) NOT NULL DEFAULT 0.00,
  `cod_percent` decimal(8,2) NOT NULL DEFAULT 0.00,
  `point_per_currency` decimal(14,3) DEFAULT NULL COMMENT 'Service override; null or zero uses store courier point rate.',
  `estimated_days` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `courier_services_code_unique` (`code`),
  KEY `courier_services_is_active_name_index` (`is_active`,`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_8
        );
        DB::statement(<<<'SQL_9'
CREATE TABLE IF NOT EXISTS `courier_shipments` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED DEFAULT NULL,
  `tracking_no` varchar(40) NOT NULL,
  `booking_date` date NOT NULL,
  `sender_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `sender_name` varchar(160) NOT NULL,
  `sender_phone` varchar(40) NOT NULL,
  `sender_email` varchar(160) DEFAULT NULL,
  `sender_address` text DEFAULT NULL,
  `sender_city` varchar(120) DEFAULT NULL,
  `sender_area` varchar(120) DEFAULT NULL,
  `receiver_name` varchar(160) NOT NULL,
  `receiver_phone` varchar(40) NOT NULL,
  `receiver_address` text NOT NULL,
  `receiver_city` varchar(120) DEFAULT NULL,
  `receiver_area` varchar(120) DEFAULT NULL,
  `pickup_branch_id` bigint(20) UNSIGNED DEFAULT NULL,
  `destination_branch_id` bigint(20) UNSIGNED DEFAULT NULL,
  `courier_service_id` bigint(20) UNSIGNED DEFAULT NULL,
  `current_cargo_id` bigint(20) UNSIGNED DEFAULT NULL,
  `parcel_type` enum('document','parcel','fragile','food','other') NOT NULL DEFAULT 'parcel',
  `parcel_description` varchar(180) DEFAULT NULL,
  `weight` decimal(10,2) NOT NULL DEFAULT 0.00,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `declared_value` decimal(12,2) NOT NULL DEFAULT 0.00,
  `cod_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `delivery_charge` decimal(12,2) NOT NULL DEFAULT 0.00,
  `cod_charge` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_charge` decimal(12,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `due_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_status` enum('unpaid','partial','paid') NOT NULL DEFAULT 'unpaid',
  `payment_type` enum('prepaid','cod','credit') NOT NULL DEFAULT 'prepaid',
  `payment_method` varchar(80) DEFAULT NULL,
  `payment_reference` varchar(120) DEFAULT NULL,
  `point_redeemed` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `point_discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `point_earned` decimal(14,3) NOT NULL DEFAULT 0.000,
  `point_exchange_rate` decimal(14,6) NOT NULL DEFAULT 100.000000,
  `points_awarded_at` timestamp NULL DEFAULT NULL,
  `status` enum('booked','picked_up','cargo_loaded','in_transit','destination_received','arrived','out_for_delivery','delivered','returned','cancelled','receiver_hold') NOT NULL DEFAULT 'booked',
  `loaded_at` timestamp NULL DEFAULT NULL,
  `destination_received_at` timestamp NULL DEFAULT NULL,
  `delivered_at` timestamp NULL DEFAULT NULL,
  `delivered_by` bigint(20) UNSIGNED DEFAULT NULL,
  `customer_received_by` varchar(160) DEFAULT NULL,
  `customer_received_phone` varchar(40) DEFAULT NULL,
  `customer_receive_relation` varchar(80) DEFAULT NULL,
  `customer_receive_note` varchar(255) DEFAULT NULL,
  `delivery_proof_no` varchar(80) DEFAULT NULL,
  `priority` enum('normal','urgent') NOT NULL DEFAULT 'normal',
  `note` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `courier_shipments_tracking_no_unique` (`tracking_no`),
  KEY `courier_shipments_destination_branch_id_foreign` (`destination_branch_id`),
  KEY `courier_shipments_created_by_foreign` (`created_by`),
  KEY `courier_shipments_booking_date_status_index` (`booking_date`,`status`),
  KEY `courier_shipments_sender_user_id_index` (`sender_user_id`),
  KEY `courier_shipments_sender_name_sender_phone_index` (`sender_name`,`sender_phone`),
  KEY `courier_shipments_receiver_name_receiver_phone_index` (`receiver_name`,`receiver_phone`),
  KEY `courier_shipments_payment_status_due_amount_index` (`payment_status`,`due_amount`),
  KEY `courier_shipments_pickup_branch_id_destination_branch_id_index` (`pickup_branch_id`,`destination_branch_id`),
  KEY `courier_shipments_courier_service_id_index` (`courier_service_id`),
  KEY `courier_shipments_store_id_index` (`store_id`),
  KEY `courier_shipments_current_cargo_id_index` (`current_cargo_id`),
  KEY `courier_shipments_delivered_by_index` (`delivered_by`),
  KEY `courier_shipments_delivery_proof_no_index` (`delivery_proof_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_9
        );
        DB::statement(<<<'SQL_10'
CREATE TABLE IF NOT EXISTS `courier_tracking_events` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `courier_shipment_id` bigint(20) UNSIGNED NOT NULL,
  `status` varchar(60) NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `event_time` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `courier_tracking_events_courier_shipment_id_event_time_index` (`courier_shipment_id`,`event_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_10
        );
        DB::statement(<<<'SQL_11'
CREATE TABLE IF NOT EXISTS `customer_currency_preferences` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `guest_id` varchar(100) DEFAULT NULL,
  `currency_code` varchar(3) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_currency_preferences_customer_id_currency_code_index` (`customer_id`,`currency_code`),
  KEY `customer_currency_preferences_guest_id_currency_code_index` (`guest_id`,`currency_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_11
        );
        DB::statement(<<<'SQL_12'
CREATE TABLE IF NOT EXISTS `customer_currency_wallets` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` bigint(20) UNSIGNED NOT NULL,
  `currency_code` varchar(3) NOT NULL,
  `balance` decimal(20,6) NOT NULL DEFAULT 0.000000,
  `pending_balance` decimal(20,6) NOT NULL DEFAULT 0.000000,
  `reserved_balance` decimal(20,6) NOT NULL DEFAULT 0.000000,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_transaction_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `customer_currency_wallets_customer_id_currency_code_unique` (`customer_id`,`currency_code`),
  KEY `customer_currency_wallets_currency_code_is_active_index` (`currency_code`,`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_12
        );
        DB::statement(<<<'SQL_13'
CREATE TABLE IF NOT EXISTS `customer_payment_allocations` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_payment_id` bigint(20) UNSIGNED NOT NULL,
  `customer_id` bigint(20) UNSIGNED NOT NULL,
  `kind` enum('opening','sale') NOT NULL DEFAULT 'sale',
  `sale_id` bigint(20) UNSIGNED DEFAULT NULL,
  `amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `alloc_date` date DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_payment_allocations_customer_payment_id_foreign` (`customer_payment_id`),
  KEY `customer_payment_allocations_customer_id_kind_index` (`customer_id`,`kind`),
  KEY `customer_payment_allocations_sale_id_kind_index` (`sale_id`,`kind`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_13
        );
        DB::statement(<<<'SQL_14'
CREATE TABLE IF NOT EXISTS `customer_payments` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `payment_no` varchar(80) NOT NULL,
  `payment_date` date NOT NULL,
  `customer_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `payment_method_id` bigint(20) UNSIGNED DEFAULT NULL,
  `account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reference` varchar(120) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `apply_mode` enum('invoice','fifo') NOT NULL DEFAULT 'invoice',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `customer_payments_payment_no_unique` (`payment_no`),
  KEY `customer_payments_customer_id_payment_date_index` (`customer_id`,`payment_date`),
  KEY `customer_payments_sale_id_payment_date_index` (`sale_id`,`payment_date`),
  KEY `customer_payments_account_id_foreign` (`account_id`),
  KEY `customer_payments_payment_method_id_account_id_index` (`payment_method_id`,`account_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_14
        );
        DB::statement(<<<'SQL_15'
CREATE TABLE IF NOT EXISTS `customer_point_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED DEFAULT NULL,
  `invoice_no` varchar(60) DEFAULT NULL,
  `type` varchar(60) NOT NULL,
  `credit` decimal(14,3) NOT NULL DEFAULT 0.000,
  `debit` decimal(14,3) NOT NULL DEFAULT 0.000,
  `balance_before` decimal(14,3) NOT NULL DEFAULT 0.000,
  `balance_after` decimal(14,3) NOT NULL DEFAULT 0.000,
  `exchange_rate` decimal(14,6) NOT NULL DEFAULT 100.000000,
  `note` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_point_transactions_sale_id_foreign` (`sale_id`),
  KEY `customer_point_transactions_created_by_foreign` (`created_by`),
  KEY `customer_point_transactions_customer_id_type_index` (`customer_id`,`type`),
  KEY `customer_point_transactions_invoice_no_index` (`invoice_no`),
  KEY `customer_point_transactions_type_index` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_15
        );
        DB::statement(<<<'SQL_16'
CREATE TABLE IF NOT EXISTS `designations` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `designations_name_unique` (`name`),
  KEY `designations_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_16
        );
        DB::statement(<<<'SQL_17'
CREATE TABLE IF NOT EXISTS `ecommerce_banners` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(191) NOT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `image_path` varchar(255) NOT NULL,
  `link_url` varchar(500) DEFAULT NULL,
  `position` enum('homepage_top','homepage_middle','homepage_bottom','category') NOT NULL DEFAULT 'homepage_top',
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `starts_at` timestamp NULL DEFAULT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ecommerce_banners_store_id_position_is_active_index` (`store_id`,`position`,`is_active`),
  KEY `ecommerce_banners_starts_at_ends_at_index` (`starts_at`,`ends_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_17
        );
        DB::statement(<<<'SQL_18'
CREATE TABLE IF NOT EXISTS `ecommerce_order_items` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ecommerce_order_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED DEFAULT NULL,
  `product_variant_id` bigint(20) UNSIGNED DEFAULT NULL,
  `product_name` varchar(255) NOT NULL,
  `sku` varchar(255) DEFAULT NULL,
  `variant_name` varchar(255) DEFAULT NULL,
  `qty` decimal(14,2) NOT NULL DEFAULT 1.00,
  `unit_price` decimal(14,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ecommerce_order_items_ecommerce_order_id_foreign` (`ecommerce_order_id`),
  KEY `ecommerce_order_items_product_id_index` (`product_id`),
  KEY `ecommerce_order_items_product_variant_id_index` (`product_variant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_18
        );
        DB::statement(<<<'SQL_19'
CREATE TABLE IF NOT EXISTS `ecommerce_order_payments` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `ecommerce_order_id` bigint(20) UNSIGNED NOT NULL,
  `payment_date` date NOT NULL,
  `payment_method` varchar(255) NOT NULL DEFAULT 'cash',
  `amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `reference` varchar(255) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ecommerce_order_payments_ecommerce_order_id_foreign` (`ecommerce_order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_19
        );
        DB::statement(<<<'SQL_20'
CREATE TABLE IF NOT EXISTS `ecommerce_orders` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `order_no` varchar(255) NOT NULL,
  `customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `order_date` date NOT NULL,
  `order_time` time DEFAULT NULL,
  `order_source` enum('website','admin','facebook','phone','other') NOT NULL DEFAULT 'website',
  `order_status` enum('pending','confirmed','processing','packed','shipped','delivered','cancelled','returned') NOT NULL DEFAULT 'pending',
  `payment_status` enum('unpaid','partial','paid','refunded') NOT NULL DEFAULT 'unpaid',
  `delivery_status` enum('pending','ready','shipped','delivered','failed','returned') NOT NULL DEFAULT 'pending',
  `delivery_man_id` bigint(20) UNSIGNED DEFAULT NULL,
  `assigned_delivery_man_id` bigint(20) UNSIGNED DEFAULT NULL,
  `tracking_no` varchar(120) DEFAULT NULL,
  `delivery_note` varchar(500) DEFAULT NULL,
  `delivery_assigned_at` timestamp NULL DEFAULT NULL,
  `delivery_assigned_by` bigint(20) UNSIGNED DEFAULT NULL,
  `delivered_at` timestamp NULL DEFAULT NULL,
  `customer_name` varchar(255) NOT NULL,
  `customer_phone` varchar(40) NOT NULL,
  `customer_email` varchar(255) DEFAULT NULL,
  `shipping_address` varchar(255) NOT NULL,
  `shipping_city` varchar(255) DEFAULT NULL,
  `shipping_area` varchar(255) DEFAULT NULL,
  `subtotal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `coupon_discount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `coupon_code` varchar(255) DEFAULT NULL,
  `vat` decimal(14,2) NOT NULL DEFAULT 0.00,
  `shipping_charge` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `due_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `payment_method` varchar(255) DEFAULT NULL,
  `transaction_no` varchar(255) DEFAULT NULL,
  `customer_note` text DEFAULT NULL,
  `admin_note` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ecommerce_orders_order_no_unique` (`order_no`),
  KEY `ecommerce_orders_customer_id_foreign` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_20
        );
        DB::statement(<<<'SQL_21'
CREATE TABLE IF NOT EXISTS `ecommerce_shipments` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `ecommerce_order_id` bigint(20) UNSIGNED NOT NULL,
  `shipment_no` varchar(255) NOT NULL,
  `courier_name` varchar(255) DEFAULT NULL,
  `tracking_no` varchar(255) DEFAULT NULL,
  `delivery_man_id` bigint(20) UNSIGNED DEFAULT NULL,
  `assigned_delivery_man_id` bigint(20) UNSIGNED DEFAULT NULL,
  `shipping_charge` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status` enum('pending','ready','shipped','delivered','failed','returned') NOT NULL DEFAULT 'pending',
  `delivery_status` varchar(40) DEFAULT NULL,
  `shipped_date` date DEFAULT NULL,
  `delivered_date` date DEFAULT NULL,
  `note` text DEFAULT NULL,
  `delivery_note` varchar(500) DEFAULT NULL,
  `assigned_by` bigint(20) UNSIGNED DEFAULT NULL,
  `assigned_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ecommerce_shipments_shipment_no_unique` (`shipment_no`),
  KEY `ecommerce_shipments_ecommerce_order_id_foreign` (`ecommerce_order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_21
        );
        DB::statement(<<<'SQL_22'
CREATE TABLE IF NOT EXISTS `expense_types` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `expense_types_name_unique` (`name`),
  KEY `expense_types_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_22
        );
        DB::statement(<<<'SQL_23'
CREATE TABLE IF NOT EXISTS `generics` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(180) NOT NULL,
  `slug` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `generics_name_unique` (`name`),
  UNIQUE KEY `generics_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_23
        );
        DB::statement(<<<'SQL_24'
CREATE TABLE IF NOT EXISTS `inventory_alerts` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `product_variant_id` bigint(20) UNSIGNED DEFAULT NULL,
  `type` enum('low_stock','out_of_stock','expiry') NOT NULL,
  `threshold_qty` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `current_qty` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `batch_no` varchar(100) DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `message` text DEFAULT NULL,
  `is_resolved` tinyint(1) NOT NULL DEFAULT 0,
  `resolved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `inventory_alerts_product_id_foreign` (`product_id`),
  KEY `inventory_alerts_product_variant_id_foreign` (`product_variant_id`),
  KEY `inventory_alert_lookup_idx` (`warehouse_id`,`product_id`,`type`,`is_resolved`),
  KEY `inventory_alerts_type_index` (`type`),
  KEY `inventory_alerts_is_resolved_index` (`is_resolved`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_24
        );
        DB::statement(<<<'SQL_25'
CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_25
        );
        DB::statement(<<<'SQL_26'
CREATE TABLE IF NOT EXISTS `kitchen_productions` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `production_date` date NOT NULL,
  `amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status` enum('in_progress','completed') NOT NULL DEFAULT 'completed',
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `kitchen_productions_production_date_index` (`production_date`),
  KEY `kitchen_productions_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_26
        );
        DB::statement(<<<'SQL_27'
CREATE TABLE IF NOT EXISTS `medicin_forms` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `short_name` varchar(40) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_27
        );
        DB::statement(<<<'SQL_28'
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_28
        );
        DB::statement(<<<'SQL_29'
CREATE TABLE IF NOT EXISTS `payment_methods` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `code` varchar(40) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `type` enum('cash','bank','mobile','card','other') NOT NULL DEFAULT 'other',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payment_methods_name_unique` (`name`),
  UNIQUE KEY `payment_methods_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_29
        );
        DB::statement(<<<'SQL_30'
CREATE TABLE IF NOT EXISTS `permission_role` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `permission_id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permission_role_permission_id_role_id_unique` (`permission_id`,`role_id`),
  KEY `permission_role_role_id_foreign` (`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_30
        );
        DB::statement(<<<'SQL_31'
CREATE TABLE IF NOT EXISTS `permission_user` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `permission_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permission_user_permission_id_user_id_unique` (`permission_id`,`user_id`),
  KEY `permission_user_user_id_foreign` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_31
        );
        DB::statement(<<<'SQL_32'
CREATE TABLE IF NOT EXISTS `permission_vendor` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `permission_id` bigint(20) UNSIGNED NOT NULL,
  `vendor_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permission_vendor_permission_id_vendor_id_unique` (`permission_id`,`vendor_id`),
  KEY `permission_vendor_vendor_id_foreign` (`vendor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_32
        );
        DB::statement(<<<'SQL_33'
CREATE TABLE IF NOT EXISTS `permission_vendor_user` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `permission_id` bigint(20) UNSIGNED NOT NULL,
  `vendor_user_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permission_vendor_user_permission_id_vendor_user_id_unique` (`permission_id`,`vendor_user_id`),
  KEY `permission_vendor_user_vendor_user_id_foreign` (`vendor_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_33
        );
        DB::statement(<<<'SQL_34'
CREATE TABLE IF NOT EXISTS `permissions` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `group` varchar(50) NOT NULL,
  `name` varchar(120) NOT NULL,
  `key` varchar(80) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_34
        );
        DB::statement(<<<'SQL_35'
CREATE TABLE IF NOT EXISTS `pharmacy_holds` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `hold_no` varchar(80) NOT NULL,
  `customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `held_by` bigint(20) UNSIGNED DEFAULT NULL,
  `cart` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`cart`)),
  `grand_total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `note` varchar(255) DEFAULT NULL,
  `status` enum('held','resumed','cancelled') NOT NULL DEFAULT 'held',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pharmacy_holds_hold_no_unique` (`hold_no`),
  KEY `pharmacy_holds_customer_id_foreign` (`customer_id`),
  KEY `pharmacy_holds_held_by_foreign` (`held_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_35
        );
        DB::statement(<<<'SQL_36'
CREATE TABLE IF NOT EXISTS `pos_holds` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `hold_no` varchar(80) NOT NULL,
  `pos_register_session_id` bigint(20) UNSIGNED DEFAULT NULL,
  `held_by` bigint(20) UNSIGNED NOT NULL,
  `customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `cart` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`cart`)),
  `grand_total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status` enum('held','resumed','cancelled') NOT NULL DEFAULT 'held',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pos_holds_hold_no_unique` (`hold_no`),
  KEY `pos_holds_pos_register_session_id_foreign` (`pos_register_session_id`),
  KEY `pos_holds_held_by_foreign` (`held_by`),
  KEY `pos_holds_customer_id_foreign` (`customer_id`),
  KEY `pos_holds_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_36
        );
        DB::statement(<<<'SQL_37'
CREATE TABLE IF NOT EXISTS `pos_register_sessions` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `pos_register_id` bigint(20) UNSIGNED NOT NULL,
  `opened_by` bigint(20) UNSIGNED NOT NULL,
  `opened_at` datetime NOT NULL,
  `opening_cash` decimal(14,2) NOT NULL DEFAULT 0.00,
  `closed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `closing_cash` decimal(14,2) NOT NULL DEFAULT 0.00,
  `sales_total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `refund_total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `cash_in` decimal(14,2) NOT NULL DEFAULT 0.00,
  `cash_out` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status` enum('open','closed') NOT NULL DEFAULT 'open',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pos_register_sessions_pos_register_id_foreign` (`pos_register_id`),
  KEY `pos_register_sessions_opened_by_foreign` (`opened_by`),
  KEY `pos_register_sessions_closed_by_foreign` (`closed_by`),
  KEY `pos_register_sessions_opened_at_index` (`opened_at`),
  KEY `pos_register_sessions_closed_at_index` (`closed_at`),
  KEY `pos_register_sessions_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_37
        );
        DB::statement(<<<'SQL_38'
CREATE TABLE IF NOT EXISTS `pos_registers` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `location` varchar(120) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_38
        );
        DB::statement(<<<'SQL_39'
CREATE TABLE IF NOT EXISTS `price_change_logs` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `product_variant_id` bigint(20) UNSIGNED DEFAULT NULL,
  `price_type` varchar(40) NOT NULL DEFAULT 'sell_price',
  `old_price` decimal(18,2) NOT NULL DEFAULT 0.00,
  `new_price` decimal(18,2) NOT NULL DEFAULT 0.00,
  `reason` text DEFAULT NULL,
  `changed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `price_change_logs_product_variant_id_foreign` (`product_variant_id`),
  KEY `price_change_logs_product_id_product_variant_id_index` (`product_id`,`product_variant_id`),
  KEY `price_change_logs_price_type_changed_at_index` (`price_type`,`changed_at`),
  KEY `price_change_logs_changed_by_index` (`changed_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_39
        );
        DB::statement(<<<'SQL_40'
CREATE TABLE IF NOT EXISTS `product_batches` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `product_variant_id` bigint(20) UNSIGNED DEFAULT NULL,
  `batch_no` varchar(100) DEFAULT NULL,
  `mfg_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `qty` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `reserved_qty` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `cost` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `status` enum('active','expired','blocked') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `product_batches_product_id_foreign` (`product_id`),
  KEY `product_batches_product_variant_id_foreign` (`product_variant_id`),
  KEY `batch_warehouse_product_variant_idx` (`warehouse_id`,`product_id`,`product_variant_id`),
  KEY `product_batches_batch_no_index` (`batch_no`),
  KEY `product_batches_expiry_date_index` (`expiry_date`),
  KEY `product_batches_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_40
        );
        DB::statement(<<<'SQL_41'
CREATE TABLE IF NOT EXISTS `product_bundle_items` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_bundle_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `product_unit_id` bigint(20) UNSIGNED DEFAULT NULL,
  `qty` decimal(12,3) NOT NULL DEFAULT 1.000,
  `unit_buy_price` decimal(14,2) NOT NULL DEFAULT 0.00,
  `unit_sell_price` decimal(14,2) NOT NULL DEFAULT 0.00,
  `line_buy_total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `line_sell_total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `coin` int(10) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Product coin * qty at bundle save time',
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `product_bundle_items_product_unit_id_foreign` (`product_unit_id`),
  KEY `product_bundle_items_product_bundle_id_product_id_index` (`product_bundle_id`,`product_id`),
  KEY `product_bundle_items_product_id_index` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_41
        );
        DB::statement(<<<'SQL_42'
CREATE TABLE IF NOT EXISTS `product_bundles` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `category_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(200) NOT NULL,
  `slug` varchar(255) DEFAULT NULL,
  `bundle_code` varchar(60) NOT NULL,
  `barcode` varchar(100) DEFAULT NULL,
  `actual_sell_price` decimal(14,2) NOT NULL DEFAULT 0.00 COMMENT 'Sum of included products normal selling price',
  `sale_price` decimal(14,2) NOT NULL DEFAULT 0.00 COMMENT 'Final bundle selling price',
  `buy_price` decimal(14,2) NOT NULL DEFAULT 0.00 COMMENT 'Sum of included products cost',
  `discount_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `discount_percent` decimal(8,2) NOT NULL DEFAULT 0.00,
  `total_coin` int(10) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Total points/customer loyalty coin earned from this bundle',
  `status` enum('active','inactive','draft') NOT NULL DEFAULT 'active',
  `starts_at` datetime DEFAULT NULL,
  `ends_at` datetime DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `product_bundles_bundle_code_unique` (`bundle_code`),
  UNIQUE KEY `product_bundles_barcode_unique` (`barcode`),
  KEY `product_bundles_category_id_status_index` (`category_id`,`status`),
  KEY `product_bundles_name_bundle_code_index` (`name`,`bundle_code`),
  KEY `product_bundles_starts_at_ends_at_index` (`starts_at`,`ends_at`),
  KEY `product_bundles_slug_index` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_42
        );
        DB::statement(<<<'SQL_43'
CREATE TABLE IF NOT EXISTS `product_price_tiers` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `product_variant_id` bigint(20) UNSIGNED DEFAULT NULL,
  `warehouse_id` bigint(20) UNSIGNED DEFAULT NULL,
  `variation_type` varchar(160) DEFAULT NULL COMMENT 'Used when item variations are stored as JSON, e.g. Red-S',
  `price_type` enum('retail','pro_user','reseller','b2b','noyyamulyo') NOT NULL DEFAULT 'retail',
  `min_qty` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `max_qty` decimal(18,6) DEFAULT NULL,
  `price` decimal(18,2) NOT NULL DEFAULT 0.00,
  `cost_price` decimal(18,2) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `starts_at` timestamp NULL DEFAULT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `product_price_tiers_product_variant_id_foreign` (`product_variant_id`),
  KEY `product_price_tiers_product_id_variation_type_index` (`product_id`,`variation_type`),
  KEY `product_price_tiers_product_id_price_type_min_qty_index` (`product_id`,`price_type`,`min_qty`),
  KEY `product_price_tiers_warehouse_id_price_type_index` (`warehouse_id`,`price_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_43
        );
        DB::statement(<<<'SQL_44'
CREATE TABLE IF NOT EXISTS `product_variants` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `sku` varchar(80) DEFAULT NULL,
  `barcode` varchar(120) DEFAULT NULL,
  `sell_price` decimal(14,2) NOT NULL DEFAULT 0.00,
  `buy_price` decimal(14,2) NOT NULL DEFAULT 0.00,
  `stock` decimal(14,3) NOT NULL DEFAULT 0.000,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `b2b_price` decimal(18,2) NOT NULL DEFAULT 0.00,
  `pro_user_price` decimal(18,2) NOT NULL DEFAULT 0.00,
  `reseller_price` decimal(18,2) NOT NULL DEFAULT 0.00,
  `noyyamulyo_price` decimal(18,2) NOT NULL DEFAULT 0.00,
  `buyer_earning_point` decimal(18,2) NOT NULL DEFAULT 0.00,
  `display_point` decimal(18,2) NOT NULL DEFAULT 0.00,
  `pro_upgrade_point` decimal(18,2) NOT NULL DEFAULT 0.00,
  `affiliate_commission` decimal(18,2) NOT NULL DEFAULT 0.00,
  `boosting_points` decimal(18,2) NOT NULL DEFAULT 0.00,
  `affiliate_commission_type` enum('percent','fixed') NOT NULL DEFAULT 'percent',
  `coupon_allowed` tinyint(1) NOT NULL DEFAULT 1,
  `reorder_point` decimal(18,6) NOT NULL DEFAULT 0.000000,
  PRIMARY KEY (`id`),
  UNIQUE KEY `product_variants_sku_unique` (`sku`),
  UNIQUE KEY `product_variants_barcode_unique` (`barcode`),
  KEY `product_variants_product_id_index` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_44
        );
        DB::statement(<<<'SQL_45'
CREATE TABLE IF NOT EXISTS `purchase_items` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `purchase_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `unit_id` bigint(20) UNSIGNED NOT NULL,
  `qty` decimal(14,3) NOT NULL DEFAULT 0.000,
  `qty_base` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `unit_cost` decimal(14,2) NOT NULL DEFAULT 0.00,
  `unit_cost_base` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `line_total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `line_total_base` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `is_received` tinyint(1) NOT NULL DEFAULT 0,
  `received_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `purchase_items_purchase_id_index` (`purchase_id`),
  KEY `purchase_items_product_id_index` (`product_id`),
  KEY `purchase_items_is_received_index` (`is_received`),
  KEY `purchase_items_unit_id_index` (`unit_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_45
        );
        DB::statement(<<<'SQL_46'
CREATE TABLE IF NOT EXISTS `purchase_order_items` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `purchase_order_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `product_variant_id` bigint(20) UNSIGNED DEFAULT NULL,
  `qty` decimal(18,6) NOT NULL,
  `received_qty` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `unit_cost` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `line_total` decimal(18,2) NOT NULL DEFAULT 0.00,
  `batch_no` varchar(100) DEFAULT NULL,
  `mfg_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `purchase_order_items_purchase_order_id_foreign` (`purchase_order_id`),
  KEY `purchase_order_items_product_variant_id_foreign` (`product_variant_id`),
  KEY `purchase_order_items_product_id_product_variant_id_index` (`product_id`,`product_variant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_46
        );
        DB::statement(<<<'SQL_47'
CREATE TABLE IF NOT EXISTS `purchase_orders` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED DEFAULT NULL,
  `vendor_id` bigint(20) UNSIGNED DEFAULT NULL,
  `po_no` varchar(60) NOT NULL,
  `supplier_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `status` enum('draft','pending_approval','pending_final_approval','sent','approved','partial_received','received','cancelled') NOT NULL DEFAULT 'draft',
  `order_date` date DEFAULT NULL,
  `expected_date` date DEFAULT NULL,
  `received_at` timestamp NULL DEFAULT NULL,
  `subtotal` decimal(18,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(18,2) NOT NULL DEFAULT 0.00,
  `tax` decimal(18,2) NOT NULL DEFAULT 0.00,
  `shipping_cost` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(18,2) NOT NULL DEFAULT 0.00,
  `currency` varchar(3) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_level_one_by` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_level_one_at` timestamp NULL DEFAULT NULL,
  `final_approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `final_approved_at` timestamp NULL DEFAULT NULL,
  `received_by` bigint(20) UNSIGNED DEFAULT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `purchase_orders_po_no_unique` (`po_no`),
  KEY `purchase_orders_warehouse_id_status_index` (`warehouse_id`,`status`),
  KEY `purchase_orders_supplier_id_status_index` (`supplier_id`,`status`),
  KEY `purchase_orders_status_index` (`status`),
  KEY `purchase_orders_created_by_index` (`created_by`),
  KEY `purchase_orders_approved_by_index` (`approved_by`),
  KEY `purchase_orders_received_by_index` (`received_by`),
  KEY `purchase_orders_store_id_index` (`store_id`),
  KEY `purchase_orders_vendor_id_index` (`vendor_id`),
  KEY `purchase_orders_approved_level_one_by_index` (`approved_level_one_by`),
  KEY `purchase_orders_final_approved_by_index` (`final_approved_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_47
        );
        DB::statement(<<<'SQL_48'
CREATE TABLE IF NOT EXISTS `purchase_return_items` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `purchase_return_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `unit_id` bigint(20) UNSIGNED NOT NULL,
  `purchase_item_id` bigint(20) UNSIGNED DEFAULT NULL,
  `qty` decimal(14,3) NOT NULL DEFAULT 0.000,
  `unit_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `purchase_return_items_purchase_return_id_foreign` (`purchase_return_id`),
  KEY `purchase_return_items_product_id_foreign` (`product_id`),
  KEY `purchase_return_items_unit_id_foreign` (`unit_id`),
  KEY `purchase_return_items_purchase_item_id_foreign` (`purchase_item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_48
        );
        DB::statement(<<<'SQL_49'
CREATE TABLE IF NOT EXISTS `purchase_returns` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `return_no` varchar(50) NOT NULL,
  `supplier_id` bigint(20) UNSIGNED NOT NULL,
  `purchase_id` bigint(20) UNSIGNED DEFAULT NULL,
  `return_type` enum('by_purchase','direct') NOT NULL DEFAULT 'direct',
  `return_date` date NOT NULL,
  `status` enum('draft','returned','cancelled') NOT NULL DEFAULT 'draft',
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `returned_at` timestamp NULL DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `purchase_returns_return_no_unique` (`return_no`),
  KEY `purchase_returns_supplier_id_foreign` (`supplier_id`),
  KEY `purchase_returns_purchase_id_foreign` (`purchase_id`),
  KEY `purchase_returns_user_id_foreign` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_49
        );
        DB::statement(<<<'SQL_50'
CREATE TABLE IF NOT EXISTS `register_cash_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `pos_register_session_id` bigint(20) UNSIGNED NOT NULL,
  `type` enum('in','out') NOT NULL,
  `amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `reason` varchar(120) DEFAULT NULL,
  `reference` varchar(120) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `register_cash_transactions_pos_register_session_id_foreign` (`pos_register_session_id`),
  KEY `register_cash_transactions_created_by_foreign` (`created_by`),
  KEY `register_cash_transactions_type_index` (`type`),
  KEY `register_cash_transactions_at_index` (`at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_50
        );
        DB::statement(<<<'SQL_51'
CREATE TABLE IF NOT EXISTS `restaurant_order_items` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `restaurant_order_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED DEFAULT NULL,
  `product_name` varchar(220) NOT NULL,
  `size` varchar(40) DEFAULT NULL,
  `qty` decimal(12,2) NOT NULL DEFAULT 1.00,
  `unit_price` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `kitchen_status` enum('pending','sent','preparing','ready','served') NOT NULL DEFAULT 'pending',
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `restaurant_order_items_restaurant_order_id_kitchen_status_index` (`restaurant_order_id`,`kitchen_status`),
  KEY `restaurant_order_items_product_id_index` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_51
        );
        DB::statement(<<<'SQL_52'
CREATE TABLE IF NOT EXISTS `restaurant_orders` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `order_no` varchar(80) NOT NULL,
  `restaurant_table_id` bigint(20) UNSIGNED DEFAULT NULL,
  `waiter_id` bigint(20) UNSIGNED DEFAULT NULL,
  `customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `order_type` enum('dine_in','takeaway','delivery') NOT NULL DEFAULT 'dine_in',
  `status` enum('running','sent_to_kitchen','preparing','ready','served','paid','cancelled') NOT NULL DEFAULT 'running',
  `kitchen_status` enum('pending','sent','preparing','ready','served') NOT NULL DEFAULT 'pending',
  `customer_name` varchar(180) DEFAULT NULL,
  `customer_phone` varchar(60) DEFAULT NULL,
  `delivery_address` text DEFAULT NULL,
  `subtotal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `service_charge` decimal(14,2) NOT NULL DEFAULT 0.00,
  `vat` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `due_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `payment_method` varchar(80) DEFAULT NULL,
  `payment_reference` varchar(160) DEFAULT NULL,
  `point_redeemed` decimal(14,3) NOT NULL DEFAULT 0.000,
  `point_discount_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `point_exchange_rate` decimal(14,6) NOT NULL DEFAULT 100.000000,
  `point_earned` decimal(14,3) NOT NULL DEFAULT 0.000,
  `points_awarded_at` timestamp NULL DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `note` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `restaurant_orders_order_no_unique` (`order_no`),
  KEY `restaurant_orders_restaurant_table_id_foreign` (`restaurant_table_id`),
  KEY `restaurant_orders_waiter_id_foreign` (`waiter_id`),
  KEY `restaurant_orders_customer_id_foreign` (`customer_id`),
  KEY `restaurant_orders_created_by_foreign` (`created_by`),
  KEY `restaurant_orders_status_kitchen_status_index` (`status`,`kitchen_status`),
  KEY `restaurant_orders_order_type_created_at_index` (`order_type`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_52
        );
        DB::statement(<<<'SQL_53'
CREATE TABLE IF NOT EXISTS `restaurant_settings` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(200) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `mobile` varchar(40) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_53
        );
        DB::statement(<<<'SQL_54'
CREATE TABLE IF NOT EXISTS `restaurant_tables` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(80) NOT NULL,
  `floor` varchar(80) DEFAULT NULL,
  `seats` int(10) UNSIGNED NOT NULL DEFAULT 2,
  `status` enum('available','occupied','reserved','cleaning','inactive') NOT NULL DEFAULT 'available',
  `running_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `note` varchar(255) DEFAULT NULL,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `restaurant_tables_name_floor_unique` (`name`,`floor`),
  KEY `restaurant_tables_status_floor_index` (`status`,`floor`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_54
        );
        DB::statement(<<<'SQL_55'
CREATE TABLE IF NOT EXISTS `role_user` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `role_user_role_id_user_id_unique` (`role_id`,`user_id`),
  KEY `role_user_user_id_foreign` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_55
        );
        DB::statement(<<<'SQL_56'
CREATE TABLE IF NOT EXISTS `role_vendor_user` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` bigint(20) UNSIGNED NOT NULL,
  `vendor_user_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `role_vendor_user_role_id_vendor_user_id_unique` (`role_id`,`vendor_user_id`),
  KEY `role_vendor_user_vendor_user_id_foreign` (`vendor_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_56
        );
        DB::statement(<<<'SQL_57'
CREATE TABLE IF NOT EXISTS `roles` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `key` varchar(120) NOT NULL,
  `guard_name` varchar(40) NOT NULL DEFAULT 'web',
  `scope` enum('admin','store','vendor','supplier','reseller') NOT NULL DEFAULT 'store',
  `store_id` bigint(20) UNSIGNED DEFAULT NULL,
  `vendor_id` bigint(20) UNSIGNED DEFAULT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_key_unique` (`key`),
  KEY `roles_guard_name_index` (`guard_name`),
  KEY `roles_scope_index` (`scope`),
  KEY `roles_store_id_index` (`store_id`),
  KEY `roles_vendor_id_index` (`vendor_id`),
  KEY `roles_is_active_index` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_57
        );
        DB::statement(<<<'SQL_58'
CREATE TABLE IF NOT EXISTS `salary_payment_items` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `salary_payment_id` bigint(20) UNSIGNED NOT NULL,
  `salary_sheet_item_id` bigint(20) UNSIGNED NOT NULL,
  `staff_id` bigint(20) UNSIGNED NOT NULL,
  `amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `salary_payment_items_staff_id_foreign` (`staff_id`),
  KEY `salary_payment_items_salary_payment_id_staff_id_index` (`salary_payment_id`,`staff_id`),
  KEY `salary_payment_items_salary_sheet_item_id_index` (`salary_sheet_item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_58
        );
        DB::statement(<<<'SQL_59'
CREATE TABLE IF NOT EXISTS `salary_payments` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `payment_no` varchar(30) NOT NULL,
  `salary_sheet_id` bigint(20) UNSIGNED NOT NULL,
  `payment_date` date NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `total_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `remark` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `salary_payments_payment_no_unique` (`payment_no`),
  KEY `salary_payments_created_by_foreign` (`created_by`),
  KEY `salary_payments_salary_sheet_id_payment_date_index` (`salary_sheet_id`,`payment_date`),
  KEY `salary_payments_account_id_index` (`account_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_59
        );
        DB::statement(<<<'SQL_60'
CREATE TABLE IF NOT EXISTS `salary_sheet_items` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `salary_sheet_id` bigint(20) UNSIGNED NOT NULL,
  `staff_id` bigint(20) UNSIGNED NOT NULL,
  `basic_salary` decimal(14,2) NOT NULL DEFAULT 0.00,
  `bonus` decimal(14,2) NOT NULL DEFAULT 0.00,
  `deduction` decimal(14,2) NOT NULL DEFAULT 0.00,
  `adjustment` decimal(14,2) NOT NULL DEFAULT 0.00,
  `gross_salary` decimal(14,2) NOT NULL DEFAULT 0.00,
  `advance_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `due_salary` decimal(14,2) NOT NULL DEFAULT 0.00,
  `signature` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `salary_sheet_items_salary_sheet_id_staff_id_unique` (`salary_sheet_id`,`staff_id`),
  KEY `salary_sheet_items_staff_id_index` (`staff_id`),
  KEY `salary_sheet_items_salary_sheet_id_staff_id_index` (`salary_sheet_id`,`staff_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_60
        );
        DB::statement(<<<'SQL_61'
CREATE TABLE IF NOT EXISTS `salary_sheets` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `sheet_date` date NOT NULL,
  `salary_month` varchar(7) NOT NULL,
  `remark` varchar(255) DEFAULT NULL,
  `total_basic` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_bonus` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_deduction` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_adjustment` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_gross` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_advance` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_payment` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_due` decimal(14,2) NOT NULL DEFAULT 0.00,
  `is_closed` tinyint(1) NOT NULL DEFAULT 0,
  `closed_at` datetime DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `salary_sheets_store_month_unique` (`store_id`,`salary_month`),
  KEY `salary_sheets_sheet_date_index` (`sheet_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_61
        );
        DB::statement(<<<'SQL_62'
CREATE TABLE IF NOT EXISTS `sale_items` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `product_bundle_id` bigint(20) UNSIGNED DEFAULT NULL,
  `bundle_group_uuid` varchar(80) DEFAULT NULL,
  `is_bundle_component` tinyint(1) NOT NULL DEFAULT 0,
  `bundle_name` varchar(200) DEFAULT NULL,
  `bundle_qty` decimal(12,3) DEFAULT NULL,
  `product_unit_id` bigint(20) UNSIGNED DEFAULT NULL,
  `variant_id` bigint(20) UNSIGNED DEFAULT NULL,
  `product_name` varchar(200) DEFAULT NULL,
  `sku` varchar(60) DEFAULT NULL,
  `barcode` varchar(80) DEFAULT NULL,
  `product_code` varchar(80) DEFAULT NULL,
  `qty` decimal(14,3) NOT NULL DEFAULT 0.000,
  `returned_qty` decimal(14,3) NOT NULL DEFAULT 0.000,
  `qty_base` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `returned_qty_base` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `unit_price` decimal(14,2) NOT NULL DEFAULT 0.00,
  `unit_price_base` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `is_price_override` tinyint(1) NOT NULL DEFAULT 0,
  `price_reason` varchar(120) DEFAULT NULL,
  `discount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `discount_type` enum('fixed','percent') NOT NULL DEFAULT 'fixed',
  `discount_percent` decimal(8,2) NOT NULL DEFAULT 0.00,
  `vat` decimal(14,2) NOT NULL DEFAULT 0.00,
  `vat_type` enum('fixed','percent') NOT NULL DEFAULT 'fixed',
  `vat_percent` decimal(8,2) NOT NULL DEFAULT 0.00,
  `line_subtotal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `buy_price` decimal(14,2) NOT NULL DEFAULT 0.00,
  `buy_price_base` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `buy_total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `profit` decimal(14,2) NOT NULL DEFAULT 0.00,
  `profit_percent` decimal(8,2) NOT NULL DEFAULT 0.00,
  `stock_before` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `stock_after` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `coin_per_unit` decimal(14,3) NOT NULL DEFAULT 0.000,
  `earned_point` decimal(14,3) NOT NULL DEFAULT 0.000,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sale_items_product_unit_id_foreign` (`product_unit_id`),
  KEY `sale_items_sale_id_index` (`sale_id`),
  KEY `sale_items_product_id_index` (`product_id`),
  KEY `sale_items_barcode_index` (`barcode`),
  KEY `sale_items_sku_index` (`sku`),
  KEY `sale_items_variant_id_index` (`variant_id`),
  KEY `sale_items_product_bundle_id_index` (`product_bundle_id`),
  KEY `sale_items_bundle_group_uuid_index` (`bundle_group_uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_62
        );
        DB::statement(<<<'SQL_63'
CREATE TABLE IF NOT EXISTS `sale_payments` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `payment_method_id` bigint(20) UNSIGNED DEFAULT NULL,
  `account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `reference` varchar(120) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sale_payments_sale_id_index` (`sale_id`),
  KEY `sale_payments_payment_method_id_index` (`payment_method_id`),
  KEY `sale_payments_account_id_foreign` (`account_id`),
  KEY `sale_payments_payment_method_id_account_id_index` (`payment_method_id`,`account_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_63
        );
        DB::statement(<<<'SQL_64'
CREATE TABLE IF NOT EXISTS `sale_return_items` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `sale_return_id` bigint(20) UNSIGNED NOT NULL,
  `sale_item_id` bigint(20) UNSIGNED DEFAULT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `qty` decimal(14,3) NOT NULL DEFAULT 0.000,
  `unit_price` decimal(14,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `buy_price` decimal(14,2) NOT NULL DEFAULT 0.00,
  `buy_total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `note` varchar(180) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sale_return_items_sale_item_id_foreign` (`sale_item_id`),
  KEY `sale_return_items_product_id_foreign` (`product_id`),
  KEY `sale_return_items_sale_return_id_product_id_index` (`sale_return_id`,`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_64
        );
        DB::statement(<<<'SQL_65'
CREATE TABLE IF NOT EXISTS `sale_return_payments` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `sale_return_id` bigint(20) UNSIGNED NOT NULL,
  `payment_method_id` bigint(20) UNSIGNED NOT NULL,
  `amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `reference` varchar(120) DEFAULT NULL,
  `account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `transaction_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sale_return_payments_payment_method_id_foreign` (`payment_method_id`),
  KEY `sale_return_payments_sale_return_id_payment_method_id_index` (`sale_return_id`,`payment_method_id`),
  KEY `sale_return_payments_account_id_transaction_id_index` (`account_id`,`transaction_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_65
        );
        DB::statement(<<<'SQL_66'
CREATE TABLE IF NOT EXISTS `sale_returns` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `return_no` varchar(60) NOT NULL,
  `return_date` date NOT NULL,
  `return_time` time DEFAULT NULL,
  `returned_at` datetime DEFAULT NULL,
  `sale_id` bigint(20) UNSIGNED DEFAULT NULL,
  `customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `pos_register_id` bigint(20) UNSIGNED DEFAULT NULL,
  `pos_register_session_id` bigint(20) UNSIGNED DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `mode` enum('refund','exchange','adjustment') NOT NULL DEFAULT 'refund',
  `subtotal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `vat` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `refund_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `adjustment_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `exchange_sale_total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `exchange_sale_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reason` varchar(120) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `status` enum('draft','confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sale_returns_return_no_unique` (`return_no`),
  KEY `sale_returns_sale_id_foreign` (`sale_id`),
  KEY `sale_returns_customer_id_foreign` (`customer_id`),
  KEY `sale_returns_pos_register_id_foreign` (`pos_register_id`),
  KEY `sale_returns_pos_register_session_id_foreign` (`pos_register_session_id`),
  KEY `sale_returns_user_id_foreign` (`user_id`),
  KEY `sale_returns_exchange_sale_id_foreign` (`exchange_sale_id`),
  KEY `sale_returns_return_date_sale_id_index` (`return_date`,`sale_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_66
        );
        DB::statement(<<<'SQL_67'
CREATE TABLE IF NOT EXISTS `sales` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `invoice_no` varchar(60) NOT NULL,
  `sale_date` date NOT NULL,
  `sale_time` time DEFAULT NULL,
  `sold_at` datetime DEFAULT NULL,
  `is_pos` tinyint(1) NOT NULL DEFAULT 1,
  `customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `delivery_man_id` bigint(20) UNSIGNED DEFAULT NULL,
  `payment_type` enum('cash','credit','mixed') NOT NULL DEFAULT 'cash',
  `pos_register_id` bigint(20) UNSIGNED DEFAULT NULL,
  `pos_register_session_id` bigint(20) UNSIGNED DEFAULT NULL,
  `pos_session_id` bigint(20) UNSIGNED DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `subtotal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `discount_type` enum('fixed','percent') NOT NULL DEFAULT 'fixed',
  `discount_percent` decimal(8,2) NOT NULL DEFAULT 0.00,
  `vat` decimal(14,2) NOT NULL DEFAULT 0.00,
  `vat_type` enum('fixed','percent') NOT NULL DEFAULT 'fixed',
  `vat_percent` decimal(8,2) NOT NULL DEFAULT 0.00,
  `rounding` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `due_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `change_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `point_earned` decimal(14,3) NOT NULL DEFAULT 0.000,
  `point_redeemed` decimal(14,3) NOT NULL DEFAULT 0.000,
  `point_discount_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `point_exchange_rate` decimal(14,6) NOT NULL DEFAULT 100.000000,
  `point_minimum_redeem` decimal(14,3) NOT NULL DEFAULT 1000.000,
  `points_awarded_at` timestamp NULL DEFAULT NULL,
  `is_hold` tinyint(1) NOT NULL DEFAULT 0,
  `hold_no` varchar(80) DEFAULT NULL,
  `is_printed` tinyint(1) NOT NULL DEFAULT 0,
  `print_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `status` enum('draft','confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
  `remark` varchar(255) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `reference_no` varchar(120) DEFAULT NULL,
  `source` varchar(30) DEFAULT NULL,
  `device_name` varchar(120) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sales_invoice_no_unique` (`invoice_no`),
  KEY `sales_customer_id_foreign` (`customer_id`),
  KEY `sales_sale_date_index` (`sale_date`),
  KEY `sales_user_id_sale_date_index` (`user_id`,`sale_date`),
  KEY `sales_payment_type_status_index` (`payment_type`,`status`),
  KEY `sales_is_hold_hold_no_index` (`is_hold`,`hold_no`),
  KEY `sales_pos_register_id_index` (`pos_register_id`),
  KEY `sales_pos_session_id_index` (`pos_session_id`),
  KEY `sales_pos_register_session_id_index` (`pos_register_session_id`),
  KEY `sales_delivery_man_id_foreign` (`delivery_man_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_67
        );
        DB::statement(<<<'SQL_68'
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_68
        );
        DB::statement(<<<'SQL_69'
CREATE TABLE IF NOT EXISTS `staff_advances` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `staff_id` bigint(20) UNSIGNED NOT NULL,
  `salary_month` varchar(7) NOT NULL,
  `advance_date` date NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `note` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `staff_advances_staff_id_foreign` (`staff_id`),
  KEY `staff_advances_salary_month_staff_id_index` (`salary_month`,`staff_id`),
  KEY `staff_advances_advance_date_index` (`advance_date`),
  KEY `staff_advances_account_id_index` (`account_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_69
        );
        DB::statement(<<<'SQL_70'
CREATE TABLE IF NOT EXISTS `stock_adjustment_items` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `stock_adjustment_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `product_unit_id` bigint(20) UNSIGNED DEFAULT NULL,
  `direction` enum('in','out') NOT NULL,
  `qty` decimal(18,6) NOT NULL,
  `qty_base` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `amount` decimal(18,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(18,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stock_adjustment_items_stock_adjustment_id_foreign` (`stock_adjustment_id`),
  KEY `stock_adjustment_items_product_unit_id_foreign` (`product_unit_id`),
  KEY `stock_adjustment_items_product_id_product_unit_id_index` (`product_id`,`product_unit_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_70
        );
        DB::statement(<<<'SQL_71'
CREATE TABLE IF NOT EXISTS `stock_adjustments` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `adjustment_no` varchar(30) NOT NULL,
  `adjustment_date` date NOT NULL,
  `type` varchar(50) NOT NULL,
  `note` text DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `total_in_qty` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `total_out_qty` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `total_amount` decimal(18,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `stock_adjustments_adjustment_no_unique` (`adjustment_no`),
  KEY `stock_adjustments_user_id_foreign` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_71
        );
        DB::statement(<<<'SQL_72'
CREATE TABLE IF NOT EXISTS `stock_movements` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED DEFAULT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `variant_id` bigint(20) UNSIGNED DEFAULT NULL,
  `product_variant_id` bigint(20) UNSIGNED DEFAULT NULL,
  `date` date NOT NULL,
  `product_unit_id` bigint(20) UNSIGNED DEFAULT NULL,
  `type` enum('in','out') NOT NULL,
  `movement_type` varchar(40) DEFAULT NULL,
  `quantity` decimal(14,3) NOT NULL,
  `signed_qty` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `cost` decimal(18,6) DEFAULT NULL,
  `reference_type` varchar(120) DEFAULT NULL,
  `reference_id` bigint(20) UNSIGNED DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `source` varchar(30) DEFAULT NULL,
  `source_id` bigint(20) UNSIGNED DEFAULT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stock_movements_product_id_type_index` (`product_id`,`type`),
  KEY `stock_movements_source_source_id_index` (`source`,`source_id`),
  KEY `stock_movements_date_index` (`date`),
  KEY `stock_movements_type_index` (`type`),
  KEY `stock_movements_source_index` (`source`),
  KEY `stock_movements_source_id_index` (`source_id`),
  KEY `stock_movements_warehouse_id_index` (`warehouse_id`),
  KEY `stock_movements_product_variant_id_index` (`product_variant_id`),
  KEY `stock_movements_movement_type_index` (`movement_type`),
  KEY `stock_movements_reference_type_index` (`reference_type`),
  KEY `stock_movements_reference_id_index` (`reference_id`),
  KEY `stock_movements_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_72
        );
        DB::statement(<<<'SQL_73'
CREATE TABLE IF NOT EXISTS `stock_transfer_items` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `stock_transfer_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `product_variant_id` bigint(20) UNSIGNED DEFAULT NULL,
  `unit_id` bigint(20) UNSIGNED DEFAULT NULL,
  `qty` decimal(18,6) NOT NULL,
  `cost` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `line_total` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stock_transfer_items_stock_transfer_id_foreign` (`stock_transfer_id`),
  KEY `stock_transfer_items_product_variant_id_foreign` (`product_variant_id`),
  KEY `stock_transfer_items_product_id_product_variant_id_index` (`product_id`,`product_variant_id`),
  KEY `stock_transfer_items_unit_id_index` (`unit_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_73
        );
        DB::statement(<<<'SQL_74'
CREATE TABLE IF NOT EXISTS `stock_transfers` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED DEFAULT NULL,
  `vendor_id` bigint(20) UNSIGNED DEFAULT NULL,
  `transfer_no` varchar(60) NOT NULL,
  `from_warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `to_warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `to_store_id` bigint(20) UNSIGNED DEFAULT NULL,
  `transfer_type` varchar(40) NOT NULL DEFAULT 'warehouse_to_warehouse',
  `from_location_type` varchar(30) NOT NULL DEFAULT 'warehouse',
  `to_location_type` varchar(30) NOT NULL DEFAULT 'warehouse',
  `transfer_date` date DEFAULT NULL,
  `status` enum('pending','approved','shipped','received','cancelled') NOT NULL DEFAULT 'pending',
  `total_qty` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `total_amount` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `requested_by` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `shipped_by` bigint(20) UNSIGNED DEFAULT NULL,
  `received_by` bigint(20) UNSIGNED DEFAULT NULL,
  `requested_at` timestamp NULL DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `shipped_at` timestamp NULL DEFAULT NULL,
  `received_at` timestamp NULL DEFAULT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `stock_transfers_transfer_no_unique` (`transfer_no`),
  KEY `stock_transfers_to_warehouse_id_foreign` (`to_warehouse_id`),
  KEY `transfer_route_status_idx` (`from_warehouse_id`,`to_warehouse_id`,`status`),
  KEY `stock_transfers_status_index` (`status`),
  KEY `stock_transfers_requested_by_index` (`requested_by`),
  KEY `stock_transfers_approved_by_index` (`approved_by`),
  KEY `stock_transfers_shipped_by_index` (`shipped_by`),
  KEY `stock_transfers_received_by_index` (`received_by`),
  KEY `stock_transfers_store_id_index` (`store_id`),
  KEY `stock_transfers_vendor_id_index` (`vendor_id`),
  KEY `stock_transfers_to_store_id_index` (`to_store_id`),
  KEY `stock_transfers_transfer_type_index` (`transfer_type`),
  KEY `stock_transfers_to_location_type_index` (`to_location_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_74
        );
        DB::statement(<<<'SQL_75'
CREATE TABLE IF NOT EXISTS `supplier_payments` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `payment_no` varchar(80) NOT NULL,
  `payment_date` date NOT NULL,
  `supplier_id` bigint(20) UNSIGNED NOT NULL,
  `amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `payment_method_id` bigint(20) UNSIGNED DEFAULT NULL,
  `account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reference` varchar(120) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `supplier_payments_payment_no_unique` (`payment_no`),
  KEY `supplier_payments_supplier_id_payment_date_index` (`supplier_id`,`payment_date`),
  KEY `supplier_payments_account_id_foreign` (`account_id`),
  KEY `supplier_payments_payment_method_id_account_id_index` (`payment_method_id`,`account_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_75
        );
        DB::statement(<<<'SQL_76'
CREATE TABLE IF NOT EXISTS `supplier_profiles` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `supplier_id` bigint(20) UNSIGNED DEFAULT NULL,
  `vendor_id` bigint(20) UNSIGNED DEFAULT NULL,
  `company_name` varchar(180) NOT NULL,
  `brand_name` varchar(180) DEFAULT NULL,
  `authorized_person` varchar(180) DEFAULT NULL,
  `trade_license` varchar(160) DEFAULT NULL,
  `tin` varchar(160) DEFAULT NULL,
  `bin` varchar(160) DEFAULT NULL,
  `documents` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`documents`)),
  `kyc_status` enum('pending','submitted','approved','rejected') NOT NULL DEFAULT 'pending',
  `kyc_note` text DEFAULT NULL,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `supplier_profiles_user_id_index` (`user_id`),
  KEY `supplier_profiles_supplier_id_index` (`supplier_id`),
  KEY `supplier_profiles_vendor_id_index` (`vendor_id`),
  KEY `supplier_profiles_kyc_status_index` (`kyc_status`),
  KEY `supplier_profiles_approved_by_index` (`approved_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_76
        );
        DB::statement(<<<'SQL_77'
CREATE TABLE IF NOT EXISTS `vehicles` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `code` varchar(60) DEFAULT NULL,
  `type` enum('bike','cycle','car','van','truck','other') NOT NULL DEFAULT 'bike',
  `brand` varchar(120) DEFAULT NULL,
  `model` varchar(120) DEFAULT NULL,
  `color` varchar(80) DEFAULT NULL,
  `registration_no` varchar(120) DEFAULT NULL,
  `license_plate` varchar(120) DEFAULT NULL,
  `chassis_no` varchar(120) DEFAULT NULL,
  `engine_no` varchar(120) DEFAULT NULL,
  `fuel_type` enum('petrol','diesel','cng','electric','hybrid','none','other') NOT NULL DEFAULT 'petrol',
  `ownership_type` enum('own','rented','leased','other') NOT NULL DEFAULT 'own',
  `capacity_kg` decimal(10,2) NOT NULL DEFAULT 0.00,
  `max_orders` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `purchase_date` date DEFAULT NULL,
  `insurance_expire_date` date DEFAULT NULL,
  `fitness_expire_date` date DEFAULT NULL,
  `tax_token_expire_date` date DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `document_path` varchar(255) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `vehicles_code_unique` (`code`),
  UNIQUE KEY `vehicles_registration_no_unique` (`registration_no`),
  UNIQUE KEY `vehicles_license_plate_unique` (`license_plate`),
  KEY `vehicles_type_is_active_index` (`type`,`is_active`),
  KEY `vehicles_name_index` (`name`),
  KEY `vehicles_type_index` (`type`),
  KEY `vehicles_is_active_index` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_77
        );
        DB::statement(<<<'SQL_78'
CREATE TABLE IF NOT EXISTS `vendor_users` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `vendor_id` bigint(20) UNSIGNED NOT NULL,
  `store_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(180) NOT NULL,
  `phone` varchar(60) DEFAULT NULL,
  `email` varchar(160) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(100) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `role_id` bigint(20) UNSIGNED DEFAULT NULL,
  `designation` varchar(120) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `vendor_users_email_unique` (`email`),
  UNIQUE KEY `vendor_users_vendor_id_phone_unique` (`vendor_id`,`phone`),
  KEY `vendor_users_role_id_foreign` (`role_id`),
  KEY `vendor_users_vendor_id_index` (`vendor_id`),
  KEY `vendor_users_store_id_index` (`store_id`),
  KEY `vendor_users_phone_index` (`phone`),
  KEY `vendor_users_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_78
        );
        DB::statement(<<<'SQL_79'
CREATE TABLE IF NOT EXISTS `warehouse_stocks` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `product_variant_id` bigint(20) UNSIGNED DEFAULT NULL,
  `qty` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `reserved_qty` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `available_qty` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `avg_cost` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `reorder_point` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `reorder_qty` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `last_movement_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `warehouse_product_variant_unique` (`warehouse_id`,`product_id`,`product_variant_id`),
  KEY `warehouse_stocks_product_variant_id_foreign` (`product_variant_id`),
  KEY `warehouse_stocks_warehouse_id_product_id_index` (`warehouse_id`,`product_id`),
  KEY `warehouse_stocks_product_id_product_variant_id_index` (`product_id`,`product_variant_id`),
  KEY `warehouse_stocks_qty_reorder_point_index` (`qty`,`reorder_point`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_79
        );
        DB::statement(<<<'SQL_80'
CREATE TABLE IF NOT EXISTS `warehouses` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED DEFAULT NULL,
  `vendor_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(160) NOT NULL,
  `code` varchar(80) DEFAULT NULL,
  `type` enum('main','branch','vendor','3pl') NOT NULL DEFAULT 'main',
  `country` varchar(100) DEFAULT NULL,
  `country_code` varchar(3) DEFAULT NULL,
  `currency` varchar(80) DEFAULT NULL,
  `currency_code` varchar(3) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `contact_person` varchar(160) DEFAULT NULL,
  `phone` varchar(60) DEFAULT NULL,
  `email` varchar(160) DEFAULT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `warehouses_code_unique` (`code`),
  KEY `warehouses_store_id_type_is_active_index` (`store_id`,`type`,`is_active`),
  KEY `warehouses_store_id_index` (`store_id`),
  KEY `warehouses_vendor_id_index` (`vendor_id`),
  KEY `warehouses_type_index` (`type`),
  KEY `warehouses_country_code_index` (`country_code`),
  KEY `warehouses_currency_code_index` (`currency_code`),
  KEY `warehouses_is_default_index` (`is_default`),
  KEY `warehouses_is_active_index` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_80
        );
        DB::statement(<<<'SQL_81'
CREATE TABLE IF NOT EXISTS `store_purchases` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `po_number` varchar(80) NOT NULL,
  `purchase_date` date NOT NULL,
  `supplier_id` bigint(20) UNSIGNED NOT NULL,
  `status` enum('draft','ordered','received','cancelled') NOT NULL DEFAULT 'draft',
  `subtotal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `discount_type` enum('fixed','percent') NOT NULL DEFAULT 'fixed',
  `discount_percent` decimal(8,2) NOT NULL DEFAULT 0.00,
  `vat` decimal(14,2) NOT NULL DEFAULT 0.00,
  `vat_type` enum('fixed','percent') NOT NULL DEFAULT 'fixed',
  `vat_percent` decimal(8,2) NOT NULL DEFAULT 0.00,
  `shipping_cost` decimal(14,2) NOT NULL DEFAULT 0.00,
  `other_cost` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `received_at` datetime DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `warehouse_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `purchases_po_number_unique` (`po_number`),
  KEY `purchases_user_id_foreign` (`user_id`),
  KEY `purchases_supplier_id_purchase_date_index` (`supplier_id`,`purchase_date`),
  KEY `purchases_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_81
        );
        DB::statement(<<<'SQL_82'
CREATE TABLE IF NOT EXISTS `store_account_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `dc` enum('debit','credit') NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `type` enum('sale','sale_return','supplier_payment','customer_payment','expense','staff_salary','staff_advance','transfer','cash_withdraw','cash_deposit','income','other') NOT NULL DEFAULT 'other',
  `reference_no` varchar(80) DEFAULT NULL,
  `reference_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reference_table` varchar(80) DEFAULT NULL,
  `tx_date` date NOT NULL,
  `remark` varchar(255) DEFAULT NULL,
  `group_uuid` char(36) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `account_transactions_created_by_foreign` (`created_by`),
  KEY `account_transactions_account_id_tx_date_index` (`account_id`,`tx_date`),
  KEY `account_transactions_type_reference_id_index` (`type`,`reference_id`),
  KEY `account_transactions_reference_no_index` (`reference_no`),
  KEY `account_transactions_group_uuid_index` (`group_uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL_82
        );

        if (Schema::hasTable('expenses') && !Schema::hasColumn('expenses', 'expense_type_id')) {
            DB::statement('ALTER TABLE `expenses` ADD COLUMN `expense_type_id` bigint(20) UNSIGNED DEFAULT NULL');
        }
        if (Schema::hasTable('expenses') && !Schema::hasColumn('expenses', 'expense_date')) {
            DB::statement('ALTER TABLE `expenses` ADD COLUMN `expense_date` date DEFAULT NULL');
        }
        if (Schema::hasTable('expenses') && !Schema::hasColumn('expenses', 'account_id')) {
            DB::statement('ALTER TABLE `expenses` ADD COLUMN `account_id` bigint(20) UNSIGNED DEFAULT NULL');
        }
        if (Schema::hasTable('expenses') && !Schema::hasColumn('expenses', 'paid_to')) {
            DB::statement('ALTER TABLE `expenses` ADD COLUMN `paid_to` varchar(120) DEFAULT NULL');
        }
        if (Schema::hasTable('expenses') && !Schema::hasColumn('expenses', 'payment_method')) {
            DB::statement('ALTER TABLE `expenses` ADD COLUMN `payment_method` enum(\'cash\',\'bank_transfer\',\'check\',\'credit_card\',\'mobile_banking\',\'wallet\',\'other\') NOT NULL DEFAULT \'cash\'');
        }
        if (Schema::hasTable('expenses') && !Schema::hasColumn('expenses', 'transaction_no')) {
            DB::statement('ALTER TABLE `expenses` ADD COLUMN `transaction_no` varchar(120) DEFAULT NULL');
        }
        if (Schema::hasTable('expenses') && !Schema::hasColumn('expenses', 'receipt_path')) {
            DB::statement('ALTER TABLE `expenses` ADD COLUMN `receipt_path` varchar(255) DEFAULT NULL');
        }
        if (Schema::hasTable('expenses') && !Schema::hasColumn('expenses', 'group_uuid')) {
            DB::statement('ALTER TABLE `expenses` ADD COLUMN `group_uuid` char(36) DEFAULT NULL');
        }
        if (Schema::hasTable('expenses') && !Schema::hasColumn('expenses', 'reference_no')) {
            DB::statement('ALTER TABLE `expenses` ADD COLUMN `reference_no` varchar(60) DEFAULT NULL');
        }
        if (Schema::hasTable('expenses') && !Schema::hasColumn('expenses', 'is_active')) {
            DB::statement('ALTER TABLE `expenses` ADD COLUMN `is_active` tinyint(1) NOT NULL DEFAULT 1');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'product_code')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `product_code` varchar(50) DEFAULT NULL');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'sku')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `sku` varchar(60) DEFAULT NULL');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'barcode')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `barcode` varchar(100) DEFAULT NULL');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'buy_price')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `buy_price` decimal(12,2) NOT NULL DEFAULT 0.00');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'is_taxable')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `is_taxable` tinyint(1) NOT NULL DEFAULT 1');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'batch_no')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `batch_no` varchar(50) DEFAULT NULL');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'manufactured_at')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `manufactured_at` date DEFAULT NULL');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'expiry_date')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `expiry_date` date DEFAULT NULL');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'medicin_form_id')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `medicin_form_id` bigint(20) UNSIGNED DEFAULT NULL');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'generic_id')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `generic_id` bigint(20) UNSIGNED DEFAULT NULL');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'min_stock')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `min_stock` decimal(12,3) NOT NULL DEFAULT 0.000');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'track_stock')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `track_stock` tinyint(1) NOT NULL DEFAULT 1');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'cost_price')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `cost_price` decimal(18,2) NOT NULL DEFAULT 0.00');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'retail_price')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `retail_price` decimal(18,2) NOT NULL DEFAULT 0.00');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'pro_user_price')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `pro_user_price` decimal(18,2) NOT NULL DEFAULT 0.00');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'reseller_price')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `reseller_price` decimal(18,2) NOT NULL DEFAULT 0.00');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'b2b_price')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `b2b_price` decimal(18,2) NOT NULL DEFAULT 0.00');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'noyyamulyo_price')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `noyyamulyo_price` decimal(18,2) NOT NULL DEFAULT 0.00');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'buyer_earning_point')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `buyer_earning_point` int(10) UNSIGNED NOT NULL DEFAULT 0');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'display_point')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `display_point` int(10) UNSIGNED NOT NULL DEFAULT 0');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'pro_upgrade_point')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `pro_upgrade_point` int(10) UNSIGNED NOT NULL DEFAULT 0');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'affiliate_commission')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `affiliate_commission` decimal(18,2) NOT NULL DEFAULT 0.00');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'affiliate_commission_type')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `affiliate_commission_type` enum(\'percent\',\'fixed\') NOT NULL DEFAULT \'percent\'');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'coupon_allowed')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `coupon_allowed` tinyint(1) NOT NULL DEFAULT 1');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'boosting_points')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `boosting_points` int(10) UNSIGNED NOT NULL DEFAULT 0');
        }
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'reorder_point')) {
            DB::statement('ALTER TABLE `items` ADD COLUMN `reorder_point` decimal(18,6) NOT NULL DEFAULT 0.000000');
        }
        if (Schema::hasTable('store_configs') && !Schema::hasColumn('store_configs', 'default_point_applicable')) {
            DB::statement('ALTER TABLE `store_configs` ADD COLUMN `default_point_applicable` tinyint(1) NOT NULL DEFAULT 0');
        }
        if (Schema::hasTable('store_configs') && !Schema::hasColumn('store_configs', 'point_per_currency')) {
            DB::statement('ALTER TABLE `store_configs` ADD COLUMN `point_per_currency` decimal(14,3) NOT NULL DEFAULT 1.000');
        }
        if (Schema::hasTable('store_configs') && !Schema::hasColumn('store_configs', 'courier_point_applicable')) {
            DB::statement('ALTER TABLE `store_configs` ADD COLUMN `courier_point_applicable` tinyint(1) NOT NULL DEFAULT 0');
        }
        if (Schema::hasTable('store_configs') && !Schema::hasColumn('store_configs', 'courier_point_per_currency')) {
            DB::statement('ALTER TABLE `store_configs` ADD COLUMN `courier_point_per_currency` decimal(14,3) NOT NULL DEFAULT 1.000');
        }
        if (Schema::hasTable('stores') && !Schema::hasColumn('stores', 'store_category')) {
            DB::statement('ALTER TABLE `stores` ADD COLUMN `store_category` varchar(50) DEFAULT NULL');
        }
        if (Schema::hasTable('suppliers') && !Schema::hasColumn('suppliers', 'store_id')) {
            DB::statement('ALTER TABLE `suppliers` ADD COLUMN `store_id` bigint(20) UNSIGNED NULL');
        }
        if (Schema::hasTable('suppliers') && !Schema::hasColumn('suppliers', 'code')) {
            DB::statement('ALTER TABLE `suppliers` ADD COLUMN `code` varchar(60) NULL');
        }
        if (Schema::hasTable('suppliers') && !Schema::hasColumn('suppliers', 'opening_balance')) {
            DB::statement('ALTER TABLE `suppliers` ADD COLUMN `opening_balance` decimal(14,2) NOT NULL DEFAULT 0.00');
        }
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'name')) {
            DB::statement('ALTER TABLE `users` ADD COLUMN `name` varchar(200) DEFAULT NULL');
        }
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'code')) {
            DB::statement('ALTER TABLE `users` ADD COLUMN `code` varchar(60) DEFAULT NULL');
        }
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'store_id')) {
            DB::statement('ALTER TABLE `users` ADD COLUMN `store_id` bigint(20) UNSIGNED DEFAULT NULL');
        }
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'address')) {
            DB::statement('ALTER TABLE `users` ADD COLUMN `address` text DEFAULT NULL');
        }
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'area')) {
            DB::statement('ALTER TABLE `users` ADD COLUMN `area` varchar(100) DEFAULT NULL');
        }
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'type')) {
            DB::statement('ALTER TABLE `users` ADD COLUMN `type` enum(\'sender\',\'receiver\',\'both\') NOT NULL DEFAULT \'both\'');
        }
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'is_default')) {
            DB::statement('ALTER TABLE `users` ADD COLUMN `is_default` tinyint(1) NOT NULL DEFAULT 0');
        }
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'opening_balance')) {
            DB::statement('ALTER TABLE `users` ADD COLUMN `opening_balance` decimal(14,2) NOT NULL DEFAULT 0.00');
        }
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'address_type')) {
            DB::statement('ALTER TABLE `users` ADD COLUMN `address_type` varchar(100) DEFAULT NULL');
        }
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'contact_person_name')) {
            DB::statement('ALTER TABLE `users` ADD COLUMN `contact_person_name` varchar(100) DEFAULT NULL');
        }
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'contact_person_number')) {
            DB::statement('ALTER TABLE `users` ADD COLUMN `contact_person_number` varchar(20) DEFAULT NULL');
        }
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'city')) {
            DB::statement('ALTER TABLE `users` ADD COLUMN `city` varchar(100) DEFAULT NULL');
        }
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'country_code')) {
            DB::statement('ALTER TABLE `users` ADD COLUMN `country_code` varchar(3) DEFAULT NULL');
        }
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'latitude')) {
            DB::statement('ALTER TABLE `users` ADD COLUMN `latitude` varchar(255) DEFAULT NULL');
        }
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'longitude')) {
            DB::statement('ALTER TABLE `users` ADD COLUMN `longitude` varchar(255) DEFAULT NULL');
        }
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'floor')) {
            DB::statement('ALTER TABLE `users` ADD COLUMN `floor` varchar(255) DEFAULT NULL');
        }
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'road')) {
            DB::statement('ALTER TABLE `users` ADD COLUMN `road` varchar(255) DEFAULT NULL');
        }
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'house')) {
            DB::statement('ALTER TABLE `users` ADD COLUMN `house` varchar(255) DEFAULT NULL');
        }
        if (Schema::hasTable('vendor_employees') && !Schema::hasColumn('vendor_employees', 'employee_code')) {
            DB::statement('ALTER TABLE `vendor_employees` ADD COLUMN `employee_code` varchar(30) NULL');
        }
        if (Schema::hasTable('vendor_employees') && !Schema::hasColumn('vendor_employees', 'designation_id')) {
            DB::statement('ALTER TABLE `vendor_employees` ADD COLUMN `designation_id` bigint(20) UNSIGNED NULL');
        }
        if (Schema::hasTable('vendor_employees') && !Schema::hasColumn('vendor_employees', 'monthly_salary')) {
            DB::statement('ALTER TABLE `vendor_employees` ADD COLUMN `monthly_salary` decimal(14,2) NOT NULL DEFAULT 0.00');
        }
        if (Schema::hasTable('vendor_employees') && !Schema::hasColumn('vendor_employees', 'address')) {
            DB::statement('ALTER TABLE `vendor_employees` ADD COLUMN `address` text DEFAULT NULL');
        }
        if (Schema::hasTable('vendor_employees') && !Schema::hasColumn('vendor_employees', 'joining_date')) {
            DB::statement('ALTER TABLE `vendor_employees` ADD COLUMN `joining_date` date DEFAULT NULL');
        }
        if (Schema::hasTable('vendor_employees') && !Schema::hasColumn('vendor_employees', 'photo_path')) {
            DB::statement('ALTER TABLE `vendor_employees` ADD COLUMN `photo_path` varchar(255) DEFAULT NULL');
        }
        if (Schema::hasTable('vendor_employees') && !Schema::hasColumn('vendor_employees', 'staff_status')) {
            DB::statement('ALTER TABLE `vendor_employees` ADD COLUMN `staff_status` enum(\'active\',\'inactive\',\'on_leave\') NOT NULL DEFAULT \'active\'');
        }

        // AleefMart uses vendor_employees for authenticated employees, while
        // Store ERP also uses it for non-login HR/payroll records. Nullable
        // login fields preserve existing employees and allow payroll-only staff.
        if (Schema::hasTable('vendor_employees')) {
            DB::statement('ALTER TABLE `vendor_employees` MODIFY `email` varchar(120) NULL');
            DB::statement('ALTER TABLE `vendor_employees` MODIFY `password` varchar(255) NULL');
            DB::statement('ALTER TABLE `vendor_employees` MODIFY `employee_role_id` bigint(20) UNSIGNED NULL');
        }

        // Add/update the three requested AleefMart modules without replacing
        // existing thumbnails, icons, counters or historical timestamps.
        if (Schema::hasTable('modules')) {
            foreach ([
                ['module_name' => 'PHARMACY', 'module_type' => 'pharmacy', 'description' => 'Pharmacy inventory and medicine POS'],
                ['module_name' => 'RESTAURANT', 'module_type' => 'restaurant', 'description' => 'Restaurant POS, tables and kitchen operations'],
                ['module_name' => 'COURIER SERVICE', 'module_type' => 'courier', 'description' => 'Courier booking, cargo, delivery and tracking'],
            ] as $module) {
                $existing = DB::table('modules')->where('module_type', $module['module_type'])->first();

                if ($existing) {
                    DB::table('modules')->where('id', $existing->id)->update([
                        'module_name' => $module['module_name'],
                        'status' => 1,
                        'description' => $module['description'],
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('modules')->insert([
                        'module_name' => $module['module_name'],
                        'module_type' => $module['module_type'],
                        'status' => 1,
                        'stores_count' => 0,
                        'description' => $module['description'],
                        'theme_id' => 1,
                        'all_zone_service' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        // Seed operational reference values needed by the imported panels.
        if (Schema::hasTable('medicin_forms')) {
            foreach ([
                ['name' => 'Tablet', 'short_name' => 'Tab'],
                ['name' => 'Capsule', 'short_name' => 'Cap'],
                ['name' => 'Syrup', 'short_name' => 'Syp'],
                ['name' => 'Injection', 'short_name' => 'Inj'],
                ['name' => 'Cream', 'short_name' => 'Crm'],
                ['name' => 'Ointment', 'short_name' => 'Oint'],
                ['name' => 'Drops', 'short_name' => 'Drop'],
                ['name' => 'Inhaler', 'short_name' => 'Inh'],
            ] as $form) {
                DB::table('medicin_forms')->updateOrInsert(
                    ['store_id' => 0, 'name' => $form['name']],
                    $form + ['store_id' => 0, 'status' => 'active', 'updated_at' => now(), 'created_at' => now()]
                );
            }
        }

        if (Schema::hasTable('payment_methods')) {
            foreach ([
                ['name' => 'Cash', 'code' => 'cash', 'type' => 'cash'],
                ['name' => 'Card', 'code' => 'card', 'type' => 'card'],
                ['name' => 'Mobile Banking', 'code' => 'mobile', 'type' => 'mobile'],
                ['name' => 'Bank Transfer', 'code' => 'bank', 'type' => 'bank'],
            ] as $method) {
                DB::table('payment_methods')->updateOrInsert(
                    ['code' => $method['code']],
                    $method + ['is_active' => 1, 'updated_at' => now(), 'created_at' => now()]
                );
            }
        }

        // Reuse AleefMart's existing generic names when available.
        if (Schema::hasTable('generics') && Schema::hasTable('generic_names')) {
            DB::statement("INSERT IGNORE INTO generics (store_id, name, slug, status, created_at, updated_at)
                SELECT DISTINCT 0,
                    TRIM(generic_names.generic_name),
                    LOWER(REPLACE(REPLACE(TRIM(generic_names.generic_name), ' ', '-'), '/', '-')),
                    'active', NOW(), NOW()
                FROM generic_names
                WHERE generic_names.generic_name IS NOT NULL
                  AND TRIM(generic_names.generic_name) <> ''
                  AND NOT EXISTS (SELECT 1 FROM generics WHERE generics.name = TRIM(generic_names.generic_name))");
        }

        // Make all historical AleefMart products immediately usable in the Store ERP.
        if (Schema::hasTable('items')) {
            DB::statement("UPDATE items
                LEFT JOIN stores ON stores.id = items.store_id
                SET items.retail_price = COALESCE(items.retail_price, items.price),
                    items.currency_code = COALESCE(NULLIF(items.currency_code, ''), NULLIF(stores.currency_code, ''), 'BDT'),
                    items.product_code = COALESCE(NULLIF(items.product_code, ''), CONCAT('ALF-', items.id)),
                    items.sku = COALESCE(NULLIF(items.sku, ''), CONCAT('ALF-SKU-', items.id)),
                    items.track_stock = COALESCE(items.track_stock, 1)");
        }

        if (Schema::hasTable('stores')) {
            DB::statement("UPDATE stores SET currency_code = COALESCE(NULLIF(currency_code, ''), 'BDT')");
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'name')) {
            DB::statement("UPDATE users SET name = COALESCE(NULLIF(name, ''), TRIM(CONCAT(COALESCE(f_name,''), ' ', COALESCE(l_name,''))))");
        }

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        // Intentionally non-destructive. This migration can run against an
        // existing production AleefMart database and uses CREATE IF NOT EXISTS;
        // therefore it cannot safely know which tables predated the upgrade.
        // Restore a database backup for a full rollback.
    }
};
