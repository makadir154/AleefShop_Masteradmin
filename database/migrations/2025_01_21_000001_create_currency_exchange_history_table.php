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
        Schema::create('currency_exchange_history', function (Blueprint $table) {
            $table->id();
            $table->string('currency_code', 3);
            $table->decimal('exchange_rate', 20, 6);
            $table->decimal('previous_rate', 20, 6)->nullable();
            $table->decimal('rate_change', 10, 6)->nullable(); // Percentage change
            $table->string('rate_source')->default('exchangerate-api.com');
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['currency_code', 'recorded_at']);
            $table->index('recorded_at');
            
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
        Schema::dropIfExists('currency_exchange_history');
    }
};