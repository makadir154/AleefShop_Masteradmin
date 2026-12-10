<?php

namespace App\Services;

use App\Enums\Customer\Coin\TransactionTypeEnum;
use App\Models\BusinessSetting;
use App\Models\LevelPoint;
use App\Models\LoyaltyPointTransaction;
use App\Models\Order;
use App\Models\OrderTransaction;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;

class RefererPointService
{
    private const MAX_LEVELS = 10;
    protected $accountUpgradeLevel;
    public function __construct()
    {
        $this->accountUpgradeLevel = LevelPoint::all();
    }

    public function distributePointAfterAccountUpgrading(User $user): bool
    {
        $bonusLevels = $this->accountUpgradeLevel->filter(fn($item) => $item->type === 'account_upgrade')->first();

        try {
            DB::beginTransaction();
            $referrerChain = $this->buildReferrerChain($user);

            foreach ($referrerChain as $level => $referrer) {
                if ($level >= self::MAX_LEVELS) {
                    break;
                }

                if (!$referrer->pro_activated_at && !$referrer->affiliate_request_approved_at) {
                    continue;
                }

                $bonusAmount = (int) $bonusLevels->{'level_' . ($level + 1)};
                $isAccountHit = $referrer->pro_activated_at ? true : false;
                $coinService = app(CoinService::class, [
                    'userId' => $referrer->id,
                    'transactionTypeEnum'  => TransactionTypeEnum::ACCOUNT_UPGRADE,
                    'payload' => [
                        'user_id' => $user->id,
                        'message' => 'referrer account upgrade'
                    ],
                    'isAccountHit' => $isAccountHit
                ]);

                $coinService->setCoinAmount($bonusAmount)->storeLoyaltyPointWithCheck();
            }

            DB::commit();

            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            logs()->error('Error processing referral bonus Account Upgrade: ' . $e->getMessage(), [$e]);
            return false;
        }
    }

    public function distributePointAfterPurchase(Order $order)
    {
        $bonusLevels = $this->accountUpgradeLevel->filter(fn($item) => $item->type === 'shopping')->first();
        $adminCommission = $this->getAdminCommissionFromOrder($order);

        if (!isset($adminCommission['admin_commission']) || $adminCommission['admin_commission'] <= 0) {
            logs()->error('Failed to distribute coin After Purchase , admin commission is zero or null');
            return false;
        }

        $commission = $adminCommission['admin_commission'];


        try {
            DB::beginTransaction();
            $referrerChain = $this->buildReferrerChain($order->customer);
            foreach ($referrerChain as $level => $referrer) {
                if ($level >= self::MAX_LEVELS) {
                    break;
                }

                if (!$referrer->pro_activated_at && !$referrer->affiliate_request_approved_at) {
                    continue;
                }

                $bonusAmount = $bonusLevels->{'level_' . ($level + 1)};

                $totalAmount =  round(($commission * $bonusAmount) / 100);

                $coinService = app(CoinService::class, [
                    'userId' => $referrer->id,
                    'transactionTypeEnum'  => TransactionTypeEnum::PURCHASE_REFER,
                    'payload' => [
                        'order_id' => $order->id,
                        'admin_commission' => $commission,
                        'level_wise_bonus' => $bonusLevels->{'level_' . ($level + 1)},
                        'total' => $totalAmount
                    ],
                    'isAccountHit' => false
                ]);

                $coinService->setCoinAmount($totalAmount == 0 ? 1 : $totalAmount)->insertPoint();
            }

            DB::commit();

            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            logs()->error('Error processing referral bonus After Purchase : ' . $e->getMessage(), [$e]);
            return false;
        }
    }

