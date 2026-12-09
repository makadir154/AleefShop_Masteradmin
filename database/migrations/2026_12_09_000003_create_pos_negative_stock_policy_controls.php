<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pos_registers') && ! Schema::hasColumn('pos_registers', 'allow_negative_stock')) {
            Schema::table('pos_registers', function (Blueprint $table) {
                $table->boolean('allow_negative_stock')->default(false)->after('status');
            });
        }

        if (! Schema::hasTable('pos_negative_stock_policies')) {
            Schema::create('pos_negative_stock_policies', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('store_id')->unique();
                $table->boolean('enabled')->default(false);
                $table->boolean('physical_only')->default(true);
                $table->string('updated_by_type', 40)->nullable();
                $table->unsignedBigInteger('updated_by_id')->nullable();
                $table->timestamps();
                $table->index(['store_id', 'enabled']);
            });
        }

        if (! Schema::hasTable('pos_negative_stock_access')) {
            Schema::create('pos_negative_stock_access', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('store_id');
                $table->unsignedBigInteger('pos_register_id');
                $table->string('subject_type', 20); // role | user
                $table->unsignedBigInteger('subject_id');
                $table->string('actor_type', 40); // vendor_employee | vendor | admin
                $table->boolean('is_active')->default(true);
                $table->string('created_by_type', 40)->nullable();
                $table->unsignedBigInteger('created_by_id')->nullable();
                $table->timestamps();
                $table->unique(
                    ['store_id', 'pos_register_id', 'subject_type', 'subject_id', 'actor_type'],
                    'pos_neg_stock_access_unique'
                );
                $table->index(['store_id', 'pos_register_id', 'is_active'], 'pos_neg_stock_access_register_idx');
            });
        }

        if (! Schema::hasTable('pos_negative_stock_policy_audits')) {
            Schema::create('pos_negative_stock_policy_audits', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('store_id');
                $table->string('actor_type', 40)->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('action', 80);
                $table->json('before_state')->nullable();
                $table->json('after_state')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index(['store_id', 'created_at'], 'pos_neg_stock_audit_store_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_negative_stock_policy_audits');
        Schema::dropIfExists('pos_negative_stock_access');
        Schema::dropIfExists('pos_negative_stock_policies');

        if (Schema::hasTable('pos_registers') && Schema::hasColumn('pos_registers', 'allow_negative_stock')) {
            Schema::table('pos_registers', function (Blueprint $table) {
                $table->dropColumn('allow_negative_stock');
            });
        }
    }
};
