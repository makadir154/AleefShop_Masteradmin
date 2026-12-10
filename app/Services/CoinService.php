<?php

namespace App\Services;

use Illuminate\Support\Str;
use App\Enums\Customer\Coin\TransactionTypeEnum;
use App\Models\BusinessSetting;
use App\Models\CoinSetup;
use App\Models\LoyaltyPointTransaction;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Iyzipay\Model\Loyalty;

class CoinService
{

    private array $coinSettings = [];
    private array $businessSettings = [];
    private int $creditPoint = 0;
    private int $debitPoint = 0;
    private int $coinAmount = 0;
    private int $todayUserPoint = 0;
    public function __construct(public int $userId, public TransactionTypeEnum $transactionTypeEnum, public array $payload = [], public bool $isAccountHit = true)
    {
        $this->coinSettings = CoinSetup::pluck('value', 'action')->toArray();
        $this->businessSettings = array_column(BusinessSetting::whereIn('key', ['loyalty_point_status', 'loyalty_point_exchange_rate', 'loyalty_point_item_purchase_point','daily_coin_limit'])->get()->toArray(), 'value', 'key');
        $this->todayUserPoint = $this->dailyEarnLoyaltyPoint($this->userId);
    }

    public function getCoinValue($key)
    {
        if (!isset($this->coinSettings[$key])) {
            throw new \Exception("Invalid Coin Action '{$key}'");
        }
        $this->coinAmount = $this->coinSettings[$key];
        return $this->coinSettings[$key];
    }

    public function setCoinAmount(int $amount)
    {
        if ($amount == 0) {
            throw new Exception('Amount can not be zero');
        }
        $this->coinAmount = $amount;
        return $this;
    }


    private function isLoyaltyPointStored(): bool
    {
        $query = LoyaltyPointTransaction::query()
            ->where('user_id', $this->userId)
            ->where('transaction_type', $this->transactionTypeEnum->value);

        if (count($this->payload)) {
            foreach ($this->payload as $key => $value) {
                $query->whereJsonContains('payload->' . $key, $value);
            }
        }

        return $query->exists();
    }

    private function getColumnNameByTransaction(): string | null
    {
        return match ($this->transactionTypeEnum->value) {
            TransactionTypeEnum::SIGNUP_ACTION->value =>  'signup',
            TransactionTypeEnum::PRODUCT_WISH_ACTION->value =>  'product_wish',
            TransactionTypeEnum::PRODUCT_VIEW_ACTION->value =>  'product_view',
            TransactionTypeEnum::RATING_ACTION->value =>  'rating',
            TransactionTypeEnum::REVIEW_ACTION->value =>  'review',
            TransactionTypeEnum::STORE_WISH_ACTION->value =>  'store_wish',
            TransactionTypeEnum::ACCOUNT_UPGRADE->value =>  'account_upgrade',
            TransactionTypeEnum::PURCHASE_REFER->value =>  'purchase_refer',
            TransactionTypeEnum::PRO_ACCOUNT_CONVERT->value =>  'pro_account_convert',
            TransactionTypeEnum::DEPOSIT_COIN->value =>  'deposit_coin',
            default => null,
        };
    }

    public function storeLoyaltyPointWithCheck(): bool | LoyaltyPointTransaction
    {

        if ($this->isLoyaltyPointStored()) {
            return false;
        }

        return $this->insertPoint();
    }

    private function setCreditDebitPoint(): void
    {
        switch ($this->transactionTypeEnum->value) {
            case TransactionTypeEnum::ORDER_PLACE->value:
                $this->creditPoint = $this->coinAmount;
                break;
            case TransactionTypeEnum::SIGNUP_ACTION->value:
                $this->creditPoint = $this->coinAmount;
                break;
            case TransactionTypeEnum::POINT_TO_WALLET->value:
                $this->debitPoint = $this->coinAmount;
                break;
            case TransactionTypeEnum::PRODUCT_VIEW_ACTION->value:
                $this->creditPoint = $this->coinAmount;
                break;
            case TransactionTypeEnum::PRODUCT_WISH_ACTION->value:
                $this->creditPoint = $this->coinAmount;
                break;
            case TransactionTypeEnum::STORE_WISH_ACTION->value:
                $this->creditPoint = $this->coinAmount;
                break;
            case TransactionTypeEnum::RATING_ACTION->value:
                $this->creditPoint = $this->coinAmount;
                break;
            case TransactionTypeEnum::REVIEW_ACTION->value:
                $this->creditPoint  = $this->coinAmount;
                break;
            case TransactionTypeEnum::PRODUCT_AFFILIATE->value;
                $this->creditPoint = $this->coinAmount;
                break;
            case TransactionTypeEnum::PRO_ACCOUNT_CONVERT->value;
                $this->debitPoint = $this->coinAmount;
                break;
            case TransactionTypeEnum::DEPOSIT_COIN->value;
                $this->creditPoint = $this->coinAmount;
                break;
            default:
                $this->creditPoint = $this->coinAmount;
                break;
        }
    }

