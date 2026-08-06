<?php

namespace App\CentralLogics;

use App\Enums\Customer\Coin\TransactionTypeEnum;
use App\Models\User;
use App\Models\WalletBonus;
use Illuminate\Support\Str;
use App\Models\BusinessSetting;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use App\Services\CoinService;

class CustomerLogic
{

    public static function create_wallet_transaction($user_id, float $amount, $transaction_type, $referance)
    {
        if (BusinessSetting::where('key', 'wallet_status')->first()->value != 1)
            return false;
        $user = User::find($user_id);
        $current_balance = $user->wallet_balance;

        $wallet_transaction = new WalletTransaction();
        $wallet_transaction->user_id = $user->id;
        $wallet_transaction->transaction_id = Str::uuid();
        $wallet_transaction->reference = $referance;
        $wallet_transaction->transaction_type = $transaction_type;

        $debit = 0.0;
        $credit = 0.0;
        $admin_bonus = 0.0;

        if (in_array($transaction_type, ['add_fund_by_admin', 'add_fund', 'order_refund', 'loyalty_point', 'referrer', 'CashBack', 'subscription_refund'])) {
            $credit = $amount;
            if ($transaction_type == 'add_fund') {
                $admin_bonus = self::calculate_wallet_bonus($amount);
                $wallet_transaction->admin_bonus = $admin_bonus;
            } else if ($transaction_type == 'loyalty_point') {

                $check_loyalty_point_exchange_rate = (int) BusinessSetting::where('key', 'loyalty_point_exchange_rate')->first()->value;

                if ($check_loyalty_point_exchange_rate == 0) {

                    $credit = (int) ($amount / 1);
                } else {
                    $credit = (int) ($amount / BusinessSetting::where('key', 'loyalty_point_exchange_rate')->first()->value);
                }
            }
        } else if ($transaction_type == 'order_place') {
            $debit = $amount;
        } else if ($transaction_type == 'partial_payment') {
            $debit = $amount;
            $credit = 0.0;
        }

        $wallet_transaction->credit = $credit;
        $wallet_transaction->debit = $debit;
        $wallet_transaction->balance = $current_balance + $credit + $admin_bonus - $debit;
        $wallet_transaction->created_at = now();
        $wallet_transaction->updated_at = now();
        $user->wallet_balance = $current_balance + $credit + $admin_bonus - $debit;

        try {
            DB::beginTransaction();
            $user->save();
            $wallet_transaction->save();
            if ($admin_bonus > 0) {
                Helpers::expenseCreate(amount: $admin_bonus, type: 'add_fund_bonus', created_by: 'admin', user_id: $user->id, datetime: now());
            }
            DB::commit();
            if (in_array($transaction_type, ['loyalty_point', 'order_place', 'add_fund_by_admin', 'referrer', 'partial_payment']))
            return $wallet_transaction;
            return true;
        } catch (\Exception $ex) {
            info($ex->getMessage());
            DB::rollback();

            return false;
        }
        return false;
    }

    public static function create_loyalty_point_transaction($user_id, $reference, $amount, $transaction_type)
    {
        $transactionTypeEnum = null;

        if ($transaction_type == 'order_place') {
            $transactionTypeEnum = TransactionTypeEnum::ORDER_PLACE;
        } else if ($transaction_type == 'point_to_wallet') {
            $transactionTypeEnum = TransactionTypeEnum::POINT_TO_WALLET;
        }
        $coinService = app(CoinService::class,[
            'userId' => $user_id,
            'transactionTypeEnum'  =>  $transactionTypeEnum,
         ]);

        return $coinService->createLoyaltyPointTransaction(reference: $reference, amount: $amount);
    }

    public static function calculate_wallet_bonus($add_amount)
    {
        $percent_bonus = WalletBonus::active()->where('bonus_type', 'percentage')
        ->whereDate('end_date', '>=', date('Y-m-d'))->whereDate('start_date', '<=', date('Y-m-d'))->where('minimum_add_amount', '<=', $add_amount)->orderBy('bonus_amount', 'desc')->first();
        $amount_bonus = WalletBonus::active()->where('bonus_type', 'amount')
        ->whereDate('end_date', '>=', date('Y-m-d'))->whereDate('start_date', '<=', date('Y-m-d'))->where('minimum_add_amount', '<=', $add_amount)->orderBy('bonus_amount', 'desc')->first();

        if ($percent_bonus && ($add_amount >= $percent_bonus->minimum_add_amount)) {
            $p_bonus = ($add_amount * $percent_bonus->bonus_amount) / 100;
            $p_bonus = $p_bonus > $percent_bonus->maximum_bonus_amount ? $percent_bonus->maximum_bonus_amount : $p_bonus;
        } else {
            $p_bonus = 0;
        }

        if ($amount_bonus && ($add_amount >= $amount_bonus->minimum_add_amount)) {
            $a_bonus = $amount_bonus ? $amount_bonus->bonus_amount : 0;
        } else {
            $a_bonus = 0;
        }

        $bonus_amount = max([$p_bonus, $a_bonus]);

        return $bonus_amount;
    }
}