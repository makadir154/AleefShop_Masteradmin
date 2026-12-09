<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('subscription_packages')) {
            return;
        }

        $addCapabilities = ! Schema::hasColumn('subscription_packages', 'capabilities');
        $addLimits = ! Schema::hasColumn('subscription_packages', 'resource_limits');

        if (! $addCapabilities && ! $addLimits) {
            return;
        }

        Schema::table('subscription_packages', function (Blueprint $table) use ($addCapabilities, $addLimits) {
            if ($addCapabilities) {
                $table->json('capabilities')->nullable();
            }
            if ($addLimits) {
                $table->json('resource_limits')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Preserve administrator-authored capability, policy and plan data.
        // These are additive compatibility migrations and rollback must not
        // remove tables/columns that may already contain live configuration.
    }
};