    private function errorLog(string $message)
    {
        info($message,[
            'transactionType' => $this->transactionTypeEnum->value,
            'user' => $this->userId,
            'payload' => $this->payload
        ]);
    }
    
    public function dailyEarnLoyaltyPoint(int $userId)
    {
        return DB::table('loyalty_point_transactions')
            ->where('user_id', $userId)
            ->whereIn('transaction_type', TransactionTypeEnum::websiteAction())
            ->whereDate('created_at', Carbon::today())
            ->sum('credit');
    }

    public function isUserExceedDailyPoint() : bool
    {
        // daily limit check only for website action , otherwise it returns true

        if (!in_array($this->transactionTypeEnum->value, TransactionTypeEnum::websiteAction())) return false;

        $dailyLimit = (int) $this->businessSettings['daily_coin_limit'] ?? 0;
        if ($dailyLimit == 0) return false;

        return $this->todayUserPoint >= $dailyLimit;
    }

    // This method is for admin new  feature implement not existing 6ammart feature
    public function insertPoint(): bool | LoyaltyPointTransaction
    {
        $columnName = $this->getColumnNameByTransaction();
        $coinValue =  $this->coinAmount == 0 ?  $this->getCoinValue($columnName) : $this->coinAmount;

        if ($coinValue > 0) {
            return $this->createLoyaltyPointTransaction(
                reference: $columnName,
                amount: $coinValue,
            );
        }
        $this->errorLog("can not insert coin  point because Coin Value is zero for {$columnName}");
        
        throw new Exception("can not insert coin  point because Coin Value is zero for {$columnName}");
    }

    // this is modified from  6ammart
    public function createLoyaltyPointTransaction($reference, $amount)
    {
      try {
        
            if ($this->businessSettings['loyalty_point_status'] != 1) {
                $this->errorLog("can not insert coin  point because Business loyalty point status  is not 1");
                return false;
            }

            if($this->isUserExceedDailyPoint($this->userId))
            {
                $this->errorLog("can not insert coin  point because User Exceeds Daily Limit, today point is {$this->todayUserPoint}");
                return false;
            }

            if ($amount <= 0) {
                $this->errorLog("Point amount can not ne zero");
                return false;
            }
            
            $this->coinAmount = $amount;
            $this->setCreditDebitPoint();

            $user = User::findOrFail($this->userId);

            $loyalty_point_transaction = new LoyaltyPointTransaction();
            $loyalty_point_transaction->user_id = $user->id;
            $loyalty_point_transaction->transaction_id = Str::uuid();
            $loyalty_point_transaction->reference = $reference;
            $loyalty_point_transaction->transaction_type = $this->transactionTypeEnum->value;

            // Order-linked earning events are provisional until the shared
            // seven-day order/POS settlement engine finalizes the source sale.
            // Never credit customer balance or debit Store coin immediately.
            $requiresSevenDaySettlement = in_array($this->transactionTypeEnum, [
                TransactionTypeEnum::ORDER_PLACE,
                TransactionTypeEnum::CASHBACK_REWARD,
                TransactionTypeEnum::PRODUCT_AFFILIATE,
                TransactionTypeEnum::PURCHASE_REFER,
                TransactionTypeEnum::STORE_REFER_EARN,
            ], true);
            $accountHit = $requiresSevenDaySettlement ? false : $this->isAccountHit;

            $current_balance = $user->loyalty_point + $this->creditPoint - $this->debitPoint;
            $loyalty_point_transaction->balance = $accountHit ? $current_balance : $user->loyalty_point;
            $loyalty_point_transaction->credit = $this->creditPoint;
            $loyalty_point_transaction->debit = $this->debitPoint;
            $loyalty_point_transaction->created_at = now();
            $loyalty_point_transaction->updated_at = now();
            $loyalty_point_transaction->payload = $this->payload;
            $loyalty_point_transaction->status = $accountHit;

            if ($accountHit) {
                $user->loyalty_point = $current_balance;
                $user->save();
            }
           
            $loyalty_point_transaction->save();

            if ($this->transactionTypeEnum->value !== TransactionTypeEnum::DEPOSIT_COIN->value) {
                app(StoreCoinService::class)->debitPointFromUserAction($loyalty_point_transaction);
            }

            return $loyalty_point_transaction;

        } catch (\Exception $ex) {
            $this->errorLog("can not insert Coin Value , its message is: {$ex->getMessage()}  
            and line number: {$ex->getLine()}");

            logs()->error('Failed to Create Point for customer',[$ex]);
            return false;
        }
        
        return false;
    }
}