<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Services\CustomerFeatureAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase C - Social Feed and Live Shopping.
 *
 * Posts (post / reel / story) carry an optional product reference; likes,
 * saves and comments are per-customer and idempotent. A live room only
 * tracks who is watching: playback is provided by the host's stream URL
 * outside this API, and buying goes through the normal cart.
 */
class CustomerSocialController extends Controller
{
    private const SOCIAL_TABLES = ['am_social_posts', 'am_social_post_likes', 'am_social_post_comments', 'am_social_post_saves'];

    private const LIVE_TABLES = ['am_live_rooms', 'am_live_viewers'];

    public function __construct(private readonly CustomerFeatureAccess $access)
    {
    }

    // ---- Feed -------------------------------------------------------------

    public function feed(Request $request): JsonResponse
    {
        $this->access->assertEnabled($request, 'customer.social');
        if (! $this->tablesReady(self::SOCIAL_TABLES)) {
            return response()->json(['available' => false, 'posts' => [], 'message' => 'Social feed is not available on this server yet.']);
        }

        $tab = (string) $request->query('tab', 'discover');
        if (! in_array($tab, ['everyday', 'discover', 'reels', 'stories'], true)) {
            $tab = 'discover';
        }

        $query = DB::table('am_social_posts')->where('status', 'active');
        if ($tab === 'reels') {
            $query->where('type', 'reel');
        } elseif ($tab === 'stories') {
            $query->where('type', 'story')
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
        } elseif ($tab === 'everyday') {
            $query->whereIn('type', ['post', 'reel'])->whereNotNull('product_id');
        } else {
            $query->whereIn('type', ['post', 'reel']);
        }
        $rows = $query->orderByDesc('id')->limit(30)->get();

        $userId = (int) $request->user()->id;
        $ids = $rows->pluck('id')->all();
        $liked = $ids ? DB::table('am_social_post_likes')->where('user_id', $userId)->whereIn('post_id', $ids)->pluck('post_id')->all() : [];
        $saved = $ids ? DB::table('am_social_post_saves')->where('user_id', $userId)->whereIn('post_id', $ids)->pluck('post_id')->all() : [];
        $authors = $this->authors($rows->pluck('user_id')->unique()->all());

        return response()->json([
            'available' => true,
            'tab' => $tab,
            'posts' => $rows->map(fn ($row) => $this->formatPost(
                $row, in_array($row->id, $liked, true), in_array($row->id, $saved, true), $authors, $userId
            ))->values()->all(),
        ]);
    }

