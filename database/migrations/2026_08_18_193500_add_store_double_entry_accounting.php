<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->upgradeAccounts();
        $this->upgradeOperationalAccountingColumns();
        $this->createAccountingSettings();
        $this->createJournals();
        $this->createJournalEntries();
        $this->initializeLegacyAccountBalances();
    }


    private function upgradeOperationalAccountingColumns(): void
    {
        if (Schema::hasTable('restaurant_orders') && ! Schema::hasColumn('restaurant_orders', 'payment_account_id')) {
            Schema::table('restaurant_orders', function (Blueprint $table): void {
                $table->unsignedBigInteger('payment_account_id')->nullable()->index()->after('payment_method');
            });
        }
        if (Schema::hasTable('expenses') && ! Schema::hasColumn('expenses', 'ledger_account_id')) {
            Schema::table('expenses', function (Blueprint $table): void {
                $table->unsignedBigInteger('ledger_account_id')->nullable()->index()->after('account_id');
            });
        }
        if (Schema::hasTable('ecommerce_orders')) {
            Schema::table('ecommerce_orders', function (Blueprint $table): void {
                if (! Schema::hasColumn('ecommerce_orders', 'point_redeemed')) {
                    $table->decimal('point_redeemed', 14, 3)->default(0)->after('transaction_no');
                }
                if (! Schema::hasColumn('ecommerce_orders', 'point_discount_amount')) {
                    $table->decimal('point_discount_amount', 14, 2)->default(0)->after('point_redeemed');
                }
                if (! Schema::hasColumn('ecommerce_orders', 'point_exchange_rate')) {
                    $table->decimal('point_exchange_rate', 14, 6)->default(100)->after('point_discount_amount');
                }
            });
        }
        if (Schema::hasTable('ecommerce_order_payments')) {
            Schema::table('ecommerce_order_payments', function (Blueprint $table): void {
                if (! Schema::hasColumn('ecommerce_order_payments', 'account_id')) {
                    $table->unsignedBigInteger('account_id')->nullable()->index()->after('payment_method');
                }
                if (! Schema::hasColumn('ecommerce_order_payments', 'point_redeemed')) {
                    $table->decimal('point_redeemed', 14, 3)->default(0)->after('amount');
                }
                if (! Schema::hasColumn('ecommerce_order_payments', 'point_discount_amount')) {
                    $table->decimal('point_discount_amount', 14, 2)->default(0)->after('point_redeemed');
                }
            });
        }
        if (Schema::hasTable('ecommerce_order_items')) {
            Schema::table('ecommerce_order_items', function (Blueprint $table): void {
                if (! Schema::hasColumn('ecommerce_order_items', 'buy_price')) {
                    $table->decimal('buy_price', 18, 6)->default(0)->after('unit_price');
                }
                if (! Schema::hasColumn('ecommerce_order_items', 'buy_total')) {
                    $table->decimal('buy_total', 18, 2)->default(0)->after('buy_price');
                }
            });
        }
        if (Schema::hasTable('restaurant_order_items')) {
            Schema::table('restaurant_order_items', function (Blueprint $table): void {
                if (! Schema::hasColumn('restaurant_order_items', 'buy_price')) {
                    $table->decimal('buy_price', 18, 6)->default(0)->after('unit_price');
                }
                if (! Schema::hasColumn('restaurant_order_items', 'buy_total')) {
                    $table->decimal('buy_total', 18, 2)->default(0)->after('buy_price');
                }
            });
        }
    }

    private function upgradeAccounts(): void
    {
        if (! Schema::hasTable('accounts')) {
            return;
        }

        $columns = [
            'parent_id' => fn (Blueprint $table) => $table->unsignedBigInteger('parent_id')->nullable()->index(),
            'code' => fn (Blueprint $table) => $table->string('code', 80)->nullable()->index(),
            'type' => fn (Blueprint $table) => $table->string('type', 30)->default('asset')->index(),
            'journal_opening_balance' => fn (Blueprint $table) => $table->decimal('journal_opening_balance', 18, 2)->default(0),
            'current_balance' => fn (Blueprint $table) => $table->decimal('current_balance', 18, 2)->default(0),
            'status' => fn (Blueprint $table) => $table->string('status', 20)->default('active')->index(),
            'is_system' => fn (Blueprint $table) => $table->boolean('is_system')->default(false)->index(),
            'allow_posting' => fn (Blueprint $table) => $table->boolean('allow_posting')->default(true),
        ];

        foreach ($columns as $column => $definition) {
            if (! Schema::hasColumn('accounts', $column)) {
                Schema::table('accounts', $definition);
            }
        }

        if (Schema::hasColumn('accounts', 'payment_method_id') && in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE `accounts` MODIFY `payment_method_id` BIGINT UNSIGNED NULL');
        }
    }

    private function createAccountingSettings(): void
    {
        if (Schema::hasTable('store_accounting_settings')) {
            return;
        }

        Schema::create('store_accounting_settings', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('store_id')->index();
            $table->string('key', 80);
            $table->unsignedBigInteger('account_id')->nullable()->index();
            $table->string('value', 255)->nullable();
            $table->timestamps();
            $table->unique(['store_id', 'key'], 'store_accounting_settings_store_key_unique');
        });
    }

    private function createJournals(): void
    {
        if (Schema::hasTable('store_journals')) {
            return;
        }

        Schema::create('store_journals', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('store_id')->index();
            $table->string('journal_no', 80);
            $table->date('journal_date')->index();
            $table->string('journal_type', 30)->default('system')->index();
            $table->string('source_type', 80)->nullable()->index();
            $table->unsignedBigInteger('source_id')->nullable()->index();
            $table->string('source_event', 50)->default('posted');
            $table->string('source_no', 120)->nullable()->index();
            $table->string('status', 20)->default('posted')->index();
            $table->string('description', 255)->nullable();
            $table->decimal('total_debit', 18, 2)->default(0);
            $table->decimal('total_credit', 18, 2)->default(0);
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->string('created_by_type', 30)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['store_id', 'journal_no'], 'store_journals_store_no_unique');
            $table->unique(
                ['store_id', 'source_type', 'source_id', 'source_event'],
                'store_journals_source_event_unique'
            );
            $table->index(['store_id', 'journal_date', 'status'], 'store_journals_store_date_status_idx');
        });
    }

    private function createJournalEntries(): void
    {
        if (Schema::hasTable('store_journal_entries')) {
            return;
        }

        Schema::create('store_journal_entries', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('store_id')->index();
            $table->unsignedBigInteger('journal_id')->index();
            $table->unsignedBigInteger('account_id')->index();
            $table->decimal('debit', 18, 2)->default(0);
            $table->decimal('credit', 18, 2)->default(0);
            $table->string('narration', 255)->nullable();
            $table->string('party_type', 40)->nullable()->index();
            $table->unsignedBigInteger('party_id')->nullable()->index();
            $table->unsignedBigInteger('payment_method_id')->nullable()->index();
            $table->timestamps();

            $table->index(['store_id', 'account_id', 'journal_id'], 'store_journal_entries_account_idx');
        });
    }

    private function initializeLegacyAccountBalances(): void
    {
        if (! Schema::hasTable('accounts')) {
            return;
        }

        // Existing Store Panel account transactions use the historical convention
        // credit=inflow, debit=outflow. Capture that balance as the journal cutover
        // opening so this accounting upgrade never resets live cash/bank balances.
        if (Schema::hasTable('store_account_transactions')) {
            DB::statement(<<<'SQL'
                UPDATE accounts a
                SET a.journal_opening_balance = COALESCE(a.opening_balance, 0)
                    + COALESCE((SELECT SUM(t.amount) FROM store_account_transactions t WHERE t.store_id = a.store_id AND t.account_id = a.id AND t.dc = 'credit'), 0)
                    - COALESCE((SELECT SUM(t.amount) FROM store_account_transactions t WHERE t.store_id = a.store_id AND t.account_id = a.id AND t.dc = 'debit'), 0),
                    a.current_balance = COALESCE(a.opening_balance, 0)
                    + COALESCE((SELECT SUM(t.amount) FROM store_account_transactions t WHERE t.store_id = a.store_id AND t.account_id = a.id AND t.dc = 'credit'), 0)
                    - COALESCE((SELECT SUM(t.amount) FROM store_account_transactions t WHERE t.store_id = a.store_id AND t.account_id = a.id AND t.dc = 'debit'), 0)
            SQL);
        } else {
            DB::table('accounts')->update([
                'journal_opening_balance' => DB::raw('COALESCE(opening_balance, 0)'),
                'current_balance' => DB::raw('COALESCE(opening_balance, 0)'),
            ]);
        }

        DB::statement("UPDATE accounts SET code = CONCAT('LEGACY-', store_id, '-', id) WHERE code IS NULL OR code = ''");
        DB::statement("UPDATE accounts SET status = CASE WHEN is_active = 1 THEN 'active' ELSE 'inactive' END");

        if (Schema::hasTable('payment_methods')) {
            DB::statement(<<<'SQL'
                UPDATE accounts a
                LEFT JOIN payment_methods pm ON pm.id = a.payment_method_id
                SET a.type = CASE
                    WHEN pm.type = 'cash' THEN 'cash'
                    WHEN pm.type = 'bank' THEN 'bank'
                    ELSE 'asset'
                END
                WHERE a.is_system = 0
            SQL);
        }
    }

    public function down(): void
    {
        // Non-destructive by design. Accounting ledgers may contain statutory data.
    }
};
