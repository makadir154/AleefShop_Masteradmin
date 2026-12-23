<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Support\\Facades\\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::table('am_rank_definitions')
            ->where('status', 'draft')
            ->whereNull('country_id')
            ->update(['status' => 'published', 'effective_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        // Keep the canonical baseline ladder published; no destructive rollback.
    }
};
