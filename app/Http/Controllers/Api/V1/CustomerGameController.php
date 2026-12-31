<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\CustomerFeatureAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Phase C - Explore & Win games (Spin & Win, Scratch Card, Lucky Draw).
 *
 * The outcome is always chosen on the server from admin-editable weighted
 * prize rows (am_game_prizes). Each customer gets game.free_plays_per_day
 * plays per game per day; a client token makes repeated submits idempotent.
 * Won points are recorded as pending entries in the reward ledger for the
 * rewards engine to release; this controller never credits a wallet itself.
 */
class CustomerGameController extends Controller
{
    private const TABLES = ['am_games', 'am_game_prizes', 'am_game_plays'];

    public function __construct(private readonly CustomerFeatureAccess $access)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $this->access->assertEnabled($request, 'customer.games');

        if (! $this->tablesReady()) {
            return response()->json(['available' => false, 'games' => [], 'message' => 'Explore & Win is not available on this server yet.']);
        }

        $user = $request->user();
        $today = now()->toDateString();
        $games = DB::table('am_games')->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();

        $playsToday = DB::table('am_game_plays')
            ->where('user_id', $user->id)->where('day_key', $today)
            ->groupBy('game_key')->selectRaw('game_key, COUNT(*) as c')->pluck('c', 'game_key');

        $out = [];
        foreach ($games as $game) {
            $plays = (int) ($playsToday[$game->game_key] ?? 0);
            $free = (int) $game->free_plays_per_day;
            $out[] = [
                'key' => $game->game_key,
                'name' => $game->name,
                'description' => $game->description,
                'free_plays_per_day' => $free,
                'plays_today' => $plays,
                'remaining_today' => max(0, $free - $plays),
                'can_play' => $plays < $free,
                'prizes' => $this->publicPrizes($game->game_key),
                'recent_wins' => $this->recentWins($game->game_key),
            ];
        }

