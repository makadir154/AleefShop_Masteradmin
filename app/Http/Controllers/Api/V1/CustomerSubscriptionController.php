<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Services\CustomerFeatureAccess;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase C - Subscribe & Save.
 *
 * A vendor publishes a recurring plan on a product; a customer subscribes
 * with a quantity and preferred delivery slot, then pauses, skips a cycle or
 * cancels. Money never moves here: renewals are charged by the renewal job,
 * which records 'renewed' / 'payment_failed' events in the same history.
 */
class CustomerSubscriptionController extends Controller
{
    private const TABLES = ['am_subscription_plans', 'am_customer_subscriptions', 'am_subscription_events'];

    public function __construct(private readonly CustomerFeatureAccess $access)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $this->access->assertEnabled($request, 'customer.subscribe_save');

        if (! $this->tablesReady()) {
            return response()->json(['available' => false, 'subscriptions' => [], 'plans' => [], 'message' => 'Subscribe & Save is not available on this server yet.']);
        }

        $user = $request->user();
        $rows = DB::table('am_customer_subscriptions')
            ->where('user_id', $user->id)
            ->orderByRaw("CASE status WHEN 'active' THEN 0 WHEN 'paused' THEN 1 WHEN 'completed' THEN 2 ELSE 3 END")
            ->orderByDesc('id')->limit(50)->get();

        $plans = $this->planQuery($this->zoneId($request))->get();

