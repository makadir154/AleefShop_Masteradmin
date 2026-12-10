<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class OrderRewardStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $eventKey,
        private readonly array $payload,
        private readonly int $settlementId
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'order_reward_settlement',
            'event' => $this->eventKey,
            'settlement_id' => $this->settlementId,
            'title' => $this->title(),
            'message' => (string) ($this->payload['message'] ?? 'Your order reward status has been updated.'),
            'reason' => $this->payload['reason'] ?? null,
            'created_at' => now()->toISOString(),
        ];
    }

    private function title(): string
    {
        return match ($this->eventKey) {
            'reward_settlement_held' => 'Order rewards temporarily on hold',
            'reward_settlement_hold_released' => 'Order reward review updated',
            'reward_settlement_reversed' => 'Order rewards adjusted',
            'reward_settlement_released' => 'Order rewards released',
            default => 'Order reward status updated',
        };
    }
}
