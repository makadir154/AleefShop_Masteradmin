<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('stores', 'tin_trn_number')) {
            Schema::table('stores', function (Blueprint $table): void {
                $table->string('tin_trn_number', 100)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('stores', 'tin_trn_number')) {
            Schema::table('stores', function (Blueprint $table): void {
                $table->dropColumn('tin_trn_number');
            });
        }
    }
};
