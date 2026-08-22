<?php

namespace Database\Factories;

use App\Models\OrderDetail;
use App\Models\Item;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\CentralLogics\Helpers;

class OrderDetailFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = OrderDetail::class;
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition(): array
    {
        $order = Order::query()
            ->whereIn('store_id', Item::query()->select('store_id'))
            ->inRandomOrder()
            ->first();

        if (! $order) {
            throw new \RuntimeException('OrderDetailFactory requires at least one order.');
        }

        $item = Item::query()
            ->where('store_id', $order->store_id)
            ->inRandomOrder()
            ->first();

        if (! $item) {
            throw new \RuntimeException("OrderDetailFactory found no item for store {$order->store_id}.");
        }

        $product = Helpers::product_data_formatting($item);

        return [
            'item_id' => $item->id,
            'order_id' => $order->id,
            'item_campaign_id' => null,
            'price' => $item->price,
            'item_details' => json_encode($product, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'quantity' => $this->faker->numberBetween(1, 10),
            'tax_amount' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