    public function storePost(Request $request): JsonResponse
    {
        $this->access->assertEnabled($request, 'customer.social');
        $validated = $request->validate([
            'type' => ['nullable', 'in:post,reel,story'],
            'body' => ['nullable', 'string', 'max:2000'],
            'media_url' => ['nullable', 'url', 'max:500'],
            'product_id' => ['nullable', 'integer', 'min:1'],
            'store_id' => ['nullable', 'integer', 'min:1'],
        ]);
        if (! $this->tablesReady(self::SOCIAL_TABLES)) {
            return response()->json(['message' => 'Social feed is not available on this server yet.'], 503);
        }
        $body = trim((string) ($validated['body'] ?? ''));
        $media = $validated['media_url'] ?? null;
        if ($body === '' && ! $media) {
            return response()->json(['message' => 'Write something or add a photo or video.', 'errors' => ['body' => ['Write something or add a photo or video.']]], 422);
        }

        $userId = (int) $request->user()->id;
        $perDay = DB::table('am_social_posts')->where('user_id', $userId)->where('created_at', '>', now()->subDay())->count();
        if ($perDay >= 20) {
            return response()->json(['message' => 'You have reached the posting limit for today.', 'code' => 'rate_limited'], 429);
        }

        $type = $validated['type'] ?? 'post';
        $now = now();
        $id = DB::table('am_social_posts')->insertGetId([
            'user_id' => $userId,
            'store_id' => $validated['store_id'] ?? null,
            'product_id' => $validated['product_id'] ?? null,
            'type' => $type,
            'body' => $body !== '' ? $body : null,
            'media_url' => $media,
            'status' => 'active',
            'expires_at' => $type === 'story' ? $now->copy()->addDay() : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $row = DB::table('am_social_posts')->where('id', $id)->first();
        return response()->json([
            'available' => true,
            'post' => $this->formatPost($row, false, false, $this->authors([$userId]), $userId),
        ], 201);
    }

    public function like(Request $request, int $post): JsonResponse
    {
        return $this->reaction($request, $post, 'am_social_post_likes', 'likes_count', true);
    }

    public function unlike(Request $request, int $post): JsonResponse
    {
        return $this->reaction($request, $post, 'am_social_post_likes', 'likes_count', false);
    }

    public function save(Request $request, int $post): JsonResponse
    {
        return $this->reaction($request, $post, 'am_social_post_saves', 'saves_count', true);
    }

    public function unsave(Request $request, int $post): JsonResponse
    {
        return $this->reaction($request, $post, 'am_social_post_saves', 'saves_count', false);
    }

    public function comments(Request $request, int $post): JsonResponse
    {
        $this->access->assertEnabled($request, 'customer.social');
        if (! $this->tablesReady(self::SOCIAL_TABLES)) {
            return response()->json(['message' => 'Social feed is not available on this server yet.'], 503);
        }
        if (! $this->activePost($post)) {
            return response()->json(['message' => 'Post not found.'], 404);
        }
        $rows = DB::table('am_social_post_comments')->where('post_id', $post)->orderByDesc('id')->limit(50)->get();
        $authors = $this->authors($rows->pluck('user_id')->unique()->all());
        return response()->json([
            'available' => true,
            'comments' => $rows->map(fn ($c) => [
                'id' => (int) $c->id,
                'body' => $c->body,
                'created_at' => $c->created_at,
                'author' => $authors[(int) $c->user_id] ?? null,
            ])->values()->all(),
        ]);
    }

    public function addComment(Request $request, int $post): JsonResponse
    {
        $this->access->assertEnabled($request, 'customer.social');
        $validated = $request->validate(['body' => ['required', 'string', 'max:500']]);
        if (! $this->tablesReady(self::SOCIAL_TABLES)) {
            return response()->json(['message' => 'Social feed is not available on this server yet.'], 503);
        }
        if (! $this->activePost($post)) {
            return response()->json(['message' => 'Post not found.'], 404);
        }
        $now = now();
        DB::table('am_social_post_comments')->insert([
            'post_id' => $post, 'user_id' => (int) $request->user()->id,
            'body' => trim($validated['body']), 'created_at' => $now,
        ]);
        $count = DB::table('am_social_post_comments')->where('post_id', $post)->count();
        DB::table('am_social_posts')->where('id', $post)->update(['comments_count' => $count, 'updated_at' => $now]);
        return $this->comments($request, $post);
    }

    // ---- Live -------------------------------------------------------------

    public function lives(Request $request): JsonResponse
    {
        $this->access->assertEnabled($request, 'customer.live');
        if (! $this->tablesReady(self::LIVE_TABLES)) {
            return response()->json(['available' => false, 'rooms' => [], 'message' => 'Live Shopping is not available on this server yet.']);
        }
        $rows = DB::table('am_live_rooms')->whereIn('status', ['live', 'scheduled'])
            ->orderByRaw("CASE status WHEN 'live' THEN 0 ELSE 1 END")
            ->orderByRaw('starts_at IS NULL')->orderBy('starts_at')->orderByDesc('id')->limit(30)->get();
        $authors = $this->authors($rows->pluck('user_id')->unique()->all());
        return response()->json([
            'available' => true,
            'rooms' => $rows->map(fn ($row) => $this->formatRoom($row, $authors))->values()->all(),
        ]);
    }

    public function showLive(Request $request, int $room): JsonResponse
    {
        $this->access->assertEnabled($request, 'customer.live');
        if (! $this->tablesReady(self::LIVE_TABLES)) {
            return response()->json(['message' => 'Live Shopping is not available on this server yet.'], 503);
        }
        $row = DB::table('am_live_rooms')->where('id', $room)->first();
        if (! $row) {
            return response()->json(['message' => 'Live room not found.'], 404);
        }
        return response()->json(['available' => true, 'room' => $this->formatRoom($row, $this->authors([$row->user_id]))]);
    }

    public function joinLive(Request $request, int $room): JsonResponse
    {
        $this->access->assertEnabled($request, 'customer.live');
        if (! $this->tablesReady(self::LIVE_TABLES)) {
            return response()->json(['message' => 'Live Shopping is not available on this server yet.'], 503);
        }
        $row = DB::table('am_live_rooms')->where('id', $room)->first();
        if (! $row) {
            return response()->json(['message' => 'Live room not found.'], 404);
        }
        if ($row->status !== 'live') {
            return response()->json(['message' => $row->status === 'ended' ? 'This live has ended.' : 'This live has not started yet.', 'code' => 'not_live'], 409);
        }
        // one viewer row per customer; repeated joins are idempotent
        DB::table('am_live_viewers')->insertOrIgnore([
            'live_id' => $room, 'user_id' => (int) $request->user()->id, 'created_at' => now(),
        ]);
        $count = DB::table('am_live_viewers')->where('live_id', $room)->count();
        DB::table('am_live_rooms')->where('id', $room)->update(['viewer_count' => $count, 'updated_at' => now()]);
        return $this->showLive($request, $room);
    }

    // ---- helpers ----------------------------------------------------------

    private function reaction(Request $request, int $post, string $table, string $counter, bool $add): JsonResponse
    {
        $this->access->assertEnabled($request, 'customer.social');
        if (! $this->tablesReady(self::SOCIAL_TABLES)) {
            return response()->json(['message' => 'Social feed is not available on this server yet.'], 503);
        }
        if (! $this->activePost($post)) {
            return response()->json(['message' => 'Post not found.'], 404);
        }
        $userId = (int) $request->user()->id;
        if ($add) {
            DB::table($table)->insertOrIgnore(['post_id' => $post, 'user_id' => $userId, 'created_at' => now()]);
        } else {
            DB::table($table)->where('post_id', $post)->where('user_id', $userId)->delete();
        }
        $count = DB::table($table)->where('post_id', $post)->count();
        DB::table('am_social_posts')->where('id', $post)->update([$counter => $count, 'updated_at' => now()]);
        $row = DB::table('am_social_posts')->where('id', $post)->first();
        return response()->json([
            'available' => true,
            'post' => $this->formatPost($row, $table === 'am_social_post_likes' ? $add : null, $table === 'am_social_post_saves' ? $add : null, $this->authors([$row->user_id]), $userId),
        ]);
    }

    private function activePost(int $id): ?object
    {
        return DB::table('am_social_posts')->where('id', $id)->where('status', 'active')->first();
    }

    private function formatPost(object $row, ?bool $liked, ?bool $saved, array $authors, int $viewerId): array
    {
        if ($liked === null) {
            $liked = DB::table('am_social_post_likes')->where('post_id', $row->id)->where('user_id', $viewerId)->exists();
        }
        if ($saved === null) {
            $saved = DB::table('am_social_post_saves')->where('post_id', $row->id)->where('user_id', $viewerId)->exists();
        }
        return [
            'id' => (int) $row->id,
            'type' => $row->type,
            'body' => $row->body,
            'media_url' => $row->media_url,
            'product_id' => $row->product_id !== null ? (int) $row->product_id : null,
            'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
            'created_at' => $row->created_at,
            'expires_at' => $row->expires_at,
            'likes_count' => (int) $row->likes_count,
            'comments_count' => (int) $row->comments_count,
            'saves_count' => (int) $row->saves_count,
            'liked' => $liked,
            'saved' => $saved,
            'mine' => (int) $row->user_id === $viewerId,
            'author' => $authors[(int) $row->user_id] ?? null,
            'product' => $this->productCard($row->product_id),
        ];
    }

    private function formatRoom(object $row, array $authors): array
    {
        return [
            'id' => (int) $row->id,
            'title' => $row->title,
            'description' => $row->description,
            'cover_image' => $row->cover_image,
            'status' => $row->status,
            'viewer_count' => (int) $row->viewer_count,
            'starts_at' => $row->starts_at,
            'ended_at' => $row->ended_at,
            'host' => $authors[(int) $row->user_id] ?? null,
            'product' => $this->productCard($row->product_id),
        ];
    }

    private function authors(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (! $ids) {
            return [];
        }
        $map = [];
        try {
            $hasName = Schema::hasColumn('users', 'f_name');
            $cols = $hasName ? ['id', 'f_name', 'l_name', 'image'] : ['id', 'name'];
            foreach (DB::table('users')->whereIn('id', $ids)->get($cols) as $u) {
                $name = $hasName ? trim(($u->f_name ?? '').' '.($u->l_name ?? '')) : ($u->name ?? '');
                $map[(int) $u->id] = [
                    'id' => (int) $u->id,
                    'name' => $name !== '' ? $name : 'Customer',
                    'image' => $hasName && $u->image ? asset('storage/app/public/'.$u->image) : null,
                ];
            }
        } catch (\Throwable $e) {
            // authors are decorative: a lookup failure must not break the feed
        }
        return $map;
    }

    private function productCard($productId): ?array
    {
        if (! $productId) {
            return null;
        }
        try {
            $item = Item::withoutGlobalScopes()->where('id', $productId)->first();
            if (! $item) {
                return null;
            }
            return [
                'id' => (int) $item->id,
                'name' => $item->name,
                'slug' => $item->slug ?? null,
                'price' => (float) $item->price,
                'image' => $item->image_full_url ?? null,
                'store_id' => (int) $item->store_id,
                'module_id' => (int) ($item->module_id ?? 0),
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function tablesReady(array $tables): bool
    {
        foreach ($tables as $table) {
            if (! Schema::hasTable($table)) {
                return false;
            }
        }
        return true;
    }
}
