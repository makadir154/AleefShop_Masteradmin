<?php

namespace App\Console\Commands;

use App\CentralLogics\Helpers;
use Exception;
use Faker\Factory;
use App\Models\Item;
use App\Models\Store;
use App\Models\Vendor;
use App\Models\Category;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class TemporaryData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'temp:insert 
        {--stores=1 : Number of stores to create}
        {--items-per-store=5 : Number of items to create per store}
        {--module=food : Module type (food, grocery, pharmacy, ecommerce)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create temporary store and item data for testing';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $stores = $this->option('stores');
        $itemsPerStore = $this->option('items-per-store');
        $moduleType = $this->option('module');

        DB::table('items')
        ->whereNotIn('id',[1,2])
        ->delete();

        DB::table('stores')
        ->whereNotIn('id',[1,2])
        ->delete();

        DB::table('vendors')
        ->whereNotIn('id',[1,2])
        ->delete();

    try{
        DB::beginTransaction();
        for ($i = 0; $i < $stores; $i++) {
            $store = $this->createStore($moduleType);
            $this->createItems($store, $itemsPerStore, $moduleType);
            
            $this->info("Store {$store->name} created with {$itemsPerStore} items.");
        }

        DB::commit();

    }catch(Exception $ex)
    {
        DB::rollBack();
        $this->error($ex->getMessage());
        return;
    }


        $this->info("Temporary data generation complete.");
    }

    protected function createStore($moduleType)
    {
        $faker = Factory::create();

        $vendor = new Vendor();
        $vendor->f_name = $faker->firstName();
        $vendor->l_name = $faker->lastName();
        $vendor->email = $faker->unique()->safeEmail();
        $vendor->phone = $faker->phoneNumber();
        $vendor->password = Hash::make('12345678');
        $vendor->save();

        $store = Store::create([
            'name' => $faker->company(),
            'vendor_id' => $vendor->id,
            'phone' => $vendor->phone,
            'email' => $vendor->email,
            'address' => $faker->address(),
            'latitude' => 25.288277574347912,
            'longitude' => 55.545016312843174,
            'tax' => $faker->numberBetween(5, 20),
            'zone_id' => 2,
            'module_id' => 2,
            'delivery_time' => "{$faker->numberBetween(10, 30)}-{$faker->numberBetween(40, 60)} min",
        ]);

        $this->createStoreSchedule($store->id);

        return $store;
    }

    public function createStoreSchedule(
        int $storeId, 
        array $days = [0, 1, 2, 3, 4, 5, 6], 
        string $openingTime = '00:00:00', 
        string $closingTime = '23:59:59'
    ) {
        $now = Carbon::now();

        $scheduleEntries = collect($days)->map(function ($day) use ($storeId, $openingTime, $closingTime, $now) {
            return [
                'store_id' => $storeId,
                'day' => $day,
                'opening_time' => $openingTime,
                'closing_time' => $closingTime,
                'created_at' => $now,
                'updated_at' => $now
            ];
        })->toArray();

        DB::table('store_schedule')->insert($scheduleEntries);
    }


    protected function createItems(Store $store, $count, $moduleType)
    {
        $faker = Factory::create();
        $category = Category::where('module_id', $this->getModuleId(2))->first();

        for ($i = 0; $i < $count; $i++) {
            $item = Item::create([
                'name' => $faker->word(),
                'description' => $faker->sentence(),
                'store_id' => $store->id,
                'category_id' => $category ? $category->id : null,
                'category_ids' => json_encode([['id' => $category ? $category->id : null, 'position' => 1]]),
                'price' => $faker->randomFloat(2, 5, 100),
                'discount' => $faker->numberBetween(0, 20),
                'discount_type' => $faker->randomElement(['percent', 'amount']),
                'image' => '2024-12-02-674d9e833922d.png', 
                'module_id' => 2,
                'stock' => $faker->numberBetween(10, 100),
                'coin' => rand(10,100),
                'is_affiliate' => rand(0,1),
                'affiliate_commission_rate' => rand(2,10),
                'unit_id' => 1,
                'available_time_starts' => '00:00:00',
                'available_time_ends' => '23:59:59',
                'variations' => json_encode([]),
                'attributes' => json_encode([]),
                'add_ons' => json_encode([]),
                'choice_options' => json_encode([]),
                'images' => [['img' => "024-12-02-674d9e833922d.png", 'storage'=> Helpers::getDisk()]]
                
            ]);

            // Add module-specific details
            $this->addModuleSpecificDetails($item, $moduleType);
        }
    }

    protected function addModuleSpecificDetails(Item $item, $moduleType)
    {
        $faker = Factory::create();

        switch ($moduleType) {
            case 'pharmacy':
                // Example pharmacy-specific details
                $item->pharmacyDetails()->create([
                    'is_prescription_required' => $faker->boolean(),
                    'is_basic' => $faker->boolean(),
                ]);
                break;

            case 'grocery':
                $item->update([
                    'organic' => $faker->boolean(),
                ]);
                break;

            case 'ecommerce':
                // Example ecommerce-specific details
                $item->ecommerceDetails()->create([
                    'brand_id' => 1, // You might want to create or select from existing brands
                ]);
                break;
        }
    }

    protected function getModuleId($moduleType)
    {
        // This should ideally come from a configuration or database
        // For this example, we'll use a hard-coded mapping
        $moduleMap = [
            'food' => 1,
            'grocery' => 2,
            'pharmacy' => 3,
            'ecommerce' => 4
        ];

        return $moduleMap[$moduleType] ?? 1;
    }
}