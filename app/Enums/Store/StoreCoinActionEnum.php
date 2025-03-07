<?php

namespace App\Enums\Store;

use App\Enums\Customer\Coin\TransactionTypeEnum;
enum StoreCoinActionEnum : string {

    case ORDER_PLACE = 'shopping_rewards';
    case RATING_ACTION = 'rating_action';
    case REVIEW_ACTION = 'review_action';
    case STORE_WISH_ACTION = 'store_wish_action';
    case PRODUCT_WISH_ACTION = 'product_wish_action';
    case PRODUCT_VIEW_ACTION = 'product_view_action';
    case ADVANCE_DEPOSIT = 'advance_deposit';
    case PRODUCT_AFFILIATE = 'product_affiliate';
    case DEPOSIT_COIN = 'deposit_coin';

    public static function getStoreCoinAction(): array
    {
        return array_column(StoreCoinActionEnum::cases(), 'value');
    }
}