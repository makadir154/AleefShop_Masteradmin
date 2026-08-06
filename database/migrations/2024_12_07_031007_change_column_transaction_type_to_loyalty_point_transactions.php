<?php

use App\Enums\Customer\Coin\TransactionTypeEnum;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('loyalty_point_transactions', function (Blueprint $table) {
            DB::statement("
                ALTER TABLE `loyalty_point_transactions`
                CHANGE `transaction_type` `transaction_type`
                ENUM('" . implode("','", TransactionTypeEnum::getTransactionType()) . "')
                CHARACTER SET utf8mb4
                COLLATE utf8mb4_unicode_ci
                NULL DEFAULT NULL
                COMMENT ''
            ");

            $table->json('payload')->nullable();
            $table->boolean('status')->default(1);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loyalty_point_transactions', function (Blueprint $table) {
            DB::statement("
            ALTER TABLE `loyalty_point_transactions`
            CHANGE `transaction_type` `transaction_type`
            VARCHAR(255)
            CHARACTER SET utf8mb4
            COLLATE utf8mb4_unicode_ci
            NULL DEFAULT NULL
            COMMENT ''
        ");

            $table->dropColumn([
                'payload',
                'status'
            ]);
        });
    }
};
