<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase C games (Explore & Win): Spin & Win, Scratch Card, Lucky Draw.
 * Outcomes are decided on the server from weighted prize rows; clients never
 * send a result. Prize rows are ordinary admin-editable data.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('am_games')) {
            Schema::create('am_games', function (Blueprint $table): void {
                $table->id();
                $table->string('game_key', 32)->unique();
                $table->string('name', 120);
                $table->string('description', 255)->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('free_plays_per_day')->default(1);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('am_game_prizes')) {
            Schema::create('am_game_prizes', function (Blueprint $table): void {
                $table->id();
                $table->string('game_key', 32)->index();
                $table->string('prize_key', 64);
                $table->string('label', 120);
                // none = no win, points = prize points recorded in the reward ledger
                $table->string('prize_type', 16)->default('none');
                $table->unsignedInteger('points')->default(0);
                $table->unsignedInteger('weight')->default(1);
                // max wins per day across all customers; 0 = unlimited
                $table->unsignedInteger('daily_limit')->default(0);
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
                $table->unique(['game_key', 'prize_key'], 'am_game_prizes_game_prize_uq');
            });
        }

        if (! Schema::hasTable('am_game_plays')) {
            Schema::create('am_game_plays', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('game_key', 32);
                $table->date('day_key');
                $table->unsignedBigInteger('prize_id')->nullable();
                $table->string('prize_key', 64)->nullable();
                $table->string('prize_label', 120)->nullable();
                $table->string('prize_type', 16)->default('none');
                $table->unsignedInteger('points')->default(0);
                $table->string('status', 16)->default('lost'); // won | lost
                $table->string('source', 16)->default('daily_free');
                $table->string('idempotency_key', 120)->unique();
                $table->timestamp('played_at');
                $table->timestamps();
                $table->index(['user_id', 'game_key', 'day_key'], 'am_game_plays_user_day_idx');
                $table->index(['prize_id', 'day_key'], 'am_game_plays_prize_day_idx');
            });
        }

        $this->seed();
    }

    public function down(): void
    {
        Schema::dropIfExists('am_game_plays');
        Schema::dropIfExists('am_game_prizes');
        Schema::dropIfExists('am_games');

        if (Schema::hasTable('customer_feature_catalog')) {
            DB::table('customer_feature_catalog')->where('feature_key', 'customer.games')->delete();
        }
    }

    private function seed(): void
    {
        $games = [
            ['game_key' => 'spin', 'name' => 'Spin & Win', 'description' => 'One free spin every day. Rewards depend on today\'s prize stock.', 'sort_order' => 1],
            ['game_key' => 'scratch', 'name' => 'Scratch Card', 'description' => 'Scratch one free card every day to reveal your reward.', 'sort_order' => 2],
            ['game_key' => 'lucky', 'name' => 'Lucky Draw', 'description' => 'Free daily entry in the zone Lucky Draw. No paid tickets.', 'sort_order' => 3],
        ];
        foreach ($games as $game) {
            DB::table('am_games')->updateOrInsert(
                ['game_key' => $game['game_key']],
                $game + ['is_active' => true, 'free_plays_per_day' => 1, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        $prizes = [
            // game, key, label, type, points, weight, daily_limit, order
            ['spin', 'spin_try_again', 'Try Again', 'none', 0, 60, 0, 1],
            ['spin', 'spin_20', '20 points', 'points', 20, 15, 0, 2],
            ['spin', 'spin_50', '50 points', 'points', 50, 15, 0, 3],
            ['spin', 'spin_100', '100 points', 'points', 100, 8, 50, 4],
            ['spin', 'spin_500', '500 points', 'points', 500, 2, 5, 5],
            ['scratch', 'scratch_try_again', 'Try Again', 'none', 0, 55, 0, 1],
            ['scratch', 'scratch_10', '10 points', 'points', 10, 20, 0, 2],
            ['scratch', 'scratch_30', '30 points', 'points', 30, 15, 0, 3],
            ['scratch', 'scratch_75', '75 points', 'points', 75, 8, 40, 4],
            ['scratch', 'scratch_250', '250 points', 'points', 250, 2, 4, 5],
            ['lucky', 'lucky_no_entry', 'No entry this time', 'none', 0, 50, 0, 1],
            ['lucky', 'lucky_25', '25 points', 'points', 25, 25, 0, 2],
            ['lucky', 'lucky_50', '50 points', 'points', 50, 18, 0, 3],
            ['lucky', 'lucky_150', '150 points', 'points', 150, 6, 20, 4],
            ['lucky', 'lucky_1000', '1000 points', 'points', 1000, 1, 2, 5],
        ];
        foreach ($prizes as [$game, $key, $label, $type, $points, $weight, $limit, $order]) {
            DB::table('am_game_prizes')->updateOrInsert(
                ['game_key' => $game, 'prize_key' => $key],
                ['label' => $label, 'prize_type' => $type, 'points' => $points, 'weight' => $weight,
                    'daily_limit' => $limit, 'is_active' => true, 'sort_order' => $order,
                    'created_at' => now(), 'updated_at' => now()]
            );
        }

        if (Schema::hasTable('customer_feature_catalog')
            && Schema::hasColumn('customer_feature_catalog', 'feature_key')
            && ! DB::table('customer_feature_catalog')->where('feature_key', 'customer.games')->exists()) {
            DB::table('customer_feature_catalog')->insert([
                'feature_key' => 'customer.games', 'group_key' => 'Engagement', 'label' => 'Explore & Win',
                'description' => 'Daily Spin & Win, Scratch Card and Lucky Draw games.',
                'default_enabled' => true, 'default_required' => false, 'is_active' => true,
                'display_order' => 30, 'updated_at' => now(), 'created_at' => now(),
            ]);
        }
    }
};
