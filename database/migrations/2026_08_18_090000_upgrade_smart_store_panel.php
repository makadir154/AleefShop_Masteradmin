<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Compatibility marker restored because production database history already
 * contains this migration name. Runtime/schema hardening for this release is
 * implemented in the immediately following audit-hardening migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Intentionally idempotent. The historical production database already
        // records this migration as applied; keeping the file restores fresh
        // install / CI migration-history reproducibility.
    }

    public function down(): void
    {
        // Non-destructive compatibility migration.
    }
};
