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
        Schema::table('currencies', function (Blueprint $table) {
            $table->boolean('is_cryptocurrency')->default(false)->after('is_default');
            $table->string('crypto_network')->nullable()->after('is_cryptocurrency'); // BTC, ETH, BSC, etc.
            $table->string('contract_address')->nullable()->after('crypto_network'); // For tokens
            $table->integer('crypto_decimals')->default(8)->after('contract_address'); // Crypto decimal places
            $table->string('crypto_icon_url')->nullable()->after('crypto_decimals');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('currencies', function (Blueprint $table) {
            $table->dropColumn([
                'is_cryptocurrency',
                'crypto_network',
                'contract_address',
                'crypto_decimals',
                'crypto_icon_url'
            ]);
        });
    }
};