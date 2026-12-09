<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('purchase_returns')) {
            return;
        }

        $addDiscount = ! Schema::hasColumn('purchase_returns', 'discount');
        $addVat = ! Schema::hasColumn('purchase_returns', 'vat');
        $addVatType = ! Schema::hasColumn('purchase_returns', 'vat_type');
        $addVatPercent = ! Schema::hasColumn('purchase_returns', 'vat_percent');

        if (! $addDiscount && ! $addVat && ! $addVatType && ! $addVatPercent) {
            return;
        }

        Schema::table('purchase_returns', function (Blueprint $table) use (
            $addDiscount,
            $addVat,
            $addVatType,
            $addVatPercent
        ) {
            if ($addDiscount) {
                $table->decimal('discount', 14, 2)->default(0);
            }

            if ($addVat) {
                $table->decimal('vat', 14, 2)->default(0);
            }

            if ($addVatType) {
                $table->string('vat_type', 16)->default('fixed');
            }

            if ($addVatPercent) {
                $table->decimal('vat_percent', 8, 3)->default(0);
            }
        });
    }

    public function down(): void
    {
        // Existing supplier return tax allocations are financial audit data.
        // Preserve the additive columns and values on rollback.
    }
};
