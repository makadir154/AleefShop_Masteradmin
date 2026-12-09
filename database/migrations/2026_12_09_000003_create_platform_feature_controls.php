<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('platform_feature_controls')) {
            Schema::create('platform_feature_controls', function (Blueprint $table) {
                $table->id();
                // Global scope uses scope_id=0. Country and zone overrides use their existing master IDs.
                $table->string('scope_type', 16)->default('global');
                $table->unsignedBigInteger('scope_id')->default(0);
                $table->string('capability_key', 140);
                $table->boolean('is_enabled')->default(true);
                $table->json('configuration')->nullable();
                $table->unsignedInteger('version')->default(1);
                $table->unsignedBigInteger('changed_by')->nullable();
                $table->timestamp('changed_at')->nullable();
                $table->timestamps();

                $table->unique(
                    ['scope_type', 'scope_id', 'capability_key'],
                    'platform_feature_scope_key_unique'
                );
                $table->index(['capability_key', 'scope_type', 'is_enabled'], 'platform_feature_lookup_idx');
            });
        }
    }

    public function down(): void
    {
        // Preserve AleefShop operational and audit data on rollback. These
        // migrations are additive; schema rollback must not delete branches,
        // cash counters, location bindings, ledger history or policy records.
    }
};
