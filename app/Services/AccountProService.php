<?php

namespace App\Services;

use Exception;
use App\Models\User;
use App\Models\Store;
use App\Models\BusinessSetting;
use App\Mail\Affiliate\UpgradeMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache;
use App\Models\LoyaltyPointTransaction;
use App\Enums\Customer\Coin\TransactionTypeEnum;
use App\Http\Resources\ProCoinTransactionsResource;

class AccountProService
{

    private array $proStoreIds;
    private $businessSettings;
    public function __construct(public User $user)
    {
        $this->businessSettings = array_column(BusinessSetting::whereIn('key', ['pro_point', 'loyalty_point_exchange_rate'])->get()->toArray(), 'value', 'key');

        $this->proStoreIds = Cache::get('pro_stores_id', []);

    }

    public function getProAccountPoint()
    {
        return $this->businessSettings['pro_point'];
    }

    public function getAccountProRelatedCoinTransactions()
    {

        $loyaltyPointTransactions = LoyaltyPointTransaction::query()
            ->where('user_id', $this->user->id)
            ->where('transaction_type', TransactionTypeEnum::ORDER_PLACE->value)
            ->where(function ($query) {
                foreach ($this->proStoreIds as $storeId) {
                    $query->orWhereJsonContains('payload->store_id', $storeId);
                }
            })
            ->paginate(request('per_page', 10));

        return ProCoinTransactionsResource::collection($loyaltyPointTransactions);
    }
    public function pointRemainingToBecomePro()
    {
        return  $this->user->pro_account_coin -  (int) $this->getProAccountPoint();
    }

    public function needCurrencyToBecomePro()
    {
        $pointRemaining  = $this->pointRemainingToBecomePro();

        if ($pointRemaining >= 0)  return 0; // already earned point so dont need to purchase coin again
        $exchangeRate = $this->businessSettings['loyalty_point_exchange_rate'];
        if ($exchangeRate == 0) $exchangeRate = 1;

        return (abs($pointRemaining) / $exchangeRate);
    }

    public function revertProAccountIfAnyError()
    {
        $this->user->pro_activated_at = null;
        $this->user->update();
        logs()->info('Upgrade Account Reverted for this user', [$this->user]);
    }

    public function convertToProAccount(bool $byWallet = false)
    {
        $accountPointNeed =    $this->getProAccountPoint();
        if ($this->user->isProAccount()) {
            return ['error' => true, 'message' => 'Already Pro Account'];
        }
        if ($accountPointNeed <= 0) {
            return ['error' => true, 'message' => 'Pro Account Not Setup in admin, please contact admin'];
        }
        $pointRemaining = $this->pointRemainingToBecomePro();
        if ($pointRemaining < 0) {
            return ['error' => true, 'message' => "Please collect more coin from store, you need more:" . abs($pointRemaining)];
        }


        $this->user->pro_activated_at = now();
        $this->user->update();

        $coinService = app(CoinService::class, [
            'userId' => $this->user->id,
            'transactionTypeEnum'  => TransactionTypeEnum::PRO_ACCOUNT_CONVERT,
            'payload' => [
                'store_id' => $this->proStoreIds[0],
            ]
        ]);

        $coinService->setCoinAmount($accountPointNeed)->insertPoint();

        app(RefererPointService::class)->distributePointAfterAccountUpgrading($this->user);
        app(RefererPointService::class)->finalCalculateHoldPointAfterAccountPro($this->user);

        try {
            Mail::to($this->user->email)->send(new UpgradeMail($this->user->full_name));
        } catch (Exception $ex) {
            logs()->error("Failed to Send PRO EMAIL", [$ex]);
        }
        
        return ['success' => true, 'message' => ' Successfully Account upgraded'];
    }

    public function addProCoinToUserAccount($storeId, $coin)
    {
        if (!in_array($storeId, $this->proStoreIds)) return;

        if ($this->user->isProAccount()) return;

        $this->user->pro_account_coin += $coin;
        $this->user->save();
    }

    public function getProAccountStatus()
    {
        if ($this->user->isProAccount()) {
            return ['message' => 'WOW you are pro user, keep purchasing for more reward!!'];
        }

        $accountPointNeed =    $this->getProAccountPoint();
        $pointRemaining = $this->user->pro_account_coin - $accountPointNeed;

        $message = 'No Worry , You can earn an additional ' . abs($pointRemaining) . ' points by  shopping at Aleef Mart at your convenience, to enjoy unlimited Pro opportunities';

        if ($pointRemaining >= 0)
            $message = "Hurray, Please Hit Upgrade Button and Enjoy Service";

        return ['message' => $message, 'coin' => $this->user->pro_account_coin, 'remaining' => $pointRemaining, 'need' => (int)$accountPointNeed];
    }

    public function getAvailableWalletBalanceForProAccount()
    {
        $exchangeRate = $this->businessSettings['loyalty_point_exchange_rate'];
        if ($exchangeRate == 0) $exchangeRate = 1;
        $accountPointNeed =    $this->businessSettings['pro_point'];

        return $accountPointNeed / $exchangeRate;
    }


    public function canUserUpgradeByWallet()
    {
        $availableBalance = $this->getAvailableWalletBalanceForProAccount();
        return $this->user->wallet_balance >= $availableBalance;
    }

}