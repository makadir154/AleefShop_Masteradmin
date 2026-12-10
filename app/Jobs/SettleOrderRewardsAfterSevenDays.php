<?php

namespace App\Jobs;

use App\Services\OrderRewardSettlementService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SettleOrderRewardsAfterSevenDays implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public function __construct(
        public string $sourceType,
        public int $sourceId
    ) {}

    public function backoff(): array
    {
        return [60, 300, 900, 1800];
    }

    public function handle(OrderRewardSettlementService $settlements): void
    {
        $settlements->settle($this->sourceType, $this->sourceId);
    }
}
