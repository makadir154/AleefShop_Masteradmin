<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('am_rank_definitions') && ! Schema::hasColumn('am_rank_definitions', 'benefits')) {
            Schema::table('am_rank_definitions', function (Blueprint $table): void {
                $table->json('benefits')->nullable()->after('badge_config');
            });
        }
    }

    public function down(): void
    {
        // Rank benefit catalogue is editable from admin; keep the column.
    }
};
