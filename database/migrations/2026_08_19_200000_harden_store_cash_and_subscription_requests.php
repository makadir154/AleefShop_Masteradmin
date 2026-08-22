<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('store_account_transactions')) {
            if (!Schema::hasColumn('store_account_transactions', 'store_id')) {
                Schema::table('store_account_transactions', function (Blueprint $table) {
                    $table->unsignedBigInteger('store_id')->nullable()->after('id')->index();
                });
                if (Schema::hasTable('accounts') && Schema::hasColumn('accounts', 'store_id')) {
                    DB::statement('UPDATE store_account_transactions t JOIN accounts a ON a.id=t.account_id SET t.store_id=a.store_id WHERE t.store_id IS NULL');
                }
                DB::table('store_account_transactions')->whereNull('store_id')->update(['store_id' => 0]);
            }
            // Cash/Bank operations now include paired destination/source row types.
            try { DB::statement("ALTER TABLE `store_account_transactions` MODIFY `type` VARCHAR(60) NOT NULL DEFAULT 'other'"); } catch (Throwable $e) {}
        }

        if (!Schema::hasTable('store_subscription_requests')) {
            Schema::create('store_subscription_requests', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('store_id')->index();
                $table->unsignedBigInteger('package_id')->nullable()->index();
                $table->string('request_type', 30)->default('subscribe')->index();
                $table->string('status', 20)->default('pending')->index();
                $table->unsignedBigInteger('requested_by')->nullable();
                $table->text('note')->nullable();
                $table->unsignedBigInteger('processed_by')->nullable();
                $table->text('admin_note')->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();
                $table->index(['store_id','status','created_at'], 'store_sub_request_store_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('store_subscription_requests');
    }
};
