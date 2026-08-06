<?php

use App\Models\CoinSetup;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('coin_setups', function (Blueprint $table) {
            $table->id();
            $table->string('action');
            $table->integer('value')->default(0);
            $table->boolean('status')->default(1);
            $table->timestamps();
        });

        CoinSetup::insert([
            ['action' => 'signup', 'value' => 10],
            ['action' => 'product_wish', 'value' => 10],
            ['action' => 'rating', 'value' => 10],
            ['action' => 'store_wish', 'value' => 10],
            ['action' => 'review', 'value' => 10],
            ['action' => 'product_view', 'value' => 10],
            ['action' => 'cashback_to_pro', 'value' => 10],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coin_setups');
    }
};