<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Store;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use App\CentralLogics\Helpers;
use App\Enums\Store\StoreCoinActionEnum;
use App\Library\Payer;
use App\Models\BusinessSetting;
use App\Models\Setting;
use App\Models\Translation;
use App\Models\Vendor;
use Illuminate\Support\Facades\Validator;
use App\Library\Payment as PaymentInfo;
use App\Library\Receiver;
use App\Services\StoreCoinService;
use Illuminate\Support\Facades\DB;
use App\Traits\Payment;
use Exception;

class RestaurantController extends Controller
{
    protected $businessSettings;
    public function __construct()
    {
        $this->businessSettings = array_column(BusinessSetting::whereIn('key', ['loyalty_point_exchange_rate'])->get()->toArray(), 'value', 'key');
    }
    public function view()
    {
        $shop = Helpers::get_store_data();
        $paymentMethods = $this->getPaymentMethods();
        $selectedPaymentMethod = null;
        $pointExchangeRate = $this->businessSettings['loyalty_point_exchange_rate'] ?? 1;
        $currencySymbol  = Helpers::currency_symbol();
        return view('vendor-views.shop.shopInfo', compact('shop', 'paymentMethods', 'selectedPaymentMethod', 'pointExchangeRate', 'currencySymbol'));
    }

    public function getPaymentMethods()
    {
        $methods = Setting::where('is_active', 1)->where('settings_type', 'payment_config')->get();
        $env = env('APP_ENV') == 'live' ? 'live' : 'test';
        $credentials = $env . '_values';

        $data = [];
        foreach ($methods as $method) {
            $credentialsData = $method->$credentials;
            $additional_data = json_decode($method->additional_data);
            if ($credentialsData && $credentialsData['status'] == 1) {
                $data[] = [
                    'gateway' => $method->key_name,
                    'gateway_title' => $additional_data?->gateway_title,
                    'gateway_image' => $additional_data?->gateway_image,
                    'gateway_image_full_url' => Helpers::get_full_url('payment_modules/gateway_image', $additional_data?->gateway_image, $additional_data?->storage ?? 'public')
                ];
            }
        }
        return $data;
    }



    public function edit()
    {
        $store = Helpers::get_store_data();
        $shop = Store::withoutGlobalScope('translate')->findOrFail($store['id']);
        return view('vendor-views.shop.edit', compact('shop'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'name.0' => 'required',
            'address' => 'nullable|max:1000',
            'contact' => 'required|regex:/^([0-9\s\-\+\(\)]*)$/|min:10|max:20|unique:stores,phone,'.Helpers::get_store_id(),
        ], [
            'f_name.required' => translate('messages.first_name_is_required'),
            'name.0.required'=>translate('default_name_is_required'),
        ]);
        $shop = Store::findOrFail(Helpers::get_store_id());
        $shop->name = $request->name[array_search('default', $request->lang)];
        $shop->address = $request->address[array_search('default', $request->lang)];
        $shop->phone = $request->contact;

        $shop->logo = $request->has('image') ? Helpers::update('store/', $shop->logo, 'png', $request->file('image')) : $shop->logo;

        $shop->cover_photo = $request->has('photo') ? Helpers::update('store/cover/', $shop->cover_photo, 'png', $request->file('photo')) : $shop->cover_photo;

        $shop->save();

        $default_lang = str_replace('_', '-', app()->getLocale());
        foreach($request->lang as $index=>$key)
        {
            if($default_lang == $key && !($request->name[$index])){
                if ($key != 'default') {
                    Translation::updateOrInsert(
                        [
                            'translationable_type' => 'App\Models\Store',
                            'translationable_id' => $shop->id,
                            'locale' => $key,
                            'key' => 'name'
                        ],
                        ['value' => $shop->name]
                    );
                }
            }else{

                if ($request->name[$index] && $key != 'default') {
                    Translation::updateOrInsert(
                        ['translationable_type'  => 'App\Models\Store',
                            'translationable_id'    => $shop->id,
                            'locale'                => $key,
                            'key'                   => 'name'],
                        ['value'                 => $request->name[$index]]
                    );
                }
            }
            if($default_lang == $key && !($request->address[$index])){
                if ($key != 'default') {
                    Translation::updateOrInsert(
                        [
                            'translationable_type' => 'App\Models\Store',
                            'translationable_id' => $shop->id,
                            'locale' => $key,
                            'key' => 'address'
                        ],
                        ['value' => $shop->address]
                    );
                }
            }else{

                if ($request->address[$index] && $key != 'default') {
                    Translation::updateOrInsert(
                        ['translationable_type'  => 'App\Models\Store',
                            'translationable_id'    => $shop->id,
                            'locale'                => $key,
                            'key'                   => 'address'],
                        ['value'                 => $request->address[$index]]
                    );
                }
            }
        }

        if($shop->vendor->userinfo) {
            $userinfo = $shop->vendor->userinfo;
            $userinfo->f_name = $shop->name;
            $userinfo->image = $shop->logo;
            $userinfo->save();
        }

        Toastr::success(translate('messages.store_data_updated'));
        return redirect()->route('vendor.shop.view');
    }

