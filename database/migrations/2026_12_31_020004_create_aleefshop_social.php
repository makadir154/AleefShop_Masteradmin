<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase C - Social Commerce: customer posts / reels / stories with
 * like / comment / save, and Live Shopping rooms with viewer counting.
 * Purchases still go through the normal cart; a post or live room only
 * carries a product_id reference.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('am_social_posts')) {
            Schema::create('am_social_posts', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('store_id')->nullable()->index();
                $table->unsignedBigInteger('product_id')->nullable()->index();
                // post | reel | story
                $table->string('type', 10)->default('post')->index();
                $table->text('body')->nullable();
                $table->string('media_url', 500)->nullable();
                $table->string('status', 12)->default('active')->index(); // active | hidden
                $table->unsignedInteger('likes_count')->default(0);
                $table->unsignedInteger('comments_count')->default(0);
                $table->unsignedInteger('saves_count')->default(0);
                $table->timestamp('expires_at')->nullable()->index(); // stories
                $table->timestamps();
                $table->index(['type', 'status', 'created_at'], 'am_social_posts_feed_idx');
            });
        }

        if (! Schema::hasTable('am_social_post_likes')) {
            Schema::create('am_social_post_likes', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('post_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->timestamp('created_at')->nullable();
                $table->unique(['post_id', 'user_id'], 'am_social_likes_unique');
            });
        }

        if (! Schema::hasTable('am_social_post_comments')) {
            Schema::create('am_social_post_comments', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('post_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('body', 500);
                $table->timestamp('created_at')->nullable();
            });
        }

        if (! Schema::hasTable('am_social_post_saves')) {
            Schema::create('am_social_post_saves', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('post_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->timestamp('created_at')->nullable();
                $table->unique(['post_id', 'user_id'], 'am_social_saves_unique');
            });
        }

        if (! Schema::hasTable('am_live_rooms')) {
            Schema::create('am_live_rooms', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id')->index(); // host
                $table->unsignedBigInteger('store_id')->nullable()->index();
                $table->unsignedBigInteger('product_id')->nullable()->index();
                $table->string('title', 160);
                $table->text('description')->nullable();
                $table->string('cover_image', 500)->nullable();
                // scheduled | live | ended
                $table->string('status', 12)->default('scheduled')->index();
                $table->unsignedInteger('viewer_count')->default(0);
                $table->timestamp('starts_at')->nullable()->index();
                $table->timestamp('ended_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('am_live_viewers')) {
            Schema::create('am_live_viewers', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('live_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->timestamp('created_at')->nullable();
                $table->unique(['live_id', 'user_id'], 'am_live_viewers_unique');
            });
        }

        if (Schema::hasTable('customer_feature_catalog')
            && Schema::hasColumn('customer_feature_catalog', 'feature_key')) {
            $features = [
                ['customer.social', 'Social', 'Social Feed', 'Customer posts, reels, stories with like, comment and save.', 40, true],
                ['customer.live', 'Social', 'Live Shopping', 'Live shopping rooms with viewer count.', 41, true],
            ];
            foreach ($features as [$key, $group, $label, $description, $order, $enabled]) {
                if (! DB::table('customer_feature_catalog')->where('feature_key', $key)->exists()) {
                    DB::table('customer_feature_catalog')->insert([
                        'feature_key' => $key, 'group_key' => $group, 'label' => $label,
                        'description' => $description, 'default_enabled' => $enabled, 'default_required' => false,
                        'is_active' => true, 'display_order' => $order, 'updated_at' => now(), 'created_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('am_live_viewers');
        Schema::dropIfExists('am_live_rooms');
        Schema::dropIfExists('am_social_post_saves');
        Schema::dropIfExists('am_social_post_comments');
        Schema::dropIfExists('am_social_post_likes');
        Schema::dropIfExists('am_social_posts');
        if (Schema::hasTable('customer_feature_catalog')) {
            DB::table('customer_feature_catalog')->whereIn('feature_key', ['customer.social', 'customer.live'])->delete();
        }
    }
};
