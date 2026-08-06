<?php

namespace App\Services;

use App\Enums\Customer\Coin\TransactionTypeEnum;
use Exception;
use App\Models\Item;
use App\Models\User;
use App\Models\Order;
use App\Models\OrderDetail;
use Illuminate\Support\Str;
use App\Models\AffiliateLink;
use App\Models\OrderTransaction;
use App\Models\AffiliateTracking;
use Illuminate\Support\Facades\DB;
use App\Enums\Store\AffiliateCommissionTypeEnum;
use App\Models\LoyaltyPointTransaction;
use App\Models\StoreCoinTransaction;

class AffiliateService
{


    private function generateTrackingCode(User $user): string
    {
        return implode('-', [
            Str::random(3), // Random prefix
            $user->id . 'aleef' . Str::random(3), // Time-based component
            Str::random(4)  // Random suffix
        ]);
    }

    private function generateItemUrl(Item $item, $code)
    {
        $frontUrl = env('FRONT_URL') ?? 'https://aleefmart.com';
        return $frontUrl . '/product/' . $item->slug . '?module_id=' . $item->module_id . '&code=' . $code;
    }


    public function generateAffiliateLink(Item $item, User $user): array
    {
        try {
            $this->validateGenerateLink($user, $item);
            $code = $this->generateTrackingCode($user);

            $affiliateLink = AffiliateLink::create([
                'user_id' => $user->id,
                'item_id' => $item->id,
                'code' => $code,
                'original_url' => $this->generateItemUrl($item, $code),
                'commission_rate' => $item->affiliate_commission_rate,
                'commission_type' => $item->affiliate_type,
                'expired_at' => $item->affiliate_expires_at
            ]);

            return $this->returnSuccessMessage('successfully link generated', $affiliateLink->toArray());
        } catch (Exception $ex) {
            logs()->error('Failed to generate Affiliate Link', [$ex]);
            return $this->returnErrorMessage($ex->getMessage(), $ex->getCode());
        }
    }


    private function validateGenerateLink(User $user, Item $item): void
    {
        if (!$user->isProAccount()) {
            throw new Exception("User Pro Account Need to generate affiliate account", 422);
        }

        if (!$item->isAffiliateActive() || $item->isAffiliateExpired()) {
            throw new Exception("Invalid Item, maybe inactive or expired", 422);
        }
    }

    private function returnErrorMessage(string $message, int $code)
    {
        return [
            'error' => true,
            'message' => translate($message),
            'code' => $code
        ];
    }

    private function returnSuccessMessage(string $message, array $data = [])
    {
        return [
            'success' => true,
            'message' => translate($message),
            'data' => $data,
            'code' => 200
        ];
    }

    private function getRecentAffiliateTrackedItem(int $userId, int $itemId, ?string $trackingIdentifier): ?AffiliateTracking
    {
        return AffiliateTracking::query()
            ->findByIdentifier($userId, $trackingIdentifier)
            ->whereHas('affiliateLink', function ($query) {
                return $query->active();
            })
            ->where('item_id', $itemId)
            ->whereNull('converted_at')
            ->where('converted', 0)
            ->orderBy('visited_at', 'desc')
            ->first();
    }

    private function calculatePoint(float $price, int $quantity, int $commission, string $commissionType): int
    {
        // if commissionType is flat, then  we don't calculate any point from price, direct credit as a point to customer loyalty
        if ($commissionType === AffiliateCommissionTypeEnum::FLAT->value) return (int)round($commission, 0);

        $points = (($price * $quantity) * $commission) / 100;
        return (int)round($points, 0);
    }

    private  function creditedPointToCustomer(int $point, int $customerId, int  $orderId, int $storeId): bool | LoyaltyPointTransaction
    {
        $coinService = app(CoinService::class, [
            'userId' => $customerId,
            'transactionTypeEnum'  => TransactionTypeEnum::PRODUCT_AFFILIATE,
            'payload' => [
                'order_id' => $orderId,
                'store_id' => $storeId
            ],
            'isAccountHit' => false
        ]);

        return $coinService->createLoyaltyPointTransaction(TransactionTypeEnum::PRODUCT_AFFILIATE->value, $point);
    }

