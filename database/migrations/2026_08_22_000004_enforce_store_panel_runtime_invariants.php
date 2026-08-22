<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $this->reconcileAliasColumns();
        $this->addCompositeTenantKeys();
        $this->createAliasSyncTriggers();
        $this->createTenantGuardTriggers();
        $this->createLedgerProjectionTriggers();
        $this->createInventoryProjectionTriggers();
    }

    private function reconcileAliasColumns(): void
    {
        if (Schema::hasTable('sales')) {
            if (Schema::hasColumn('sales', 'ecommerce_order_id') && Schema::hasColumn('sales', 'online_order_id')) {
                DB::statement('UPDATE `sales` SET `ecommerce_order_id` = COALESCE(`ecommerce_order_id`, `online_order_id`), `online_order_id` = COALESCE(`online_order_id`, `ecommerce_order_id`)');
                $this->addCheck('sales', 'sales_online_order_alias_check', '(`ecommerce_order_id` IS NULL OR `online_order_id` IS NULL OR `ecommerce_order_id` = `online_order_id`)');
            }
            if (Schema::hasColumn('sales', 'pos_register_session_id') && Schema::hasColumn('sales', 'pos_session_id')) {
                DB::statement('UPDATE `sales` SET `pos_register_session_id` = COALESCE(`pos_register_session_id`, `pos_session_id`), `pos_session_id` = COALESCE(`pos_session_id`, `pos_register_session_id`)');
                $this->addCheck('sales', 'sales_pos_session_alias_check', '(`pos_register_session_id` IS NULL OR `pos_session_id` IS NULL OR `pos_register_session_id` = `pos_session_id`)');
            }
        }

        if (Schema::hasTable('stock_movements')
            && Schema::hasColumn('stock_movements', 'variant_id')
            && Schema::hasColumn('stock_movements', 'product_variant_id')) {
            DB::statement('UPDATE `stock_movements` SET `product_variant_id` = COALESCE(`product_variant_id`, `variant_id`), `variant_id` = COALESCE(`variant_id`, `product_variant_id`)');
            $this->addCheck('stock_movements', 'stock_movement_variant_alias_check', '(`variant_id` IS NULL OR `product_variant_id` IS NULL OR `variant_id` = `product_variant_id`)');
        }

        if (Schema::hasTable('ecommerce_orders') && Schema::hasTable('sales')) {
            DB::statement('UPDATE `ecommerce_orders` eo INNER JOIN `sales` s ON s.`ecommerce_order_id` = eo.`id` OR s.`online_order_id` = eo.`id` SET eo.`sale_id` = s.`id`, eo.`converted_at` = COALESCE(eo.`converted_at`, s.`created_at`) WHERE eo.`sale_id` IS NULL');
            if (! $this->indexExists('ecommerce_orders', 'ecommerce_orders_sale_id_unique')) {
                DB::statement('ALTER TABLE `ecommerce_orders` ADD UNIQUE `ecommerce_orders_sale_id_unique` (`sale_id`)');
            }
        }
    }

    private function addCompositeTenantKeys(): void
    {
        $this->addUnique('accounts', 'accounts_id_store_unique', ['id', 'store_id']);
        $this->addUnique('store_journals', 'store_journals_id_store_unique', ['id', 'store_id']);
        $this->addUnique('warehouses', 'warehouses_id_store_unique', ['id', 'store_id']);
        $this->addUnique('items', 'items_id_store_unique', ['id', 'store_id']);
        $this->addUnique('ecommerce_orders', 'ecommerce_orders_id_store_unique', ['id', 'store_id']);
        $this->addUnique('restaurant_orders', 'restaurant_orders_id_store_unique', ['id', 'store_id']);

        $this->addCompositeForeignKey('store_journal_entries', ['account_id', 'store_id'], 'accounts', ['id', 'store_id'], 'store_journal_entries_account_store_fk');
        $this->addCompositeForeignKey('store_journal_entries', ['journal_id', 'store_id'], 'store_journals', ['id', 'store_id'], 'store_journal_entries_journal_store_fk');
        $this->addCompositeForeignKey('store_account_transactions', ['account_id', 'store_id'], 'accounts', ['id', 'store_id'], 'store_account_transactions_account_store_fk');
        $this->addCompositeForeignKey('restaurant_orders', ['payment_account_id', 'store_id'], 'accounts', ['id', 'store_id'], 'restaurant_orders_payment_account_store_fk');
    }

    private function createAliasSyncTriggers(): void
    {
        if (Schema::hasTable('sales')) {
            $this->replaceTrigger('sales_alias_sync_insert', <<<'SQL'
                CREATE TRIGGER `sales_alias_sync_insert` BEFORE INSERT ON `sales` FOR EACH ROW
                BEGIN
                    SET NEW.`ecommerce_order_id` = COALESCE(NEW.`ecommerce_order_id`, NEW.`online_order_id`);
                    SET NEW.`online_order_id` = COALESCE(NEW.`online_order_id`, NEW.`ecommerce_order_id`);
                    SET NEW.`pos_register_session_id` = COALESCE(NEW.`pos_register_session_id`, NEW.`pos_session_id`);
                    SET NEW.`pos_session_id` = COALESCE(NEW.`pos_session_id`, NEW.`pos_register_session_id`);
                END
            SQL);
            $this->replaceTrigger('sales_alias_sync_update', <<<'SQL'
                CREATE TRIGGER `sales_alias_sync_update` BEFORE UPDATE ON `sales` FOR EACH ROW
                BEGIN
                    IF NOT (NEW.`ecommerce_order_id` <=> OLD.`ecommerce_order_id`) THEN
                        SET NEW.`online_order_id` = NEW.`ecommerce_order_id`;
                    ELSEIF NOT (NEW.`online_order_id` <=> OLD.`online_order_id`) THEN
                        SET NEW.`ecommerce_order_id` = NEW.`online_order_id`;
                    END IF;
                    IF NOT (NEW.`pos_register_session_id` <=> OLD.`pos_register_session_id`) THEN
                        SET NEW.`pos_session_id` = NEW.`pos_register_session_id`;
                    ELSEIF NOT (NEW.`pos_session_id` <=> OLD.`pos_session_id`) THEN
                        SET NEW.`pos_register_session_id` = NEW.`pos_session_id`;
                    END IF;
                END
            SQL);
        }

        if (Schema::hasTable('stock_movements')) {
            $this->replaceTrigger('stock_movement_alias_sync_insert', <<<'SQL'
                CREATE TRIGGER `stock_movement_alias_sync_insert` BEFORE INSERT ON `stock_movements` FOR EACH ROW
                BEGIN
                    SET NEW.`product_variant_id` = COALESCE(NEW.`product_variant_id`, NEW.`variant_id`);
                    SET NEW.`variant_id` = COALESCE(NEW.`variant_id`, NEW.`product_variant_id`);
                END
            SQL);
            $this->replaceTrigger('stock_movement_alias_sync_update', <<<'SQL'
                CREATE TRIGGER `stock_movement_alias_sync_update` BEFORE UPDATE ON `stock_movements` FOR EACH ROW
                BEGIN
                    IF NOT (NEW.`product_variant_id` <=> OLD.`product_variant_id`) THEN
                        SET NEW.`variant_id` = NEW.`product_variant_id`;
                    ELSEIF NOT (NEW.`variant_id` <=> OLD.`variant_id`) THEN
                        SET NEW.`product_variant_id` = NEW.`variant_id`;
                    END IF;
                END
            SQL);
        }

        if (Schema::hasTable('stores') && Schema::hasColumn('stores', 'commission')) {
            $this->replaceTrigger('stores_commission_alias_sync_insert', <<<'SQL'
                CREATE TRIGGER `stores_commission_alias_sync_insert` BEFORE INSERT ON `stores` FOR EACH ROW
                BEGIN
                    SET NEW.`commission` = COALESCE(NEW.`commission`, NEW.`comission`);
                    SET NEW.`comission` = COALESCE(NEW.`comission`, NEW.`commission`);
                    SET NEW.`store_commission_rate` = COALESCE(
                        NEW.`store_commission_rate`,
                        CASE WHEN NEW.`store_commision_rate` REGEXP '^-?[0-9]+([.][0-9]+)?$' THEN CAST(NEW.`store_commision_rate` AS DECIMAL(24,3)) ELSE NULL END
                    );
                    SET NEW.`store_commision_rate` = COALESCE(NEW.`store_commision_rate`, NEW.`store_commission_rate`);
                    SET NEW.`commission_type` = COALESCE(NEW.`commission_type`, NEW.`commison_type`);
                    SET NEW.`commison_type` = COALESCE(NEW.`commison_type`, NEW.`commission_type`);
                END
            SQL);
            $this->replaceTrigger('stores_commission_alias_sync_update', <<<'SQL'
                CREATE TRIGGER `stores_commission_alias_sync_update` BEFORE UPDATE ON `stores` FOR EACH ROW
                BEGIN
                    IF NOT (NEW.`commission` <=> OLD.`commission`) THEN
                        SET NEW.`comission` = NEW.`commission`;
                    ELSEIF NOT (NEW.`comission` <=> OLD.`comission`) THEN
                        SET NEW.`commission` = NEW.`comission`;
                    END IF;
                    IF NOT (NEW.`store_commission_rate` <=> OLD.`store_commission_rate`) THEN
                        SET NEW.`store_commision_rate` = NEW.`store_commission_rate`;
                    ELSEIF NOT (NEW.`store_commision_rate` <=> OLD.`store_commision_rate`) THEN
                        SET NEW.`store_commission_rate` = CASE WHEN NEW.`store_commision_rate` REGEXP '^-?[0-9]+([.][0-9]+)?$' THEN CAST(NEW.`store_commision_rate` AS DECIMAL(24,3)) ELSE NULL END;
                    END IF;
                    IF NOT (NEW.`commission_type` <=> OLD.`commission_type`) THEN
                        SET NEW.`commison_type` = NEW.`commission_type`;
                    ELSEIF NOT (NEW.`commison_type` <=> OLD.`commison_type`) THEN
                        SET NEW.`commission_type` = NEW.`commison_type`;
                    END IF;
                END
            SQL);
        }

        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'adjustment')) {
            $this->replaceTrigger('orders_adjustment_alias_sync_insert', <<<'SQL'
                CREATE TRIGGER `orders_adjustment_alias_sync_insert` BEFORE INSERT ON `orders` FOR EACH ROW
                BEGIN
                    IF NEW.`adjustment` <> 0 THEN
                        SET NEW.`adjusment` = NEW.`adjustment`;
                    ELSE
                        SET NEW.`adjustment` = NEW.`adjusment`;
                    END IF;
                END
            SQL);
            $this->replaceTrigger('orders_adjustment_alias_sync_update', <<<'SQL'
                CREATE TRIGGER `orders_adjustment_alias_sync_update` BEFORE UPDATE ON `orders` FOR EACH ROW
                BEGIN
                    IF NOT (NEW.`adjustment` <=> OLD.`adjustment`) THEN
                        SET NEW.`adjusment` = NEW.`adjustment`;
                    ELSEIF NOT (NEW.`adjusment` <=> OLD.`adjusment`) THEN
                        SET NEW.`adjustment` = NEW.`adjusment`;
                    END IF;
                END
            SQL);
        }

        if (Schema::hasTable('order_transactions') && Schema::hasColumn('order_transactions', 'delivery_fee_commission')) {
            $this->replaceTrigger('order_transactions_alias_sync_insert', <<<'SQL'
                CREATE TRIGGER `order_transactions_alias_sync_insert` BEFORE INSERT ON `order_transactions` FOR EACH ROW
                BEGIN
                    IF NEW.`delivery_fee_commission` <> 0 THEN
                        SET NEW.`delivery_fee_comission` = NEW.`delivery_fee_commission`;
                    ELSE
                        SET NEW.`delivery_fee_commission` = NEW.`delivery_fee_comission`;
                    END IF;
                    SET NEW.`parcel_category_id` = COALESCE(NEW.`parcel_category_id`, NEW.`parcel_catgory_id`);
                    SET NEW.`parcel_catgory_id` = COALESCE(NEW.`parcel_catgory_id`, NEW.`parcel_category_id`);
                END
            SQL);
            $this->replaceTrigger('order_transactions_alias_sync_update', <<<'SQL'
                CREATE TRIGGER `order_transactions_alias_sync_update` BEFORE UPDATE ON `order_transactions` FOR EACH ROW
                BEGIN
                    IF NOT (NEW.`delivery_fee_commission` <=> OLD.`delivery_fee_commission`) THEN
                        SET NEW.`delivery_fee_comission` = NEW.`delivery_fee_commission`;
                    ELSEIF NOT (NEW.`delivery_fee_comission` <=> OLD.`delivery_fee_comission`) THEN
                        SET NEW.`delivery_fee_commission` = NEW.`delivery_fee_comission`;
                    END IF;
                    IF NOT (NEW.`parcel_category_id` <=> OLD.`parcel_category_id`) THEN
                        SET NEW.`parcel_catgory_id` = NEW.`parcel_category_id`;
                    ELSEIF NOT (NEW.`parcel_catgory_id` <=> OLD.`parcel_catgory_id`) THEN
                        SET NEW.`parcel_category_id` = NEW.`parcel_catgory_id`;
                    END IF;
                END
            SQL);
        }
    }

    private function createTenantGuardTriggers(): void
    {
        if (Schema::hasTable('items') && Schema::hasTable('stores')) {
            $this->replaceTrigger('items_tenant_guard_insert', <<<'SQL'
                CREATE TRIGGER `items_tenant_guard_insert` BEFORE INSERT ON `items` FOR EACH ROW
                BEGIN
                    IF NOT EXISTS (SELECT 1 FROM `stores` s WHERE s.`id` = NEW.`store_id` AND s.`module_id` = NEW.`module_id`) THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Item store/module mismatch';
                    END IF;
                END
            SQL);
            $this->replaceTrigger('items_tenant_guard_update', <<<'SQL'
                CREATE TRIGGER `items_tenant_guard_update` BEFORE UPDATE ON `items` FOR EACH ROW
                BEGIN
                    IF NOT EXISTS (SELECT 1 FROM `stores` s WHERE s.`id` = NEW.`store_id` AND s.`module_id` = NEW.`module_id`) THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Item store/module mismatch';
                    END IF;
                END
            SQL);
        }

        if (Schema::hasTable('orders') && Schema::hasTable('stores')) {
            $this->replaceTrigger('orders_tenant_guard_insert', <<<'SQL'
                CREATE TRIGGER `orders_tenant_guard_insert` BEFORE INSERT ON `orders` FOR EACH ROW
                BEGIN
                    IF NEW.`store_id` IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `stores` s WHERE s.`id` = NEW.`store_id` AND s.`module_id` = NEW.`module_id`) THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Order store/module mismatch';
                    END IF;
                END
            SQL);
            $this->replaceTrigger('orders_tenant_guard_update', <<<'SQL'
                CREATE TRIGGER `orders_tenant_guard_update` BEFORE UPDATE ON `orders` FOR EACH ROW
                BEGIN
                    IF NEW.`store_id` IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `stores` s WHERE s.`id` = NEW.`store_id` AND s.`module_id` = NEW.`module_id`) THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Order store/module mismatch';
                    END IF;
                END
            SQL);
        }

        if (Schema::hasTable('warehouse_stocks') && Schema::hasTable('warehouses') && Schema::hasTable('items')) {
            $this->replaceTrigger('warehouse_stocks_tenant_guard_insert', <<<'SQL'
                CREATE TRIGGER `warehouse_stocks_tenant_guard_insert` BEFORE INSERT ON `warehouse_stocks` FOR EACH ROW
                BEGIN
                    IF NOT EXISTS (
                        SELECT 1 FROM `warehouses` w INNER JOIN `items` i ON i.`store_id` = w.`store_id`
                        WHERE w.`id` = NEW.`warehouse_id` AND i.`id` = NEW.`product_id`
                    ) THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Warehouse stock store/product mismatch';
                    END IF;
                END
            SQL);
            $this->replaceTrigger('warehouse_stocks_tenant_guard_update', <<<'SQL'
                CREATE TRIGGER `warehouse_stocks_tenant_guard_update` BEFORE UPDATE ON `warehouse_stocks` FOR EACH ROW
                BEGIN
                    IF NOT EXISTS (
                        SELECT 1 FROM `warehouses` w INNER JOIN `items` i ON i.`store_id` = w.`store_id`
                        WHERE w.`id` = NEW.`warehouse_id` AND i.`id` = NEW.`product_id`
                    ) THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Warehouse stock store/product mismatch';
                    END IF;
                END
            SQL);
        }
    }

    private function createLedgerProjectionTriggers(): void
    {
        if (! Schema::hasTable('store_journal_entries') || ! Schema::hasTable('store_journals') || ! Schema::hasTable('accounts')) {
            return;
        }

        $this->replaceTrigger('store_journal_entries_project_insert', <<<'SQL'
            CREATE TRIGGER `store_journal_entries_project_insert` AFTER INSERT ON `store_journal_entries` FOR EACH ROW
            BEGIN
                UPDATE `store_journals` j
                SET j.`total_debit` = (SELECT COALESCE(SUM(e.`debit`), 0) FROM `store_journal_entries` e WHERE e.`journal_id` = NEW.`journal_id`),
                    j.`total_credit` = (SELECT COALESCE(SUM(e.`credit`), 0) FROM `store_journal_entries` e WHERE e.`journal_id` = NEW.`journal_id`)
                WHERE j.`id` = NEW.`journal_id`;
                UPDATE `accounts` a
                SET a.`current_balance` = a.`journal_opening_balance` +
                    CASE WHEN a.`type` IN ('liability','equity','income','revenue')
                        THEN (SELECT COALESCE(SUM(e.`credit` - e.`debit`), 0) FROM `store_journal_entries` e INNER JOIN `store_journals` j ON j.`id` = e.`journal_id` WHERE e.`account_id` = NEW.`account_id` AND j.`status` = 'posted')
                        ELSE (SELECT COALESCE(SUM(e.`debit` - e.`credit`), 0) FROM `store_journal_entries` e INNER JOIN `store_journals` j ON j.`id` = e.`journal_id` WHERE e.`account_id` = NEW.`account_id` AND j.`status` = 'posted')
                    END
                WHERE a.`id` = NEW.`account_id`;
            END
        SQL);

        $this->replaceTrigger('store_journal_entries_project_update', <<<'SQL'
            CREATE TRIGGER `store_journal_entries_project_update` AFTER UPDATE ON `store_journal_entries` FOR EACH ROW
            BEGIN
                UPDATE `store_journals` j
                SET j.`total_debit` = (SELECT COALESCE(SUM(e.`debit`), 0) FROM `store_journal_entries` e WHERE e.`journal_id` = j.`id`),
                    j.`total_credit` = (SELECT COALESCE(SUM(e.`credit`), 0) FROM `store_journal_entries` e WHERE e.`journal_id` = j.`id`)
                WHERE j.`id` IN (OLD.`journal_id`, NEW.`journal_id`);
                UPDATE `accounts` a
                SET a.`current_balance` = a.`journal_opening_balance` +
                    CASE WHEN a.`type` IN ('liability','equity','income','revenue')
                        THEN (SELECT COALESCE(SUM(e.`credit` - e.`debit`), 0) FROM `store_journal_entries` e INNER JOIN `store_journals` j ON j.`id` = e.`journal_id` WHERE e.`account_id` = a.`id` AND j.`status` = 'posted')
                        ELSE (SELECT COALESCE(SUM(e.`debit` - e.`credit`), 0) FROM `store_journal_entries` e INNER JOIN `store_journals` j ON j.`id` = e.`journal_id` WHERE e.`account_id` = a.`id` AND j.`status` = 'posted')
                    END
                WHERE a.`id` IN (OLD.`account_id`, NEW.`account_id`);
            END
        SQL);

        $this->replaceTrigger('store_journal_entries_project_delete', <<<'SQL'
            CREATE TRIGGER `store_journal_entries_project_delete` AFTER DELETE ON `store_journal_entries` FOR EACH ROW
            BEGIN
                UPDATE `store_journals` j
                SET j.`total_debit` = (SELECT COALESCE(SUM(e.`debit`), 0) FROM `store_journal_entries` e WHERE e.`journal_id` = OLD.`journal_id`),
                    j.`total_credit` = (SELECT COALESCE(SUM(e.`credit`), 0) FROM `store_journal_entries` e WHERE e.`journal_id` = OLD.`journal_id`)
                WHERE j.`id` = OLD.`journal_id`;
                UPDATE `accounts` a
                SET a.`current_balance` = a.`journal_opening_balance` +
                    CASE WHEN a.`type` IN ('liability','equity','income','revenue')
                        THEN (SELECT COALESCE(SUM(e.`credit` - e.`debit`), 0) FROM `store_journal_entries` e INNER JOIN `store_journals` j ON j.`id` = e.`journal_id` WHERE e.`account_id` = OLD.`account_id` AND j.`status` = 'posted')
                        ELSE (SELECT COALESCE(SUM(e.`debit` - e.`credit`), 0) FROM `store_journal_entries` e INNER JOIN `store_journals` j ON j.`id` = e.`journal_id` WHERE e.`account_id` = OLD.`account_id` AND j.`status` = 'posted')
                    END
                WHERE a.`id` = OLD.`account_id`;
            END
        SQL);

        $this->replaceTrigger('store_journals_project_status_update', <<<'SQL'
            CREATE TRIGGER `store_journals_project_status_update` AFTER UPDATE ON `store_journals` FOR EACH ROW
            BEGIN
                IF OLD.`status` <> 'posted' AND NEW.`status` = 'posted' THEN
                    UPDATE `accounts` a
                    INNER JOIN (
                        SELECT `account_id`, SUM(`debit`) AS debit, SUM(`credit`) AS credit
                        FROM `store_journal_entries` WHERE `journal_id` = NEW.`id` GROUP BY `account_id`
                    ) affected ON affected.`account_id` = a.`id`
                    SET a.`current_balance` = a.`current_balance` +
                        CASE WHEN a.`type` IN ('liability','equity','income','revenue')
                            THEN affected.`credit` - affected.`debit`
                            ELSE affected.`debit` - affected.`credit`
                        END;
                END IF;
                IF OLD.`status` = 'posted' AND NEW.`status` <> 'posted' THEN
                    UPDATE `accounts` a
                    INNER JOIN (
                        SELECT `account_id`, SUM(`debit`) AS debit, SUM(`credit`) AS credit
                        FROM `store_journal_entries` WHERE `journal_id` = NEW.`id` GROUP BY `account_id`
                    ) affected ON affected.`account_id` = a.`id`
                    SET a.`current_balance` = a.`current_balance` -
                        CASE WHEN a.`type` IN ('liability','equity','income','revenue')
                            THEN affected.`credit` - affected.`debit`
                            ELSE affected.`debit` - affected.`credit`
                        END;
                END IF;
            END
        SQL);

        $this->replaceTrigger('store_journals_protect_posted_delete', <<<'SQL'
            CREATE TRIGGER `store_journals_protect_posted_delete` BEFORE DELETE ON `store_journals` FOR EACH ROW
            BEGIN
                IF OLD.`status` = 'posted' THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Posted journals cannot be deleted; create a reversing journal';
                END IF;
            END
        SQL);

        DB::statement(<<<'SQL'
            UPDATE store_journals j
            SET j.total_debit = (SELECT COALESCE(SUM(e.debit), 0) FROM store_journal_entries e WHERE e.journal_id = j.id),
                j.total_credit = (SELECT COALESCE(SUM(e.credit), 0) FROM store_journal_entries e WHERE e.journal_id = j.id)
        SQL);
        DB::statement(<<<'SQL'
            UPDATE accounts a
            SET a.current_balance = a.journal_opening_balance +
                CASE WHEN a.type IN ('liability','equity','income','revenue')
                    THEN (SELECT COALESCE(SUM(e.credit - e.debit), 0) FROM store_journal_entries e INNER JOIN store_journals j ON j.id = e.journal_id WHERE e.account_id = a.id AND j.status = 'posted')
                    ELSE (SELECT COALESCE(SUM(e.debit - e.credit), 0) FROM store_journal_entries e INNER JOIN store_journals j ON j.id = e.journal_id WHERE e.account_id = a.id AND j.status = 'posted')
                END
        SQL);
    }

    private function createInventoryProjectionTriggers(): void
    {
        if (! Schema::hasTable('warehouse_stocks') || ! Schema::hasTable('items')) {
            return;
        }

        $this->replaceTrigger('warehouse_stocks_project_insert', <<<'SQL'
            CREATE TRIGGER `warehouse_stocks_project_insert` AFTER INSERT ON `warehouse_stocks` FOR EACH ROW
            UPDATE `items` SET `stock` = (SELECT COALESCE(SUM(`qty`), 0) FROM `warehouse_stocks` WHERE `product_id` = NEW.`product_id`) WHERE `id` = NEW.`product_id`
        SQL);
        $this->replaceTrigger('warehouse_stocks_project_update', <<<'SQL'
            CREATE TRIGGER `warehouse_stocks_project_update` AFTER UPDATE ON `warehouse_stocks` FOR EACH ROW
            BEGIN
                UPDATE `items` SET `stock` = (SELECT COALESCE(SUM(`qty`), 0) FROM `warehouse_stocks` WHERE `product_id` = OLD.`product_id`) WHERE `id` = OLD.`product_id`;
                UPDATE `items` SET `stock` = (SELECT COALESCE(SUM(`qty`), 0) FROM `warehouse_stocks` WHERE `product_id` = NEW.`product_id`) WHERE `id` = NEW.`product_id`;
            END
        SQL);
        $this->replaceTrigger('warehouse_stocks_project_delete', <<<'SQL'
            CREATE TRIGGER `warehouse_stocks_project_delete` AFTER DELETE ON `warehouse_stocks` FOR EACH ROW
            UPDATE `items` SET `stock` = (SELECT COALESCE(SUM(`qty`), 0) FROM `warehouse_stocks` WHERE `product_id` = OLD.`product_id`) WHERE `id` = OLD.`product_id`
        SQL);
    }

    private function replaceTrigger(string $name, string $sql): void
    {
        DB::unprepared("DROP TRIGGER IF EXISTS `{$name}`");
        DB::unprepared($sql);
    }

    private function addCheck(string $table, string $name, string $expression): void
    {
        if ($this->constraintExists($table, $name)) {
            return;
        }
        try {
            DB::statement("ALTER TABLE `{$table}` ADD CONSTRAINT `{$name}` CHECK {$expression}");
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    private function addUnique(string $table, string $name, array $columns): void
    {
        if (! Schema::hasTable($table) || $this->indexExists($table, $name)) {
            return;
        }
        foreach ($columns as $column) {
            if (! Schema::hasColumn($table, $column)) {
                return;
            }
        }
        $columnSql = implode('`, `', $columns);
        DB::statement("ALTER TABLE `{$table}` ADD UNIQUE `{$name}` (`{$columnSql}`)");
    }

    private function addCompositeForeignKey(string $table, array $columns, string $referencedTable, array $referencedColumns, string $name): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasTable($referencedTable) || $this->constraintExists($table, $name)) {
            return;
        }
        foreach ($columns as $column) {
            if (! Schema::hasColumn($table, $column)) {
                return;
            }
        }
        $columnSql = implode('`, `', $columns);
        $referencedSql = implode('`, `', $referencedColumns);
        DB::statement("ALTER TABLE `{$table}` ADD CONSTRAINT `{$name}` FOREIGN KEY (`{$columnSql}`) REFERENCES `{$referencedTable}` (`{$referencedSql}`) ON DELETE RESTRICT");
    }

    private function indexExists(string $table, string $name): bool
    {
        return DB::table('information_schema.statistics')
            ->where('table_schema', DB::connection()->getDatabaseName())
            ->where('table_name', $table)
            ->where('index_name', $name)
            ->exists();
    }

    private function constraintExists(string $table, string $name): bool
    {
        return DB::table('information_schema.table_constraints')
            ->where('constraint_schema', DB::connection()->getDatabaseName())
            ->where('table_name', $table)
            ->where('constraint_name', $name)
            ->exists();
    }

    public function down(): void
    {
        foreach ([
            'items_tenant_guard_insert', 'items_tenant_guard_update',
            'orders_tenant_guard_insert', 'orders_tenant_guard_update',
            'sales_alias_sync_insert', 'sales_alias_sync_update',
            'stock_movement_alias_sync_insert', 'stock_movement_alias_sync_update',
            'stores_commission_alias_sync_insert', 'stores_commission_alias_sync_update',
            'orders_adjustment_alias_sync_insert', 'orders_adjustment_alias_sync_update',
            'order_transactions_alias_sync_insert', 'order_transactions_alias_sync_update',
            'warehouse_stocks_tenant_guard_insert', 'warehouse_stocks_tenant_guard_update',
            'store_journal_entries_project_insert', 'store_journal_entries_project_update', 'store_journal_entries_project_delete',
            'store_journals_project_status_update', 'store_journals_protect_posted_delete',
            'warehouse_stocks_project_insert', 'warehouse_stocks_project_update', 'warehouse_stocks_project_delete',
        ] as $trigger) {
            DB::unprepared("DROP TRIGGER IF EXISTS `{$trigger}`");
        }
    }
};
