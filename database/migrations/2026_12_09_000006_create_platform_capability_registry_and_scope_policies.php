<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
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
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('platform_scope_policies')) {
            Schema::create('platform_scope_policies', function (Blueprint $table) {
                $table->id();
                $table->string('scope_type', 24);
                $table->unsignedBigInteger('scope_id')->default(0);
                $table->string('capability_key', 140);
                $table->boolean('is_enabled')->default(true);
                $table->unsignedInteger('version')->default(1);
                $table->unsignedBigInteger('changed_by')->nullable();
                $table->text('reason')->nullable();
                $table->timestamp('effective_at')->nullable()->index();
                $table->timestamps();

                $table->unique(
                    ['scope_type', 'scope_id', 'capability_key', 'version'],
                    'platform_scope_policy_version_unique'
                );
                $table->index(
                    ['scope_type', 'scope_id', 'capability_key', 'effective_at'],
                    'platform_scope_policy_lookup_idx'
                );
            });
        }
    }

    public function down(): void
    {
        // Preserve administrator-authored capability, policy and plan data.
        // These are additive compatibility migrations and rollback must not
        // remove tables/columns that may already contain live configuration.
    }
};
