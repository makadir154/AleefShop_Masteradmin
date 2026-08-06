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
        // Check if country_code column doesn't exist before adding
        if (!Schema::hasColumn('stores', 'country_code')) {
            Schema::table('stores', function (Blueprint $table) {
                $table->string('country_code', 10)->nullable()->after('address');
                $table->index('country_code');
            });
        }

        // Populate existing stores with country_code from default country
        $defaultCountry = DB::table('countries')->where('is_default', 1)->first();
        $defaultCode = $defaultCountry ? $defaultCountry->iso2 : 'AE';

        DB::statement("
            UPDATE stores
            SET country_code = ?
            WHERE country_code IS NULL
        ", [$defaultCode]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasColumn('stores', 'country_code')) {
            Schema::table('stores', function (Blueprint $table) {
                $table->dropIndex(['country_code']);
                $table->dropColumn('country_code');
            });
        }
    }
};
