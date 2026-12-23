<?php

namespace App\Services;

use App\Jobs\SettleOrderRewardsAfterSevenDays;
use App\Jobs\DeliverOrderRewardNotification;
use App\Models\Order;
use App\Models\AdminWallet;
use App\Models\StorePanel\Sale;
use App\Models\StorePanel\User as StorePanelUser;
use App\StorePanel\Services\LoyaltyPointService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class OrderRewardSettlementService
{
    public const HOLD_WINDOW_DAYS = 7;

    public function openCompletedOrder(Order $order): ?object
    {
        if ((string) $order->order_status !== 'delivered' || (string) $order->payment_status !== 'paid') {
            return null;
        }

        $completedAt = Carbon::parse($order->delivered_at ?: $order->updated_at ?: now());
        $paymentEvidence = $this->resolveFullyPaidAt($order);
        if (! $paymentEvidence['fully_paid_at']) {
            // Keep unverifiable/imported paid orders visible for Admin review;
            // never start the seven-day timer from an unrelated timestamp.
            return DB::transaction(function () use ($order, $completedAt, $paymentEvidence) {
                $existing = DB::table('aleefshop_order_reward_settlements')
                    ->where('source_type', 'order')->where('source_id', (int) $order->id)
                    ->lockForUpdate()->first();
                if ($existing) return $existing;
                $id = DB::table('aleefshop_order_reward_settlements')->insertGetId([
                    'source_type' => 'order', 'source_id' => (int) $order->id,
                    'store_id' => (int) ($order->store_id ?: 0) ?: null,
                    'customer_id' => (int) ($order->user_id ?: 0) ?: null,
                    'source_reference' => (string) ($order->order_no ?? $order->id),
                    'currency_code' => strtoupper(substr((string) ($order->currency_code ?? ''), 0, 3)) ?: null,
                    'status' => 'review_required', 'completed_at' => $completedAt,
                    'fully_paid_at' => null, 'eligible_at' => null,
                    'last_event_key' => 'missing_payment_event_evidence',
                    'source_snapshot' => json_encode([
                        'order_id' => (int) $order->id,
                        'reason' => 'Reliable fully-paid event timestamp unavailable',
                        'payment_evidence' => $paymentEvidence,
                    ]),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $this->event($id, 'payment_evidence_review_required', null, 'review_required', 'system', null,
                    'Paid order has no reliable final-payment timestamp. Seven-day timer was not started.');
                return DB::table('aleefshop_order_reward_settlements')->where('id', $id)->first();
            });
        }
        $fullyPaidAt = Carbon::parse($paymentEvidence['fully_paid_at']);
        $eligibleAt = $completedAt->greaterThan($fullyPaidAt)
            ? $completedAt->copy()->addDays(self::HOLD_WINDOW_DAYS)
            : $fullyPaidAt->copy()->addDays(self::HOLD_WINDOW_DAYS);
        $store = DB::table('stores')->where('id', (int) $order->store_id)->first();

        $settlement = DB::transaction(function () use ($order, $completedAt, $fullyPaidAt, $eligibleAt, $paymentEvidence, $store) {
            $row = DB::table('aleefshop_order_reward_settlements')
                ->where('source_type', 'order')
                ->where('source_id', (int) $order->id)
                ->lockForUpdate()
                ->first();

            if ($row && in_array($row->status, ['released', 'reversed'], true)) {
                return $row;
            }

            $payload = [
                'source_type' => 'order',
                'source_id' => (int) $order->id,
                'store_id' => (int) ($order->store_id ?: 0) ?: null,
                'vendor_id' => (int) ($store->vendor_id ?? 0) ?: null,
                'customer_id' => (int) ($order->user_id ?: 0) ?: null,
                'source_reference' => (string) ($order->order_no ?? $order->id),
                'currency_code' => strtoupper(substr((string) ($order->currency_code ?? ''), 0, 3)) ?: null,
                'status' => $row && ($row->status === 'held' || ($row->status === 'review_required' && $row->last_event_key !== 'missing_payment_event_evidence')) ? $row->status : 'pending',
                'last_event_key' => $row && $row->last_event_key === 'missing_payment_event_evidence' ? 'payment_evidence_confirmed' : ($row->last_event_key ?? null),
                'completed_at' => $completedAt,
                'fully_paid_at' => $fullyPaidAt,
                'eligible_at' => $eligibleAt,
                'source_snapshot' => json_encode([
                    'order_id' => (int) $order->id,
                    'fully_paid_at' => $fullyPaidAt->toISOString(),
                    'payment_evidence' => $paymentEvidence,
                    'order_status' => $order->order_status,
                    'payment_status' => $order->payment_status,
                    'order_amount' => (float) $order->order_amount,
                    'delivered_at' => $completedAt->toISOString(),
                ]),
                'updated_at' => now(),
            ];

            if ($row) {
                DB::table('aleefshop_order_reward_settlements')->where('id', $row->id)->update($payload);
                $settlementId = (int) $row->id;
            } else {
                $payload['created_at'] = now();
                $settlementId = (int) DB::table('aleefshop_order_reward_settlements')->insertGetId($payload);
                $this->event($settlementId, 'settlement_opened', null, 'pending', 'system', null, 'Seven-day order reward observation started.');
            }

            $this->captureLegacyOrderEntries($settlementId, (int) $order->id);
            app(OrderCommissionAssessmentService::class)->assess('order', $order, $settlementId);
            app(AleefShopRewardLedgerService::class)->syncLegacySettlement($settlementId);

            if (Schema::hasTable('aleefshop_order_financial_settlements')) {
                $financialHold = DB::table('aleefshop_order_financial_settlements')
                    ->where('order_id', (int) $order->id)
                    ->where('status', 'pending')
                    ->lockForUpdate()
                    ->first();

                if ($financialHold) {
                    $snapshot = json_decode((string) $financialHold->snapshot, true) ?: [];
                    $standardCommission = (float) ($snapshot['standard_admin_commission_component'] ?? 0);
                    $agreementCommission = (float) DB::table('aleefshop_order_reward_entries')
                        ->where('settlement_id', $settlementId)
                        ->where('ledger_table', 'aleefshop_commercial_agreement_charges')
                        ->where('entry_kind', 'money')
                        ->where('status', 'pending')
                        ->sum('amount');

                    // Negotiated Master Admin agreement commission replaces the
                    // default 6amMart commission component, while rider/other
                    // non-store commission items captured in the snapshot remain.
                    if ($agreementCommission > 0) {
                        DB::table('aleefshop_order_financial_settlements')
                            ->where('id', $financialHold->id)
                            ->update([
                                'admin_commission_delta' => round(
                                    (float) $financialHold->admin_commission_delta - $standardCommission + $agreementCommission,
                                    4
                                ),
                                'updated_at' => now(),
                            ]);
                    }

                    DB::table('aleefshop_order_financial_settlements')
                        ->where('id', $financialHold->id)
                        ->update([
                            'eligible_at' => $eligibleAt,
                            'updated_at' => now(),
                        ]);
                }
            }

            return DB::table('aleefshop_order_reward_settlements')->where('id', $settlementId)->first();
        });

        if ($settlement && $settlement->eligible_at && ! in_array($settlement->status, ['held', 'review_required'], true)) {
            $this->dispatchAt('order', (int) $order->id, Carbon::parse($settlement->eligible_at));
        }

        return $settlement;
    }

    /**
     * Resolve the timestamp at which the order became fully paid.
     *
     * A complete set of successful order_payments is preferred. When an
     * order transitions to paid (e.g. COD/manual settlement), the Order model
     * update timestamp is valid event evidence. Never substitute an unrelated
     * historical updated_at for imported/already-paid rows.
     */
    private function resolveFullyPaidAt(Order $order): array
    {
        if (! empty($order->fully_paid_at)) {
            return [
                'fully_paid_at' => $order->fully_paid_at,
                'source' => 'orders.fully_paid_at',
                'payment_ids' => [],
                'paid_amount' => (float) $order->order_amount,
                'currency_code' => strtoupper((string) ($order->currency_code ?? '')),
            ];
        }

        if (Schema::hasTable('order_payments')) {
            $payments = DB::table('order_payments')
                ->where('order_id', (int) $order->id)
                ->whereRaw('LOWER(payment_status) IN (?, ?, ?, ?)', ['paid', 'success', 'completed', 'captured'])
                ->orderBy('created_at')
                ->get(['id', 'amount', 'currency_code', 'exchange_rate', 'created_at', 'payment_status']);

            $paidAmount = (float) $payments->sum('amount');
            if ($payments->isNotEmpty() && $paidAmount + 0.009 >= (float) $order->order_amount) {
                $lastPayment = $payments->last();
                return [
                    'fully_paid_at' => $lastPayment->created_at,
                    'source' => 'order_payments',
                    'payment_ids' => $payments->pluck('id')->map(fn ($id) => (int) $id)->all(),
                    'paid_amount' => round($paidAmount, 4),
                    'currency_code' => strtoupper((string) ($lastPayment->currency_code ?: $order->currency_code)),
                ];
            }
        }

        if ($order->wasChanged('payment_status') && (string) $order->payment_status === 'paid') {
            return [
                'fully_paid_at' => $order->updated_at ?: now(),
                'source' => 'order_payment_status_transition',
                'payment_ids' => [],
                'paid_amount' => (float) $order->order_amount,
                'currency_code' => strtoupper((string) ($order->currency_code ?? '')),
            ];
        }

        return [
            'fully_paid_at' => null,
            'source' => 'missing_payment_event_evidence',
            'payment_ids' => [],
            'paid_amount' => 0,
            'currency_code' => strtoupper((string) ($order->currency_code ?? '')),
        ];
    }

    public function openPosSale(Sale $sale, ?int $customerId, float $earnedPoints): ?object
    {
        $storeId = (int) $sale->store_id;
        if (! $storeId || (string) $sale->status === 'cancelled') {
            return null;
        }

        $soldAt = Carbon::parse($sale->sold_at ?: $sale->created_at ?: now());
        $fullyPaid = (float) ($sale->due_amount ?? 0) <= 0.009;
        $store = DB::table('stores')->where('id', $storeId)->first();

        $settlement = DB::transaction(function () use ($sale, $customerId, $earnedPoints, $soldAt, $fullyPaid, $store, $storeId) {
            $row = DB::table('aleefshop_order_reward_settlements')
                ->where('source_type', 'pos_sale')
                ->where('source_id', (int) $sale->id)
                ->lockForUpdate()
                ->first();

            if ($row && in_array($row->status, ['released', 'reversed'], true)) {
                return $row;
            }

            $completedAt = null;
            $fullyPaidAt = null;
            if ($fullyPaid) {
                // For a sale created fully paid, created_at is the payment event.
                // For a later final payment, updated_at is captured by the POS
                // sale update that clears due_amount to zero.
                $fullyPaidAt = $row && $row->fully_paid_at
                    ? Carbon::parse($row->fully_paid_at)
                    : Carbon::parse($sale->updated_at ?: $sale->created_at ?: now());
                $completedAt = $row && $row->completed_at
                    ? Carbon::parse($row->completed_at)
                    : $soldAt->copy();
            }
            $eligibleBase = $completedAt && $fullyPaidAt
                ? ($completedAt->greaterThan($fullyPaidAt) ? $completedAt : $fullyPaidAt)
                : null;
            $eligibleAt = $eligibleBase ? $eligibleBase->copy()->addDays(self::HOLD_WINDOW_DAYS) : null;
            $payload = [
                'source_type' => 'pos_sale',
                'source_id' => (int) $sale->id,
                'store_id' => $storeId,
                'vendor_id' => (int) ($store->vendor_id ?? 0) ?: null,
                'customer_id' => $customerId ?: null,
                'source_reference' => (string) ($sale->invoice_no ?: $sale->id),
                'currency_code' => strtoupper(substr((string) (DB::table('warehouses')->where('id', $sale->warehouse_id)->value('currency_code') ?: config('currency.default', 'BDT')), 0, 3)),
                'status' => $row && in_array($row->status, ['held', 'review_required'], true) ? $row->status : 'pending',
                'completed_at' => $completedAt,
                'fully_paid_at' => $fullyPaidAt,
                'eligible_at' => $eligibleAt,
                'source_snapshot' => json_encode([
                    'sale_id' => (int) $sale->id,
                    'invoice_no' => $sale->invoice_no,
                    'total' => (float) $sale->total,
                    'paid_amount' => (float) $sale->paid_amount,
                    'due_amount' => (float) $sale->due_amount,
                    'fully_paid_at' => $fullyPaidAt?->toISOString(),
                ]),
                'updated_at' => now(),
            ];

            if ($row) {
                DB::table('aleefshop_order_reward_settlements')->where('id', $row->id)->update($payload);
                $settlementId = (int) $row->id;
            } else {
                $payload['created_at'] = now();
                $settlementId = (int) DB::table('aleefshop_order_reward_settlements')->insertGetId($payload);
                $this->event($settlementId, 'settlement_opened', null, 'pending', 'system', null, $fullyPaid
                    ? 'Seven-day POS reward observation started.'
                    : 'POS rewards remain pending until the sale is fully paid.');
            }

            $entryKey = 'pos-sale:' . (int) $sale->id . ':customer-loyalty';
            $existingEntry = DB::table('aleefshop_order_reward_entries')
                ->where('idempotency_key', $entryKey)
                ->lockForUpdate()
                ->first();

            if (! $existingEntry || $existingEntry->status === 'pending') {
                $entryPayload = [
                    'settlement_id' => $settlementId,
                    'reward_key' => 'customer_loyalty_points',
                    'beneficiary_type' => $customerId ? 'customer' : null,
                    'beneficiary_id' => $customerId ?: null,
                    'entry_kind' => 'points',
                    'amount' => 0,
                    'points' => round(max(0, $earnedPoints), 3),
                    'currency_code' => $payload['currency_code'],
                    'status' => 'pending',
                    'ledger_table' => null,
                    'ledger_id' => null,
                    'idempotency_key' => $entryKey,
                    'payload' => json_encode([
                        'source' => 'store_front_pos',
                        'sale_id' => (int) $sale->id,
                        'invoice_no' => $sale->invoice_no,
                        'store_id' => $storeId,
                        'reserved_for_release' => true,
                    ]),
                    'updated_at' => now(),
                ];

                if ($existingEntry) {
                    DB::table('aleefshop_order_reward_entries')->where('id', $existingEntry->id)->update($entryPayload);
                } elseif ($earnedPoints > 0 && $customerId) {
                    $entryPayload['created_at'] = now();
                    DB::table('aleefshop_order_reward_entries')->insert($entryPayload);
                }
            }

            app(OrderCommissionAssessmentService::class)->assess('pos_sale', $sale, $settlementId);
            app(AleefShopRewardLedgerService::class)->syncLegacySettlement($settlementId);

            return DB::table('aleefshop_order_reward_settlements')->where('id', $settlementId)->first();
        });

        if ($settlement && $settlement->eligible_at && ! in_array($settlement->status, ['held', 'review_required'], true)) {
            $this->dispatchAt('pos_sale', (int) $sale->id, Carbon::parse($settlement->eligible_at));
        }

        return $settlement;
    }

    public function hold(string $sourceType, int $sourceId, string $actorType, int $actorId, string $reason, bool $notifyCustomer = true): object
    {
        $validActor = in_array($actorType, ['admin', 'vendor'], true) && $actorId > 0;
        $validSystem = $actorType === 'system' && $actorId === 0;
        if (! ($validActor || $validSystem) || trim($reason) === '') {
            throw new RuntimeException('A valid Admin/Vendor actor or System lifecycle event and hold reason are required.');
        }

        return DB::transaction(function () use ($sourceType, $sourceId, $actorType, $actorId, $reason, $notifyCustomer) {
            $settlement = DB::table('aleefshop_order_reward_settlements')
                ->where('source_type', $sourceType)
                ->where('source_id', $sourceId)
                ->lockForUpdate()
                ->first();

            if (! $settlement) {
                throw new RuntimeException('Reward settlement record not found.');
            }
            if (in_array($settlement->status, ['released', 'reversed'], true)) {
                throw new RuntimeException('A released or reversed settlement cannot be held. Create a reversal/adjustment case instead.');
            }

            $existing = DB::table('aleefshop_order_reward_holds')
                ->where('settlement_id', $settlement->id)
                ->where('held_by_type', $actorType)
                ->where('held_by_id', $actorId)
                ->where('is_active', 1)
                ->first();

            if (! $existing) {
                DB::table('aleefshop_order_reward_holds')->insert([
                    'settlement_id' => $settlement->id,
                    'held_by_type' => $actorType,
                    'held_by_id' => $actorId,
                    'reason' => trim($reason),
                    'is_active' => 1,
                    'held_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('aleefshop_order_reward_settlements')->where('id', $settlement->id)->update([
                'status' => 'held',
                'last_event_key' => 'manual_hold',
                'updated_at' => now(),
            ]);

            $this->event((int) $settlement->id, 'manual_hold', $settlement->status, 'held', $actorType, $actorId, trim($reason));
            if ($notifyCustomer) {
                $this->queueCustomerNotice($settlement, 'reward_settlement_held', [
                    'message' => 'Your order rewards are temporarily on hold while the order is being reviewed.',
                    'reason' => trim($reason),
                ]);
            }

            return DB::table('aleefshop_order_reward_settlements')->where('id', $settlement->id)->first();
        });
    }

    public function notifyCustomer(string $sourceType, int $sourceId, string $actorType, int $actorId, string $message): void
    {
        if (! in_array($actorType, ['admin', 'vendor'], true) || $actorId < 1 || trim($message) === '') {
            throw new RuntimeException('A valid Admin/Vendor actor and customer message are required.');
        }

        DB::transaction(function () use ($sourceType, $sourceId, $actorType, $actorId, $message) {
            $settlement = DB::table('aleefshop_order_reward_settlements')
                ->where('source_type', $sourceType)
                ->where('source_id', $sourceId)
                ->lockForUpdate()
                ->first();

            if (! $settlement || ! $settlement->customer_id) {
                throw new RuntimeException('A customer-linked reward settlement was not found.');
            }

            $this->event((int) $settlement->id, 'manual_customer_notice', $settlement->status, $settlement->status, $actorType, $actorId, trim($message));
            $this->queueCustomerNotice($settlement, 'reward_settlement_manual_notice', [
                'message' => trim($message),
                'sent_by' => $actorType,
            ]);
        });
    }

    public function releaseHold(string $sourceType, int $sourceId, string $actorType, int $actorId, string $reason): object
    {
        return DB::transaction(function () use ($sourceType, $sourceId, $actorType, $actorId, $reason) {
            $settlement = DB::table('aleefshop_order_reward_settlements')
                ->where('source_type', $sourceType)
                ->where('source_id', $sourceId)
                ->lockForUpdate()
                ->first();

            if (! $settlement) {
                throw new RuntimeException('Reward settlement record not found.');
            }

            $holds = DB::table('aleefshop_order_reward_holds')
                ->where('settlement_id', $settlement->id)
                ->where('is_active', 1)
                ->lockForUpdate()
                ->get();

            $releasedAny = false;
            foreach ($holds as $hold) {
                $canRelease = ($hold->held_by_type === $actorType && (int) $hold->held_by_id === $actorId)
                    || ($actorType === 'admin');
                if (! $canRelease) {
                    continue;
                }

                DB::table('aleefshop_order_reward_holds')->where('id', $hold->id)->update([
                    'is_active' => 0,
                    'released_by_type' => $actorType,
                    'released_by_id' => $actorId,
                    'released_at' => now(),
                    'release_reason' => trim($reason),
                    'updated_at' => now(),
                ]);
                $releasedAny = true;
            }

            if (! $releasedAny) {
                throw new RuntimeException('No active hold can be released by this actor.');
            }

            $remaining = DB::table('aleefshop_order_reward_holds')
                ->where('settlement_id', $settlement->id)
                ->where('is_active', 1)
                ->exists();

            $newStatus = $remaining ? 'held' : 'pending';
            DB::table('aleefshop_order_reward_settlements')->where('id', $settlement->id)->update([
                'status' => $newStatus,
                'last_event_key' => 'hold_released',
                'updated_at' => now(),
            ]);

            $this->event((int) $settlement->id, 'hold_released', 'held', $newStatus, $actorType, $actorId, trim($reason));
            $this->queueCustomerNotice($settlement, 'reward_settlement_hold_released', [
                'message' => $remaining
                    ? 'One review hold was removed. Another review hold is still active.'
                    : 'The review hold on your order rewards has been removed.',
            ]);

            $fresh = DB::table('aleefshop_order_reward_settlements')->where('id', $settlement->id)->first();
            if (! $remaining && $fresh->eligible_at && Carbon::parse($fresh->eligible_at)->lte(now())) {
                $this->dispatchAt($sourceType, $sourceId, now());
            }

            return $fresh;
        });
    }

    /**
     * Order status changes are monitored during the seven-day window.
     * Refund/return/replacement requests create a System hold; rejected/cancelled
     * requests clear only System holds; final cancellation/refund reverses all
     * unreleased claims. Already released finance needs a separate reversal case.
     */
    public function monitorOrderLifecycle(Order $order): void
    {
        $sourceId = (int) $order->id;
        $status = strtolower((string) $order->order_status);
        $exists = DB::table('aleefshop_order_reward_settlements')
            ->where('source_type', 'order')->where('source_id', $sourceId)->exists();

        if (! $exists) {
            return;
        }

        if (in_array($status, [
            'refund_requested', 'return_requested',
            'replacement_requested', 'replacement_pending',
            'replacement_in_progress', 'return_approved',
        ], true)) {
            $this->hold('order', $sourceId, 'system', 0, 'Automatic review hold: order status changed to ' . $status . '.');
            return;
        }

        if (in_array($status, ['refund_request_canceled', 'return_rejected', 'replacement_rejected'], true)) {
            $this->clearSystemHolds('order', $sourceId, 'Automatic review completed: ' . $status . '.');
            return;
        }

        if (in_array($status, ['canceled', 'cancelled', 'failed', 'refunded', 'returned'], true)) {
            $settlement = DB::table('aleefshop_order_reward_settlements')
                ->where('source_type', 'order')->where('source_id', $sourceId)->first();

            if ($settlement && $settlement->released_at !== null) {
                DB::table('aleefshop_order_reward_settlements')->where('id', $settlement->id)->update([
                    'status' => 'review_required',
                    'last_event_key' => 'released_order_reversal_required',
                    'updated_at' => now(),
                ]);
                $this->event((int) $settlement->id, 'released_order_reversal_required', 'released', 'review_required', 'system', 0, 'The order was ' . $status . ' after the reward hold had already released. Finance reversal approval is required.');
                $this->queueCustomerNotice($settlement, 'reward_settlement_reversal_review', [
                    'message' => 'Your order was updated after reward release. The reward adjustment is under review.',
                ]);
                return;
            }

            $this->reverse('order', $sourceId, 'system', 0, 'Automatic reward reversal: order status changed to ' . $status . '.');
        }
    }

    private function clearSystemHolds(string $sourceType, int $sourceId, string $reason): void
    {
        DB::transaction(function () use ($sourceType, $sourceId, $reason) {
            $settlement = DB::table('aleefshop_order_reward_settlements')
                ->where('source_type', $sourceType)->where('source_id', $sourceId)
                ->lockForUpdate()->first();
            if (! $settlement) {
                return;
            }

            DB::table('aleefshop_order_reward_holds')
                ->where('settlement_id', $settlement->id)
                ->where('held_by_type', 'system')
                ->where('is_active', 1)
                ->update([
                    'is_active' => 0,
                    'released_by_type' => 'system',
                    'released_by_id' => 0,
                    'released_at' => now(),
                    'release_reason' => $reason,
                    'updated_at' => now(),
                ]);

            $remaining = DB::table('aleefshop_order_reward_holds')
                ->where('settlement_id', $settlement->id)->where('is_active', 1)->exists();
            $nextStatus = $remaining ? 'held' : 'pending';
            DB::table('aleefshop_order_reward_settlements')->where('id', $settlement->id)->update([
                'status' => $nextStatus, 'last_event_key' => 'system_hold_cleared', 'updated_at' => now(),
            ]);
            $this->event((int) $settlement->id, 'system_hold_cleared', 'held', $nextStatus, 'system', 0, $reason);
            $this->queueCustomerNotice($settlement, 'reward_settlement_hold_released', ['message' => 'The automated order review hold was removed.']);

            $fresh = DB::table('aleefshop_order_reward_settlements')->where('id', $settlement->id)->first();
            if (! $remaining && $fresh->eligible_at && Carbon::parse($fresh->eligible_at)->lte(now())) {
                $this->dispatchAt($sourceType, $sourceId, now());
            }
        });
    }

    public function reverse(string $sourceType, int $sourceId, string $actorType, ?int $actorId, string $reason): void
    {
        DB::transaction(function () use ($sourceType, $sourceId, $actorType, $actorId, $reason) {
            $settlement = DB::table('aleefshop_order_reward_settlements')
                ->where('source_type', $sourceType)
                ->where('source_id', $sourceId)
                ->lockForUpdate()
                ->first();

            if (! $settlement || $settlement->status === 'reversed') {
                return;
            }

            if ($settlement->status === 'released') {
                throw new RuntimeException('Released rewards require financial reversal entries, not a pending-settlement cancellation.');
            }

            DB::table('aleefshop_order_reward_entries')
                ->where('settlement_id', $settlement->id)
                ->whereIn('status', ['pending', 'held'])
                ->update(['status' => 'reversed', 'reversed_at' => now(), 'updated_at' => now()]);

            if ($sourceType === 'order' && Schema::hasTable('aleefshop_order_financial_settlements')) {
                DB::table('aleefshop_order_financial_settlements')
                    ->where('order_id', $sourceId)->where('status', 'pending')
                    ->update([
                        'status' => 'reversed',
                        'reversed_at' => now(),
                        'reversal_reason' => $reason,
                        'updated_at' => now(),
                    ]);
            }

            app(AleefShopRewardLedgerService::class)->markSettlementReversed((int) $settlement->id);

            DB::table('aleefshop_order_reward_settlements')->where('id', $settlement->id)->update([
                'status' => 'reversed',
                'reversed_at' => now(),
                'last_event_key' => 'settlement_reversed',
                'updated_at' => now(),
            ]);

            DB::table('aleefshop_order_reward_holds')->where('settlement_id', $settlement->id)->where('is_active', 1)
                ->update(['is_active' => 0, 'released_by_type' => $actorType, 'released_by_id' => $actorId, 'released_at' => now(), 'release_reason' => $reason, 'updated_at' => now()]);

            $this->event((int) $settlement->id, 'settlement_reversed', $settlement->status, 'reversed', $actorType, $actorId, $reason);
            $this->queueCustomerNotice($settlement, 'reward_settlement_reversed', [
                'message' => 'Rewards linked to this order were canceled as part of the order reversal.',
                'reason' => $reason,
            ]);
        });
    }

    public function hasSettlement(string $sourceType, int $sourceId): bool
    {
        return DB::table('aleefshop_order_reward_settlements')
            ->where('source_type', $sourceType)->where('source_id', $sourceId)->exists();
    }

    /**
     * Apply a confirmed POS return to entries that have not been released.
     * Returns true when legacy wallet reversals should be skipped because
     * the original reward was still pending at the time of the return.
     */
    public function applyPosSaleReturn(Sale $sale, object $saleReturn, float $earnedPointsReverse): bool
    {
        return DB::transaction(function () use ($sale, $saleReturn, $earnedPointsReverse) {
            $settlement = DB::table('aleefshop_order_reward_settlements')
                ->where('source_type', 'pos_sale')->where('source_id', (int) $sale->id)
                ->lockForUpdate()->first();

            if (! $settlement) {
                return false;
            }

            if ($settlement->released_at !== null || $settlement->status === 'released') {
                if ($settlement->status === 'released') {
                    $this->event((int) $settlement->id, 'pos_return_after_release', 'released', 'released', 'system', 0, 'POS return recorded after original reward release.');
                }
                return false;
            }

            if (in_array($settlement->status, ['reversed', 'review_required'], true)) {
                return $settlement->status === 'reversed';
            }

            $activeSystemHold = DB::table('aleefshop_order_reward_holds')
                ->where('settlement_id', $settlement->id)->where('held_by_type', 'system')->where('is_active', 1)->exists();
            if (! $activeSystemHold) {
                DB::table('aleefshop_order_reward_holds')->insert([
                    'settlement_id' => $settlement->id,
                    'held_by_type' => 'system',
                    'held_by_id' => 0,
                    'reason' => 'POS return / refund / exchange is being reconciled.',
                    'is_active' => 1,
                    'held_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            DB::table('aleefshop_order_reward_settlements')->where('id', $settlement->id)->update([
                'status' => 'held', 'last_event_key' => 'pos_return_review_hold', 'updated_at' => now(),
            ]);
            $this->event((int) $settlement->id, 'pos_return_review_hold', $settlement->status, 'held', 'system', 0, 'A confirmed POS return is being applied to pending rewards.');
            $this->queueCustomerNotice($settlement, 'reward_settlement_held', [
                'message' => 'Your rewards for this POS sale are temporarily on hold while the return is being reconciled.',
                'reason' => 'POS return / refund / exchange review.',
            ]);

            $entries = DB::table('aleefshop_order_reward_entries')
                ->where('settlement_id', $settlement->id)
                ->whereIn('status', ['pending', 'held'])
                ->lockForUpdate()->get();

            $saleTotal = max(0.01, (float) ($sale->total ?? 0));
            $returnRatio = min(1, max(0, (float) $saleReturn->total / $saleTotal));
            $adjustments = [];

            foreach ($entries as $entry) {
                $oldAmount = (float) $entry->amount;
                $oldPoints = (float) $entry->points;
                if ($entry->reward_key === 'customer_loyalty_points') {
                    $reductionPoints = min($oldPoints, max(0, $earnedPointsReverse));
                } else {
                    $reductionPoints = round($oldPoints * $returnRatio, 4);
                }
                $reductionAmount = round($oldAmount * $returnRatio, 4);
                $newAmount = round(max(0, $oldAmount - $reductionAmount), 4);
                $newPoints = round(max(0, $oldPoints - $reductionPoints), 4);
                $newStatus = ($newAmount <= 0.0001 && $newPoints <= 0.0001) ? 'reversed' : 'pending';

                $adjustments[] = [
                    'entry_id' => (int) $entry->id,
                    'amount_delta' => round($oldAmount - $newAmount, 4),
                    'points_delta' => round($oldPoints - $newPoints, 4),
                ];
                DB::table('aleefshop_order_reward_entries')->where('id', $entry->id)->update([
                    'amount' => $newAmount,
                    'points' => $newPoints,
                    'status' => $newStatus,
                    'reversed_at' => $newStatus === 'reversed' ? now() : null,
                    'updated_at' => now(),
                ]);
            }

            DB::table('aleefshop_order_reward_events')->insert([
                'settlement_id' => $settlement->id,
                'event_key' => 'pos_return_applied',
                'status_from' => 'held',
                'status_to' => 'pending',
                'actor_type' => 'system',
                'actor_id' => 0,
                'reason' => 'Pending reward and commission values were proportionally adjusted for POS return ' . ($saleReturn->return_no ?? $saleReturn->id) . '.',
                'event_snapshot' => json_encode([
                    'sale_return_id' => (int) $saleReturn->id,
                    'sale_id' => (int) $sale->id,
                    'return_total' => (float) $saleReturn->total,
                    'sale_total' => $saleTotal,
                    'return_ratio' => $returnRatio,
                    'adjustments' => $adjustments,
                ]),
                'occurred_at' => now(),
            ]);

            // The return itself is now confirmed and valued. Remove only this
            // automatic System hold; independent Vendor/Admin holds remain active.
            $this->clearSystemHolds('pos_sale', (int) $sale->id, 'POS return values reconciled.');

            return true;
        });
    }

    public function reversePosSaleReturn(int $saleId, int $saleReturnId): void
    {
        DB::transaction(function () use ($saleId, $saleReturnId) {
            $settlement = DB::table('aleefshop_order_reward_settlements')
                ->where('source_type', 'pos_sale')->where('source_id', $saleId)
                ->lockForUpdate()->first();
            if (! $settlement) {
                return;
            }

            $event = DB::table('aleefshop_order_reward_events')
                ->where('settlement_id', $settlement->id)
                ->where('event_key', 'pos_return_applied')
                ->whereJsonContains('event_snapshot->sale_return_id', $saleReturnId)
                ->orderByDesc('id')->first();
            if (! $event) {
                return;
            }

            if ($settlement->released_at !== null || $settlement->status === 'released') {
                DB::table('aleefshop_order_reward_settlements')->where('id', $settlement->id)->update([
                    'status' => 'review_required',
                    'last_event_key' => 'released_pos_return_void_requires_finance',
                    'updated_at' => now(),
                ]);
                $this->event((int) $settlement->id, 'released_pos_return_void_requires_finance', 'released', 'review_required', 'system', 0, 'A POS return was voided after reward release. Finance must reconcile the released amount.');
                $this->queueCustomerNotice($settlement, 'reward_settlement_reversal_review', [
                    'message' => 'A returned item was restored after reward release. The reward balance adjustment is under review.',
                ]);
                return;
            }

            $snapshot = json_decode((string) $event->event_snapshot, true) ?: [];
            foreach ((array) ($snapshot['adjustments'] ?? []) as $adjustment) {
                $entry = DB::table('aleefshop_order_reward_entries')->where('id', (int) ($adjustment['entry_id'] ?? 0))->lockForUpdate()->first();
                if (! $entry) {
                    continue;
                }

                $amount = round((float) $entry->amount + (float) ($adjustment['amount_delta'] ?? 0), 4);
                $points = round((float) $entry->points + (float) ($adjustment['points_delta'] ?? 0), 4);
                DB::table('aleefshop_order_reward_entries')->where('id', $entry->id)->update([
                    'amount' => $amount,
                    'points' => $points,
                    'status' => ($amount > 0.0001 || $points > 0.0001) ? 'pending' : $entry->status,
                    'reversed_at' => null,
                    'updated_at' => now(),
                ]);
            }

            $this->event((int) $settlement->id, 'pos_return_adjustment_reversed', 'pending', 'pending', 'system', 0, 'Pending reward adjustments were restored because POS return #' . $saleReturnId . ' was voided.');
            $this->queueCustomerNotice($settlement, 'reward_settlement_hold_released', [
                'message' => 'The POS return was voided. Your pending reward calculation has been restored and remains subject to the original seven-day review.',
            ]);
            $this->clearSystemHolds('pos_sale', $saleId, 'POS return voided; pending reward values restored.');
        });
    }

    public function isReleased(string $sourceType, int $sourceId): bool
    {
        return DB::table('aleefshop_order_reward_settlements')
            ->where('source_type', $sourceType)->where('source_id', $sourceId)
            ->where('status', 'released')->exists();
    }

    public function wasNeverReleased(string $sourceType, int $sourceId): bool
    {
        $row = DB::table('aleefshop_order_reward_settlements')
            ->where('source_type', $sourceType)->where('source_id', $sourceId)
            ->first(['released_at', 'status']);

        return $row !== null && $row->released_at === null;
    }

    public function settle(string $sourceType, int $sourceId): bool
    {
        return DB::transaction(function () use ($sourceType, $sourceId) {
            $settlement = DB::table('aleefshop_order_reward_settlements')
                ->where('source_type', $sourceType)
                ->where('source_id', $sourceId)
                ->lockForUpdate()
                ->first();

            if (! $settlement || in_array($settlement->status, ['released', 'reversed', 'review_required'], true)) {
                return false;
            }

            $activeHold = DB::table('aleefshop_order_reward_holds')
                ->where('settlement_id', $settlement->id)
                ->where('is_active', 1)
                ->exists();

            if ($activeHold || $settlement->status === 'held') {
                DB::table('aleefshop_order_reward_settlements')->where('id', $settlement->id)->update(['status' => 'held', 'updated_at' => now()]);
                return false;
            }

            if (! $settlement->fully_paid_at || ! $settlement->completed_at) {
                DB::table('aleefshop_order_reward_settlements')->where('id', $settlement->id)->update([
                    'status' => 'review_required',
                    'last_event_key' => 'missing_completion_or_payment_timestamp',
                    'updated_at' => now(),
                ]);
                $this->event((int) $settlement->id, 'settlement_review_required', $settlement->status, 'review_required', 'system', null, 'A reliable delivery/completion and fully-paid timestamp is required before the seven-day hold can end.');
                return false;
            }

            $completedAt = Carbon::parse($settlement->completed_at);
            $fullyPaidAt = Carbon::parse($settlement->fully_paid_at);
            $eligibleAt = ($completedAt->greaterThan($fullyPaidAt) ? $completedAt : $fullyPaidAt)
                ->copy()->addDays(self::HOLD_WINDOW_DAYS);
            if (! $settlement->eligible_at || ! Carbon::parse($settlement->eligible_at)->equalTo($eligibleAt)) {
                DB::table('aleefshop_order_reward_settlements')->where('id', $settlement->id)->update([
                    'eligible_at' => $eligibleAt,
                    'updated_at' => now(),
                ]);
            }
            if ($eligibleAt->gt(now())) {
                $this->dispatchAt($sourceType, $sourceId, $eligibleAt);
                return false;
            }

            if ($sourceType === 'order') {
                $order = Order::withoutGlobalScopes()->whereKey($sourceId)->lockForUpdate()->first();
                if (! $order || ! in_array((string) $order->order_status, ['delivered', 'refund_request_canceled', 'return_rejected', 'replacement_rejected'], true) || $order->payment_status !== 'paid') {
                    return false;
                }

                // Refresh the pending reward snapshot at the release boundary so
                // any late-created referral/affiliate ledger items are also held.
                $this->captureLegacyOrderEntries((int) $settlement->id, (int) $order->id);
                app(OrderCommissionAssessmentService::class)->assess('order', $order, (int) $settlement->id);

                if ($order->customer && $order->store) {
                    $orderService = new OrderService($order);
                    $orderService->finalCalculationLoyaltyPointAfterDelivered();
                    $orderService->finalCalculationCashBackRewardAfterDelivered();
                    $orderService->finalCalculationStoreRefererPointAfterDelivered();
                }

                (new AffiliateService())->finalCalculationAffiliatePointAfterDelivered($order);
                (new RefererPointService())->finalCalculationPurchaseReferPointAfterDelivered($order);

                // The legacy 6amMart OrderLogic wallet balances are authoritative
                // for existing Admin/Store/DeliveryMan payouts. Release their
                // captured deltas only now, under the same locked seven-day gate.
                if (Schema::hasTable('aleefshop_order_financial_settlements')
                    && DB::table('aleefshop_order_financial_settlements')
                        ->where('order_id', (int) $order->id)->where('status', 'pending')->exists()) {
                    $releasedFinancials = \App\CentralLogics\OrderLogic::release_pending_financial_settlement((int) $order->id);
                    if (! $releasedFinancials) {
                        DB::table('aleefshop_order_reward_settlements')->where('id', $settlement->id)->update([
                            'status' => 'review_required',
                            'last_event_key' => 'legacy_financial_settlement_not_released',
                            'updated_at' => now(),
                        ]);
                        $this->event((int) $settlement->id, 'settlement_review_required', 'pending', 'review_required', 'system', null, 'Legacy OrderTransaction wallet settlement could not be safely released.');
                        return false;
                    }
                }

                // Never mark the umbrella settlement released while any legacy
                // order reward transaction is still pending. Keep it visible for
                // manual Finance/Admin review instead of silently clearing it.
                if (Schema::hasTable('loyalty_point_transactions')) {
                    $legacyPending = DB::table('loyalty_point_transactions')
                        ->where('status', 0)
                        ->whereJsonContains('payload->order_id', (int) $order->id)
                        ->exists();
                    if ($legacyPending) {
                        DB::table('aleefshop_order_reward_settlements')->where('id', $settlement->id)->update([
                            'status' => 'review_required',
                            'last_event_key' => 'legacy_reward_ledger_pending',
                            'updated_at' => now(),
                        ]);
                        $this->event((int) $settlement->id, 'settlement_review_required', 'pending', 'review_required', 'system', null, 'One or more legacy reward ledger rows remained pending after release processing.');
                        return false;
                    }
                }
            } elseif ($sourceType === 'pos_sale') {
                $sale = DB::table('sales')->where('id', $sourceId)->lockForUpdate()->first();
                if (! $sale || (string) $sale->status === 'cancelled' || (float) $sale->due_amount > 0.009) {
                    return false;
                }

                // Reassess only at the release boundary as well: POS line items may be
                // saved after the Sale header event, and scoped product/category/brand
                // commission must use the final persisted sale lines.
                app(OrderCommissionAssessmentService::class)->assess('pos_sale', (object) $sale, (int) $settlement->id);
                $this->releasePosPlatformCommissions((int) $settlement->id);

                $entry = DB::table('aleefshop_order_reward_entries')
                    ->where('settlement_id', $settlement->id)
                    ->where('reward_key', 'customer_loyalty_points')
                    ->where('status', 'pending')
                    ->lockForUpdate()
                    ->first();

                if ($entry && (float) $entry->points > 0 && $entry->beneficiary_id) {
                    $customer = StorePanelUser::query()->whereKey((int) $entry->beneficiary_id)->first();
                    if (! $customer) {
                        DB::table('aleefshop_order_reward_settlements')->where('id', $settlement->id)->update([
                            'status' => 'review_required', 'last_event_key' => 'customer_missing', 'updated_at' => now(),
                        ]);
                        $this->event((int) $settlement->id, 'settlement_review_required', 'pending', 'review_required', 'system', null, 'POS customer no longer exists.');
                        return false;
                    }

                    $result = LoyaltyPointService::creditFromStore(
                        $customer,
                        (float) $entry->points,
                        (string) $sale->invoice_no,
                        'sale_earn',
                        [
                            'sale_id' => (int) $sale->id,
                            'invoice_no' => $sale->invoice_no,
                            'sale_total' => (float) $sale->total,
                            'settlement_id' => (int) $settlement->id,
                            'released_after_days' => self::HOLD_WINDOW_DAYS,
                        ],
                        'order_place',
                        (int) $sale->store_id
                    );

                    $granted = round((float) ($result['granted'] ?? 0), 3);
                    if ($granted <= 0) {
                        DB::table('aleefshop_order_reward_settlements')->where('id', $settlement->id)->update([
                            'status' => 'review_required', 'last_event_key' => 'store_reward_wallet_insufficient', 'updated_at' => now(),
                        ]);
                        $this->event((int) $settlement->id, 'settlement_review_required', 'pending', 'review_required', 'system', null, 'Store reward wallet could not fund the pending POS loyalty points.');
                        return false;
                    }

                    DB::table('sales')->where('id', $sale->id)->update([
                        'point_earned' => $granted,
                        'points_awarded_at' => now(),
                        'updated_at' => now(),
                    ]);
                    DB::table('aleefshop_order_reward_entries')->where('id', $entry->id)->update([
                        'points' => $granted,
                        'status' => 'released',
                        'released_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            } else {
                throw new RuntimeException('Unsupported reward settlement source type.');
            }

            DB::table('aleefshop_order_reward_entries')->where('settlement_id', $settlement->id)
                ->where('status', 'pending')
                ->update(['status' => 'released', 'released_at' => now(), 'updated_at' => now()]);
            app(AleefShopRewardLedgerService::class)->markSettlementReleased((int) $settlement->id);

            DB::table('aleefshop_order_reward_settlements')->where('id', $settlement->id)->update([
                'status' => 'released',
                'released_at' => now(),
                'last_event_key' => 'settlement_released',
                'updated_at' => now(),
            ]);

            $this->event((int) $settlement->id, 'settlement_released', $settlement->status, 'released', 'system', null, 'Seven-day observation period completed and all release checks passed.');
            $this->queueCustomerNotice($settlement, 'reward_settlement_released', [
                'message' => 'Your eligible order rewards have been released.',
            ]);

            return true;
        });
    }

    /**
     * POS has no legacy OrderTransaction wallet snapshot. Post its assessed
     * platform commission to AdminWallet only after the central seven-day
     * settlement gate succeeds. The pending entry idempotency keys are the
     * source of truth and are locked before the wallet credit.
     */
    private function releasePosPlatformCommissions(int $settlementId): void
    {
        $entries = DB::table('aleefshop_order_reward_entries')
            ->where('settlement_id', $settlementId)
            ->where('ledger_table', 'aleefshop_commercial_agreement_charges')
            ->where('beneficiary_type', 'platform')
            ->where('entry_kind', 'money')
            ->where('status', 'pending')
            ->lockForUpdate()
            ->get();

        $amount = round((float) $entries->sum('amount'), 4);
        if ($amount <= 0) {
            return;
        }

        $adminId = DB::table('admins')->where('role_id', 1)->value('id');
        if (! $adminId) {
            throw new RuntimeException('Global Admin wallet owner was not found for POS commission settlement.');
        }

        $wallet = AdminWallet::where('admin_id', (int) $adminId)->lockForUpdate()->first();
        if (! $wallet) {
            $wallet = new AdminWallet(['admin_id' => (int) $adminId]);
        }
        $wallet->total_commission_earning = (float) $wallet->total_commission_earning + $amount;
        $wallet->save();

        DB::table('aleefshop_order_reward_entries')
            ->whereIn('id', $entries->pluck('id'))
            ->where('status', 'pending')
            ->update(['status' => 'released', 'released_at' => now(), 'updated_at' => now()]);
    }

    private function captureLegacyOrderEntries(int $settlementId, int $orderId): void
    {
        if (! Schema::hasTable('loyalty_point_transactions')) {
            return;
        }

        $rows = DB::table('loyalty_point_transactions')
            ->where('status', 0)
            ->whereJsonContains('payload->order_id', $orderId)
            ->get();

        foreach ($rows as $row) {
            $rewardKeys = match ((string) ($row->transaction_type ?? '')) {
                // The same legacy ORDER_PLACE transaction feeds the customer's
                // loyalty balance and, when eligible, non-cash Pro progression.
                // Track both purposes separately without duplicating a wallet credit.
                'shopping_rewards', 'order_place' => ['customer_loyalty_points', 'pro_progression_points'],
                'cashback_reward' => ['cashback_reward_points'],
                'product_affiliate' => ['affiliate_commission_points'],
                'purchase_refer' => ['reseller_referral_points'],
                'store_refer_earn' => ['store_referral_incentive_points'],
                default => ['other_reward_points'],
            };

            foreach ($rewardKeys as $rewardKey) {
                DB::table('aleefshop_order_reward_entries')->insertOrIgnore([
                    'settlement_id' => $settlementId,
                    'reward_key' => $rewardKey,
                    'beneficiary_type' => match ($rewardKey) {
                        'affiliate_commission_points' => 'affiliate',
                        'reseller_referral_points' => 'reseller',
                        'store_referral_incentive_points' => 'store_referrer',
                        default => 'customer',
                    },
                    'beneficiary_id' => (int) ($row->user_id ?? 0) ?: null,
                    'entry_kind' => 'points',
                    'amount' => 0,
                    'points' => (float) ($row->credit ?? 0),
                    'currency_code' => $row->currency_code ?? null,
                    'status' => 'pending',
                    'ledger_table' => 'loyalty_point_transactions',
                    'ledger_id' => (int) $row->id,
                    'idempotency_key' => 'order:' . $orderId . ':legacy-loyalty:' . (int) $row->id . ':' . $rewardKey,
                    'payload' => json_encode([
                        'transaction_type' => $row->transaction_type ?? null,
                        'reference' => $row->reference ?? null,
                        'purpose' => $rewardKey === 'pro_progression_points'
                            ? 'non_cash_progression_only_no_second_wallet_credit'
                            : 'customer_reward_ledger',
                    ]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    private function event(int $settlementId, string $key, ?string $from, ?string $to, string $actorType, ?int $actorId, ?string $reason): void
    {
        DB::table('aleefshop_order_reward_events')->insert([
            'settlement_id' => $settlementId,
            'event_key' => $key,
            'status_from' => $from,
            'status_to' => $to,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'reason' => $reason,
            'event_snapshot' => json_encode(['occurred_at' => now()->toISOString()]),
            'occurred_at' => now(),
        ]);
    }

    private function queueCustomerNotice(object $settlement, string $eventKey, array $payload): void
    {
        if (! $settlement->customer_id) {
            return;
        }

        $notificationId = DB::table('aleefshop_order_reward_notifications')->insertGetId([
            'settlement_id' => $settlement->id,
            'recipient_type' => 'customer',
            'recipient_id' => $settlement->customer_id,
            'event_key' => $eventKey,
            'channel' => 'database',
            'payload' => json_encode($payload),
            'status' => 'pending',
            'attempts' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DeliverOrderRewardNotification::dispatch((int) $notificationId)->afterCommit();
    }

    private function dispatchAt(string $sourceType, int $sourceId, Carbon $when): void
    {
        SettleOrderRewardsAfterSevenDays::dispatch($sourceType, $sourceId)
            ->delay($when)
            ->afterCommit();
    }
}
