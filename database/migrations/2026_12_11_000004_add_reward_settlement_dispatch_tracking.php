<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('aleefshop_order_reward_settlements')) return;
        Schema::table('aleefshop_order_reward_settlements', function (Blueprint $table) {
            if (!Schema::hasColumn('aleefshop_order_reward_settlements', 'last_dispatch_at')) $table->timestamp('last_dispatch_at')->nullable();
            if (!Schema::hasColumn('aleefshop_order_reward_settlements', 'dispatch_attempts')) $table->unsignedInteger('dispatch_attempts')->default(0);
        });
    }
    public function down(): void {
        // Keep scheduler evidence for finance/audit history.
    }
};
