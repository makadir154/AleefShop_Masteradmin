<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('store_activity_logs')) {
            return;
        }

        Schema::create('store_activity_logs', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('store_id')->index();
            $table->string('actor_type', 30)->nullable()->index();
            $table->unsignedBigInteger('actor_id')->nullable()->index();
            $table->string('actor_name', 160)->nullable();
            $table->string('method', 10)->index();
            $table->string('route_name', 180)->nullable()->index();
            $table->string('controller_action', 255)->nullable();
            $table->string('event_type', 40)->default('request')->index();
            $table->string('description', 255)->nullable();
            $table->string('url', 1000)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->unsignedSmallInteger('response_status')->nullable()->index();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->json('request_data')->nullable();
            $table->timestamps();
            $table->index(['store_id', 'created_at'], 'store_activity_logs_store_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_activity_logs');
    }
};