    public function finalCalculationAffiliatePointAfterDelivered(Order $order)
    {
        $storeId = $order->store_id;
        $loyalty = LoyaltyPointTransaction::query()
            ->where('transaction_type', TransactionTypeEnum::PRODUCT_AFFILIATE->value)
            ->whereJsonContains('payload->store_id', $storeId)
            ->whereJsonContains('payload->order_id', $order->id)
            ->where('status', 0)
            ->first();

        $storeCoin = StoreCoinTransaction::query()
            ->with('store')
            ->where('action', TransactionTypeEnum::PRODUCT_AFFILIATE->value)
            ->where('store_id', $storeId)
            ->whereJsonContains('payload->order_id', $order->id)
            ->where('status', 0)
            ->first();

        if (!$loyalty || !$storeCoin) {
            logs()->error('Failed to Update Status for Loyalty/Store Coin, can not find data for Affiliate', ['order' => $order]);
            return;
        }

        $user = $loyalty->user;

        try {

            DB::beginTransaction();

            $current_balance = $user->loyalty_point + $loyalty->credit;
            $loyalty->status = 1;
            $loyalty->balance = $current_balance;
            $loyalty->save();

            $user->loyalty_point = $current_balance;
            $user->save();

            $store = $storeCoin->store;
            $storeCurrentBalance = $store->coin - $loyalty->credit;

            $storeCoin->current_coin = $storeCurrentBalance;
            $storeCoin->status  = 1;
            $storeCoin->save();


            $store->coin = $storeCurrentBalance;
            $store->save();

            DB::commit();
        } catch (Exception $ex) {
            DB::rollBack();
            logs()->error('Failed to credited Affiliate Coin to Customer and Debited from Store Account', [$ex]);

            return;
        }
    }

    public function disburseAffiliateIncomeToUser(Order $order): array|bool
    {
        try {

            $orderDetails = $order->details->load('item:id,name,is_affiliate');
            $customer =  $order->customer;
            $affiliateItems = [];
            $orderDetails->map(function ($orderItem) use (&$affiliateItems) {
                if ($orderItem->item->isAffiliateActive()) {
                    $affiliateItems[] = [
                        'id' => $orderItem->item_id,
                        'price' => $orderItem->price,
                        'quantity' => $orderItem->quantity,
                        'is_affiliate' => $orderItem->item->is_affiliate,
                        'expired_at' => $orderItem->item->affiliate_expires_at
                    ];
                }
            });

            if (!count($affiliateItems)) return false;

            DB::beginTransaction();
            $totalPointEarn = 0;
            foreach ($affiliateItems as $item) {

                $affiliateTrack = $this->getRecentAffiliateTrackedItem($customer->id, $item['id'], $order->guest_token);

                if (!$affiliateTrack) continue;

                $affiliateLink = $affiliateTrack->affiliateLink;
                $singleItemPointEarn = $this->calculatePoint($item['price'], $item['quantity'], $affiliateLink->commission_rate, $affiliateLink->commission_type);


                OrderDetail::query()
                    ->where('order_id', $order->id)
                    ->where('item_id', $item['id'])
                    ->update([
                        'affiliate_link_id' => $affiliateLink->id,
                        'affiliate_tracking_id' => $affiliateTrack->id,
                        'affiliate_commission' => $singleItemPointEarn
                    ]);

                $affiliateTrack->converted = 1;
                $affiliateTrack->converted_at = now();
                $affiliateTrack->save();

                $totalPointEarn += $singleItemPointEarn;
            }


            if ($totalPointEarn > 0) {
                $this->creditedPointToCustomer($totalPointEarn, $affiliateLink->user->id, $order->id, $order->store_id);
            }

            DB::commit();
            return true;
        } catch (Exception $ex) {
            logs()->error('Failed to disburse affiliate point', [$ex]);
            DB::rollBack();

            return false;
        }
    }
}