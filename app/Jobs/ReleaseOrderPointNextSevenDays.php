<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\OrderRewardSettlementService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ReleaseOrderPointNextSevenDays implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    /**
     * Create a new job instance.
     */
    public function __construct(public Order $order, public $onlyReleaseLoyaltyPoint = false) {}

    /**
     * Execute the job.
     */
    public function handle(OrderRewardSettlementService $settlements): void
    {
        // Compatibility for already queued legacy jobs: they can no longer release
        // before the authoritative Delivered + Paid timestamp plus seven days.
        $order = $this->order->fresh();
        if (! $order || $order->order_status !== 'delivered' || $order->payment_status !== 'paid') {
            return;
        }

        $settlements->openCompletedOrder($order);
    }
}