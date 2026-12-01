<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('stock_transfers', function (Blueprint $table) {
            $table->string('requested_by_name')->nullable();
            $table->string('shipped_by_name')->nullable();
            $table->string('received_by_name')->nullable();
            $table->string('received_by_guard', 40)->nullable();
            $table->text('receipt_note')->nullable();
        });
        Schema::table('stock_transfer_items', function (Blueprint $table) {
            $table->decimal('received_qty', 18, 6)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('stock_transfer_items', fn (Blueprint $table) => $table->dropColumn('received_qty'));
        Schema::table('stock_transfers', fn (Blueprint $table) => $table->dropColumn([
            'requested_by_name', 'shipped_by_name', 'received_by_name', 'received_by_guard', 'receipt_note',
        ]));
    }
};
