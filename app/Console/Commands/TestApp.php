<?php

namespace App\Console\Commands;

use App\Enums\Customer\Coin\TransactionTypeEnum;
use App\Jobs\ReleaseOrderPointNextSevenDays;
use App\Models\CoinSetup;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use App\Services\AccountProService;
use App\Services\AffiliateService;
use App\Services\CoinService;
use App\Services\OrderService;
use App\Services\RefererPointService;
use Illuminate\Console\Command;

class TestApp extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:test';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        /*****************************
         * Add Coin to customer Account
         ******************************
         */
        // $coinService = app(CoinService::class,[
        //     'userId' => 3,
        //     'transactionTypeEnum'  => TransactionTypeEnum::SIGNUP_ACTION,
        //     'payload' => [
        //         // 'review_id' => 3,
        //         // 'store_id' => 1
        //     ]
        //  ]);

        // dd($coinService->storeLoyaltyPointWithCheck());

        /******************************
         * Distribute Purchase  Coin  From Store to customer Account
         ********************************
         */

        // $orderService = new OrderService(Order::find(100003));
        // dd($orderService->distributePointToUser());

        /******************************
         * Distribute Affiliate Income   Coin  From Store to customer Account
         ********************************
         */

        // $affiliateService =  new AffiliateService;

        // dd($affiliateService->disburseAffiliateIncomeToUser(Order::find(100001)));

        $order = Order::find(100002);
        $orderService = new OrderService($order);
        // $orderService->finalCalculationLoyaltyPointAfterDelivered();

        // $proService =  new AccountProService(User::find(9));
        // $proService->addProCoinToUserAccount(2, 100);

        // ReleaseOrderPointNextSevenDays::dispatch($order)->delay(now()->addSeconds(5));


        // $refererService =   new RefererPointService;

        // $refererService->finalCalculationPurchaseReferPointAfterDelivered($order);

        $orderService->finalCalculationCashBackRewardAfterDelivered($order);
    }
}