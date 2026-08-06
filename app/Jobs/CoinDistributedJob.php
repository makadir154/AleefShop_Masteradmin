<?php

namespace App\Jobs;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use App\Services\OrderService;
use App\Services\AffiliateService;
use App\Services\RefererPointService;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class CoinDistributedJob
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(public Order $order)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if (!$this->order->customer) {
            logs()->error('No Customer Found this order for Coin Distributed Job');
            return;
        }

        $orderService = new OrderService($this->order);
        $orderService->distributePointToUser();
        $orderService->distributeCashBackPointToProUser();
        $orderService->distributeStoreReferPointToProUser();

        $affiliateService =  new AffiliateService;
        $affiliateService->disburseAffiliateIncomeToUser($this->order);

        $referrerService = new RefererPointService;
        $referrerService->distributePointAfterPurchase($this->order);
    }
}