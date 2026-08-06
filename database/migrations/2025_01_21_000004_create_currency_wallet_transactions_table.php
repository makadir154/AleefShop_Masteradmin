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
        Schema::create('currency_wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('currency_code', 3);
            $table->enum('transaction_type', ['credit', 'debit', 'transfer_in', 'transfer_out', 'conversion_in', 'conversion_out']);
            $table->decimal('amount', 20, 6);
            $table->decimal('balance_before', 20, 6);
            $table->decimal('balance_after', 20, 6);
            $table->string('reference_type')->nullable(); // order, refund, conversion, etc.
            $table->string('reference_id')->nullable();
            $table->text('description')->nullable();
            $table->json('metadata')->nullable(); // Additional transaction data
            $table->enum('status', ['pending', 'completed', 'failed', 'cancelled'])->default('completed');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'currency_code']);
            $table->index(['reference_type', 'reference_id']);
            $table->index(['transaction_type', 'status']);
            $table->index('created_at');
            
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
        Schema::dropIfExists('currency_wallet_transactions');
    }
};