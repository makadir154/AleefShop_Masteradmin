<?php

namespace App\Console\Commands;

use App\Jobs\SettleOrderRewardsAfterSevenDays;
use App\Models\StorePanel\Sale;
use App\Services\OrderRewardSettlementService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DispatchDueOrderRewardSettlements extends Command
{
    protected $signature = 'aleefshop:dispatch-due-order-reward-settlements {--limit=200}';

    protected $description = 'Recover due seven-day Live Order and POS reward settlements and late-paid POS timers.';

    public function handle(OrderRewardSettlementService $settlements): int
    {
        $limit = max(1, min(1000, (int) $this->option('limit')));

        // A Store POS sale can be created on credit. When its outstanding due is
        // later fully paid, start the seven-day clock from that first full-payment
        // observation instead of the original sale timestamp.
        $latePaidPos = DB::table('aleefshop_order_reward_settlements as s')
            ->join('sales as sale', 'sale.id', '=', 's.source_id')
            ->where('s.source_type', 'pos_sale')
            ->where('s.status', 'pending')
            ->whereNull('s.completed_at')
            ->where('sale.due_amount', '<=', 0.009)
            ->orderBy('s.id')
            ->limit($limit)
            ->get(['s.id', 's.source_id', 's.customer_id']);

        foreach ($latePaidPos as $pending) {
            $sale = Sale::withoutStore()->whereKey((int) $pending->source_id)->first();
            if (! $sale || (string) $sale->status === 'cancelled') {
                continue;
            }

            $points = (float) DB::table('aleefshop_order_reward_entries')
                ->where('settlement_id', (int) $pending->id)
                ->where('reward_key', 'customer_loyalty_points')
                ->where('status', 'pending')
                ->value('points');

            $settlements->openPosSale($sale, (int) ($pending->customer_id ?? 0) ?: null, $points);
        }

        $dueIds = DB::table('aleefshop_order_reward_settlements')
            ->where('status', 'pending')
            ->whereNotNull('eligible_at')
            ->where('eligible_at', '<=', now())
            ->where(function ($query) {
                $query->whereNull('last_dispatch_at')
                    ->orWhere('last_dispatch_at', '<=', now()->subMinutes(5));
            })
            ->orderBy('eligible_at')
            ->limit($limit)
            ->pluck('id');

        $dispatched = 0;
        foreach ($dueIds as $id) {
            $source = DB::transaction(function () use ($id) {
                $row = DB::table('aleefshop_order_reward_settlements')->where('id', $id)->lockForUpdate()->first();
                if (! $row || $row->status !== 'pending' || ! $row->eligible_at
                    || \Illuminate\Support\Carbon::parse($row->eligible_at)->gt(now())
                    || ($row->last_dispatch_at && \Illuminate\Support\Carbon::parse($row->last_dispatch_at)->gt(now()->subMinutes(5)))) {
                    return null;
                }

                DB::table('aleefshop_order_reward_settlements')->where('id', $id)->update([
                    'last_dispatch_at' => now(),
                    'dispatch_attempts' => (int) ($row->dispatch_attempts ?? 0) + 1,
                    'updated_at' => now(),
                ]);

                return ['source_type' => $row->source_type, 'source_id' => (int) $row->source_id];
            });

            if (! $source) {
                continue;
            }

            SettleOrderRewardsAfterSevenDays::dispatch($source['source_type'], $source['source_id'])->afterCommit();
            $dispatched++;
        }

        $this->info('Late-paid POS timers refreshed: ' . $latePaidPos->count() . '; due settlements dispatched: ' . $dispatched . '.');

        return self::SUCCESS;
    }
}
