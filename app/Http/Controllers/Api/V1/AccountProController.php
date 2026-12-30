<?php

namespace App\Http\Controllers\Api\V1;

use App\CentralLogics\Helpers;
use App\Enums\Customer\Coin\TransactionTypeEnum;
use App\Http\Controllers\Controller;
use App\Library\Payer;
use App\Library\Payment as PaymentInfo;
use App\Library\Receiver;
use App\Models\BusinessSetting;
use App\Models\User;
use App\Services\AccountProService;
use App\Services\CoinService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Traits\Payment;
use Illuminate\Support\Facades\DB;

class AccountProController extends Controller
{

    private ?AccountProService $proService = null;

    /**
     * Resolve the authenticated customer's Pro service only when an action
     * executes. Controllers are also instantiated by route:list and other CLI
     * tooling where no API user is authenticated.
     */
    private function proService(): AccountProService
    {
        if ($this->proService === null) {
            $user = auth('api')->user();
            abort_unless($user instanceof User, 401, 'Unauthenticated.');

            $this->proService = new AccountProService($user);
        }

        return $this->proService;
    }
    public function upgradeAccount(Request $request)
    {
        app(\\App\\Services\\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.rank');
        try {
            $response = $this->proService()->convertToProAccount();

            if (isset($response['error'])) {
                return response()->json($response, 422);
            }

            return response()->json($response);
        } catch (Exception $ex) {
            logs()->error('Failed to upgrade account', [$ex]);

            $this->proService()->revertProAccountIfAnyError();
            return response()->json(['message' => 'something went wrong on server'], 500);
        }
    }

    public function upgradeAccountByWallet(Request $request)
    {
        app(\\App\\Services\\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.rank');
        return $this->upgradeAccount($request);
    }

    public function buyPoint(Request $request)
    {
        app(\\App\\Services\\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.points');
        $currencyNeed = $this->proService()->needCurrencyToBecomePro();

        $pointRemaining = $this->proService()->pointRemainingToBecomePro();

        if (auth('api')->user()->isProAccount()) {
            return response()->json(['message' => 'You are already a pro user'], 422);
        }

        try {
            $validator = Validator::make($request->all(), [
                'payment_method' => 'required',
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => Helpers::error_processor($validator)], 403);
            }

            if ($currencyNeed <= 0) {

                return response()->json(['message' => translate('No need to pay,you have already point to upgrade account')], 422);
            }



            $digital_payment = Helpers::get_business_settings('digital_payment');
            if ($digital_payment['status'] == 0) {
                return response()->json(['errors' => ['message' => 'digital_payment_is_disable']], 403);
            }

            $customer = User::find($request->user()->id);

            if (!isset($customer)) {
                return response()->json(['errors' => ['message' => 'Customer not found']], 403);
            }


            if (!isset($currencyNeed)) {
                return response()->json(['errors' => ['message' => 'Amount not found']], 403);
            }

            if (!$request->has('payment_method')) {
                return response()->json(['errors' => ['message' => 'Payment not found']], 403);
            }

            DB::beginTransaction();
            $coinService = app(CoinService::class, [
                'userId' => $customer->id,
                'transactionTypeEnum'  => TransactionTypeEnum::DEPOSIT_COIN,
                'payload' => [
                    'amount' => $currencyNeed,
                ],
                'isAccountHit' => false
            ]);


            $transaction =  $coinService->setCoinAmount(abs($pointRemaining))->insertPoint();



            $payer = new Payer(
                $customer->f_name . ' ' . $customer->l_name,
                $customer->email,
                $customer->phone,
                ''
            );

            $currency = BusinessSetting::where(['key' => 'currency'])->first()->value;
            $store_logo = BusinessSetting::where(['key' => 'logo'])->first();
            $additional_data = [
                'business_name' => BusinessSetting::where(['key' => 'business_name'])->first()?->value,
                'business_logo' => \App\CentralLogics\Helpers::get_full_url('business', $store_logo?->value, $store_logo?->storage[0]?->value ?? 'public')
            ];
            $payment_info = new PaymentInfo(
                success_hook: 'deposit_coin_success',
                failure_hook: 'deposit_coin_failed',
                currency_code: $currency,
                payment_method: $request->payment_method,
                payment_platform: $request->payment_platform,
                payer_id: $customer->id,
                receiver_id: '100',
                additional_data: $additional_data,
                payment_amount: $currencyNeed,
                external_redirect_link: $request->has('callback') ? $request['callback'] : session('callback'),
                attribute: 'loyalty_point_transactions',
                attribute_id: $transaction->id
            );

            $receiver_info = new Receiver('receiver_name', 'example.png');

            $redirect_link = Payment::generate_link($payer, $payment_info, $receiver_info);

            $data = [
                'redirect_link' => $redirect_link,
            ];

            DB::commit();
            return response()->json($data, 200);
        } catch (Exception $ex) {
            DB::rollBack();
            logs()->error('Failed to Process Payment', [$ex]);

            return response()->json(['message' => 'something went wrong on server']);
        }
    }

    public function getList(Request $request)
    {
        app(\\App\\Services\\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.points');
        $response = $this->proService()->getAccountProRelatedCoinTransactions();

        return $response;
    }

    public function getStatus(Request $request)
    {
        app(\\App\\Services\\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.rank');
        return $this->proService()->getProAccountStatus();
    }
}