    public function finalCalculationPurchaseReferPointAfterDelivered(Order $order)
    {
        // The order can still be eligible for release after a refund/return/
        // replacement request is rejected or canceled, provided the original
        // delivered order remains fully paid and no active settlement hold exists.
        $eligibleStatuses = ['delivered', 'refund_request_canceled', 'return_rejected', 'replacement_rejected'];
        if (! in_array((string) $order->order_status, $eligibleStatuses, true) || $order->payment_status !== 'paid') {
            logs()->error("Purchase referral reward not released: order status {$order->order_status}, payment {$order->payment_status}");
            return false;
        }

        $loyaltyUsers = LoyaltyPointTransaction::query()
            ->where('transaction_type', TransactionTypeEnum::PURCHASE_REFER->value)
            ->whereJsonContains('payload->order_id', $order->id)
            ->where('status', 0)
            ->get();

        try {

            DB::beginTransaction();
            foreach ($loyaltyUsers as $loyalty) {

                $user = $loyalty->user;
                if (!$loyalty || !$user || !$user->isProAccount()) {
                    logs()->error('Failed to Update Status for Loyalty/User, can not find data for Purchase Refer Point', ['order' => $order]);
                    continue;
                }

                $current_balance = $user->loyalty_point + $loyalty->credit;
                $loyalty->status = 1;
                $loyalty->balance = $current_balance;
                $loyalty->save();

                $user->loyalty_point = $current_balance;
                $user->save();
            }

            DB::commit();
            return true;
        } catch (Exception $ex) {
            DB::rollBack();
            logs()->error('Failed to credited Purchase Refer Coin to Customer', [$ex]);

            return;
        }
    }

    private function buildReferrerChain(User $user): array
    {
        $chain = [];
        $currentUser = $user;

        while (count($chain) < self::MAX_LEVELS && $currentUser->ref_by) {

            $referrer = User::find($currentUser->ref_by);

            if (!$referrer) {
                break;
            }

            $chain[] = $referrer;
            $currentUser = $referrer;
        }

        return $chain;
    }

