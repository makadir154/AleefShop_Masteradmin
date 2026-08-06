<?php

namespace App\Enums\Customer\Coin;
enum TransactionTypeEnum : string {

    case ORDER_PLACE = 'shopping_rewards';
    case POINT_TO_WALLET = 'point_to_wallet';
    case SIGNUP_ACTION = 'signup_action';
    case RATING_ACTION = 'rating_action';
    case REVIEW_ACTION = 'review_action';
    case STORE_WISH_ACTION = 'store_wish_action';
    case PRODUCT_WISH_ACTION = 'product_wish_action';
    case PRODUCT_VIEW_ACTION = 'product_view_action';
    case NEWS_SUBS_ACTION = 'news_subs_action';
    case CASHBACK_REWARD = 'cashback_reward';
    case PURCHASE_REFER = 'purchase_refer';
    case STORE_REFER_EARN = 'store_refer_earn';
    case ACCOUNT_UPGRADE = 'pro_bonuses';
    case PRODUCT_AFFILIATE = 'product_affiliate';
    case PRO_ACCOUNT_CONVERT = 'pro_account_convert';
    case DEPOSIT_COIN = 'deposit_coin';

    public static function getTransactionType(): array
    {
        return array_column(TransactionTypeEnum::cases(), 'value');
    }

    public static function websiteAction() : array 
    {
        $action = [
            self::SIGNUP_ACTION,
            self::PRODUCT_VIEW_ACTION,
            self::PRODUCT_WISH_ACTION,
            self::STORE_WISH_ACTION,
            // self::RATING_ACTION,
            // self::REVIEW_ACTION
        ];

        return array_column($action,'value');
    }
}