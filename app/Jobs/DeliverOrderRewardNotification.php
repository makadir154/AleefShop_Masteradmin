<?php

namespace App\Jobs;

use App\Models\User;
use App\Notifications\OrderRewardStatusNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class DeliverOrderRewardNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public function __construct(public int $notificationId) {}

    public function backoff(): array
    {
        return [30, 120, 300, 900];
    }

    public function handle(): void
    {
        $notice = DB::table('aleefshop_order_reward_notifications')
            ->where('id', $this->notificationId)
            ->first();

        if (! $notice || $notice->status === 'sent') {
            return;
        }

        DB::table('aleefshop_order_reward_notifications')
            ->where('id', $this->notificationId)
            ->update([
                'status' => 'processing',
                'attempts' => (int) $notice->attempts + 1,
                'last_error' => null,
                'updated_at' => now(),
            ]);

        try {
            if ($notice->recipient_type !== 'customer' || $notice->channel !== 'database') {
                throw new \RuntimeException('Unsupported reward notification recipient or channel.');
            }

            $customer = User::withoutGlobalScopes()->find((int) $notice->recipient_id);
            if (! $customer) {
                throw new \RuntimeException('Customer account was not found for this reward notification.');
            }

            $payload = json_decode((string) $notice->payload, true) ?: [];
            $customer->notify(new OrderRewardStatusNotification(
                (string) $notice->event_key,
                $payload,
                (int) $notice->settlement_id
            ));

            DB::table('aleefshop_order_reward_notifications')
                ->where('id', $this->notificationId)
                ->update([
                    'status' => 'sent',
                    'sent_at' => now(),
                    'last_error' => null,
                    'updated_at' => now(),
                ]);
        } catch (\Throwable $e) {
            DB::table('aleefshop_order_reward_notifications')
                ->where('id', $this->notificationId)
                ->update([
                    'status' => 'failed',
                    'last_error' => substr($e->getMessage(), 0, 4000),
                    'updated_at' => now(),
                ]);
            throw $e;
        }
    }
}
