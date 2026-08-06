<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('items') && !Schema::hasColumn('items', 'b2b_price')) {
            Schema::table('items', function (Blueprint $table): void {
                $table->decimal('b2b_price', 18, 4)->default(0);
            });
        }

        if (!Schema::hasTable('modules')) return;

        $existing = DB::table('modules')->where('module_type', 'b2b')->first();
        $source = DB::table('modules')->where('module_type', 'grocery')->first();
        $data = [];
        foreach ([
            'module_name' => 'B2B Market',
            'name' => 'B2B Market',
            'module_type' => 'b2b',
            'status' => 1,
            'stores_count' => 0,
            'description' => 'Wholesale B2B market using B2B product prices',
            'created_at' => now(),
            'updated_at' => now(),
        ] as $column => $value) {
            if (Schema::hasColumn('modules', $column)) $data[$column] = $value;
        }

        foreach (['thumbnail', 'icon', 'theme_id', 'all_zone_service'] as $column) {
            if (Schema::hasColumn('modules', $column) && $source && isset($source->{$column})) {
                $data[$column] = $source->{$column};
            }
        }

        if ($existing) {
            unset($data['created_at']);
            DB::table('modules')->where('id', $existing->id)->update($data);
        } else {
            DB::table('modules')->insert($data);
        }

        if (Schema::hasTable('module_types') && Schema::hasColumn('module_types', 'type')) {
            $typeData = ['type' => 'b2b'];
            if (Schema::hasColumn('module_types', 'description')) {
                $typeData['description'] = 'Wholesale B2B market';
            }
            if (Schema::hasColumn('module_types', 'created_at')) {
                $typeData['created_at'] = now();
            }
            if (Schema::hasColumn('module_types', 'updated_at')) {
                $typeData['updated_at'] = now();
            }

            DB::table('module_types')->updateOrInsert(['type' => 'b2b'], $typeData);
        }
    }

    public function down(): void
    {
        // Existing business data is intentionally preserved.
    }
};
