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
 * Phase C - Group Buy.
 *
 * A join reserves a seat in an open group; payment and order creation are
 * not done here. Seats are counted under a row lock so two customers
 * joining the last seat at once can never exceed max_participants, and a
 * repeated join by the same customer is idempotent.
 */
class CustomerGroupBuyController extends Controller
{
    private const TABLES = ['am_group_buys', 'am_group_buy_members'];

    public function __construct(private readonly CustomerFeatureAccess $access)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $this->access->assertEnabled($request, 'customer.group_buy');

        if (! $this->tablesReady()) {
            return response()->json(['available' => false, 'groups' => [], 'mine' => [], 'message' => 'Group Buy is not available on this server yet.']);
        }

        $user = $request->user();
        $zoneId = $this->zoneId($request);
        $open = $this->openQuery($zoneId)->limit(50)->get();

        $memberships = DB::table('am_group_buy_members')
            ->where('user_id', $user->id)->where('status', 'joined')
            ->pluck('quantity', 'group_buy_id');

        $groups = [];
        foreach ($open as $row) {
            $groups[] = $this->formatGroup($row, $memberships);
        }

        $mine = array_values(array_filter($groups, fn ($g) => $g['joined']));

        return response()->json(['available' => true, 'groups' => $groups, 'mine' => $mine]);
    }

    public function show(Request $request, int $group): JsonResponse
    {
        $this->access->assertEnabled($request, 'customer.group_buy');
        if (! $this->tablesReady()) {
            return response()->json(['available' => false, 'message' => 'Group Buy is not available on this server yet.'], 503);
        }
        $row = DB::table('am_group_buys')->where('id', $group)->first();
        if (! $row) {
            return response()->json(['message' => 'Group not found.'], 404);
        }
        $membership = DB::table('am_group_buy_members')
            ->where('group_buy_id', $group)->where('user_id', $request->user()->id)->where('status', 'joined')
            ->pluck('quantity', 'group_buy_id');
        $g = $this->formatGroup($row, $membership);
        $g['members_preview'] = DB::table('am_group_buy_members')
            ->where('group_buy_id', $group)->where('status', 'joined')
            ->orderByDesc('id')->limit(8)
            ->selectRaw('user_id, quantity, joined_at, created_at')->get();
        return response()->json(['available' => true, 'group' => $g]);
    }

    public function join(Request $request, int $group): JsonResponse
    {
        $this->access->assertEnabled($request, 'customer.group_buy');
        $request->validate(['quantity' => ['nullable', 'integer', 'min:1', 'max:20']]);

        if (! $this->tablesReady()) {
            return response()->json(['message' => 'Group Buy is not available on this server yet.'], 503);
        }

        $user = $request->user();
        $quantity = (int) ($request->input('quantity') ?? 1);
        $zoneId = $this->zoneId($request);

        $outcome = DB::transaction(function () use ($group, $user, $quantity, $zoneId): array {
            $row = DB::table('am_group_buys')->where('id', $group)->lockForUpdate()->first();
            if (! $row) {
                return ['status' => 404, 'body' => ['message' => 'Group not found.']];
            }
            if ($row->zone_id !== null && $zoneId !== null && (int) $row->zone_id !== $zoneId) {
                return ['status' => 403, 'body' => ['message' => 'This group is for another delivery zone.']];
            }
            if ($row->status !== 'active') {
                return ['status' => 409, 'body' => ['message' => 'This group is no longer open.', 'code' => 'group_closed']];
            }
            if ($row->ends_at !== null && now()->greaterThan($row->ends_at)) {
                DB::table('am_group_buys')->where('id', $group)->update(['status' => 'expired', 'updated_at' => now()]);
                return ['status' => 409, 'body' => ['message' => 'This group has ended.', 'code' => 'group_closed']];
            }

            $existing = DB::table('am_group_buy_members')
                ->where('group_buy_id', $group)->where('user_id', $user->id)->first();

            if ($existing && $existing->status === 'joined') {
                // idempotent retry: already seated
                return ['status' => 200, 'body' => null];
            }

            // a re-join after leaving cannot take a seat someone else now holds
            $seatsTaken = (int) DB::table('am_group_buy_members')
                ->where('group_buy_id', $group)->where('status', 'joined')->count();
            $cap = $row->max_participants !== null ? (int) $row->max_participants : null;
            if ($cap !== null && $seatsTaken >= $cap) {
                return ['status' => 409, 'body' => ['message' => 'This group is full.', 'code' => 'group_full']];
            }

            $now = now();
            if ($existing) {
                DB::table('am_group_buy_members')->where('id', $existing->id)->update([
                    'quantity' => $quantity, 'unit_price' => $row->group_price, 'status' => 'joined',
                    'cancelled_at' => null, 'updated_at' => $now,
                ]);
            } else {
                DB::table('am_group_buy_members')->insert([
                    'group_buy_id' => $group, 'user_id' => $user->id, 'quantity' => $quantity,
                    'unit_price' => $row->group_price, 'status' => 'joined', 'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            $joined = $seatsTaken + 1;
            $target = $cap !== null ? $cap : (int) $row->min_participants;
            $filled = $joined >= $target;
            DB::table('am_group_buys')->where('id', $group)->update([
                'joined_count' => $joined,
                'status' => $filled ? 'filled' : 'active',
                'filled_at' => $filled ? $now : null,
                'updated_at' => $now,
            ]);

            return ['status' => 200, 'body' => null];
        });

        if ($outcome['body'] !== null) {
            return response()->json($outcome['body'], $outcome['status']);
        }

        return $this->show($request, $group);
    }

    public function leave(Request $request, int $group): JsonResponse
    {
        $this->access->assertEnabled($request, 'customer.group_buy');
        if (! $this->tablesReady()) {
            return response()->json(['message' => 'Group Buy is not available on this server yet.'], 503);
        }

        $user = $request->user();
        $outcome = DB::transaction(function () use ($group, $user): array {
            $row = DB::table('am_group_buys')->where('id', $group)->lockForUpdate()->first();
            if (! $row) {
                return ['status' => 404, 'body' => ['message' => 'Group not found.']];
            }
            $existing = DB::table('am_group_buy_members')
                ->where('group_buy_id', $group)->where('user_id', $user->id)->where('status', 'joined')->first();
            if (! $existing) {
                return ['status' => 200, 'body' => null]; // idempotent
            }
            if ($row->status === 'filled') {
                return ['status' => 409, 'body' => ['message' => 'The group is already complete and cannot change.', 'code' => 'group_closed']];
            }

            $now = now();
            DB::table('am_group_buy_members')->where('id', $existing->id)->update([
                'status' => 'cancelled', 'cancelled_at' => $now, 'updated_at' => $now,
            ]);
            $joined = max(0, (int) DB::table('am_group_buy_members')
                ->where('group_buy_id', $group)->where('status', 'joined')->count());
            DB::table('am_group_buys')->where('id', $group)->update(['joined_count' => $joined, 'updated_at' => $now]);
            return ['status' => 200, 'body' => null];
        });

        if ($outcome['body'] !== null) {
            return response()->json($outcome['body'], $outcome['status']);
        }
        return $this->show($request, $group);
    }

    private function openQuery(?int $zoneId)
    {
        return DB::table('am_group_buys')
            ->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->where(function ($q) use ($zoneId) {
                $q->whereNull('zone_id');
                if ($zoneId !== null) {
                    $q->orWhere('zone_id', $zoneId);
                }
            })
            ->orderByRaw('ends_at IS NULL')->orderBy('ends_at');
    }

    private function formatGroup(object $row, $memberships): array
    {
        $joinedQty = (int) ($memberships[$row->id] ?? 0);
        $cap = $row->max_participants !== null ? (int) $row->max_participants : null;
        return [
            'id' => (int) $row->id,
            'title' => $row->title,
            'description' => $row->description,
            'product_id' => $row->product_id !== null ? (int) $row->product_id : null,
            'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
            'zone_id' => $row->zone_id !== null ? (int) $row->zone_id : null,
            'group_price' => $row->group_price !== null ? (float) $row->group_price : null,
            'regular_price' => $row->regular_price !== null ? (float) $row->regular_price : null,
            'min_participants' => (int) $row->min_participants,
            'max_participants' => $cap,
            'joined_count' => (int) $row->joined_count,
            'seats_left' => $cap !== null ? max(0, $cap - (int) $row->joined_count) : null,
            'ends_at' => $row->ends_at,
            'status' => $row->status,
            'joined' => $joinedQty > 0,
            'my_quantity' => $joinedQty,
            'product' => $this->productCard($row->product_id),
        ];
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

    private function zoneId(Request $request): ?int
    {
        $raw = $request->header('zoneId') ?? $request->query('zoneId');
        $raw = is_array($raw) ? ($raw[0] ?? null) : $raw;
        if ($raw === null || $raw === '') {
            return null;
        }
        $decoded = json_decode((string) $raw, true);
        $value = is_array($decoded) ? ($decoded[0] ?? null) : $decoded;
        return is_numeric($value) ? (int) $value : null;
    }

    private function tablesReady(): bool
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                return false;
            }
        }
        return true;
    }
}
