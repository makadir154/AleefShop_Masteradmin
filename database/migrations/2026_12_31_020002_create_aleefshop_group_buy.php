<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase C - Group Buy: buyers in the same zone join a group to unlock a
 * shared lower price. A join reserves a seat only; no money moves here.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('am_group_buys')) {
            Schema::create('am_group_buys', function (Blueprint $table): void {
                $table->id();
                $table->string('title', 160);
                $table->string('description', 500)->nullable();
                $table->unsignedBigInteger('product_id')->nullable()->index();
                $table->unsignedBigInteger('store_id')->nullable()->index();
                $table->unsignedBigInteger('zone_id')->nullable()->index(); // null = every zone
                $table->decimal('group_price', 24, 3)->nullable();           // locked shared price
                $table->decimal('regular_price', 24, 3)->nullable();         // reference price
                $table->unsignedInteger('min_participants')->default(2);
                $table->unsignedInteger('max_participants')->nullable();     // null = no cap
                $table->unsignedInteger('joined_count')->default(0);
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable()->index();
                // active | filled | expired | cancelled
                $table->string('status', 16)->default('active')->index();
                $table->timestamp('filled_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('am_group_buy_members')) {
            Schema::create('am_group_buy_members', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('group_buy_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedInteger('quantity')->default(1);
                $table->decimal('unit_price', 24, 3)->nullable();
                // joined | cancelled
                $table->string('status', 16)->default('joined');
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamps();
                $table->unique(['group_buy_id', 'user_id'], 'am_group_buy_members_group_user_uq');
            });
        }

        if (Schema::hasTable('customer_feature_catalog')
            && Schema::hasColumn('customer_feature_catalog', 'feature_key')
            && ! DB::table('customer_feature_catalog')->where('feature_key', 'customer.group_buy')->exists()) {
            DB::table('customer_feature_catalog')->insert([
                'feature_key' => 'customer.group_buy', 'group_key' => 'Commerce', 'label' => 'Group Buy',
                'description' => 'Join buyers in your zone to unlock a shared lower price.',
                'default_enabled' => true, 'default_required' => false, 'is_active' => true,
                'display_order' => 32, 'updated_at' => now(), 'created_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('am_group_buy_members');
        Schema::dropIfExists('am_group_buys');
        if (Schema::hasTable('customer_feature_catalog')) {
            DB::table('customer_feature_catalog')->where('feature_key', 'customer.group_buy')->delete();
        }
    }
};
