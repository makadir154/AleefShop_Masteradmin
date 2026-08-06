<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\DeliveryManLocationUpdated;
use App\Http\Controllers\Controller;
use App\Models\DeliveryHistory;
use App\Models\DeliveryMan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class DeliveryManLocationController extends Controller
{
    /**
     * Record the delivery man's latest location.
     *
     * The legacy application accepted this payload through a package-specific
     * WebSocket endpoint. Laravel Reverb is an outbound broadcasting server,
     * so authenticated location ingestion now uses a stable HTTP API and then
     * publishes the normalized update through Laravel broadcasting.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'location' => ['required', 'string', 'max:1000'],
        ]);

        $deliveryMan = DeliveryMan::query()
            ->where('auth_token', $validated['token'])
            ->first();

        if (! $deliveryMan) {
            return response()->json([
                'message' => 'Invalid delivery man token.',
            ], 401);
        }

        $recordedAt = now();

        $history = DeliveryHistory::query()->updateOrCreate(
            ['delivery_man_id' => $deliveryMan->getKey()],
            [
                'longitude' => (float) $validated['longitude'],
                'latitude' => (float) $validated['latitude'],
                'time' => $recordedAt,
                'location' => $validated['location'],
            ]
        );

        try {
            broadcast(new DeliveryManLocationUpdated(
                deliveryManId: (int) $deliveryMan->getKey(),
                longitude: (float) $validated['longitude'],
                latitude: (float) $validated['latitude'],
                location: $validated['location'],
                recordedAt: $recordedAt->toIso8601String(),
            ))->toOthers();
        } catch (Throwable $exception) {
            Log::warning('Delivery man location was stored but could not be broadcast.', [
                'delivery_man_id' => $deliveryMan->getKey(),
                'exception' => $exception->getMessage(),
            ]);
        }

        return response()->json([
            'message' => 'Location recorded.',
            'data' => [
                'delivery_man_id' => (int) $deliveryMan->getKey(),
                'longitude' => (float) $history->longitude,
                'latitude' => (float) $history->latitude,
                'location' => $history->location,
                'recorded_at' => optional($history->time)->toIso8601String(),
            ],
        ]);
    }
}
