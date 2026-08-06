<?php

use App\Models\Admin;
use App\Models\Order;
use App\Models\Store;
use App\Models\AdminWallet;
use App\Models\DeliveryMan;
use App\Models\WalletPayment;
use App\CentralLogics\Helpers;
use App\CentralLogics\OrderLogic;
use App\Models\AccountTransaction;
use Illuminate\Support\Facades\DB;
use App\Mail\OrderVerificationMail;
use Illuminate\Support\Facades\App;
use App\CentralLogics\CustomerLogic;
use App\Mail\Coin\BuyCoinMail;
use App\Mail\Store\StoreBuyCoinMail;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Support\Facades\Mail;
use App\Models\LoyaltyPointTransaction;
use App\Models\StoreCoinTransaction;
use App\Models\SubscriptionTransaction;
use App\Models\SubscriptionBillingAndRefundHistory;
use Illuminate\Support\Facades\Log;

use function Laravel\Prompts\error;

if (! function_exists('public_asset')) {
    /**
     * Generate a URL for a file inside Laravel's public directory.
     *
     * The public directory is already the web root, so generated URLs must
     * not contain an additional /public segment.
     *
     * @param string $path
     * @param bool|null $secure
     * @return string
     */
    function public_asset($path, $secure = null)
    {
        if (preg_match('/^https?:\/\//i', $path)) {
            return $path;
        }

        $path = ltrim($path, '/');

        // Keep legacy calls such as public_asset('public/assets/...') working.
        $path = preg_replace('#^public/#i', '', $path);

        return asset($path, $secure);
    }
}

if (! function_exists('translate')) {
    function translate($key, $replace = [])
    {
        if(strpos($key, 'validation.') === 0 || strpos($key, 'passwords.') === 0 || strpos($key, 'pagination.') === 0 || strpos($key, 'order_texts.') === 0) {
            return trans($key, $replace);
        }

        $key = strpos($key, 'messages.') === 0?substr($key,9):$key;
        $local = app()->getLocale();
        try {
            $lang_array = include(base_path('resources/lang/' . $local . '/messages.php'));
            $processed_key = ucfirst(str_replace('_', ' ', Helpers::remove_invalid_charcaters($key)));

            if (!array_key_exists($key, $lang_array)) {
                $lang_array[$key] = $processed_key;
                $str = "<?php return " . var_export($lang_array, true) . ";";
                file_put_contents(base_path('resources/lang/' . $local . '/messages.php'), $str);
                $result = $processed_key;
            } else {
                $result = trans('messages.' . $key, $replace);
            }
        } catch (\Exception $exception) {
            info($exception->getMessage());
            $result = trans('messages.' . $key, $replace);
        }

        return $result;
    }
}

if (! function_exists('collect_cash_fail')) {
    function collect_cash_fail($data){
        return 0;
    }
}
if (! function_exists('collect_cash_success')) {
    function collect_cash_success($data){

        try {
            $account_transaction = new AccountTransaction();
            if($data->attribute === 'store_collect_cash_payments'){
                $store = Store::where('vendor_id', $data->attribute_id)->first();
                $store->status = 1;
                $store->save();
                $user_data = $store?->vendor;
                $current_balance = $user_data?->wallet?->collected_cash ?? 0;
                $account_transaction->from_type = 'store';
                $account_transaction->from_id = $store?->vendor?->id;
                $account_transaction->created_by = 'store';
            }
            elseif($data->attribute === 'deliveryman_collect_cash_payments'){
                $user_data = DeliveryMan::findOrFail($data->attribute_id);
                $user_data->status = 1;
                $user_data->save();
                $current_balance = $user_data?->wallet?->collected_cash ?? 0;
                $account_transaction->from_type = 'deliveryman';
                $account_transaction->from_id = $user_data->id;
                $account_transaction->created_by = 'deliveryman';
            }
            else{
                return 0;
            }
            $account_transaction->method = $data->payment_method;
            $account_transaction->ref = $data->attribute;
            $account_transaction->amount = $data->payment_amount;
            $account_transaction->current_balance = $current_balance;

            DB::beginTransaction();
            $account_transaction->save();
            $user_data?->wallet?->decrement('collected_cash', $account_transaction->amount);
            AdminWallet::where('admin_id', Admin::where('role_id', 1)->first()->id)->increment('digital_received',  $account_transaction->amount );

            DB::commit();


        } catch (\Exception $exception) {
            info($exception->getMessage());
            DB::rollBack();

        }


        try {
            if($data->attribute == 'deliveryman_collect_cash_payments' && config('mail.status') &&  Helpers::getNotificationStatusData('deliveryman','deliveryman_collect_cash','mail_status') && Helpers::get_mail_status('cash_collect_mail_status_dm') == 1 ){
                Mail::to($user_data['email'])->send(new \App\Mail\CollectCashMail($account_transaction,$user_data['f_name']));
            }
        } catch (\Exception $exception) {
            info($exception->getMessage());
        }
        return true;
    }
}



