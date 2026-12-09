<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('platform_capabilities')) {
            Schema::create('platform_capabilities', function (Blueprint $table) {
                $table->id();
                $table->string('capability_key', 140)->unique();
                $table->string('group_name', 100)->index();
                $table->string('label', 160);
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->json('metadata')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('platform_scope_policies')) {
            Schema::create('platform_scope_policies', function (Blueprint $table) {
                $table->id();
                $table->string('scope_type', 24)->index();
                $table->unsignedBigInteger('scope_id')->default(0);
                $table->string('capability_key', 140)->index();
                $table->boolean('is_enabled');
                $table->unsignedInteger('version')->default(1);
                $table->unsignedBigInteger('changed_by')->nullable();
                $table->text('reason')->nullable();
                $table->timestamp('effective_at')->nullable();
                $table->timestamps();
                $table->unique(
                    ['scope_type', 'scope_id', 'capability_key', 'version'],
                    'platform_scope_policy_version_unique'
                );
                $table->index(
                    ['scope_type', 'scope_id', 'capability_key', 'effective_at'],
                    'platform_scope_policy_lookup_idx'
                );
                $table->index(['capability_key', 'is_enabled', 'effective_at'], 'platform_scope_policy_effective_idx');
            });
        }

        // Seed the registry from the code-owned catalogue without overwriting
        // any existing admin-controlled active/inactive state.
        foreach (\App\Services\PlatformCapabilityService::catalog() as $group => $items) {
            foreach ($items as $item) {
                DB::table('platform_capabilities')->insertOrIgnore([
                    'capability_key' => $item['key'],
                    'group_name' => $group,
                    'label' => $item['label'],
                    'description' => $item['description'] ?? null,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Keep policy and registry records on rollback. This migration is
        // additive and may contain administrator-authored configuration.
        // Removing these tables would erase audit-relevant control settings.
    }
};