    public function getAdminCommissionFromOrder(Order $order)
    {
        $type = $order->order_type;
        $dm_tips_manage_status = BusinessSetting::where('key', 'dm_tips_status')->first()->value;
        $admin_subsidy = 0;
        $amount_admin = 0;
        $store_d_amount = 0;
        $admin_coupon_discount_subsidy = 0;
        $store_subsidy = 0;
        $store_coupon_discount_subsidy = 0;
        $store_discount_amount = 0;
        $flash_admin_discount_amount = 0;
        $flash_store_discount_amount = 0;
        $comission_on_store_amount = 0;
        $ref_bonus_amount = 0;
        $subscription_mode = 0;
        $commission_percentage = 0;

        $store = $order?->store;
        $store_sub = $order?->store?->store_sub;
        // free delivery by admin
        if ($order->free_delivery_by == 'admin') {
            $admin_subsidy = $order->original_delivery_charge;
        }
        // free delivery by store
        if ($order->free_delivery_by == 'vendor') {
            $store_subsidy = $order->original_delivery_charge;
        }
        // coupon discount by Admin
        if ($order->coupon_created_by == 'admin') {
            $admin_coupon_discount_subsidy = $order->coupon_discount_amount;
        }
        // 1st order discount by Admin
        if ($order->ref_bonus_amount > 0) {
            $ref_bonus_amount = $order->ref_bonus_amount;
        }
        // coupon discount by store
        if ($order->coupon_created_by == 'vendor') {
            $store_coupon_discount_subsidy = $order->coupon_discount_amount;
        }


        if ($type == 'parcel') {
            $comission = \App\Models\BusinessSetting::where('key', 'parcel_commission_dm')->first();
            $dm_tips = $dm_tips_manage_status ? $order->dm_tips : 0;
            $comission = isset($comission) ? $comission->value : 0;
            $order_amount = $order->order_amount - $dm_tips - $order->additional_charge - $order->extra_packaging_amount;
            $dm_commission = $comission ? ($order_amount / 100) * $comission : 0;
            $comission_amount = $order_amount - $dm_commission;
        } else {
            $comission = isset($order->store->comission) == null ? \App\Models\BusinessSetting::where('key', 'admin_commission')->first()->value : $order->store->comission;

            $dm_tips = $dm_tips_manage_status ? $order->dm_tips : 0;
            // $order_amount = $order->order_amount - $order->delivery_charge - $order->total_tax_amount - $dm_tips;

            if ($order->store_discount_amount > 0  && $order->discount_on_product_by == 'vendor') {
                if ($store->store_business_model == 'subscription' && isset($store_sub)) {
                    $store_d_amount =  $order->store_discount_amount;
                } else {
                    $amount_admin = $comission ? ($order->store_discount_amount / 100) * $comission : 0;
                    $store_d_amount =  $order->store_discount_amount - $amount_admin;
                }
            }

            if ($order->store_discount_amount > 0  && $order->discount_on_product_by == 'admin') {
                $store_discount_amount = $order->store_discount_amount;
            }

            if ($order->flash_admin_discount_amount > 0) {
                $flash_admin_discount_amount = $order->flash_admin_discount_amount;
            }

            if ($order->flash_store_discount_amount > 0) {
                $flash_store_discount_amount = $order->flash_store_discount_amount;
            }


            $order_amount = $order->order_amount - $order->additional_charge - $order->extra_packaging_amount - $order->delivery_charge - $order->total_tax_amount - $dm_tips + $flash_admin_discount_amount + $order->coupon_discount_amount + $store_discount_amount + $flash_store_discount_amount + $ref_bonus_amount;
            // comission in delivery charge
            $delivery_charge_comission = BusinessSetting::where('key', 'delivery_charge_comission')->first();
            $delivery_charge_comission_percentage = $delivery_charge_comission ? $delivery_charge_comission->value : 0;
            $comission_on_delivery = $delivery_charge_comission_percentage * ($order->original_delivery_charge / 100);

            if ($order->store->sub_self_delivery) {
                $comission_on_actual_delivery_fee = 0;
            } else {

                $comission_on_actual_delivery_fee = ($order->delivery_charge > 0) ? $comission_on_delivery : 0;
            }

            if ($order->free_delivery_by == 'admin') {
                if ($order->store->sub_self_delivery) {
                    $comission_on_actual_delivery_fee = 0;
                } else {
                    $comission_on_actual_delivery_fee = ($order->original_delivery_charge > 0) ? $comission_on_delivery : 0;
                }
            }

            //final comission
            if ($store->store_business_model == 'subscription' && isset($store_sub)) {
                $comission_on_store_amount = 0;
                $subscription_mode = 1;
                $commission_percentage = 0;
            } else {
                $comission_on_store_amount = ($comission ? ($order_amount / 100) * $comission : 0);
                $subscription_mode = 0;
                $commission_percentage = $comission;
            }

            
            $comission_amount = $comission_on_store_amount + $comission_on_actual_delivery_fee;
            $dm_commission = $order->original_delivery_charge - $comission_on_actual_delivery_fee;
        }

        $store_amount = $order_amount + $order->total_tax_amount + $order->extra_packaging_amount - $comission_on_store_amount - $store_coupon_discount_subsidy - $flash_store_discount_amount;


        return ['admin_commission' => $comission_amount + $order->additional_charge - $admin_subsidy - $admin_coupon_discount_subsidy - $ref_bonus_amount];
    }

    public function finalCalculateHoldPointAfterAccountPro(User $user)
    {

        $loyaltyPoints = LoyaltyPointTransaction::query()
            ->whereIn('transaction_type', [TransactionTypeEnum::PURCHASE_REFER->value, TransactionTypeEnum::ACCOUNT_UPGRADE->value])
            ->where('user_id', $user->id)
            ->where('status', 0)
            ->get();

        try {

            DB::beginTransaction();
            foreach ($loyaltyPoints as $loyalty) {

                $user = $loyalty->user;
                if (!$loyalty || !$user || !$user->isProAccount()) {
                    logs()->error('Failed to Update Status for Pending Loyalty Point, can not find data for Affiliate', ['user' => $user]);
                    continue;
                }

                $current_balance = $user->loyalty_point + $loyalty->credit;
                $loyalty->status = 1;
                $loyalty->balance = $current_balance;
                $loyalty->save();

                $user->loyalty_point = $current_balance;
                $user->save();
            }

            DB::commit();
            return true;
        } catch (Exception $ex) {
            DB::rollBack();
            logs()->error('Failed to credited Purchase Refer Coin to Customer', [$ex]);

            return;
        }
    }
}