if (! function_exists('order_place')) {
    function order_place($data) {
        $order = Order::find($data->attribute_id);
        $order->order_status='confirmed';
        if($order->payment_method != 'partial_payment'){
            $order->payment_method=$data->payment_method;
        }
        // $order->transaction_reference=$data->transaction_ref;
        $order->payment_status='paid';
        $order->confirmed=now();
        $order->save();



        if( $order?->store?->is_valid_subscription == 1 && $order?->store?->store_sub?->max_order != "unlimited" && $order?->store?->store_sub?->max_order > 0){
            $order?->store?->store_sub?->decrement('max_order' , 1);
        }


        OrderLogic::update_unpaid_order_payment(order_id:$order->id, payment_method:$data->payment_method);
        try {
            Helpers::send_order_notification($order);
            $address = json_decode($order->delivery_address, true);


            if(Helpers::getNotificationStatusData('customer','customer_delivery_verification','mail_status')  && Helpers::get_mail_status('order_verification_mail_status_user') == 1 && config('mail.status')){

                if ( config('order_delivery_verification') == 1  && $order->is_guest == 0) {
                    Mail::to($order->customer->email)->send(new OrderVerificationMail($order->otp,$order->customer->f_name));
                }

                if ($order->is_guest == 1   && isset($address['contact_person_email'])) {
                    Mail::to($address['contact_person_email'])->send(new OrderVerificationMail($order->otp,$order?->customer?->f_name));
                }
            }
        } catch (\Exception $e) {
            info($e);
        }

    }

}
if (! function_exists('order_failed')) {
    function order_failed($data) {
        $order = Order::find($data->attribute_id);
        $order->order_status='failed';
        if($order->payment_method != 'partial_payment'){
            $order->payment_method=$data->payment_method;
        }
        $order->failed=now();
        $order->save();
    }
}

if (! function_exists('wallet_success')) {
    function wallet_success($data) {
        $order = WalletPayment::find($data->attribute_id);
        $order->payment_method=$data->payment_method;
        // $order->transaction_reference=$data->transaction_ref;
        $order->payment_status='success';
        $order->save();
        $wallet_transaction = CustomerLogic::create_wallet_transaction($data->payer_id, $data->payment_amount, 'add_fund',$data->payment_method);
        if($wallet_transaction)
        {
            try{
                Helpers::add_fund_push_notification($data->payer_id);
                if(config('mail.status') && Helpers::get_mail_status('add_fund_mail_status_user') == '1' &&  Helpers::getNotificationStatusData('customer','customer_add_fund_to_wallet','mail_status')) {
                    Mail::to($wallet_transaction->user->email)->send(new \App\Mail\AddFundToWallet($wallet_transaction));
                }
            }catch(\Exception $ex)
            {
                info($ex->getMessage());
            }
        }
    }
}