    public function update_message(Request $request)
    {
        $request->validate([
            'announcement_message' => 'required|max:255',
        ]);
        $shop = Store::findOrFail(Helpers::get_store_id());
        $shop->announcement_message = $request->announcement_message;
        $shop->save();

        Toastr::success(translate('messages.store_data_updated'));
        return redirect()->route('vendor.shop.view');
    }

    public function purchasePoint(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'payment_method' => 'required',
                'points' => 'required'
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => Helpers::error_processor($validator)], 403);
            }



            $digital_payment = Helpers::get_business_settings('digital_payment');
            if ($digital_payment['status'] == 0) {
                return response()->json(['errors' => ['message' => 'digital_payment_is_disable']], 403);
            }

            $vendor = auth('vendor')->user();
            $shop = Helpers::get_store_data();

            if (!isset($vendor) || !$shop) {
                return response()->json(['errors' => ['message' => 'Vendor or Shop not found']], 403);
            }

            DB::beginTransaction();

            $exchangeRate = $this->businessSettings['loyalty_point_exchange_rate'] ?? 1;

            $actualMoney = round(($request->points / $exchangeRate), 2);

            $payload = [
                'deposit_by' => 'user',
                'user_id' => $vendor->id,
                'purchase_coin' => $request->points,
                'exchange_rate' => $exchangeRate,
                'old_coin' => $shop->coin,
                'purchase_amount' => $actualMoney
            ];

            $storeCoinService = new StoreCoinService();

            $storeCoinService->setStore($shop->id);
            $storeCoinService->setCredit($request->points);
            $storeCoinTransaction = $storeCoinService->createStoreCoinTransaction(StoreCoinActionEnum::DEPOSIT_COIN, null, $payload, false);

            if (!$storeCoinTransaction)
                return response()->json(['error' => true, 'message' => "Failed to deposit coin"]);

            $payer = new Payer(
                $vendor->f_name . ' ' . $vendor->l_name,
                $vendor->email,
                $vendor->phone,
                ''
            );

            $currency = BusinessSetting::where(['key' => 'currency'])->first()->value;
            $store_logo = BusinessSetting::where(['key' => 'logo'])->first();
            $additional_data = [
                'business_name' => BusinessSetting::where(['key' => 'business_name'])->first()?->value,
                'business_logo' => \App\CentralLogics\Helpers::get_full_url('business', $store_logo?->value, $store_logo?->storage[0]?->value ?? 'public')
            ];
            $payment_info = new PaymentInfo(
                success_hook: 'store_deposit_coin_success',
                failure_hook: 'store_deposit_coin_failed',
                currency_code: $currency,
                payment_method: $request->payment_method,
                payment_platform: 'web',
                payer_id: $vendor->id,
                receiver_id: '100',
                additional_data: $additional_data,
                payment_amount: $actualMoney,
                external_redirect_link: '/store-panel/store/view',
                attribute: 'store_point_transactions',
                attribute_id: $storeCoinTransaction->id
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
}