        return response()->json(['available' => true, 'games' => $out]);
    }

    public function play(Request $request, string $game): JsonResponse
    {
        $this->access->assertEnabled($request, 'customer.games');
        $request->validate([
            'client_token' => ['nullable', 'string', 'max:80', 'regex:/^[A-Za-z0-9_-]+$/'],
        ]);

        if (! $this->tablesReady()) {
            return response()->json(['message' => 'Explore & Win is not available on this server yet.'], 503);
        }

        $rule = DB::table('am_games')->where('game_key', $game)->where('is_active', true)->first();
        abort_if(! $rule, 404, 'This game is not available.');

        $user = $request->user();
        $token = (string) ($request->input('client_token') ?: Str::uuid());
        $idempotency = "u{$user->id}:{$game}:{$token}";

        // A retried submit returns the first result instead of playing twice.
        $existing = DB::table('am_game_plays')->where('idempotency_key', $idempotency)->first();
        if ($existing && (int) $existing->user_id === (int) $user->id) {
            return response()->json($this->playPayload($rule, $existing, true));
        }

        $lock = Cache::lock("game-play:{$user->id}:{$game}", 8);
        if (! $lock->get()) {
            return response()->json(['message' => 'A play is already in progress. Please wait a moment.'], 429);
        }

        try {
            $existing = DB::table('am_game_plays')->where('idempotency_key', $idempotency)->first();
            if ($existing) {
                return response()->json($this->playPayload($rule, $existing, true));
            }

            $today = now()->toDateString();
            $plays = (int) DB::table('am_game_plays')
                ->where('user_id', $user->id)->where('game_key', $game)->where('day_key', $today)->count();
            if ($plays >= (int) $rule->free_plays_per_day) {
                return response()->json([
                    'code' => 'game_limit',
                    'message' => 'You have used today\'s free plays for this game. Come back tomorrow.',
                    'remaining_today' => 0,
                    'can_play' => false,
                ], 429);
            }

            $play = DB::transaction(function () use ($user, $rule, $game, $today, $idempotency, $token) {
                $prize = $this->pickPrize($game, $today);
                abort_if(! $prize, 503, 'This game has no active prizes yet.');

                $won = $prize->prize_type === 'points' && (int) $prize->points > 0;
                $now = now();
                $playId = DB::table('am_game_plays')->insertGetId([
                    'user_id' => $user->id,
                    'game_key' => $game,
                    'day_key' => $today,
                    'prize_id' => $prize->id,
                    'prize_key' => $prize->prize_key,
                    'prize_label' => $prize->label,
                    'prize_type' => $prize->prize_type,
                    'points' => $won ? (int) $prize->points : 0,
                    'status' => $won ? 'won' : 'lost',
                    'source' => 'daily_free',
                    'idempotency_key' => $idempotency,
                    'played_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                if ($won) {
                    $this->recordPendingReward($user->id, $game, $playId, $prize, $today, $now);
                }

                return DB::table('am_game_plays')->where('id', $playId)->first();
            }, 3);

            return response()->json($this->playPayload($rule, $play, false));
        } finally {
            $lock->release();
        }
    }

    private function tablesReady(): bool
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) return false;
        }
        return true;
    }

    private function publicPrizes(string $game): array
    {
        return DB::table('am_game_prizes')->where('game_key', $game)->where('is_active', true)
            ->orderBy('sort_order')->orderBy('id')
            ->get(['prize_key', 'label', 'prize_type', 'points'])
            ->map(fn ($p) => [
                'key' => $p->prize_key,
                'label' => $p->label,
                'type' => $p->prize_type,
                'points' => (int) $p->points,
            ])->all();
    }

    private function recentWins(string $game): array
    {
        return DB::table('am_game_plays')
            ->where('game_key', $game)->where('status', 'won')
            ->where('played_at', '>=', now()->subDays(2))
            ->orderByDesc('id')->limit(8)
            ->get(['prize_label', 'points', 'played_at'])
            ->map(fn ($p) => ['label' => $p->prize_label, 'points' => (int) $p->points, 'played_at' => $p->played_at])
            ->all();
    }

    /**
     * Weighted random pick; prizes whose daily_limit is used up today are
     * skipped. Weights are re-normalised over the remaining prizes.
     */
    private function pickPrize(string $game, string $today): ?object
    {
        $prizes = DB::table('am_game_prizes')->where('game_key', $game)->where('is_active', true)
            ->where('weight', '>', 0)->orderBy('sort_order')->orderBy('id')->get();
        if ($prizes->isEmpty()) return null;

        $wonToday = DB::table('am_game_plays')
            ->where('day_key', $today)->where('status', 'won')->whereNotNull('prize_id')
            ->groupBy('prize_id')->selectRaw('prize_id, COUNT(*) as c')->pluck('c', 'prize_id');

        $eligible = $prizes->filter(function ($p) use ($wonToday) {
            $limit = (int) $p->daily_limit;
            return $limit <= 0 || (int) ($wonToday[$p->id] ?? 0) < $limit;
        })->values();
        if ($eligible->isEmpty()) return null;

        $total = (int) $eligible->sum(fn ($p) => (int) $p->weight);
        $roll = random_int(1, $total);
        foreach ($eligible as $p) {
            $roll -= (int) $p->weight;
            if ($roll <= 0) return $p;
        }
        return $eligible->last();
    }

    /**
     * Records the win as a pending canonical reward-ledger entry, so the
     * rewards centre and the reward engine (not the game) release it.
     */
    private function recordPendingReward(int $userId, string $game, int $playId, object $prize, string $today, $now): void
    {
        if (! Schema::hasTable('am_reward_ledger_entries')) return;

        $key = 'game-play:'.$playId;
        if (DB::table('am_reward_ledger_entries')->where('idempotency_key', $key)->exists()) return;

        DB::table('am_reward_ledger_entries')->insert([
            'source_type' => 'game_play',
            'source_id' => $playId,
            'reward_key' => "game_{$game}_win",
            'beneficiary_type' => 'customer',
            'beneficiary_id' => $userId,
            'asset_type' => 'action_points',
            'asset_code' => strtoupper("GAME_{$game}_WIN"),
            'amount' => 0,
            'points' => (int) $prize->points,
            'currency_code' => null,
            'country_id' => null,
            'country_code' => null,
            'store_id' => null,
            'rule_version_id' => null,
            'source_completed_at' => $now,
            'eligible_at' => $now,
            'status' => 'pending',
            'idempotency_key' => $key,
            'source_snapshot' => json_encode([
                'game' => $game,
                'prize_key' => $prize->prize_key,
                'prize_label' => $prize->label,
                'day' => $today,
            ], JSON_UNESCAPED_UNICODE),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function playPayload(object $rule, object $play, bool $already): array
    {
        $today = now()->toDateString();
        $plays = (int) DB::table('am_game_plays')
            ->where('user_id', $play->user_id)->where('game_key', $rule->game_key)->where('day_key', $today)->count();
        $free = (int) $rule->free_plays_per_day;
        $prizes = $this->publicPrizes($rule->game_key);
        $index = null;
        foreach ($prizes as $i => $prize) {
            if ($prize['key'] === $play->prize_key) { $index = $i; break; }
        }

        return [
            'already' => $already,
            'play_id' => (int) $play->id,
            'game' => $rule->game_key,
            'status' => $play->status,
            'won' => $play->status === 'won',
            'points' => (int) $play->points,
            'prize' => [
                'key' => $play->prize_key,
                'label' => $play->prize_label,
                'type' => $play->prize_type,
                'points' => (int) $play->points,
                'index' => $index,
            ],
            'prizes' => $prizes,
            'free_plays_per_day' => $free,
            'plays_today' => $plays,
            'remaining_today' => max(0, $free - $plays),
            'can_play' => $plays < $free,
            'played_at' => $play->played_at,
        ];
    }
}
