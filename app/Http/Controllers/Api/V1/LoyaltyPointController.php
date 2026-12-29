<?php

namespace App\Http\Controllers\Api\V1;

use App\CentralLogics\CustomerLogic;
use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Models\LoyaltyPointTransaction;
use App\Services\LoyaltyPointCurrencyService;
use App\Services\CurrencyService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class LoyaltyPointController extends Controller
{
    public function point_transfer(Request $request)
    {
        app(\\App\\Services\\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.points');
        $validator = Validator::make($request->all(), [
            'point' => 'required|integer|min:1'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $user = $request->user();
        
        // Get user's points in their currency
        $userPointsData = LoyaltyPointCurrencyService::getUserLoyaltyPoints($user->id);
        $minimumPoints = LoyaltyPointCurrencyService::getMinimumPointsForConversion($user->id);
        
        $proAccountCoin = $user->isProAccount() === true ? 0 : $user->pro_account_coin;
        $proAccountCoinConverted = LoyaltyPointCurrencyService::convertPoints(
            $proAccountCoin, 
            LoyaltyPointCurrencyService::BASE_CURRENCY, 
            $userPointsData['currency']
        );

        // Validate points in user's currency
        if ($userPointsData['points'] <= 0 || 
            $request->point < $minimumPoints['minimum_points'] || 
            $request->point > ($userPointsData['points'] - $proAccountCoinConverted)) {
            return response()->json([
                'errors' => [
                    [
                        'code' => 'point', 
                        'message' => trans('messages.insufficient_point'),
                        'available_points' => $userPointsData['points'],
                        'minimum_required' => $minimumPoints['minimum_points'],
                        'currency' => $userPointsData['currency']
                    ]
                ]
            ], 403);
        }

        try {
            // Convert points to wallet with currency awareness
            $conversionData = LoyaltyPointCurrencyService::convertPointsToWallet($user->id, $request->point);
            
            if (!$conversionData) {
                return response()->json(['errors' => [['code' => 'point', 'message' => trans('messages.insufficient_point')]]], 403);
            }

            // Create wallet transaction with the converted amount
            $wallet_transaction = CustomerLogic::create_wallet_transaction(
                $user->id,
                $conversionData['points_to_deduct_base'], // Use base currency points
                'loyalty_point',
                $request->reference
            );
            
            // Create loyalty point transaction
            CustomerLogic::create_loyalty_point_transaction(
                $user->id, 
                $wallet_transaction->transaction_id, 
                $conversionData['points_to_deduct_base'], // Use base currency points
                'point_to_wallet'
            );
            
            Helpers::add_fund_push_notification($user->id);
            
            if(config('mail.status') && 
               Helpers::get_mail_status('add_fund_mail_status_user') == '1' && 
               Helpers::getNotificationStatusData('store','customer_add_fund_to_wallet','mail_status')) {
                Mail::to($user->email)->send(new \App\Mail\AddFundToWallet($wallet_transaction));
            }

            return response()->json([
                'message' => translate('messages.point_to_wallet_transfer_successfully'),
                'points_converted' => $request->point,
                'wallet_amount_added' => $conversionData['wallet_amount'],
                'currency' => $conversionData['wallet_currency']
            ], 200);
            
        } catch(\Exception $ex) {
            info($ex->getMessage());
        }

        return response()->json(['errors' => [['code' => 'customer_wallet', 'message' => translate('messages.failed_to_transfer')]]], 203);
    }

    public function transactions(Request $request)
    {
        app(\\App\\Services\\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.points');
        $validator = Validator::make($request->all(), [
            'limit' => 'required',
            'offset' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $user = $request->user();
        
        // Get user's currency
        $userCurrency = CurrencyService::getUserCurrency($user->id);
        $targetCurrency = $userCurrency ? $userCurrency->currency_code : LoyaltyPointCurrencyService::BASE_CURRENCY;

        $paginator = LoyaltyPointTransaction::where('user_id', $user->id)
            ->latest()
            ->paginate($request->limit, ['*'], 'page', $request->offset);

        // Convert transaction amounts to user's currency
        $items = collect($paginator->items())->map(function ($transaction) use ($targetCurrency) {
            $transaction->credit_display = LoyaltyPointCurrencyService::convertPoints(
                $transaction->credit,
                LoyaltyPointCurrencyService::BASE_CURRENCY,
                $targetCurrency
            );
            $transaction->debit_display = LoyaltyPointCurrencyService::convertPoints(
                $transaction->debit,
                LoyaltyPointCurrencyService::BASE_CURRENCY,
                $targetCurrency
            );
            $transaction->balance_display = LoyaltyPointCurrencyService::convertPoints(
                $transaction->balance,
                LoyaltyPointCurrencyService::BASE_CURRENCY,
                $targetCurrency
            );
            $transaction->display_currency = $targetCurrency;
            
            return $transaction;
        });

        $data = [
            'total_size' => $paginator->total(),
            'limit' => $request->limit,
            'offset' => $request->offset,
            'currency' => $targetCurrency,
            'data' => $items
        ];
        
        return response()->json($data, 200);
    }
    
    /**
     * Get user's loyalty points with currency conversion
     */
    public function get_loyalty_points(Request $request)
    {
        app(\\App\\Services\\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.points');
        $user = $request->user();
        
        // Get points in user's currency
        $pointsData = LoyaltyPointCurrencyService::getUserLoyaltyPoints($user->id);
        $minimumPoints = LoyaltyPointCurrencyService::getMinimumPointsForConversion($user->id);
        $walletValue = LoyaltyPointCurrencyService::getPointsWalletValue($user->id);
        
        return response()->json([
            'loyalty_points' => $pointsData['points'],
            'base_points' => $pointsData['base_points'],
            'currency' => $pointsData['currency'],
            'base_currency' => LoyaltyPointCurrencyService::BASE_CURRENCY,
            'exchange_rate' => $pointsData['exchange_rate'],
            'minimum_points_for_conversion' => $minimumPoints['minimum_points'],
            'wallet_value' => $walletValue['amount'],
            'wallet_currency' => $walletValue['currency'],
            'formatted' => LoyaltyPointCurrencyService::formatUserLoyaltyPoints($user->id)
        ], 200);
    }
}