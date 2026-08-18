<?php

namespace App\StorePanel\Services;

use App\Models\StorePanel\Account;
use App\Models\StorePanel\AccountTransaction;
use App\Models\StorePanel\CourierPayment;
use App\Models\StorePanel\CourierPaymentAllocation;
use App\Models\StorePanel\CourierShipment;
use App\Models\StorePanel\PaymentMethod;
use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CourierPaymentPostingService
{
    public static function post(
        CourierShipment $shipment,
        float $amount,
        string $method = 'cash',
        ?string $reference = null,
        ?string $paymentDate = null,
        ?string $notes = null
    ): ?CourierPayment {
        $amount = round(max(0, $amount), 2);
        if ($amount <= 0) {
            self::recalculate($shipment);
            return null;
        }

        if (! $shipment->sender_user_id) {
            throw ValidationException::withMessages([
                'sender_user_id' => ['A registered sender is required before recording a courier payment.'],
            ]);
        }

        return DB::transaction(function () use ($shipment, $amount, $method, $reference, $paymentDate, $notes) {
            $shipment = CourierShipment::query()->lockForUpdate()->findOrFail($shipment->id);
            self::recalculate($shipment);
            $shipment->refresh();

            $allocatable = min($amount, max(0, (float) $shipment->due_amount));
            if ($allocatable <= 0) {
                throw ValidationException::withMessages([
                    'paid_amount' => ['This shipment has no outstanding amount.'],
                ]);
            }

            $normalized = self::normalizeMethod($method);
            $account = self::resolveAccount($normalized);
            $date = $paymentDate ?: now()->toDateString();

            $payment = CourierPayment::create([
                'payment_no' => StoreDocumentNumberService::next(
                    channel: 'CRPAY',
                    targetTable: 'courier_payments',
                    targetColumn: 'payment_no',
                    storeId: storeConfigHelper::storeId()
                ),
                'sender_id' => (int) $shipment->sender_user_id,
                'courier_shipment_id' => $shipment->id,
                'apply_mode' => 'shipment',
                'payment_date' => $date,
                'amount' => $allocatable,
                'discount' => 0,
                'payment_method' => $normalized,
                'account_id' => $account->id,
                'reference' => $reference,
                'notes' => $notes,
            ]);

            CourierPaymentAllocation::create([
                'courier_payment_id' => $payment->id,
                'sender_id' => (int) $shipment->sender_user_id,
                'courier_shipment_id' => $shipment->id,
                'amount' => $allocatable,
                'discount' => 0,
                'alloc_date' => $date,
                'note' => 'Shipment payment',
            ]);

            AccountTransaction::create([
                'account_id' => $account->id,
                'dc' => 'credit',
                'amount' => $allocatable,
                'type' => 'courier_payment',
                'reference_no' => $payment->payment_no,
                'reference_id' => $payment->id,
                'reference_table' => 'courier_payments',
                'tx_date' => $date,
                'remark' => 'Courier payment ' . $payment->payment_no,
                'created_by' => storeConfigHelper::actorId(),
            ]);

            self::recalculate($shipment);
            return $payment;
        });
    }

    public static function recalculate(CourierShipment $shipment): void
    {
        $paid = (float) CourierPaymentAllocation::query()
            ->where('courier_shipment_id', $shipment->id)
            ->sum('amount');
        $discount = (float) CourierPaymentAllocation::query()
            ->where('courier_shipment_id', $shipment->id)
            ->sum('discount');
        $pointDiscount = (float) ($shipment->point_discount_amount ?? 0);
        $due = max(0, round((float) $shipment->total_charge - $pointDiscount - $paid - $discount, 2));

        $shipment->update([
            'paid_amount' => round($paid, 2),
            'due_amount' => $due,
            'payment_status' => $due <= 0 ? 'paid' : (($paid + $discount + $pointDiscount) > 0 ? 'partial' : 'unpaid'),
        ]);
    }

    private static function normalizeMethod(string $method): string
    {
        $method = strtolower(trim($method));
        return in_array($method, ['cash', 'bank', 'bkash', 'nagad', 'card', 'other'], true) ? $method : 'other';
    }

    private static function resolveAccount(string $method): Account
    {
        $type = match ($method) {
            'cash' => 'cash',
            'bank' => 'bank',
            'card' => 'card',
            'bkash', 'nagad' => 'mobile',
            default => 'other',
        };

        $methodIds = PaymentMethod::query()
            ->where('is_active', 1)
            ->where(function ($query) use ($method, $type) {
                $query->whereRaw('LOWER(code) = ?', [$method])->orWhere('type', $type);
            })
            ->pluck('id');

        $query = Account::query()
            ->where('is_active', 1)
            ->whereIn('payment_method_id', $methodIds)
            ->orderByDesc('is_primary');

        if (in_array($method, ['bkash', 'nagad'], true)) {
            $query->orderByRaw("CASE WHEN LOWER(CONCAT(COALESCE(provider, ''), ' ', name)) LIKE ? THEN 0 ELSE 1 END", ['%' . $method . '%']);
        }

        $account = $query->orderBy('id')->lockForUpdate()->first();
        if (! $account) {
            throw ValidationException::withMessages([
                'payment_method' => ["No active account is configured for {$method}."],
            ]);
        }

        return $account;
    }
}
