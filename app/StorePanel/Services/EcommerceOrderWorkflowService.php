<?php

namespace App\StorePanel\Services;

use App\CentralLogics\Helpers;
use App\CentralLogics\OrderLogic;
use App\CentralLogics\ProductLogic;
use App\Models\Order as CoreOrder;
use App\Models\Admin;
use App\Models\AdminWallet;
use App\Models\StorePanel\Account;
use App\Models\StorePanel\DeliveryMan;
use App\Models\StorePanel\EcommerceCoupon;
use App\Models\StorePanel\EcommerceOrder;
use App\Models\StorePanel\EcommerceOrderPayment;
use App\Models\StorePanel\EcommerceOrderRefund;
use App\Models\StorePanel\EcommerceOrderStatusHistory;
use App\Models\StorePanel\EcommerceShipment;
use App\Models\StorePanel\ProductBatch;
use App\Models\StorePanel\StockMovement;
use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EcommerceOrderWorkflowService
{
    public const ORDER_STATUSES = [
        'pending', 'confirmed', 'processing', 'handover', 'picked_up',
        'delivered', 'refund_requested', 'refund_request_canceled', 'failed', 'canceled', 'returned', 'refunded',
    ];

    public const DELIVERY_STATUSES = [
        'pending', 'assigned', 'ready', 'out_for_delivery',
        'delivered', 'failed', 'returned', 'canceled',
    ];

    private const TRANSITIONS = [
        'pending' => ['confirmed', 'canceled'],
        'confirmed' => ['processing', 'canceled'],
        'processing' => ['handover', 'canceled'],
        'handover' => ['picked_up', 'canceled'],
        'picked_up' => ['delivered', 'failed', 'returned'],
        'failed' => ['handover', 'canceled', 'returned'],
        'delivered' => ['refund_requested', 'returned'],
        'refund_requested' => ['returned', 'refunded', 'refund_request_canceled'],
        'refund_request_canceled' => ['refund_requested', 'returned'],
        'canceled' => ['refunded'],
        'returned' => ['refunded'],
        'refunded' => [],
    ];

    public static function normalizeOrderStatus(?string $status): string
    {
        return match (strtolower(trim((string) $status))) {
            'accepted' => 'confirmed',
            'packed', 'ready', 'ready_for_delivery' => 'handover',
            'shipped', 'out_for_delivery' => 'picked_up',
            'cancelled' => 'canceled',
            default => strtolower(trim((string) $status)) ?: 'pending',
        };
    }

    public static function normalizeDeliveryStatus(?string $status): string
    {
        return match (strtolower(trim((string) $status))) {
            'shipped', 'picked_up' => 'out_for_delivery',
            'handover' => 'ready',
            'cancelled' => 'canceled',
            default => strtolower(trim((string) $status)) ?: 'pending',
        };
    }

    public static function orderLabel(?string $status): string
    {
        return match (self::normalizeOrderStatus($status)) {
            'handover' => 'Ready for Delivery',
            'picked_up' => 'Out for Delivery',
            'refund_requested' => 'Refund Requested',
            'refund_request_canceled' => 'Refund Request Canceled',
            'canceled' => 'Canceled',
            default => ucwords(str_replace('_', ' ', self::normalizeOrderStatus($status))),
        };
    }

    public static function deliveryLabel(?string $status): string
    {
        return ucwords(str_replace('_', ' ', self::normalizeDeliveryStatus($status)));
    }

    public function allowedNextStatuses(EcommerceOrder $order): array
    {
        return self::TRANSITIONS[self::normalizeOrderStatus($order->order_status)] ?? [];
    }

    public function transition(EcommerceOrder|int $order, string $toStatus, array $context = []): EcommerceOrder
    {
        $orderId = $order instanceof EcommerceOrder ? (int) $order->id : (int) $order;
        $target = self::normalizeOrderStatus($toStatus);

        if (! in_array($target, self::ORDER_STATUSES, true)) {
            throw ValidationException::withMessages(['order_status' => 'Invalid order status.']);
        }

        $updated = DB::transaction(function () use ($orderId, $target, $context) {
            /** @var EcommerceOrder $locked */
            $locked = EcommerceOrder::query()->whereKey($orderId)->lockForUpdate()->firstOrFail();
            $this->assertCurrentStore($locked);

            $oldOrder = self::normalizeOrderStatus($locked->order_status);
            $oldDelivery = self::normalizeDeliveryStatus($locked->delivery_status);
            $oldPayment = (string) ($locked->payment_status ?: 'unpaid');

            if ($oldOrder === $target) {
                return $locked->fresh(['items', 'payments', 'shipment', 'deliveryMan']);
            }

            $allowed = self::TRANSITIONS[$oldOrder] ?? [];
            if (! in_array($target, $allowed, true)) {
                throw ValidationException::withMessages([
                    'order_status' => self::orderLabel($oldOrder) . ' cannot be changed directly to ' . self::orderLabel($target) . '.',
                ]);
            }

            $reason = trim((string) ($context['reason'] ?? ''));
            if (in_array($target, ['canceled', 'returned', 'refunded', 'failed', 'refund_request_canceled'], true) && $reason === '') {
                throw ValidationException::withMessages(['reason' => 'A reason is required for this status change.']);
            }

            if ($target === 'picked_up') {
                $shipment = Schema::hasTable('ecommerce_shipments')
                    ? EcommerceShipment::query()->where('order_id', $locked->id)->first()
                    : null;
                $hasDriver = (int) ($context['delivery_man_id'] ?? $locked->delivery_man_id ?? $locked->assigned_delivery_man_id ?? 0) > 0;
                $hasCourier = trim((string) ($context['courier_name'] ?? $shipment?->courier_name ?? '')) !== ''
                    || trim((string) ($context['tracking_no'] ?? $locked->tracking_no ?? $shipment?->tracking_no ?? '')) !== '';
                if (! $hasDriver && ! $hasCourier) {
                    throw ValidationException::withMessages(['delivery_man_id' => 'Assign a delivery man or courier/tracking information before moving the order Out for Delivery.']);
                }
            }

            if ($target === 'delivered' && $locked->due_amount > 0.009) {
                $accountId = (int) ($context['cod_account_id'] ?? $context['account_id'] ?? 0);
                if (! $accountId) {
                    throw ValidationException::withMessages([
                        'cod_account_id' => 'Collect the outstanding COD/due amount before marking this order Delivered.',
                    ]);
                }

                $this->recordPaymentLocked($locked, [
                    'amount' => $locked->due_amount,
                    'account_id' => $accountId,
                    'payment_method' => $context['payment_method'] ?? 'cash',
                    'transaction_no' => $context['transaction_no'] ?? null,
                    'idempotency_key' => $context['idempotency_key'] ?? ('delivery-cod-' . $locked->id),
                    'note' => 'COD/due collected on delivery',
                ]);
                $locked->refresh();
            }

            if (in_array($target, ['canceled', 'returned'], true)) {
                $this->reverseInventoryLocked($locked);
                $this->restoreRedeemedPointsLocked($locked, $reason);
                $this->refundPaymentsLocked($locked, $context, $reason);
                $locked->refresh();
            }

            if ($target === 'refunded') {
                $this->restoreRedeemedPointsLocked($locked, $reason);
                $this->refundPaymentsLocked($locked, $context, $reason);
                $locked->refresh();
            }

            $this->syncCoreRefundRecordLocked($locked, $target, $reason, $context);

            $newDelivery = $this->deliveryStatusForOrderStatus($target, $oldDelivery);
            $payload = [
                'order_status' => $target,
                'delivery_status' => $newDelivery,
                'status_reason' => $reason ?: null,
                'status_updated_by' => storeConfigHelper::actorId(),
                'status_updated_at' => now(),
            ];

            $timeColumn = match ($target) {
                'confirmed' => 'confirmed_at',
                'processing' => 'processing_at',
                'handover' => 'ready_at',
                'picked_up' => 'out_for_delivery_at',
                'delivered' => 'delivered_at',
                'canceled' => 'canceled_at',
                'returned' => 'returned_at',
                'refunded' => 'refunded_at',
                'failed' => 'failed_at',
                default => null,
            };
            if ($timeColumn) {
                $payload[$timeColumn] = now();
            }

            // Keep the legacy/core timestamp columns in sync when they exist.
            if (Schema::hasColumn('orders', $target)) {
                $payload[$target] = now();
            }

            if ($target === 'canceled') {
                $payload['cancellation_reason'] = $reason;
                $payload['canceled_by'] = 'store';
            }

            if ($target === 'delivered') {
                $payload['payment_status'] = $locked->due_amount <= 0.009 ? 'paid' : $locked->payment_status;
            }

            if ($target === 'refunded') {
                $payload['payment_status'] = 'refunded';
            }

            $locked->update($this->onlyExistingColumns('orders', $payload));

            if ($target === 'delivered') {
                $this->completeCoreDeliveredTransaction($locked);
            }

            $this->syncShipmentLocked($locked, $newDelivery, $context);
            $this->refreshDeliveryManCounters(array_filter([
                $locked->delivery_man_id,
                $locked->assigned_delivery_man_id,
            ]));

            $this->history($locked, [
                'event' => 'status',
                'old_order_status' => $oldOrder,
                'new_order_status' => $target,
                'old_delivery_status' => $oldDelivery,
                'new_delivery_status' => $newDelivery,
                'old_payment_status' => $oldPayment,
                'new_payment_status' => (string) $locked->fresh()->payment_status,
                'reason' => $reason ?: null,
                'note' => $context['note'] ?? null,
                'metadata' => [
                    'tracking_no' => $context['tracking_no'] ?? null,
                    'delivery_man_id' => $context['delivery_man_id'] ?? null,
                ],
            ]);

            return $locked->fresh(['items', 'payments.account', 'shipment', 'deliveryMan', 'statusHistories', 'refunds']);
        });

        $this->notifyAfterCommit((int) $updated->id);
        return $updated;
    }

    public function addNote(EcommerceOrder|int $order, string $note): EcommerceOrder
    {
        $orderId = $order instanceof EcommerceOrder ? (int) $order->id : (int) $order;
        $note = trim($note);
        if ($note === '') {
            throw ValidationException::withMessages(['note' => 'Note is required.']);
        }

        return DB::transaction(function () use ($orderId, $note) {
            $locked = EcommerceOrder::query()->whereKey($orderId)->lockForUpdate()->firstOrFail();
            $this->assertCurrentStore($locked);
            $this->history($locked, [
                'event' => 'note',
                'old_order_status' => self::normalizeOrderStatus($locked->order_status),
                'new_order_status' => self::normalizeOrderStatus($locked->order_status),
                'old_delivery_status' => self::normalizeDeliveryStatus($locked->delivery_status),
                'new_delivery_status' => self::normalizeDeliveryStatus($locked->delivery_status),
                'old_payment_status' => $locked->payment_status,
                'new_payment_status' => $locked->payment_status,
                'note' => $note,
            ]);
            return $locked->fresh(['statusHistories']);
        });
    }

    public function recordPayment(EcommerceOrder|int $order, array $data): EcommerceOrder
    {
        $orderId = $order instanceof EcommerceOrder ? (int) $order->id : (int) $order;

        return DB::transaction(function () use ($orderId, $data) {
            $locked = EcommerceOrder::query()->whereKey($orderId)->lockForUpdate()->firstOrFail();
            $this->assertCurrentStore($locked);
            $this->recordPaymentLocked($locked, $data);
            return $locked->fresh(['payments.account']);
        });
    }

    public function assignDelivery(EcommerceOrder|int $order, array $data): EcommerceOrder
    {
        $orderId = $order instanceof EcommerceOrder ? (int) $order->id : (int) $order;

        return DB::transaction(function () use ($orderId, $data) {
            $locked = EcommerceOrder::query()->whereKey($orderId)->lockForUpdate()->firstOrFail();
            $this->assertCurrentStore($locked);

            $status = self::normalizeDeliveryStatus($data['delivery_status'] ?? 'assigned');
            if (! in_array($status, self::DELIVERY_STATUSES, true)) {
                throw ValidationException::withMessages(['delivery_status' => 'Invalid delivery status.']);
            }

            $deliveryManId = ! empty($data['delivery_man_id']) ? (int) $data['delivery_man_id'] : null;
            if ($deliveryManId) {
                $this->assertDeliveryMan($deliveryManId);
            }

            $oldDeliveryManId = (int) ($locked->delivery_man_id ?: $locked->assigned_delivery_man_id ?: 0) ?: null;
            $oldDelivery = self::normalizeDeliveryStatus($locked->delivery_status);
            $trackingNo = trim((string) ($data['tracking_no'] ?? $locked->tracking_no ?? ''));
            if ($trackingNo === '') {
                $trackingNo = 'TRK-' . preg_replace('/[^A-Za-z0-9\-]/', '', (string) $locked->order_no);
            }

            $payload = [
                'delivery_man_id' => $deliveryManId,
                'assigned_delivery_man_id' => $deliveryManId,
                'delivery_status' => $deliveryManId && $status === 'pending' ? 'assigned' : $status,
                'tracking_no' => $trackingNo,
                'delivery_note' => $data['note'] ?? null,
                'delivery_assigned_at' => $deliveryManId ? now() : null,
                'delivery_assigned_by' => storeConfigHelper::actorId(),
            ];
            $locked->update($this->onlyExistingColumns('orders', $payload));

            $this->syncShipmentLocked($locked, $payload['delivery_status'], $data + ['tracking_no' => $trackingNo]);
            $this->refreshDeliveryManCounters(array_filter([$oldDeliveryManId, $deliveryManId]));

            $this->history($locked, [
                'event' => 'delivery_assignment',
                'old_order_status' => self::normalizeOrderStatus($locked->order_status),
                'new_order_status' => self::normalizeOrderStatus($locked->order_status),
                'old_delivery_status' => $oldDelivery,
                'new_delivery_status' => $payload['delivery_status'],
                'old_payment_status' => $locked->payment_status,
                'new_payment_status' => $locked->payment_status,
                'reason' => $data['reason'] ?? null,
                'note' => $data['note'] ?? null,
                'metadata' => ['delivery_man_id' => $deliveryManId, 'tracking_no' => $trackingNo],
            ]);

            return $locked->fresh(['shipment', 'deliveryMan', 'assignedDeliveryMan']);
        });
    }

    public function syncShipmentStatus(EcommerceOrder|int $order, string $deliveryStatus, array $context = []): EcommerceOrder
    {
        $status = self::normalizeDeliveryStatus($deliveryStatus);
        $orderStatus = match ($status) {
            'ready' => 'handover',
            'out_for_delivery' => 'picked_up',
            'delivered' => 'delivered',
            'failed' => 'failed',
            'returned' => 'returned',
            'canceled' => 'canceled',
            default => null,
        };

        if ($orderStatus) {
            return $this->transition($order, $orderStatus, $context);
        }

        return $this->assignDelivery($order, $context + ['delivery_status' => $status]);
    }

    private function recordPaymentLocked(EcommerceOrder $order, array $data): EcommerceOrderPayment
    {
        $status = self::normalizeOrderStatus($order->order_status);
        if (in_array($status, ['failed', 'canceled', 'returned', 'refunded', 'refund_requested', 'refund_request_canceled'], true)) {
            throw ValidationException::withMessages(['payment' => 'Payments cannot be added while this order is failed, canceled, returned, refunded, or in a refund workflow.']);
        }

        // Capture the reconciled paid amount before inserting the new child payment.
        // This preserves legacy paid/partial orders that may not yet have order_payments rows.
        $paidBefore = max(0, (float) $order->paid_amount);

        $idempotencyKey = trim((string) ($data['idempotency_key'] ?? ''));
        if ($idempotencyKey === '') {
            $idempotencyKey = (string) Str::uuid();
        }

        $existing = EcommerceOrderPayment::query()
            ->where('order_id', $order->id)
            ->where('idempotency_key', $idempotencyKey)
            ->first();
        if ($existing) {
            return $existing;
        }

        $accountId = (int) ($data['account_id'] ?? 0);
        $account = Account::query()->paymentTransaction()->whereKey($accountId)->first();
        if (! $account) {
            throw ValidationException::withMessages(['account_id' => 'Select a valid Cash, Bank or Mobile Bank account.']);
        }

        $amount = round(max(0, (float) ($data['amount'] ?? 0)), 2);
        $due = max(0, (float) $order->due_amount);
        if ($amount <= 0) {
            throw ValidationException::withMessages(['paid_amount' => 'Payment amount must be greater than zero.']);
        }
        if ($amount > $due + 0.009) {
            throw ValidationException::withMessages(['paid_amount' => 'Payment cannot be greater than the current due amount.']);
        }

        $method = trim((string) ($data['payment_method'] ?? $account->method?->code ?? $account->method?->type ?? $account->type ?? 'cash'));
        $payment = EcommerceOrderPayment::create($this->onlyExistingColumns('order_payments', [
            'order_id' => $order->id,
            'payment_method' => $method,
            'account_id' => $account->id,
            'amount' => $amount,
            'transaction_ref' => $data['transaction_no'] ?? null,
            'currency_code' => storeConfigHelper::currencyCode(),
            'exchange_rate' => 1,
            'original_amount' => $amount,
            'payment_status' => 'paid',
            'idempotency_key' => $idempotencyKey,
            'created_by' => storeConfigHelper::actorId(),
        ]));

        // Add the new payment to the reconciled amount captured before insertion.
        // Using only child rows here would lose historical partially_paid_amount values
        // on legacy orders when their first Store ERP payment is recorded.
        $newPaid = min((float) $order->total, $paidBefore + $amount);
        $newDue = max(0, (float) $order->total - $newPaid);
        $oldPaymentStatus = (string) ($order->payment_status ?: 'unpaid');

        $order->update($this->onlyExistingColumns('orders', [
            'partially_paid_amount' => $newPaid,
            'payment_method' => $method,
            'transaction_reference' => $data['transaction_no'] ?? $order->transaction_reference,
            'payment_status' => $newDue <= 0.009 ? 'paid' : 'partial',
        ]));

        $this->history($order, [
            'event' => 'payment',
            'old_order_status' => self::normalizeOrderStatus($order->order_status),
            'new_order_status' => self::normalizeOrderStatus($order->order_status),
            'old_delivery_status' => self::normalizeDeliveryStatus($order->delivery_status),
            'new_delivery_status' => self::normalizeDeliveryStatus($order->delivery_status),
            'old_payment_status' => $oldPaymentStatus,
            'new_payment_status' => $newDue <= 0.009 ? 'paid' : 'partial',
            'note' => $data['note'] ?? 'Payment received',
            'metadata' => [
                'payment_id' => $payment->id,
                'amount' => $amount,
                'account_id' => $account->id,
                'method' => $method,
                'transaction_no' => $data['transaction_no'] ?? null,
                'idempotency_key' => $idempotencyKey,
            ],
        ]);

        return $payment;
    }

    private function reverseInventoryLocked(EcommerceOrder $order): void
    {
        if ($order->ecommerce_inventory_reversed_at) {
            return;
        }

        $hasManagedMovement = Schema::hasTable('stock_movements') && StockMovement::query()
            ->whereIn('source', ['ecommerce_order', 'order'])
            ->where('source_id', (int) $order->id)
            ->where('store_id', (int) $order->store_id)
            ->exists();
        $hasOnlineMirror = Schema::hasTable('stock_movements') && StockMovement::query()
            ->where('source', 'online_order')
            ->where('source_id', (int) $order->id)
            ->where('store_id', (int) $order->store_id)
            ->exists();

        // StorePanel-created E-commerce orders are fully managed by InventoryService.
        InventoryService::reverseSource('ecommerce_order', (int) $order->id, (int) $order->store_id);
        InventoryService::reverseSource('order', (int) $order->id, (int) $order->store_id);

        // Website/API orders historically deduct items.stock through ProductLogic and only
        // MIRROR that deduction into the StorePanel warehouse ledger. Those mirror rows are
        // tagged [aggregate-already-applied], so reverseSource() deliberately does not touch
        // items.stock. Restore the core aggregate first, then reverse the warehouse mirror.
        $source = strtolower(trim((string) ($order->order_source ?? '')));
        $looksLikeStorefront = $hasOnlineMirror || (! $hasManagedMovement && (in_array($source, ['website', 'web', 'online', 'ecommerce'], true) || $source === ''));

        if ($looksLikeStorefront) {
            $this->restoreCoreAggregateStock($order);
            InventoryService::reverseSource('online_order', (int) $order->id, (int) $order->store_id);
        }

        $order->loadMissing('items');
        foreach ($order->items as $item) {
            if (! $item->product_batch_id || ! Schema::hasTable('product_batches')) {
                continue;
            }
            $batch = ProductBatch::query()->whereKey($item->product_batch_id)->lockForUpdate()->first();
            if ($batch) {
                $batch->increment('qty', max(0, (float) $item->qty));
            }
        }

        if (! $order->ecommerce_coupon_reversed_at && ! empty($order->coupon_code)) {
            $coupon = EcommerceCoupon::query()->forStore((int) $order->store_id)->whereRaw('LOWER(code) = ?', [strtolower((string) $order->coupon_code)])->lockForUpdate()->first();
            if ($coupon && (int) ($coupon->total_uses ?? 0) > 0) {
                $coupon->decrement('total_uses');
            }
            $order->forceFill(['ecommerce_coupon_reversed_at' => now()])->save();
        }

        $order->forceFill(['ecommerce_inventory_reversed_at' => now()])->save();
    }


    private function restoreCoreAggregateStock(EcommerceOrder $order): void
    {
        $coreOrder = CoreOrder::withoutGlobalScopes()->with(['details.item', 'details.campaign'])->find($order->id);
        if (! $coreOrder) {
            return;
        }

        foreach ($coreOrder->details as $detail) {
            $item = $detail->campaign ?: $detail->item;
            if (! $item) {
                continue;
            }

            $variation = json_decode((string) ($detail->variation ?? '[]'), true);
            $variantType = is_array($variation) && ! empty($variation)
                ? ($variation[0]['type'] ?? null)
                : null;

            // ProductLogic subtracts quantity on sale. Passing a negative quantity restores it,
            // matching the platform's own customer-cancel implementation.
            ProductLogic::update_stock($item, -max(0, (float) $detail->quantity), $variantType)->save();
        }
    }

    private function restoreRedeemedPointsLocked(EcommerceOrder $order, string $reason): void
    {
        if ($order->ecommerce_loyalty_reversed_at || ! $order->customer_id || (float) $order->point_redeemed <= 0) {
            return;
        }

        LoyaltyPointService::credit(
            (int) $order->customer_id,
            (float) $order->point_redeemed,
            'EC-REV-' . $order->id,
            'ecommerce_order_reversal',
            ['order_id' => $order->id, 'order_no' => $order->order_no, 'reason' => $reason],
            'order_refund'
        );

        $order->forceFill(['ecommerce_loyalty_reversed_at' => now()])->save();
    }

    private function refundPaymentsLocked(EcommerceOrder $order, array $context, string $reason): void
    {
        if ($order->ecommerce_refund_processed_at) {
            return;
        }

        $payments = EcommerceOrderPayment::query()
            ->where('order_id', $order->id)
            ->where('payment_status', 'paid')
            ->lockForUpdate()
            ->get();

        $cashPaid = round((float) $payments->sum(fn ($payment) => max(0, (float) $payment->amount - (float) ($payment->refunded_amount ?? 0))), 2);

        // Older storefront gateway orders can be marked paid without a child order_payments
        // row. Treat the stored paid/partial amount as the refundable cash value so those
        // orders are not silently canceled without a financial refund record.
        if ($cashPaid <= 0.009 && in_array((string) $order->payment_status, ['paid', 'partially_paid', 'partial'], true)) {
            $legacyPaid = (float) ($order->partially_paid_amount ?? 0);
            if ($legacyPaid <= 0.009 && (string) $order->payment_status === 'paid') {
                $legacyPaid = max(0, (float) $order->total - (float) ($order->point_discount_amount ?? 0));
            }
            $cashPaid = round(min(max(0, (float) $order->total), max(0, $legacyPaid)), 2);
        }

        if ($cashPaid <= 0.009) {
            $order->forceFill(['ecommerce_refund_processed_at' => now(), 'ecommerce_refund_amount' => 0])->save();
            return;
        }

        $accountId = (int) ($context['refund_account_id'] ?? 0);
        if (! $accountId) {
            $accountId = (int) ($payments->first(fn ($payment) => ! empty($payment->account_id))?->account_id ?? 0);
        }
        $account = $accountId ? Account::query()->paymentTransaction()->whereKey($accountId)->first() : null;
        if (! $account) {
            throw ValidationException::withMessages([
                'refund_account_id' => 'Select the Cash/Bank/Mobile account that will issue the refund.',
            ]);
        }

        $this->syncCorePlatformRefundFinancialsLocked($order, $cashPaid);

        $idempotencyKey = trim((string) ($context['refund_idempotency_key'] ?? ('order-refund-' . $order->id)));
        $refund = EcommerceOrderRefund::query()->where('order_id', $order->id)->where('idempotency_key', $idempotencyKey)->first();
        if (! $refund) {
            $refund = EcommerceOrderRefund::create([
                'store_id' => $order->store_id,
                'order_id' => $order->id,
                'amount' => $cashPaid,
                'account_id' => $account->id,
                'payment_method' => $context['refund_method'] ?? $account->method?->code ?? $account->type ?? 'cash',
                'reference' => $context['refund_reference'] ?? null,
                'idempotency_key' => $idempotencyKey,
                'status' => 'completed',
                'reason' => $reason,
                'created_by' => storeConfigHelper::actorId(),
            ]);
        }

        foreach ($payments as $payment) {
            $payment->forceFill([
                'refunded_amount' => (float) $payment->amount,
                'refunded_at' => now(),
            ])->save();
        }

        $order->forceFill($this->onlyExistingColumns('orders', [
            'payment_status' => 'refunded',
            'partially_paid_amount' => 0,
            'ecommerce_refund_processed_at' => now(),
            'ecommerce_refund_amount' => $cashPaid,
            'ecommerce_refund_account_id' => $account->id,
            'ecommerce_refund_method' => $refund->payment_method,
        ]))->save();

        $this->history($order, [
            'event' => 'refund',
            'old_order_status' => self::normalizeOrderStatus($order->order_status),
            'new_order_status' => self::normalizeOrderStatus($order->order_status),
            'old_delivery_status' => self::normalizeDeliveryStatus($order->delivery_status),
            'new_delivery_status' => self::normalizeDeliveryStatus($order->delivery_status),
            'old_payment_status' => 'paid',
            'new_payment_status' => 'refunded',
            'reason' => $reason,
            'metadata' => ['refund_id' => $refund->id, 'amount' => $cashPaid, 'account_id' => $account->id],
        ]);
    }

    private function syncCoreRefundRecordLocked(EcommerceOrder $order, string $target, string $reason, array $context): void
    {
        if (! Schema::hasTable('refunds') || ! in_array($target, ['refund_requested', 'refund_request_canceled', 'returned', 'refunded'], true)) {
            return;
        }

        $existing = DB::table('refunds')->where('order_id', $order->id)->lockForUpdate()->first();
        $payload = [
            'order_id' => $order->id,
            'user_id' => $order->user_id,
            'order_status' => $target,
            'refund_status' => $target === 'refund_requested' ? 'pending' : (in_array($target, ['returned', 'refunded'], true) ? 'approved' : 'rejected'),
            'refund_method' => $target === 'refund_request_canceled' ? 'canceled' : ($context['refund_method'] ?? 'manual'),
            'admin_note' => $reason ?: ($context['note'] ?? null),
            'refund_amount' => max(0, (float) $order->total - (float) $order->shipping_charge),
            'updated_at' => now(),
        ];

        if ($existing) {
            DB::table('refunds')->where('id', $existing->id)->update($this->onlyExistingColumns('refunds', $payload));
            return;
        }

        // The platform refunds table requires a user_id. Guest orders are still
        // fully tracked by ecommerce_order_refunds, but cannot create this legacy row.
        if (! $order->user_id || $target === 'refund_request_canceled') {
            return;
        }

        $payload['customer_reason'] = $reason ?: 'Store initiated refund';
        $payload['customer_note'] = $context['note'] ?? null;
        $payload['image'] = json_encode([]);
        $payload['created_at'] = now();
        DB::table('refunds')->insert($this->onlyExistingColumns('refunds', $payload));
    }

    private function syncCorePlatformRefundFinancialsLocked(EcommerceOrder $order, float $cashPaid): void
    {
        $source = strtolower(trim((string) ($order->order_source ?? '')));
        if ($source === 'admin') {
            return;
        }

        $core = CoreOrder::withoutGlobalScopes()->with(['transaction', 'store', 'store.vendor'])->find($order->id);
        if (! $core) {
            return;
        }

        // Delivered storefront orders have already created the platform transaction, so
        // reverse that transaction through the platform's own wallet rules as well as the
        // Store ERP journal/refund record. Pre-delivery digital orders use the platform's
        // existing pre-delivery refund routine. The ecommerce_refund_processed_at guard
        // makes this run once only.
        if ($core->transaction && in_array((string) $core->order_status, ['delivered', 'refund_requested', 'returned'], true)) {
            if (! OrderLogic::refund_order($core)) {
                throw ValidationException::withMessages(['refund' => 'The platform order transaction could not be reversed.']);
            }
            return;
        }

        if (! in_array((string) $core->payment_method, ['cash_on_delivery', 'cod', 'cash'], true)
            && in_array((string) $core->payment_status, ['paid', 'partially_paid', 'partial'], true)) {
            // Store ERP is issuing this refund from an explicitly selected Cash/Bank/Mobile
            // account. Keep the platform admin digital wallet in sync, but do not also call
            // refund_before_delivered(), because that routine may credit the customer's
            // wallet as a second refund when wallet-refund settings are enabled.
            $adminId = (int) (Admin::query()->where('role_id', 1)->value('id') ?? 0);
            if ($adminId && $cashPaid > 0.009) {
                $wallet = AdminWallet::firstOrNew(['admin_id' => $adminId]);
                $wallet->digital_received = (float) ($wallet->digital_received ?? 0) - $cashPaid;
                $wallet->save();
            }
        }
    }

    private function completeCoreDeliveredTransaction(EcommerceOrder $order): void
    {
        $coreOrder = CoreOrder::withoutGlobalScopes()->with(['store', 'transaction', 'details.item', 'customer', 'delivery_man'])->find($order->id);
        if (! $coreOrder) {
            return;
        }

        if (! $coreOrder->transaction) {
            $isCod = in_array((string) $coreOrder->payment_method, ['cash_on_delivery', 'cod', 'cash'], true);
            $receivedBy = 'admin';
            if ($isCod) {
                $receivedBy = match (true) {
                    (string) $coreOrder->order_type === 'take_away' => 'store',
                    ! empty($coreOrder->delivery_man_id) => 'deliveryman',
                    ! empty($coreOrder->user_id) => false,
                    default => 'store',
                };
            }
            $created = OrderLogic::create_transaction($coreOrder, $receivedBy, null);
            if (! $created) {
                throw ValidationException::withMessages(['order_status' => 'Unable to create the core order transaction. Delivery was not completed.']);
            }
        } elseif ($coreOrder->delivery_man_id && $coreOrder->transaction->delivery_man_id != $coreOrder->delivery_man_id) {
            $coreOrder->transaction->update(['delivery_man_id' => $coreOrder->delivery_man_id]);
        }

        $coreOrder->payment_status = 'paid';
        $coreOrder->save();
        OrderLogic::update_unpaid_order_payment($coreOrder->id, $coreOrder->payment_method);

        // Keep the platform's operational counters aligned with deliveries completed
        // through Store ERP instead of the legacy admin order screen. This transition
        // can occur only once, so these increments are naturally idempotent.
        foreach ($coreOrder->details as $detail) {
            if ($detail->item) {
                $detail->item->increment('order_count');
            }
        }
        $coreOrder->customer?->increment('order_count');
        $coreOrder->store?->increment('order_count');
        if ($coreOrder->delivery_man) {
            $coreOrder->delivery_man->increment('order_count');
        }
    }

    private function deliveryStatusForOrderStatus(string $status, string $current): string
    {
        return match ($status) {
            'handover' => 'ready',
            'picked_up' => 'out_for_delivery',
            'delivered' => 'delivered',
            'failed' => 'failed',
            'returned' => 'returned',
            'refund_requested', 'refund_request_canceled' => $current === 'delivered' ? 'delivered' : $current,
            'canceled', 'refunded' => 'canceled',
            default => in_array($current, ['assigned'], true) ? $current : 'pending',
        };
    }

    private function syncShipmentLocked(EcommerceOrder $order, string $deliveryStatus, array $context = []): void
    {
        if (! Schema::hasTable('ecommerce_shipments') || ! Schema::hasColumn('ecommerce_shipments', 'order_id')) {
            return;
        }

        $shipment = EcommerceShipment::query()->where('order_id', $order->id)->lockForUpdate()->first();
        $deliveryManId = $context['delivery_man_id'] ?? $order->delivery_man_id ?? $order->assigned_delivery_man_id;
        $trackingNo = trim((string) ($context['tracking_no'] ?? $order->tracking_no ?? $shipment?->tracking_no ?? ''));
        if ($trackingNo === '') {
            $trackingNo = 'TRK-' . preg_replace('/[^A-Za-z0-9\-]/', '', (string) $order->order_no);
        }

        $shipmentStatus = match ($deliveryStatus) {
            'ready' => 'ready',
            'out_for_delivery' => 'shipped', // legacy ecommerce_shipments.status enum
            'delivered' => 'delivered',
            'failed', 'canceled' => 'failed',
            'returned' => 'returned',
            default => 'pending', // pending / assigned
        };

        $shipment ??= new EcommerceShipment();
        $shipment->fill($this->onlyExistingColumns('ecommerce_shipments', [
            'store_id' => $order->store_id,
            'order_id' => $order->id,
            'ecommerce_order_id' => $order->id,
            'shipment_no' => $shipment->shipment_no ?: StoreDocumentNumberService::next(
                channel: 'SHP', targetTable: 'ecommerce_shipments', targetColumn: 'shipment_no', storeId: (int) $order->store_id
            ),
            'courier_name' => $context['courier_name'] ?? $shipment->courier_name ?? ($deliveryManId ? 'Own Delivery' : null),
            'tracking_no' => $trackingNo,
            // Shipping charge is authoritative on the order; shipment cannot diverge.
            'shipping_charge' => (float) $order->shipping_charge,
            'status' => $shipmentStatus,
            'delivery_status' => $deliveryStatus,
            'delivery_man_id' => $deliveryManId,
            'assigned_delivery_man_id' => $deliveryManId,
            'note' => $context['note'] ?? $shipment->note,
            'delivery_note' => $context['note'] ?? $shipment->delivery_note,
            'assigned_by' => storeConfigHelper::actorId(),
            'assigned_at' => $deliveryManId ? ($shipment->assigned_at ?: now()) : null,
            'shipped_date' => in_array($deliveryStatus, ['out_for_delivery', 'delivered'], true) ? now()->toDateString() : $shipment->shipped_date,
            'delivered_date' => $deliveryStatus === 'delivered' ? now()->toDateString() : $shipment->delivered_date,
        ]));
        $shipment->save();
    }

    private function history(EcommerceOrder $order, array $data): void
    {
        if (! Schema::hasTable('ecommerce_order_status_histories')) {
            return;
        }

        EcommerceOrderStatusHistory::create([
            'store_id' => $order->store_id,
            'order_id' => $order->id,
            'event' => $data['event'] ?? 'status',
            'old_order_status' => $data['old_order_status'] ?? null,
            'new_order_status' => $data['new_order_status'] ?? null,
            'old_delivery_status' => $data['old_delivery_status'] ?? null,
            'new_delivery_status' => $data['new_delivery_status'] ?? null,
            'old_payment_status' => $data['old_payment_status'] ?? null,
            'new_payment_status' => $data['new_payment_status'] ?? null,
            'reason' => $data['reason'] ?? null,
            'note' => $data['note'] ?? null,
            'actor_id' => storeConfigHelper::actorId(),
            'metadata' => $data['metadata'] ?? null,
        ]);
    }

    private function assertDeliveryMan(int $deliveryManId): void
    {
        $storeId = (int) storeConfigHelper::storeId();
        $exists = DeliveryMan::query()
            ->whereKey($deliveryManId)
            ->where(function ($query) use ($storeId) {
                if (Schema::hasColumn('delivery_men', 'store_id')) {
                    $query->where('store_id', $storeId)->orWhereNull('store_id');
                }
            })
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages(['delivery_man_id' => 'Selected delivery man is not available for this store.']);
        }
    }

    private function refreshDeliveryManCounters(array $ids): void
    {
        if (! Schema::hasTable('delivery_men') || ! Schema::hasColumn('delivery_men', 'current_orders')) {
            return;
        }

        foreach (array_unique(array_map('intval', $ids)) as $id) {
            if (! $id) {
                continue;
            }
            $count = EcommerceOrder::query()
                ->where(function ($query) use ($id) {
                    $query->where('delivery_man_id', $id)->orWhere('assigned_delivery_man_id', $id);
                })
                ->whereNotIn('order_status', ['delivered', 'canceled', 'cancelled', 'returned', 'refunded', 'refund_requested', 'refund_request_canceled'])
                ->count();
            DB::table('delivery_men')->where('id', $id)->update(['current_orders' => $count, 'updated_at' => now()]);
        }
    }

    private function assertCurrentStore(EcommerceOrder $order): void
    {
        if ((int) $order->store_id !== (int) storeConfigHelper::storeId()) {
            abort(404);
        }
    }

    private function notifyAfterCommit(int $orderId): void
    {
        DB::afterCommit(function () use ($orderId) {
            try {
                $order = CoreOrder::withoutGlobalScopes()->find($orderId);
                if ($order) {
                    Helpers::send_order_notification($order);
                }
            } catch (\Throwable) {
                // Status changes must not be rolled back because a push provider is unavailable.
            }
        });
    }

    private function onlyExistingColumns(string $table, array $data): array
    {
        if (! Schema::hasTable($table)) {
            return $data;
        }

        $columns = array_flip(Schema::getColumnListing($table));
        return array_intersect_key($data, $columns);
    }
}
