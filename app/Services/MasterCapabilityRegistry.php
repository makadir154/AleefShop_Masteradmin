<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MasterCapabilityRegistry
{
    public function all(): array
    {
        $catalog = [];
        foreach (PlatformCapabilityService::catalog() as $group => $items) {
            foreach ($items as $item) {
                $catalog[$item['key']] = $item + ['group' => $group];
            }
        }

        if (! Schema::hasTable('platform_capabilities')) {
            return array_values($catalog);
        }

        $stored = DB::table('platform_capabilities')->get()->keyBy('capability_key');
        foreach ($catalog as $key => &$item) {
            $row = $stored->get($key);
            $item['registered'] = (bool) $row;
            $item['is_active'] = $row ? (bool) $row->is_active : true;
            if ($row && $row->label) {
                $item['label'] = $row->label;
            }
        }
        unset($item);

        return array_values($catalog);
    }

    public function find(string $key): ?array
    {
        foreach ($this->all() as $capability) {
            if ($capability['key'] === $key) {
                return $capability;
            }
        }

        // Module rows remain authoritative in the existing modules table.
        // This dynamic key attaches the existing module to a lower scope;
        // it does not create a second module registry.
        if (preg_match('/^module\.available\.([1-9][0-9]*)$/', $key, $matches)
            && Schema::hasTable('modules')) {
            $module = DB::table('modules')->where('id', (int) $matches[1])->first();
            if ($module) {
                return [
                    'key' => $key,
                    'label' => $module->module_name,
                    'description' => 'Scoped availability for an existing business module.',
                    'group' => 'Business Modules',
                    'registered' => true,
                    'is_active' => (string) $module->status === '1',
                ];
            }
        }

        return null;
    }

    /**
     * Synchronize code-owned feature definitions. Existing active/inactive
     * administrator state is never reset by an upgrade.
     */
    public function synchronize(): int
    {
        if (! Schema::hasTable('platform_capabilities')) {
            throw new \RuntimeException('Run the AleefShop capability registry migration first.');
        }

        $count = 0;
        foreach (PlatformCapabilityService::catalog() as $group => $items) {
            foreach ($items as $item) {
                $existing = DB::table('platform_capabilities')
                    ->where('capability_key', $item['key'])
                    ->first();

                if ($existing) {
                    DB::table('platform_capabilities')
                        ->where('id', $existing->id)
                        ->update([
                            'group_name' => $group,
                            'label' => $item['label'],
                            'description' => $item['description'] ?? null,
                            'updated_at' => now(),
                        ]);
                } else {
                    DB::table('platform_capabilities')->insert([
                        'capability_key' => $item['key'],
                        'group_name' => $group,
                        'label' => $item['label'],
                        'description' => $item['description'] ?? null,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
                $count++;
            }
        }

        return $count;
    }

    public function isAvailable(string $key): bool
    {
        $capability = $this->find($key);
        if (! $capability) {
            return false;
        }

        if (! Schema::hasTable('platform_capabilities') || empty($capability['registered'])) {
            return true;
        }

        return (bool) $capability['is_active'];
    }

    public function canonicalModules(): array
    {
        return [
            'grocery' => 'Grocery / Supermarket ERP',
            'food' => 'Food / Restaurant ERP',
            'pharmacy' => 'Pharmacy ERP',
            'fish_seafood' => 'Fish-Seafood & Marination ERP',
            'meat' => 'Meat & Marination ERP',
            'vegetables_fruits' => 'Vegetables & Fruits ERP',
            'ecommerce' => 'Ecommerce Shopping ERP',
            'parcel_courier' => 'Parcel & Courier ERP',
            'delivery_rider' => 'Delivery Rider ERP',
            'personal_shopper' => 'Personal Shopper ERP',
            'passenger_rider' => 'Passenger Rider ERP',
            'car_rental' => 'Car Rental ERP',
            'services_provider' => 'Services Provider ERP',
            'b2b' => 'B2B ERP',
            'buy_sell' => 'Buy & Sell ERP',
            'auction' => 'Auction ERP',
            'appointment' => 'Appointment ERP',
            'booking' => 'Booking ERP',
            'digital_products' => 'Digital Products ERP',
            'library_bookshop' => 'Library / Book Shop ERP',
        ];
    }
}
