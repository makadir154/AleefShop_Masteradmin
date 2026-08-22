<?php

namespace App\StorePanel\Services;

use App\Models\StorePanel\Account;
use App\Models\StorePanel\AccountTransaction;
use App\Models\StorePanel\CourierPayment;
use App\Models\StorePanel\CourierPaymentAllocation;
use App\Models\StorePanel\CourierShipment;
use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CourierPaymentPostingService
{
    public static function post(
        CourierShipment $shipment,
        float $amount,
        int $accountId,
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

        return DB::transaction(function () use ($shipment, $amount, $accountId, $reference, $paymentDate, $notes) {
            $shipment = CourierShipment::query()->lockForUpdate()->findOrFail($shipment->id);
            self::recalculate($shipment);
            $shipment->refresh();

            $allocatable = min($amount, max(0, (float) $shipment->due_amount));
            if ($allocatable <= 0) {
                throw ValidationException::withMessages([
                    'paid_amount' => ['This shipment has no outstanding amount.'],
                ]);
            }

            $account = self::resolveAccount($accountId);
            $normalized = self::methodFromAccount($account);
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

    private static function resolveAccount(int $accountId): Account
    {
        $account = Account::query()
            ->paymentTransaction()
            ->with('method:id,name,code,type')
            ->whereKey($accountId)
            ->lockForUpdate()
            ->first();

        if (! $account) {
            throw ValidationException::withMessages([
                'payment_account_id' => ['Select a valid cash, bank or mobile bank account.'],
            ]);
        }

        return $account;
    }

    private static function methodFromAccount(Account $account): string
    {
        $type = strtolower((string) ($account->method?->type ?: $account->type ?: ''));
        $code = strtolower((string) ($account->method?->code ?: ''));
        $provider = strtolower((string) ($account->provider ?: ''));
        $haystack = trim($type.' '.$code.' '.$provider.' '.strtolower((string) $account->name));

        if (str_contains($haystack, 'bkash')) return 'bkash';
        if (str_contains($haystack, 'nagad')) return 'nagad';
        if (str_contains($haystack, 'mobile') || str_contains($haystack, 'rocket')) return 'other';
        if (str_contains($haystack, 'bank')) return 'bank';
        return 'cash';
    }

}
