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
        $addResourceLimits = ! Schema::hasColumn('subscription_packages', 'resource_limits');

        if ($addCapabilities || $addResourceLimits) {
            Schema::table('subscription_packages', function (Blueprint $table) use ($addCapabilities, $addResourceLimits) {
                if ($addCapabilities) {
                    $table->json('capabilities')->nullable();
                }

                if ($addResourceLimits) {
                    $table->json('resource_limits')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('subscription_packages')) {
            return;
        }

        $drop = [];
        foreach (['capabilities', 'resource_limits'] as $column) {
            if (Schema::hasColumn('subscription_packages', $column)) {
                $drop[] = $column;
            }
        }

        if ($drop !== []) {
            Schema::table('subscription_packages', function (Blueprint $table) use ($drop) {
                $table->dropColumn($drop);
            });
        }
    }
};
