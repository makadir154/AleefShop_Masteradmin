<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('store_activity_logs')) {
            Schema::create('store_activity_logs', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('store_id')->nullable()->index();
                $table->string('actor_type', 40)->nullable()->index();
                $table->unsignedBigInteger('actor_id')->nullable()->index();
                $table->string('actor_name', 160)->nullable();
                $table->string('method', 10)->nullable()->index();
                $table->string('route_name', 180)->nullable()->index();
                $table->string('controller_action', 255)->nullable();
                $table->string('event_type', 40)->default('request')->index();
                $table->string('description', 255)->nullable();
                $table->string('url', 1000)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->unsignedSmallInteger('response_status')->nullable()->index();
                $table->unsignedInteger('duration_ms')->default(0);
                $table->longText('request_data')->nullable();
                $table->timestamps();
            });
            return;
        }

        $columns = [
            'actor_name' => fn (Blueprint $t) => $t->string('actor_name', 160)->nullable(),
            'controller_action' => fn (Blueprint $t) => $t->string('controller_action', 255)->nullable(),
            'event_type' => fn (Blueprint $t) => $t->string('event_type', 40)->default('request')->index(),
            'url' => fn (Blueprint $t) => $t->string('url', 1000)->nullable(),
            'response_status' => fn (Blueprint $t) => $t->unsignedSmallInteger('response_status')->nullable()->index(),
            'duration_ms' => fn (Blueprint $t) => $t->unsignedInteger('duration_ms')->default(0),
            'request_data' => fn (Blueprint $t) => $t->longText('request_data')->nullable(),
        ];
        foreach ($columns as $name => $definition) {
            if (! Schema::hasColumn('store_activity_logs', $name)) {
                Schema::table('store_activity_logs', $definition);
            }
        }

        // Preserve useful data from the older activity-log schema.
        if (Schema::hasColumn('store_activity_logs', 'action')) {
            DB::table('store_activity_logs')->where(function ($q) {
                $q->whereNull('event_type')->orWhere('event_type', 'request');
            })->update(['event_type' => DB::raw('LEFT(COALESCE(NULLIF(action, ""), "request"), 40)')]);
        }
        if (Schema::hasColumn('store_activity_logs', 'meta')) {
            DB::statement('UPDATE store_activity_logs SET request_data = meta WHERE request_data IS NULL AND meta IS NOT NULL');
        }
        if (Schema::hasColumn('store_activity_logs', 'occurred_at') && Schema::hasColumn('store_activity_logs', 'created_at')) {
            DB::statement('UPDATE store_activity_logs SET created_at = occurred_at WHERE created_at IS NULL AND occurred_at IS NOT NULL');
        }
    }

    public function down(): void
    {
        // Non-destructive: activity history must not be dropped during rollback.
    }
};
