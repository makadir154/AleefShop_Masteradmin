<?php

namespace App\Http\Controllers\Vendor;



use App\Models\Admin;
use App\Library\Payer;
use App\Traits\Payment;
use App\Library\Receiver;
use App\Models\Store;
use Illuminate\Http\Request;
use App\CentralLogics\Helpers;
use App\Models\BusinessSetting;
use App\Models\WithdrawRequest;
use App\Models\StoreWallet;
use App\Models\WithdrawalMethod;
use App\Models\AccountTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\DisbursementDetails;
use App\Http\Controllers\Controller;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Support\Facades\Mail;
use Maatwebsite\Excel\Facades\Excel;
use App\Library\Payment as PaymentInfo;
use Illuminate\Support\Facades\Validator;
use App\Exports\DisbursementHistoryExport;

class WalletController extends Controller
{
    public function index()
    {
        $vendorId = (int) Helpers::get_vendor_id();
        $methods = $this->getWithdrawMethods();
        $data = data_get($methods, 'data', []);
        $withdrawal_methods = data_get($methods, 'withdrawal_methods', []);
        $withdraw_req = WithdrawRequest::with(['vendor','method'])
            ->where('vendor_id', $vendorId)->latest()->paginate(config('default_pagination'));

        // The Vendor Cash Wallet (StoreWallet) and Store Points Wallet are
        // intentionally independent assets. Pending point transactions are
        // included only in the projected availability shown below; they do not
        // reduce the persisted stores.coin main balance until seven-day release.
        $wallet = StoreWallet::firstOrNew(['vendor_id' => $vendorId]);
        $stores = DB::table('stores')->where('vendor_id', $vendorId)->get(['id', 'name', 'coin', 'currency_code']);
        $storeIds = $stores->pluck('id')->map(fn ($id) => (int) $id)->all();

        $storePoints = [
            'main_balance' => round((float) $stores->sum('coin'), 3),
            'pending_debits' => 0.0,
            'pending_credits' => 0.0,
            'held_debits' => 0.0,
            'held_credits' => 0.0,
            'released_debits' => 0.0,
            'released_credits' => 0.0,
            'projected_available' => round((float) $stores->sum('coin'), 3),
        ];
        $storeCoinGroups = collect();
        $storeCoinLedger = null;

        if ($storeIds && Schema::hasTable('store_coin_transactions')) {
            $hasRewardSettlementTable = Schema::hasTable('aleefshop_order_reward_settlements');
            $coinQuery = DB::table('store_coin_transactions as t');

            if ($hasRewardSettlementTable) {
                // A point transaction remains status=0 until release. The parent
                // settlement may nevertheless be Held/Review, which the UI must
                // show separately without mutating the legacy ledger row.
                $coinQuery->leftJoin('aleefshop_order_reward_settlements as rs', function ($join) {
                    $join->on(
                        'rs.source_id',
                        '=',
                        DB::raw("CAST(JSON_UNQUOTE(JSON_EXTRACT(t.payload, '$.order_id')) AS UNSIGNED)")
                    )->where('rs.source_type', '=', 'order');
                });
                $effectiveCoinStatus = "CASE WHEN rs.status IN ('held','review_required') THEN 'held' WHEN t.status = 1 THEN 'released' ELSE 'pending' END";
            } else {
                $effectiveCoinStatus = "CASE WHEN t.status = 1 THEN 'released' ELSE 'pending' END";
            }

            $coinTotals = (clone $coinQuery)->whereIn('t.store_id', $storeIds)
                ->selectRaw("
                    COALESCE(SUM(CASE WHEN {$effectiveCoinStatus} = 'pending' THEN t.debit ELSE 0 END), 0) AS pending_debits,
                    COALESCE(SUM(CASE WHEN {$effectiveCoinStatus} = 'pending' THEN t.credit ELSE 0 END), 0) AS pending_credits,
                    COALESCE(SUM(CASE WHEN {$effectiveCoinStatus} = 'held' THEN t.debit ELSE 0 END), 0) AS held_debits,
                    COALESCE(SUM(CASE WHEN {$effectiveCoinStatus} = 'held' THEN t.credit ELSE 0 END), 0) AS held_credits,
                    COALESCE(SUM(CASE WHEN {$effectiveCoinStatus} = 'released' THEN t.debit ELSE 0 END), 0) AS released_debits,
                    COALESCE(SUM(CASE WHEN {$effectiveCoinStatus} = 'released' THEN t.credit ELSE 0 END), 0) AS released_credits
                ")->first();

            foreach (['pending_debits', 'pending_credits', 'held_debits', 'held_credits', 'released_debits', 'released_credits'] as $key) {
                $storePoints[$key] = round((float) ($coinTotals->{$key} ?? 0), 3);
            }
            $storePoints['projected_available'] = round(
                $storePoints['main_balance']
                    - $storePoints['pending_debits']
                    - $storePoints['held_debits']
                    + $storePoints['pending_credits']
                    + $storePoints['held_credits'],
                3
            );

            $storeCoinGroups = (clone $coinQuery)->whereIn('t.store_id', $storeIds)
                ->selectRaw("t.action, {$effectiveCoinStatus} AS effective_status,
                    COUNT(*) AS transaction_count,
                    COALESCE(SUM(t.debit),0) AS debit_total,
                    COALESCE(SUM(t.credit),0) AS credit_total")
                ->groupBy('t.action', 'effective_status')
                ->orderBy('t.action')->orderBy('effective_status')->get();

            $storeCoinLedger = (clone $coinQuery)
                ->leftJoin('stores as st', 'st.id', '=', 't.store_id')
                ->whereIn('t.store_id', $storeIds)
                ->select([
                    't.id', 't.store_id', 'st.name as store_name', 't.user_id',
                    't.action', 't.debit', 't.credit', 't.current_coin',
                    't.status', 't.payload', 't.created_at',
                ])
                ->when($hasRewardSettlementTable, fn ($query) => $query->addSelect('rs.status as settlement_status'))
                ->selectRaw("{$effectiveCoinStatus} AS effective_status")
                ->latest('t.id')->paginate(15, ['*'], 'point_page')->withQueryString();
        }

        $pendingFinancialByCurrency = collect();
        $financialSettlementLedger = null;
        if (Schema::hasTable('aleefshop_order_financial_settlements')) {
            $financialSummaryQuery = DB::table('aleefshop_order_financial_settlements as f')
                ->leftJoin('stores as s', 's.id', '=', 'f.store_id');

            $financialLedgerQuery = DB::table('aleefshop_order_financial_settlements as f')
                ->leftJoin('stores as s', 's.id', '=', 'f.store_id');

            if (Schema::hasTable('aleefshop_order_reward_settlements')) {
                $attachOrderRewardStatus = function ($join) {
                    $join->on('rs.source_id', '=', 'f.order_id')
                        ->where('rs.source_type', '=', 'order');
                };
                $financialSummaryQuery->leftJoin('aleefshop_order_reward_settlements as rs', $attachOrderRewardStatus);
                $financialLedgerQuery->leftJoin('aleefshop_order_reward_settlements as rs', $attachOrderRewardStatus);
                $effectiveFinancialStatus = "CASE WHEN rs.status IN ('held','review_required') THEN 'held' ELSE f.status END";
            } else {
                $effectiveFinancialStatus = 'f.status';
            }

            $pendingFinancialByCurrency = $financialSummaryQuery
                ->where('f.vendor_id', $vendorId)
                ->where('f.status', 'pending')
                ->selectRaw("COALESCE(NULLIF(s.currency_code,''), 'LOCAL') AS currency_code,
                    {$effectiveFinancialStatus} AS effective_status,
                    COUNT(*) AS order_count,
                    COALESCE(SUM(f.store_earning_delta),0) AS pending_store_earnings,
                    COALESCE(SUM(f.admin_commission_delta),0) AS pending_master_admin_commission,
                    COALESCE(SUM(f.admin_delivery_charge_delta),0) AS pending_admin_delivery_charge,
                    COALESCE(SUM(f.delivery_man_earning_delta),0) AS pending_rider_earnings")
                ->groupBy('currency_code', 'effective_status')->get();

            $financialSettlementLedger = $financialLedgerQuery
                ->where('f.vendor_id', $vendorId)
                ->select([
                    'f.order_id', 'f.store_id', 's.name as store_name', 's.currency_code',
                    'f.admin_commission_delta', 'f.store_earning_delta',
                    'f.delivery_man_earning_delta', 'f.status', 'f.eligible_at',
                    'f.released_at', 'f.reversed_at', 'f.updated_at',
                ])
                ->selectRaw("{$effectiveFinancialStatus} AS effective_status")
                ->latest('f.id')->paginate(15, ['*'], 'financial_page')->withQueryString();
        }

        $rewardBuckets = collect();
        $rewardLedger = null;
        if (Schema::hasTable('aleefshop_order_reward_settlements')
            && Schema::hasTable('aleefshop_order_reward_entries')) {
            $effectiveStatus = "CASE WHEN s.status IN ('held','review_required') THEN 'held' ELSE e.status END";
            $rewardBuckets = DB::table('aleefshop_order_reward_entries as e')
                ->join('aleefshop_order_reward_settlements as s', 's.id', '=', 'e.settlement_id')
                ->where('s.vendor_id', $vendorId)
                ->selectRaw("e.reward_key, e.beneficiary_type, e.entry_kind,
                    COALESCE(e.currency_code,'') AS currency_code,
                    {$effectiveStatus} AS effective_status,
                    COUNT(*) AS entry_count,
                    COALESCE(SUM(e.amount),0) AS amount_total,
                    COALESCE(SUM(e.points),0) AS points_total")
                ->groupBy('e.reward_key', 'e.beneficiary_type', 'e.entry_kind', 'e.currency_code', 'effective_status')
                ->orderBy('e.reward_key')->get();

            $rewardLedger = DB::table('aleefshop_order_reward_entries as e')
                ->join('aleefshop_order_reward_settlements as s', 's.id', '=', 'e.settlement_id')
                ->leftJoin('stores as st', 'st.id', '=', 's.store_id')
                ->where('s.vendor_id', $vendorId)
                ->select([
                    'e.id', 'e.reward_key', 'e.beneficiary_type', 'e.beneficiary_id',
                    'e.entry_kind', 'e.amount', 'e.points', 'e.currency_code',
                    'e.status as entry_status', 'e.payload', 'e.created_at',
                    's.source_type', 's.source_reference', 's.status as settlement_status',
                    's.eligible_at', 'st.name as store_name',
                ])->latest('e.id')->paginate(20, ['*'], 'reward_page')->withQueryString();
        }

        return view('vendor-views.wallet.index', compact(
            'withdraw_req', 'withdrawal_methods', 'data', 'wallet', 'stores',
            'storePoints', 'storeCoinGroups', 'storeCoinLedger',
            'pendingFinancialByCurrency', 'financialSettlementLedger',
            'rewardBuckets', 'rewardLedger'
        ));
    }
    public function w_request(Request $request)
    {
        $method = WithdrawalMethod::find($request['withdraw_method']);
        $fields = array_column($method->method_fields, 'input_name');
        $values = $request->all();

        $method_data = [];
        foreach ($fields as $field) {
            if(key_exists($field, $values)) {
                $method_data[$field] = $values[$field];
            }
        }

        $w = StoreWallet::where('vendor_id', Helpers::get_vendor_id())->first();
        if ((string) $w->balance >=  (string)$request['amount'] && (string)$request['amount'] > .01) {
            $data = [
                'vendor_id' => Helpers::get_vendor_id(),
                'amount' => $request['amount'],
                'transaction_note' => null,
                'withdrawal_method_id' => $request['withdraw_method'],
                'withdrawal_method_fields' => json_encode($method_data),
                'approved' => 0,
                'created_at' => now(),
                'updated_at' => now()
            ];
            DB::table('withdraw_requests')->insert($data);
            StoreWallet::where('vendor_id', Helpers::get_vendor_id())->increment('pending_withdraw', $request['amount']);
            try
            {
                $admin= Admin::where('role_id', 1)->first();
                if(config('mail.status') && Helpers::get_mail_status('withdraw_request_mail_status_admin') == '1' &&   Helpers::getNotificationStatusData('admin','withdraw_request','mail_status')) {
                    $wallet_transaction = WithdrawRequest::where('vendor_id',Helpers::get_vendor_id())->latest()->first();
                    Mail::to($admin['email'])->send(new \App\Mail\WithdrawRequestMail('pending',$wallet_transaction));
                }
            }
            catch(\Exception $e)
            {
                info($e->getMessage());
            }
            Toastr::success('Withdraw request has been sent.');
            return redirect()->back();
        }

        Toastr::error('invalid request.!');
        return redirect()->back();
    }

    public function close_request($id)
    {
        $wr = WithdrawRequest::find($id);
        if ($wr->approved == 0) {
            StoreWallet::where('vendor_id', Helpers::get_vendor_id())->decrement('pending_withdraw', $wr['amount']);
        }
        $wr->delete();
        Toastr::success('request closed!');
        return back();
    }


    public function method_list(Request $request)
    {
        $method = WithdrawalMethod::ofStatus(1)->where('id', $request->method_id)->first();

        return response()->json(['content'=>$method], 200);
    }


    public function make_wallet_adjustment(){
        $wallet = StoreWallet::firstOrNew(
            ['vendor_id' =>Helpers::get_vendor_id()]
        );

        $wallet_earning =  round($wallet->total_earning -($wallet->total_withdrawn + $wallet->pending_withdraw) , 8);
        $adj_amount =  round($wallet->collected_cash - $wallet_earning , 8);

        if($wallet->collected_cash == 0 || $wallet_earning == 0 || ($wallet_earning  == $wallet->balance ) ){
            Toastr::info(translate('Already_Adjusted'));
            return back();
        }

        if($adj_amount > 0 ){
            $wallet->total_withdrawn =  $wallet->total_withdrawn + $wallet_earning ;
            $wallet->collected_cash =   $wallet->collected_cash - $wallet_earning ;

            $data = [
                'vendor_id' => Helpers::get_vendor_id(),
                'amount' => $wallet_earning,
                'transaction_note' => "Store_wallet_adjustment_partial",
                'withdrawal_method_id' => null,
                'withdrawal_method_fields' => null,
                'approved' => 1,
                'type' => 'adjustment',
                'created_at' => now(),
                'updated_at' => now()
            ];

        } else{

            $data = [
                'vendor_id' => Helpers::get_vendor_id(),
                'amount' => $wallet->collected_cash ,
                'transaction_note' => "Store_wallet_adjustment_full",
                'withdrawal_method_id' => null,
                'withdrawal_method_fields' => null,
                'approved' => 1,
                'type' => 'adjustment',
                'created_at' => now(),
                'updated_at' => now()
            ];
            $wallet->total_withdrawn =  $wallet->total_withdrawn + $wallet->collected_cash ;
            $wallet->collected_cash =   0;

        }

        $wallet->save();
        DB::table('withdraw_requests')->insert($data);
        Toastr::success(translate('store_wallet_adjustment_successfull'));
        return back();
    }

    Public function make_payment(Request $request){
        $validator = Validator::make($request->all(), [
            'store_id' => 'required',
            'payment_gateway' => 'required',
            'amount' => 'required|min:0.001',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $store =Store::findOrfail($request->store_id);

        $payer = new Payer(
            $store->name ,
            $store->email,
            $store->phone,
            ''
        );
        $store_logo= BusinessSetting::where(['key' => 'logo'])->first();
        $additional_data = [
            'business_name' => BusinessSetting::where(['key'=>'business_name'])->first()?->value,
            'business_logo' => \App\CentralLogics\Helpers::get_full_url('business',$store_logo?->value,$store_logo?->storage[0]?->value ?? 'public' )
        ];
        $payment_info = new PaymentInfo(
            success_hook: 'collect_cash_success',
            failure_hook: 'collect_cash_fail',
            currency_code: Helpers::currency_code(),
            payment_method: $request->payment_gateway,
            payment_platform: 'web',
            payer_id: $store->vendor->id,
            receiver_id: '100',
            additional_data:  $additional_data,
            payment_amount: $request->amount ,
            external_redirect_link:  route('vendor.wallet.index'),
            attribute: 'store_collect_cash_payments',
            attribute_id: $store->vendor->id,
        );

        $receiver_info = new Receiver('Admin','example.png');
        $redirect_link = Payment::generate_link($payer, $payment_info, $receiver_info);

        return redirect($redirect_link);

    }

    public function wallet_payment_list(Request $request){

        $data =  data_get($this->getWithdrawMethods() , 'data' , [] );
        $withdrawal_methods =  data_get($this->getWithdrawMethods() , 'withdrawal_methods' , [] );

        $key = isset($request['search']) ? explode(' ', $request['search']) : [];
        $account_transaction = AccountTransaction::
        when(isset($key), function ($query) use ($key) {
            return $query->where(function ($q) use ($key) {
                foreach ($key as $value) {
                    $q->orWhere('ref', 'like', "%{$value}%");
                }
            });
        })
            ->where('type', 'collected')
            ->where('created_by' , 'store')
            ->where('from_id', Helpers::get_vendor_id())
            ->where('from_type', 'store')
            ->latest()->paginate(config('default_pagination'));
        return view('vendor-views.wallet.payment_list', compact('account_transaction','withdrawal_methods','data'));
    }
    public function getDisbursementList(Request $request){

        $data =  data_get($this->getWithdrawMethods() , 'data' , [] );
        $withdrawal_methods =  data_get($this->getWithdrawMethods() , 'withdrawal_methods' , [] );

        $key = isset($request['search']) ? explode(' ', $request['search']) : [];

        $disbursements=DisbursementDetails::with('store','withdraw_method')
            ->where('store_id', Helpers::get_store_id())
            ->when(isset($key), function ($q) use ($key){
                $q->where(function ($q) use ($key) {
                    foreach ($key as $value) {
                        $q->orWhere('disbursement_id', 'like', "%{$value}%")
                            ->orWhere('status', 'like', "%{$value}%");
                    }
                });
            })
            ->latest()->paginate(config('default_pagination'));
        return view('vendor-views.wallet.disbursement', compact('disbursements','withdrawal_methods','data'));
    }
    private function getWithdrawMethods(){
        $withdrawal_methods = WithdrawalMethod::ofStatus(1)->get();

        $published_status =0;
        $payment_published_status = config('get_payment_publish_status');
        if (isset($payment_published_status[0]['is_published'])) {
            $published_status = $payment_published_status[0]['is_published'];
        }

        $methods = DB::table('addon_settings')->where('is_active',1)->where('settings_type', 'payment_config')

            ->when($published_status == 0, function($q){
                $q->whereIn('key_name', ['ssl_commerz','paypal','stripe','razor_pay','senang_pay','paytabs','paystack','paymob_accept','paytm','flutterwave','liqpay','bkash','mercadopago']);
            })
            ->get();
        $env = env('APP_ENV') == 'live' ? 'live' : 'test';
        $credentials = $env . '_values';

        $data = [];
        foreach ($methods as $method) {
            $credentialsData = json_decode($method->$credentials);
            $additional_data = json_decode($method->additional_data);
            if ($credentialsData->status == 1) {
                $data[] = [
                    'gateway' => $method->key_name,
                    'gateway_title' => $additional_data?->gateway_title,
                    'gateway_image' => $additional_data?->gateway_image
                ];
            }
        }

        $result = [
            'data' => $data ,
            'withdrawal_methods' => $withdrawal_methods ,
        ];

        return  $result;
    }
    public function getDisbursementExport(Request $request)
    {

        $key = isset($request['search']) ? explode(' ', $request['search']) : [];
        $disbursements = DisbursementDetails::with('store', 'withdraw_method')
            ->where('store_id', Helpers::get_store_id())
            ->when(isset($key), function ($q) use ($key) {
                $q->where(function ($q) use ($key) {
                    foreach ($key as $value) {
                        $q->orWhere('disbursement_id', 'like', "%{$value}%")
                            ->orWhere('status', 'like', "%{$value}%");
                    }
                });
            })
            ->latest()->get();

        $data = [
            'disbursements' => $disbursements,
            'search' => $request->search ?? null,
            'store' => Helpers::get_store_data()->name,
            'type' => 'store',
        ];

        if ($request->type == 'excel') {
            return Excel::download(new DisbursementHistoryExport($data), 'Disbursementlist.xlsx');
        } else if ($request->type == 'csv') {
            return Excel::download(new DisbursementHistoryExport($data), 'Disbursementlist.csv');
        }
    }

}
