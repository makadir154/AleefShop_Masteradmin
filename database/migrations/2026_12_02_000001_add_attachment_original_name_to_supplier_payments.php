<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('supplier_payments') && !Schema::hasColumn('supplier_payments', 'attachment_original_name')) {
            Schema::table('supplier_payments', function (Blueprint $table): void {
                $table->string('attachment_original_name', 255)->nullable()->after('attachment_path');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('supplier_payments') && Schema::hasColumn('supplier_payments', 'attachment_original_name')) {
            Schema::table('supplier_payments', function (Blueprint $table): void {
                $table->dropColumn('attachment_original_name');
            });
        }
    }
};
