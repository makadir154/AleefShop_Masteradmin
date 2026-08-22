<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\OrderDetail;
use App\Models\Order;
use App\Models\Review;

class ReviewFactory extends Factory
{
        /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Review::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition(): array
    {
        $detail = OrderDetail::query()
            ->whereNotNull('item_id')
            ->whereNotNull('order_id')
            ->inRandomOrder()
            ->first();

        $order = $detail ? Order::query()->find($detail->order_id) : null;

        if (! $detail || ! $order || ! $order->user_id) {
            throw new \RuntimeException('ReviewFactory requires an order detail with a customer.');
        }

        return [
            'item_id' => $detail->item_id,
            'user_id' => $order->user_id,
            'order_id' => $detail->order_id,
            'item_campaign_id' => null,
            'module_id' => $order->module_id,
            'store_id' => $order->store_id,
            'comment' => $this->faker->sentence(),
            'rating' => $this->faker->numberBetween(1,5),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
