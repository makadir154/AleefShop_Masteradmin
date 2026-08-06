<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\CentralLogics\Helpers;
use App\Models\BusinessSetting;
use App\Models\WalletTransaction;
use App\CentralLogics\CustomerLogic;
use App\Enums\Customer\Coin\TransactionTypeEnum;
use App\Exports\CustomerWalletTransactionExport;
use App\Http\Controllers\Controller;
use App\Mail\Coin\BuyCoinMail;
use App\Models\User;
use App\Services\AccountProService;
use App\Services\CoinService;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Validator;


class CustomerLoyaltyPointController extends Controller
{
    public function addPointView()
    {
        return view('admin-views.customer.loyalty-point.add_point');
    }

    public function addPoint(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'customer_id' => 'exists:users,id',
            'amount' => 'numeric|min:.01',
        ]);


        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)]);
        }

        $customer  = User::find($request->customer_id);
        $proService = new AccountProService($customer);
        $point = $request->amount;

        if (isset($request->is_buy_for_upgrade)) {

            $pointRemaining = $proService->pointRemainingToBecomePro();

            if ($pointRemaining >= 0) {
                return response()->json(['message' => 'No point remaining to upgrade'], 422);
            }
            $point  = abs($pointRemaining);
        }


        $coinService = app(CoinService::class, [
            'userId' => $customer->id,
            'transactionTypeEnum'  => TransactionTypeEnum::DEPOSIT_COIN,
            'payload' => [
                'amount' => $point,
                'deposit_by' => auth('admin')->user()->id,
                'is_buy_for_upgrade' => isset($request->is_buy_for_upgrade),
                'reference' => $request->reference
            ],
            'isAccountHit' => true
        ]);


        $loyaltyTransaction =  $coinService->setCoinAmount($point)->insertPoint();

        if ($loyaltyTransaction) {
            try {
                Mail::to($loyaltyTransaction->user->email)->send(new BuyCoinMail($loyaltyTransaction->user->f_name, $loyaltyTransaction->credit));
            } catch (\Exception $ex) {
                info($ex->getMessage());
            }

            if (isset($request->is_buy_for_upgrade)) {
                $customer->pro_account_coin += $loyaltyTransaction->credit;
                $customer->save();
            }

            return response()->json([], 200);
        }

        return response()->json(['errors' => [
            'message' => trans('messages.failed_to_create_transaction')
        ]], 200);
    }
}