if (! function_exists('deposit_coin_success')) {
    function deposit_coin_success($data)
    {
        $loyalty = LoyaltyPointTransaction::query()
            ->with('user')
            ->where('id', $data->attribute_id)
            ->where('status', 0)
            ->first();

        if (!$loyalty) {
            info('NO CALLED', [$loyalty]);
            Log::error('Failed to process Deposit coin after payment success, No loyalty transaction found');
        }

        try {

            DB::beginTransaction();
            $current_balance = $loyalty->user->loyalty_point + $loyalty->credit;
            $loyalty->status = 1;
            $loyalty->balance = $current_balance;
            $loyalty->save();

            $loyalty->user->loyalty_point = $current_balance;
            $loyalty->user->pro_account_coin += $loyalty->credit;
            $loyalty->user->save();

            Mail::to($loyalty->user->email)->send(new BuyCoinMail($loyalty->user->f_name, $loyalty->credit));

            DB::commit();
        } catch (\Exception $ex) {
            DB::rollBack();
            info('Error Logged For Deposit COIN ', [$ex->getMessage()]);
        }
    }
}


if (! function_exists('store_deposit_coin_success')) {
    function store_deposit_coin_success($data)
    {
        $loyalty = StoreCoinTransaction::query()
            ->with('store.vendor')
            ->where('id', $data->attribute_id)
            ->where('status', 0)
            ->first();

        if (!$loyalty) {
            info('NO CALLED', [$loyalty]);
            Log::error('Failed to process Deposit coin after payment success, No loyalty transaction found');
        }

        try {

            DB::beginTransaction();
            $current_balance = $loyalty->store->coin + $loyalty->credit;
            $loyalty->status = 1;
            $loyalty->current_coin = $current_balance;
            $loyalty->save();

            $loyalty->store->coin += $loyalty->credit;
            $loyalty->store->save();

            Mail::to($loyalty->store->vendor->email)->send(new StoreBuyCoinMail($loyalty->store->vendor->f_name, $loyalty->credit));

            DB::commit();
        } catch (\Exception $ex) {
            DB::rollBack();
            info('Error Logged For Deposit COIN ', [$ex->getMessage()]);
        }
    }
}


if (! function_exists('wallet_success')) {
    function wallet_failed($data) {
        $order = WalletPayment::find($data->attribute_id);
        $order->payment_status='failed';
        $order->payment_method=$data->payment_method;
        $order->save();
    }
}

if (!function_exists('addon_published_status')) {
    function addon_published_status($module_name)
    {
        $is_published = 0;
        try {
            $full_data = include("Modules/{$module_name}/Addon/info.php");
            $is_published = $full_data['is_published'] == 1 ? 1 : 0;
            return $is_published;
        } catch (\Exception $exception) {
            return 0;
        }
    }
}

if (!function_exists('config_settings')) {
    function config_settings($key, $settings_type)
    {
        try {
            $config = DB::table('addon_settings')->where('key_name', $key)
                ->where('settings_type', $settings_type)->first();
        } catch (Exception $exception) {
            return null;
        }
        return (isset($config)) ? $config : null;
    }


    if (! function_exists('sub_success')) {
        function sub_success($data){
            $type='renew';
            if($data->attribute == 'store_subscription_payment'){
                $type='new_plan';
                }
                elseif($data->attribute == 'store_subscription_new_join'){
                    $type='new_join';
                }

                $pending_bill= SubscriptionBillingAndRefundHistory::where(['store_id'=>$data->payer_id,
                'transaction_type'=>'pending_bill', 'is_success' =>0])?->sum('amount')?? 0;
                Helpers::subscription_plan_chosen(store_id:$data->payer_id,package_id:$data->attribute_id,payment_method:$data->payment_method,discount:0,pending_bill:$pending_bill,reference:$data->attribute,type: $type);
                if($type !== 'new_join'){
                    Toastr::success(  $type == 'renew' ?  translate('Subscription_Package_Renewed_Successfully.'): translate('Subscription_Package_Shifted_Successfully.')  );
                }

            return true;
        }
    }

    if (! function_exists('sub_fail')) {
        function sub_fail($data){
            return true;
        }
    }
}