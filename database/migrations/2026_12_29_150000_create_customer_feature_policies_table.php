<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('customer_feature_policies')) {
            return;
        }

        Schema::create('customer_feature_policies', function (Blueprint $table) {
            $table->id();
            $table->string('feature_key', 140);
            $table->string('scope_type', 16); // global, country, rank, user
            $table->unsignedBigInteger('scope_id')->default(0);
            $table->string('rank_key', 80)->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->boolean('is_required')->default(false);
            $table->json('configuration')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->string('change_reason', 1000)->nullable();
            $table->timestamp('effective_at')->nullable();
            $table->timestamps();
            $table->index(['feature_key', 'scope_type', 'scope_id', 'effective_at'], 'customer_feature_policy_lookup');
            $table->unique(['feature_key', 'scope_type', 'scope_id', 'version'], 'customer_feature_policy_version');
        });
    }

    public function down(): void
    {
        // Preserve administrator-authored policy and audit history on rollback.
    }
};
