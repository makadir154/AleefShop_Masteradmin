<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->mergeDuplicateModules();
        $this->ensureCanonicalModules();
        $this->reconcileStores();
        $this->initializeStoreInfrastructure();
        $this->initializeAccounting();
        $this->initializeRbac();
        $this->reconcileProductPricingAndInventory();
        $this->reconcileRestaurantData();
        $this->clearSensitiveTransientData();
    }

    private function mergeDuplicateModules(): void
    {
        if (! Schema::hasTable('modules')) {
            return;
        }

        $duplicateTypes = DB::table('modules')
            ->select('module_type')
            ->whereNotNull('module_type')
            ->groupBy('module_type')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('module_type');

        foreach ($duplicateTypes as $type) {
            $ids = DB::table('modules')
                ->where('module_type', $type)
                ->orderBy('id')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->values();

            $canonicalId = $ids->shift();
            if (! $canonicalId || $ids->isEmpty()) {
                continue;
            }

            if (Schema::hasTable('module_zone')) {
                foreach ($ids as $duplicateId) {
                    DB::statement(
                        'DELETE duplicate_row FROM `module_zone` duplicate_row INNER JOIN `module_zone` canonical_row ON canonical_row.`module_id` = ? AND canonical_row.`zone_id` = duplicate_row.`zone_id` WHERE duplicate_row.`module_id` = ?',
                        [$canonicalId, $duplicateId]
                    );
                }
            }

            $references = DB::table('information_schema.columns')
                ->where('table_schema', DB::connection()->getDatabaseName())
                ->where('column_name', 'module_id')
                ->where('table_name', '<>', 'modules')
                ->pluck('table_name');

            foreach ($references as $table) {
                DB::table($table)->whereIn('module_id', $ids->all())->update(['module_id' => $canonicalId]);
            }

            DB::table('modules')->whereIn('id', $ids->all())->delete();
        }

        if (! $this->indexExists('modules', 'modules_module_type_unique')) {
            DB::statement('ALTER TABLE `modules` ADD UNIQUE `modules_module_type_unique` (`module_type`)');
        }
    }

    private function ensureCanonicalModules(): void
    {
        if (! Schema::hasTable('modules')) {
            return;
        }

        $modules = [
            'grocery' => 'Grocery',
            'food' => 'Food',
            'pharmacy' => 'Pharmacy',
            'parcel' => 'Parcel',
            'ecommerce' => 'Ecommerce',
            'courier' => 'Courier',
            'b2b' => 'B2B Market',
            'restaurant' => 'Restaurant',
        ];

        foreach ($modules as $type => $name) {
            $this->upsert(
                'modules',
                ['module_type' => $type],
                [
                    'module_name' => $name,
                    'status' => 1,
                ]
            );
        }
    }

    private function reconcileStores(): void
    {
        if (! Schema::hasTable('stores')) {
            return;
        }

        if (Schema::hasTable('modules') && Schema::hasColumn('stores', 'store_category')) {
            DB::statement(<<<'SQL'
                UPDATE stores s
                INNER JOIN modules m ON m.id = s.module_id
                SET s.store_category = m.module_type
                WHERE s.store_category IS NULL OR s.store_category = '' OR s.store_category <> m.module_type
            SQL);
        }

        if (Schema::hasTable('modules') && Schema::hasColumn('modules', 'stores_count')) {
            DB::statement('UPDATE `modules` m SET m.`stores_count` = (SELECT COUNT(*) FROM `stores` s WHERE s.`module_id` = m.`id`)');
        }

        if (Schema::hasTable('store_configs')) {
            if (Schema::hasColumn('store_configs', 'allow_negative_point_balance')) {
                DB::statement('ALTER TABLE `store_configs` MODIFY `allow_negative_point_balance` TINYINT(1) NOT NULL DEFAULT 0 COMMENT \'Explicit opt-in for negative reward balances.\'');
                DB::table('store_configs')->where('allow_negative_point_balance', 1)->update(['allow_negative_point_balance' => 0]);
            }

            foreach (DB::table('stores')->orderBy('id')->pluck('id') as $storeId) {
                $this->upsert(
                    'store_configs',
                    ['store_id' => $storeId],
                    ['allow_negative_point_balance' => 0]
                );
            }
        }

        if (Schema::hasTable('store_schedule')) {
            foreach (DB::table('stores')->orderBy('id')->pluck('id') as $storeId) {
                for ($day = 0; $day <= 6; $day++) {
                    $this->upsert(
                        'store_schedule',
                        ['store_id' => $storeId, 'day' => $day],
                        [
                            'opening_time' => '00:00:00',
                            'closing_time' => '23:59:59',
                        ]
                    );
                }
            }
        }

        $this->fillNotificationSettings();
    }

    private function initializeStoreInfrastructure(): void
    {
        if (! Schema::hasTable('stores')) {
            return;
        }

        foreach (DB::table('stores')->orderBy('id')->get() as $store) {
            $moduleType = Schema::hasTable('modules')
                ? DB::table('modules')->where('id', $store->module_id)->value('module_type')
                : null;

            if (Schema::hasTable('warehouses')) {
                $warehouse = DB::table('warehouses')
                    ->where('store_id', $store->id)
                    ->orderByDesc('is_default')
                    ->orderBy('id')
                    ->first();

                if (! $warehouse) {
                    $warehouseId = DB::table('warehouses')->insertGetId([
                        'store_id' => $store->id,
                        'vendor_id' => $store->vendor_id,
                        'name' => $store->name . ' Main Warehouse',
                        'code' => 'MAIN-S' . str_pad((string) $store->id, 6, '0', STR_PAD_LEFT),
                        'type' => 'main',
                        'country_code' => $store->country_code,
                        'currency_code' => $store->currency_code,
                        'address' => $store->address,
                        'phone' => $store->phone,
                        'email' => $store->email,
                        'is_default' => 1,
                        'is_active' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    $warehouseId = $warehouse->id;
                    DB::table('warehouses')->where('store_id', $store->id)->update(['is_default' => 0]);
                    DB::table('warehouses')->where('id', $warehouseId)->update([
                        'is_default' => 1,
                        'country_code' => $store->country_code,
                        'currency_code' => $store->currency_code,
                        'updated_at' => now(),
                    ]);
                }
            }

            if (Schema::hasTable('store_invoice_sequences')) {
                $channels = ['POS', 'SV'];
                $channels[] = match ($moduleType) {
                    'ecommerce' => 'EO',
                    'restaurant' => 'RO',
                    'courier', 'parcel' => 'CR',
                    'b2b' => 'B2B',
                    default => 'SO',
                };

                foreach (array_unique($channels) as $channel) {
                    $this->upsert(
                        'store_invoice_sequences',
                        ['store_id' => $store->id, 'channel' => $channel, 'year' => (int) date('Y')],
                        []
                    );
                }
            }

            if (Schema::hasTable('restaurant_settings') && ($moduleType ?? null) === 'restaurant') {
                $this->upsert(
                    'restaurant_settings',
                    ['store_id' => $store->id],
                    [
                        'name' => $store->name,
                        'address' => $store->address,
                        'mobile' => $store->phone,
                        'email' => $store->email,
                        'logo_path' => $store->logo,
                    ]
                );
            }
        }
    }

    private function initializeAccounting(): void
    {
        if (! Schema::hasTable('stores') || ! Schema::hasTable('accounts')) {
            return;
        }

        $cashMethodId = $this->ensurePaymentMethod('cash', 'Cash', 'cash');
        $bankMethodId = $this->ensurePaymentMethod('bank', 'Bank', 'bank');
        $this->ensurePaymentMethod('card', 'Card', 'card');
        $this->ensurePaymentMethod('mobile', 'Mobile Banking', 'mobile');
        $this->ensurePaymentMethod('cheque', 'Cheque', 'other');

        $chart = [
            ['1000', 'Cash', 'cash', $cashMethodId],
            ['1010', 'Bank', 'bank', $bankMethodId],
            ['1100', 'Accounts Receivable', 'asset', null],
            ['1200', 'Inventory', 'asset', null],
            ['2000', 'Accounts Payable', 'liability', null],
            ['2100', 'VAT Payable', 'liability', null],
            ['2200', 'Customer Advance', 'liability', null],
            ['3000', 'Owner Equity', 'equity', null],
            ['4000', 'Sales Revenue', 'income', null],
            ['5000', 'Cost of Goods Sold', 'expense', null],
            ['5100', 'Operating Expense', 'expense', null],
        ];

        $settings = [
            'default_cash_account' => '1000',
            'default_bank_account' => '1010',
            'accounts_receivable' => '1100',
            'inventory_asset' => '1200',
            'accounts_payable' => '2000',
            'vat_payable' => '2100',
            'customer_advance' => '2200',
            'owner_equity' => '3000',
            'sales_revenue' => '4000',
            'cost_of_goods_sold' => '5000',
            'operating_expense' => '5100',
        ];

        foreach (DB::table('stores')->orderBy('id')->pluck('id') as $storeId) {
            foreach ($chart as [$code, $name, $type, $paymentMethodId]) {
                $this->upsert(
                    'accounts',
                    ['store_id' => $storeId, 'code' => $code],
                    [
                        'payment_method_id' => $paymentMethodId,
                        'name' => $name,
                        'type' => $type,
                        'is_active' => 1,
                        'status' => 'active',
                        'is_system' => 1,
                        'allow_posting' => 1,
                    ]
                );
            }

            if (! Schema::hasTable('store_accounting_settings')) {
                continue;
            }
            foreach ($settings as $key => $code) {
                $accountId = DB::table('accounts')->where('store_id', $storeId)->where('code', $code)->value('id');
                $this->upsert(
                    'store_accounting_settings',
                    ['store_id' => $storeId, 'key' => $key],
                    ['account_id' => $accountId]
                );
            }
        }
    }

    private function initializeRbac(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions') || ! Schema::hasTable('permission_role')) {
            return;
        }

        $permissions = [
            'dashboard.view', 'products.view', 'products.manage', 'inventory.view', 'inventory.manage',
            'sales.view', 'sales.manage', 'orders.view', 'orders.manage', 'purchases.view', 'purchases.manage',
            'accounting.view', 'accounting.manage', 'reports.view', 'customers.view', 'customers.manage',
            'staff.view', 'staff.manage', 'settings.view', 'settings.manage',
        ];

        foreach ($permissions as $key) {
            [$group, $action] = explode('.', $key, 2);
            $this->upsert(
                'permissions',
                ['key' => $key],
                [
                    'group' => $group,
                    'name' => ucfirst($group) . ' ' . ucfirst($action),
                ]
            );
        }

        foreach (DB::table('stores')->orderBy('id')->pluck('id') as $storeId) {
            $this->upsert(
                'roles',
                ['store_id' => $storeId, 'key' => 'store_owner'],
                [
                    'name' => 'Store Owner',
                    'guard_name' => 'web',
                    'scope' => 'store',
                    'is_system' => 1,
                    'is_active' => 1,
                ]
            );
            $roleId = DB::table('roles')->where('store_id', $storeId)->where('key', 'store_owner')->value('id');
            foreach (DB::table('permissions')->pluck('id') as $permissionId) {
                $this->upsert(
                    'permission_role',
                    ['permission_id' => $permissionId, 'role_id' => $roleId],
                    []
                );
            }
        }
    }

    private function reconcileProductPricingAndInventory(): void
    {
        if (! Schema::hasTable('items')) {
            return;
        }

        DB::statement(<<<'SQL'
            UPDATE items
            SET retail_price = CASE WHEN retail_price <= 0 THEN price ELSE retail_price END,
                cost_price = CASE WHEN cost_price <= 0 THEN COALESCE(NULLIF(buy_price, 0), NULLIF(retail_price, 0), price) ELSE cost_price END,
                buy_price = CASE WHEN buy_price <= 0 THEN COALESCE(NULLIF(cost_price, 0), NULLIF(retail_price, 0), price) ELSE buy_price END,
                pro_user_price = CASE WHEN pro_user_price <= 0 THEN COALESCE(NULLIF(retail_price, 0), price) ELSE pro_user_price END,
                reseller_price = CASE WHEN reseller_price <= 0 THEN COALESCE(NULLIF(retail_price, 0), price) ELSE reseller_price END,
                b2b_price = CASE WHEN b2b_price <= 0 THEN COALESCE(NULLIF(retail_price, 0), price) ELSE b2b_price END,
                noyyamulyo_price = CASE WHEN noyyamulyo_price <= 0 THEN COALESCE(NULLIF(retail_price, 0), price) ELSE noyyamulyo_price END
        SQL);

        if (Schema::hasTable('product_price_tiers')) {
            foreach ([
                'retail' => 'retail_price',
                'pro_user' => 'pro_user_price',
                'reseller' => 'reseller_price',
                'b2b' => 'b2b_price',
                'noyyamulyo' => 'noyyamulyo_price',
            ] as $priceType => $column) {
                DB::statement(<<<SQL
                    INSERT INTO product_price_tiers
                        (product_id, product_variant_id, warehouse_id, variation_type, price_type, min_qty, max_qty, price, cost_price, is_active, created_at, updated_at)
                    SELECT i.id, NULL, NULL, NULL, '{$priceType}', 1, NULL, i.{$column}, i.cost_price, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
                    FROM items i
                    WHERE i.{$column} > 0
                      AND NOT EXISTS (
                        SELECT 1 FROM product_price_tiers p
                        WHERE p.product_id = i.id AND p.product_variant_id IS NULL
                          AND p.warehouse_id IS NULL AND p.variation_type IS NULL
                          AND p.price_type = '{$priceType}' AND p.min_qty = 1
                      )
                SQL);
            }
        }

        if (! Schema::hasTable('warehouses') || ! Schema::hasTable('warehouse_stocks')) {
            return;
        }

        DB::statement(<<<'SQL'
            INSERT INTO warehouse_stocks
                (warehouse_id, product_id, product_variant_id, qty, reserved_qty, available_qty, avg_cost, reorder_point, reorder_qty, created_at, updated_at)
            SELECT w.id, i.id, NULL, i.stock, 0, i.stock, COALESCE(NULLIF(i.cost_price, 0), i.buy_price), i.reorder_point, 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
            FROM items i
            INNER JOIN warehouses w ON w.store_id = i.store_id AND w.is_default = 1
            WHERE NOT EXISTS (SELECT 1 FROM warehouse_stocks ws WHERE ws.product_id = i.id)
        SQL);

        DB::statement('UPDATE `warehouse_stocks` SET `available_qty` = `qty` - `reserved_qty`');
        DB::statement('UPDATE `items` i SET i.`stock` = COALESCE((SELECT SUM(ws.`qty`) FROM `warehouse_stocks` ws WHERE ws.`product_id` = i.`id`), i.`stock`)');
    }

    private function reconcileRestaurantData(): void
    {
        if (Schema::hasTable('restaurant_menus') && Schema::hasTable('restaurant_menu_variations')) {
            DB::statement(<<<'SQL'
                UPDATE restaurant_menus m
                SET m.base_price = COALESCE(
                    (SELECT v.price FROM restaurant_menu_variations v WHERE v.restaurant_menu_id = m.id AND v.status = 1 ORDER BY v.is_default DESC, v.sort_order, v.id LIMIT 1),
                    m.base_price
                )
                WHERE m.base_price <= 0
            SQL);
        }

        if (Schema::hasTable('restaurant_orders')) {
            DB::table('restaurant_orders')->where('status', 'paid')->where('kitchen_status', '<>', 'served')->update([
                'kitchen_status' => 'served',
                'updated_at' => now(),
            ]);
        }

        if (Schema::hasTable('restaurant_order_items') && Schema::hasTable('restaurant_orders')) {
            DB::statement("UPDATE `restaurant_order_items` i INNER JOIN `restaurant_orders` o ON o.`id` = i.`restaurant_order_id` SET i.`kitchen_status` = 'served', i.`updated_at` = CURRENT_TIMESTAMP WHERE o.`status` = 'paid' AND i.`kitchen_status` <> 'served'");
        }

        if (Schema::hasTable('restaurant_menu_recipes') && Schema::hasTable('restaurant_order_items') && Schema::hasTable('restaurant_orders')) {
            DB::statement(<<<'SQL'
                UPDATE restaurant_orders o
                SET o.stock_posted_at = NULL,
                    o.updated_at = CURRENT_TIMESTAMP
                WHERE o.stock_posted_at IS NOT NULL
                  AND EXISTS (
                    SELECT 1 FROM restaurant_order_items oi
                    WHERE oi.restaurant_order_id = o.id
                      AND oi.send_to_kitchen = 1
                      AND NOT EXISTS (
                        SELECT 1 FROM restaurant_menu_recipes r
                        WHERE r.restaurant_menu_id = oi.restaurant_menu_id
                          AND (r.restaurant_menu_variation_id IS NULL OR r.restaurant_menu_variation_id = oi.restaurant_menu_variation_id)
                      )
                  )
            SQL);
        }
    }

    private function clearSensitiveTransientData(): void
    {
        if (Schema::hasTable('cache')) {
            DB::table('cache')->delete();
        }
        if (Schema::hasTable('password_resets')) {
            DB::table('password_resets')->delete();
        }
        if (Schema::hasTable('oauth_access_tokens')) {
            DB::table('oauth_access_tokens')->update(['revoked' => 1, 'updated_at' => now()]);
        }
    }

    private function fillNotificationSettings(): void
    {
        if (! Schema::hasTable('store_notification_settings') || ! Schema::hasColumn('store_notification_settings', 'key')) {
            return;
        }

        DB::statement(<<<'SQL'
            INSERT INTO store_notification_settings
                (title, sub_title, `key`, store_id, mail_status, sms_status, push_notification_status, created_at, updated_at)
            SELECT template.title, template.sub_title, template.`key`, stores.id,
                   template.mail_status, template.sms_status, template.push_notification_status,
                   CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
            FROM stores
            CROSS JOIN (
                SELECT MAX(title) AS title, MAX(sub_title) AS sub_title, `key`,
                       MAX(mail_status) AS mail_status, MAX(sms_status) AS sms_status,
                       MAX(push_notification_status) AS push_notification_status
                FROM store_notification_settings
                WHERE `key` IS NOT NULL
                GROUP BY `key`
            ) template
            WHERE NOT EXISTS (
                SELECT 1 FROM store_notification_settings existing
                WHERE existing.store_id = stores.id AND existing.`key` = template.`key`
            )
        SQL);
    }

    private function ensurePaymentMethod(string $code, string $name, string $type): ?int
    {
        if (! Schema::hasTable('payment_methods')) {
            return null;
        }
        $this->upsert(
            'payment_methods',
            ['store_id' => 0, 'code' => $code],
            [
                'name' => $name,
                'type' => $type,
                'is_active' => 1,
            ]
        );

        return (int) DB::table('payment_methods')->where('store_id', 0)->where('code', $code)->value('id');
    }

    private function indexExists(string $table, string $name): bool
    {
        return DB::table('information_schema.statistics')
            ->where('table_schema', DB::connection()->getDatabaseName())
            ->where('table_name', $table)
            ->where('index_name', $name)
            ->exists();
    }

    private function upsert(string $table, array $where, array $values): void
    {
        $query = DB::table($table);
        foreach ($where as $column => $value) {
            $query->where($column, $value);
        }

        if ($query->exists()) {
            $query->update(array_merge($values, ['updated_at' => now()]));

            return;
        }

        DB::table($table)->insert(array_merge($where, $values, [
            'created_at' => now(),
            'updated_at' => now(),
        ]));
    }

    public function down(): void
    {
        // Non-destructive: this migration merges duplicate module identities and
        // initializes records that may receive live transactions immediately.
    }
};
