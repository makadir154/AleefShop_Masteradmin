<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Order::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition(): array
    {
        $store = Store::query()
            ->whereIn('id', Item::query()->select('store_id'))
            ->inRandomOrder()
            ->first();

        if (! $store) {
            throw new \RuntimeException('OrderFactory requires at least one store.');
        }

        $userId = User::query()->inRandomOrder()->value('id');
        $itemTotal = (float) Item::query()
            ->where('store_id', $store->id)
            ->inRandomOrder()
            ->value('price');

        return [
            'user_id' => $userId,
            'zone_id' => $store->zone_id,
            'module_id' => $store->module_id,
            'store_id' => $store->id,
            'currency_code' => $store->currency_code ?: 'USD',
            'exchange_rate' => 1,
            'order_amount' => max(0, $itemTotal),
            'original_order_amount' => max(0, $itemTotal),
            'order_status' => $this->faker->randomElement(['pending', 'confirmed', 'processing', 'delivered', 'failed']),
            'payment_status' => 'unpaid',
            'store_discount_amount' => 0,
        ];
    }
}
