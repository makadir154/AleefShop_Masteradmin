<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('items', 'video')) {
            Schema::table('items', function (Blueprint $table): void {
                $table->string('video')->nullable();
            });
        }
        if (! Schema::hasColumn('items', 'point')) {
            Schema::table('items', function (Blueprint $table): void {
                $table->decimal('point', 14, 3)->default(0);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('items', 'video')) {
            Schema::table('items', function (Blueprint $table): void {
                $table->dropColumn('video');
            });
        }
        if (Schema::hasColumn('items', 'point')) {
            Schema::table('items', function (Blueprint $table): void {
                $table->dropColumn('point');
            });
        }
    }
};
