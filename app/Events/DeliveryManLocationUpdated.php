<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DeliveryManLocationUpdated implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public readonly int $deliveryManId,
        public readonly float $longitude,
        public readonly float $latitude,
        public readonly string $location,
        public readonly string $recordedAt,
    ) {
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('delivery-man.'.$this->deliveryManId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'location.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'delivery_man_id' => $this->deliveryManId,
            'longitude' => $this->longitude,
            'latitude' => $this->latitude,
            'location' => $this->location,
            'recorded_at' => $this->recordedAt,
        ];
    }
}
