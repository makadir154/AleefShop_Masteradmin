<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\Category;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;

class FoodFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Item::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition(): array
    {
        $store = Store::query()->inRandomOrder()->first();

        if (! $store) {
            throw new \RuntimeException('FoodFactory requires at least one store.');
        }

        $category = Category::query()
            ->where('module_id', $store->module_id)
            ->where('position', 0)
            ->inRandomOrder()
            ->first();

        if (! $category) {
            throw new \RuntimeException("FoodFactory found no category for module {$store->module_id}.");
        }

        $price = $this->faker->randomFloat(2, 1, 1000);

        return [
            'name' => $this->faker->words(3, true),
            'description' => $this->faker->text(),
            'image' => '2021-05-18-60a3e590d6811.png',
            'category_ids' => json_encode([['id' => (string) $category->id, 'position' => 1]]),
            'category_id' => $category->id,
            'module_id' => $store->module_id,
            'variations' => '[]',
            'add_ons' => '[]',
            'attributes' => '[]',
            'choice_options' => '[]',
            'price' => $price,
            'retail_price' => $price,
            'pro_user_price' => $price,
            'reseller_price' => $price,
            'b2b_price' => $price,
            'noyyamulyo_price' => $price,
            'available_time_starts' => '00:00:00',
            'available_time_ends' => '23:59:59',
            'store_id' => $store->id,
            'currency_code' => $store->currency_code,
            'discount' => 0,
            'discount_type' => 'percent',
            'veg' => $this->faker->boolean(),
        ];
    }
}
