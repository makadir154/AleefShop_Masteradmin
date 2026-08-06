<?php
namespace App\Services;

use App\Enums\Customer\Coin\TransactionTypeEnum;
use App\Enums\Store\StoreCoinActionEnum;
use App\Models\LoyaltyPointTransaction;
use App\Models\Store;
use App\Models\StoreCoinTransaction;

class StoreCoinService 
{

    private array $storeAction;
    private int $storeId;
    private float $debit = 0.0;
    private float $credit = 0.0;
    private float $current_coin  = 0.0;
    private Store $store;
    public function __construct()
    {
        $this->storeAction = StoreCoinActionEnum::getStoreCoinAction(); 
    }

    private function isItStoreAction($type)
    {
        return in_array($type,$this->storeAction);
    }

    public function setStore($storeId)
    {
        $this->store  = Store::findOrFail($storeId);
        $this->current_coin = $this->store->coin;
    }

    public function setCurrentBalance()
    {
        if($this->credit > 0){
            $this->current_coin += $this->credit;
        }else if($this->debit > 0){
            $this->current_coin -= $this->debit;
        }

    }

    public function setCredit($amount)
    {
        $this->credit = round((float) $amount, 3);
    }

    public function setDebit($amount)
    {
        $this->debit  = round((float) $amount, 3);
    }


    public function createStoreCoinTransaction(StoreCoinActionEnum $action, int $userId = null, array $payload = [], bool $isAccountHit = true)
    {
        
        $storeCoinTransaction = new StoreCoinTransaction;

        if ($isAccountHit) {
            $this->setCurrentBalance();
        }

        $storeCoinTransaction->store_id = $this->store->id;
        $storeCoinTransaction->vendor_id = $this->store->vendor_id;
        $storeCoinTransaction->user_id = $userId;
        $storeCoinTransaction->debit = $this->debit;
        $storeCoinTransaction->credit = $this->credit;
        $storeCoinTransaction->current_coin = $this->current_coin;
        $storeCoinTransaction->action = $action->value;
        $storeCoinTransaction->payload = $payload;
        $storeCoinTransaction->status = $isAccountHit;

        $result = $storeCoinTransaction->save();

        if ($isAccountHit) {
            $this->store->coin  = $this->current_coin;
            $this->store->save();
        }

        return $storeCoinTransaction;
    }

    protected function getPayloadFromLoyaltyPointTransaction(LoyaltyPointTransaction $loyaltyPointTransaction)
    {

        return match ($loyaltyPointTransaction->transaction_type) {

            StoreCoinActionEnum::ORDER_PLACE->value => ['order_id' => $loyaltyPointTransaction->payload['order_id']],
            StoreCoinActionEnum::RATING_ACTION->value => [
                'item_id' => $loyaltyPointTransaction->payload['item_id'],
                'order_id' => $loyaltyPointTransaction->payload['order_id'],
            ],
            StoreCoinActionEnum::REVIEW_ACTION->value => [
                'order_id' => $loyaltyPointTransaction->payload['order_id'],
                'item_id' => $loyaltyPointTransaction->payload['item_id'],

            ],
            StoreCoinActionEnum::PRODUCT_VIEW_ACTION->value => ['item_id' => $loyaltyPointTransaction->payload['item_id']],
            StoreCoinActionEnum::PRODUCT_WISH_ACTION->value => ['item_id' => $loyaltyPointTransaction->payload['item_id']],
            StoreCoinActionEnum::STORE_WISH_ACTION->value => ['store_id' => $loyaltyPointTransaction->payload['store_id']],
            StoreCoinActionEnum::PRODUCT_AFFILIATE->value => ['order_id' => $loyaltyPointTransaction->payload['order_id']],
            default => []
        };
    }

    public function debitPointFromUserAction(LoyaltyPointTransaction $loyalty)
    {
            if(!$this->isItStoreAction($loyalty->transaction_type)){
                info("Store action enum not match with Transaction Enum {$loyalty->transaction_type}");
                return false;
            } 

            $this->setStore($loyalty->payload['store_id']);
            $this->setDebit($loyalty->credit); // customer credit point will be deducted from store balance

        $payload = $this->getPayloadFromLoyaltyPointTransaction($loyalty);
        return $this->createStoreCoinTransaction(StoreCoinActionEnum::from($loyalty->transaction_type), $loyalty->user_id, $payload, $loyalty->status);
            
    }
    
}