        return response()->json([
            'available' => true,
            'subscriptions' => $rows->map(fn ($row) => $this->formatSubscription($row))->values()->all(),
            'plans' => $plans->map(fn ($row) => $this->formatPlan($row))->values()->all(),
        ]);
    }

    public function show(Request $request, int $subscription): JsonResponse
    {
        $this->access->assertEnabled($request, 'customer.subscribe_save');
        if (! $this->tablesReady()) {
            return response()->json(['available' => false, 'message' => 'Subscribe & Save is not available on this server yet.'], 503);
        }
        $row = $this->ownedRow($request, $subscription);
        if (! $row) {
            return response()->json(['message' => 'Subscription not found.'], 404);
        }
        $data = $this->formatSubscription($row);
        $data['history'] = DB::table('am_subscription_events')
            ->where('subscription_id', $subscription)
            ->orderByDesc('id')->limit(20)
            ->get(['event_type', 'note', 'created_at'])
            ->map(fn ($e) => ['event' => $e->event_type, 'note' => $e->note, 'at' => $e->created_at])
            ->all();
        return response()->json(['available' => true, 'subscription' => $data]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->access->assertEnabled($request, 'customer.subscribe_save');
        $validated = $request->validate([
            'plan_id' => ['required', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:20'],
            'delivery_slot' => ['nullable', 'string', 'max:60'],
        ]);
        if (! $this->tablesReady()) {
            return response()->json(['message' => 'Subscribe & Save is not available on this server yet.'], 503);
        }

        $user = $request->user();
        $plan = DB::table('am_subscription_plans')->where('id', (int) $validated['plan_id'])->where('is_active', true)->first();
        if (! $plan) {
            return response()->json(['message' => 'This plan is no longer available.', 'code' => 'plan_unavailable'], 404);
        }
        $zoneId = $this->zoneId($request);
        if ($plan->zone_id !== null && $zoneId !== null && (int) $plan->zone_id !== $zoneId) {
            return response()->json(['message' => 'This plan is for another delivery zone.', 'code' => 'zone_mismatch'], 403);
        }
        $product = $this->findProduct((int) $plan->product_id);
        if (! $product) {
            return response()->json(['message' => 'The product for this plan is no longer listed.', 'code' => 'product_unavailable'], 404);
        }

        $existing = DB::table('am_customer_subscriptions')
            ->where('user_id', $user->id)->where('plan_id', $plan->id)->where('status', 'active')->first();
        if ($existing) {
            // idempotent retry: same plan already active for this customer
            return $this->show($request, (int) $existing->id);
        }

        $now = now();
        $id = DB::table('am_customer_subscriptions')->insertGetId([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'product_id' => $plan->product_id,
            'store_id' => $plan->store_id,
            'quantity' => (int) ($validated['quantity'] ?? 1),
            'delivery_slot' => $validated['delivery_slot'] ?? $plan->delivery_slot,
            'status' => 'active',
            'cycles_done' => 0,
            'next_run_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->logEvent($id, 'created', $now);

        return $this->show($request, (int) $id);
    }

    public function update(Request $request, int $subscription): JsonResponse
    {
        $this->access->assertEnabled($request, 'customer.subscribe_save');
        $validated = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1', 'max:20'],
            'delivery_slot' => ['nullable', 'string', 'max:60'],
        ]);
        if (! $this->tablesReady()) {
            return response()->json(['message' => 'Subscribe & Save is not available on this server yet.'], 503);
        }
        $row = $this->ownedRow($request, $subscription);
        if (! $row) {
            return response()->json(['message' => 'Subscription not found.'], 404);
        }
        if (! in_array($row->status, ['active', 'paused'], true)) {
            return response()->json(['message' => 'This subscription can no longer be changed.', 'code' => 'subscription_closed'], 409);
        }

        $changes = [];
        if (array_key_exists('quantity', $validated) && $validated['quantity'] !== null && (int) $validated['quantity'] !== (int) $row->quantity) {
            $changes['quantity'] = (int) $validated['quantity'];
            $this->logEvent($subscription, 'quantity_changed', $row->quantity.' -> '.$changes['quantity']);
        }
        if (array_key_exists('delivery_slot', $validated) && $validated['delivery_slot'] !== $row->delivery_slot) {
            $changes['delivery_slot'] = $validated['delivery_slot'];
            $this->logEvent($subscription, 'slot_changed', (string) $validated['delivery_slot']);
        }
        if ($changes) {
            $changes['updated_at'] = now();
            DB::table('am_customer_subscriptions')->where('id', $subscription)->update($changes);
        }

        return $this->show($request, $subscription);
    }

    public function pause(Request $request, int $subscription): JsonResponse
    {
        return $this->transition($request, $subscription, 'pause');
    }

    public function resume(Request $request, int $subscription): JsonResponse
    {
        return $this->transition($request, $subscription, 'resume');
    }

    public function skip(Request $request, int $subscription): JsonResponse
    {
        return $this->transition($request, $subscription, 'skip');
    }

    public function cancel(Request $request, int $subscription): JsonResponse
    {
        return $this->transition($request, $subscription, 'cancel');
    }

    private function transition(Request $request, int $subscription, string $action): JsonResponse
    {
        $this->access->assertEnabled($request, 'customer.subscribe_save');
        if (! $this->tablesReady()) {
            return response()->json(['message' => 'Subscribe & Save is not available on this server yet.'], 503);
        }

        $outcome = DB::transaction(function () use ($request, $subscription, $action): array {
            $row = DB::table('am_customer_subscriptions')
                ->where('id', $subscription)->where('user_id', $request->user()->id)
                ->lockForUpdate()->first();
            if (! $row) {
                return ['status' => 404, 'body' => ['message' => 'Subscription not found.']];
            }

            $now = now();
            $update = ['updated_at' => $now];

            if ($action === 'pause') {
                if ($row->status === 'paused') {
                    return ['status' => 200, 'body' => null]; // idempotent
                }
                if ($row->status !== 'active') {
                    return ['status' => 409, 'body' => ['message' => 'Only an active subscription can be paused.', 'code' => 'invalid_state']];
                }
                $update += ['status' => 'paused', 'paused_at' => $now];
                $event = 'paused';
            } elseif ($action === 'resume') {
                if ($row->status === 'active') {
                    return ['status' => 200, 'body' => null]; // idempotent
                }
                if ($row->status !== 'paused') {
                    return ['status' => 409, 'body' => ['message' => 'Only a paused subscription can be resumed.', 'code' => 'invalid_state']];
                }
                $nextRun = $row->next_run_at ? Carbon::parse($row->next_run_at) : $now;
                if ($nextRun->lessThan($now)) {
                    $nextRun = $now; // missed cycles while paused are not charged
                }
                $update += ['status' => 'active', 'paused_at' => null, 'next_run_at' => $nextRun];
                $event = 'resumed';
            } elseif ($action === 'skip') {
                if ($row->status !== 'active') {
                    return ['status' => 409, 'body' => ['message' => 'Only an active subscription can skip a delivery.', 'code' => 'invalid_state']];
                }
                $plan = DB::table('am_subscription_plans')->where('id', $row->plan_id)->first();
                $base = $row->next_run_at ? Carbon::parse($row->next_run_at) : $now;
                $update['next_run_at'] = $this->advance($base, $plan);
                $event = 'skipped';
            } else { // cancel
                if ($row->status === 'cancelled') {
                    return ['status' => 200, 'body' => null]; // idempotent
                }
                if (! in_array($row->status, ['active', 'paused'], true)) {
                    return ['status' => 409, 'body' => ['message' => 'This subscription can no longer be cancelled.', 'code' => 'invalid_state']];
                }
                $update += ['status' => 'cancelled', 'cancelled_at' => $now];
                $event = 'cancelled';
            }

            DB::table('am_customer_subscriptions')->where('id', $subscription)->update($update);
            $this->logEvent($subscription, $event, $event === 'skipped' ? 'next delivery '.Carbon::parse($update['next_run_at'])->toDateString() : null, $now);

            return ['status' => 200, 'body' => null];
        });

        if ($outcome['body'] !== null) {
            return response()->json($outcome['body'], $outcome['status']);
        }
        return $this->show($request, $subscription);
    }

    private function ownedRow(Request $request, int $subscription): ?object
    {
        return DB::table('am_customer_subscriptions')
            ->where('id', $subscription)->where('user_id', $request->user()->id)->first();
    }

    private function planQuery(?int $zoneId)
    {
        return DB::table('am_subscription_plans')
            ->where('is_active', true)
            ->where(function ($q) use ($zoneId) {
                $q->whereNull('zone_id');
                if ($zoneId !== null) {
                    $q->orWhere('zone_id', $zoneId);
                }
            })
            ->orderBy('id')->limit(50);
    }

    private function formatPlan(object $plan): array
    {
        return [
            'id' => (int) $plan->id,
            'name' => $plan->name,
            'product_id' => (int) $plan->product_id,
            'store_id' => $plan->store_id !== null ? (int) $plan->store_id : null,
            'zone_id' => $plan->zone_id !== null ? (int) $plan->zone_id : null,
            'interval_type' => $plan->interval_type,
            'interval_days' => $plan->interval_days !== null ? (int) $plan->interval_days : null,
            'discount_percent' => (float) $plan->discount_percent,
            'delivery_slot' => $plan->delivery_slot,
            'max_cycles' => $plan->max_cycles !== null ? (int) $plan->max_cycles : null,
            'product' => $this->productCard((int) $plan->product_id),
        ];
    }

    private function formatSubscription(object $row): array
    {
        $plan = DB::table('am_subscription_plans')->where('id', $row->plan_id)->first();
        $product = $this->productCard((int) $row->product_id);
        $discount = $plan ? (float) $plan->discount_percent : 0.0;
        $unitPrice = $product ? (float) $product['price'] : null;

        return [
            'id' => (int) $row->id,
            'plan_id' => (int) $row->plan_id,
            'status' => $row->status,
            'quantity' => (int) $row->quantity,
            'delivery_slot' => $row->delivery_slot,
            'next_run_at' => $row->next_run_at,
            'cycles_done' => (int) $row->cycles_done,
            'paused_at' => $row->paused_at,
            'cancelled_at' => $row->cancelled_at,
            'created_at' => $row->created_at,
            'plan' => $plan ? [
                'id' => (int) $plan->id,
                'name' => $plan->name,
                'interval_type' => $plan->interval_type,
                'interval_days' => $plan->interval_days !== null ? (int) $plan->interval_days : null,
                'discount_percent' => $discount,
                'max_cycles' => $plan->max_cycles !== null ? (int) $plan->max_cycles : null,
            ] : null,
            'product' => $product,
            // price is revalidated on every read: the customer always sees today's price
            'pricing' => [
                'unit_price' => $unitPrice,
                'discount_percent' => $discount,
                'discounted_unit' => $unitPrice !== null ? round($unitPrice * (1 - $discount / 100), 3) : null,
            ],
        ];
    }

    private function productCard(int $productId): ?array
    {
        try {
            $item = $this->findProduct($productId);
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

    private function findProduct(int $productId): ?Item
    {
        if ($productId <= 0) {
            return null;
        }
        return Item::withoutGlobalScopes()->where('id', $productId)->first();
    }

    private function advance(Carbon $base, ?object $plan): Carbon
    {
        $type = $plan->interval_type ?? 'monthly';
        if ($type === 'weekly') {
            return $base->copy()->addDays(7);
        }
        if ($type === 'biweekly') {
            return $base->copy()->addDays(14);
        }
        if ($type === 'custom') {
            return $base->copy()->addDays(max(1, (int) ($plan->interval_days ?? 30)));
        }
        return $base->copy()->addMonthNoOverflow();
    }

    private function logEvent(int $subscriptionId, string $type, ?string $note = null, $at = null): void
    {
        DB::table('am_subscription_events')->insert([
            'subscription_id' => $subscriptionId,
            'event_type' => $type,
            'note' => $note,
            'created_at' => $at ?? now(),
        ]);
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
