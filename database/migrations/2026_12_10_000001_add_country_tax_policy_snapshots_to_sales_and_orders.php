<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['sales', 'orders', 'restaurant_orders'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $addRevision = ! Schema::hasColumn($tableName, 'country_tax_revision_id');
            $addVersion = ! Schema::hasColumn($tableName, 'country_tax_policy_version');
            $addVatType = $tableName === 'restaurant_orders' && ! Schema::hasColumn($tableName, 'vat_type');
            $addVatPercent = $tableName === 'restaurant_orders' && ! Schema::hasColumn($tableName, 'vat_percent');

            if (! $addRevision && ! $addVersion && ! $addVatType && ! $addVatPercent) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($addRevision, $addVersion, $addVatType, $addVatPercent, $tableName) {
                if ($addRevision) {
                    $table->unsignedBigInteger('country_tax_revision_id')->nullable();
                    $table->index(
                        'country_tax_revision_id',
                        $tableName.'_country_tax_revision_idx'
                    );
                }

                if ($addVersion) {
                    $table->unsignedInteger('country_tax_policy_version')->nullable();
                }

                if ($addVatType) {
                    $table->string('vat_type', 16)->default('excluded');
                }

                if ($addVatPercent) {
                    $table->decimal('vat_percent', 8, 3)->default(0);
                }
            });
        }
    }

    public function down(): void
    {
        // Tax policy revision references on historical transactions are audit
        // evidence. Preserve the columns and values on rollback.
    }
};
