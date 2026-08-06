<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('user_currency_wallets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('currency_code', 3);
            $table->decimal('balance', 20, 6)->default(0);
            $table->decimal('pending_balance', 20, 6)->default(0); // For pending transactions
            $table->decimal('reserved_balance', 20, 6)->default(0); // For reserved amounts (orders, etc.)
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_transaction_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'currency_code']);
            $table->index(['user_id', 'is_active']);
            $table->index('currency_code');
            
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('currency_code')->references('currency_code')->on('currencies')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('user_currency_wallets');
    }
};