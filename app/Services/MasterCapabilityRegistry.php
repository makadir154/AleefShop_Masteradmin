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

        return null;
    }

    /**
     * Synchronize the code-owned capability definitions into the registry.
     * Existing administrator state is preserved; this never re-enables a row.
     */
    public function synchronize(): int
    {
        if (! Schema::hasTable('platform_capabilities')) {
            throw new \RuntimeException('Run the AleefShop capability registry migration first.');
        }

        $count = 0;
        foreach (PlatformCapabilityService::catalog() as $group => $items) {
            foreach ($items as $item) {
                DB::table('platform_capabilities')->updateOrInsert(
                    ['capability_key' => $item['key']],
                    [
                        'group_name' => $group,
                        'label' => $item['label'],
                        'description' => $item['description'] ?? null,
                        'is_active' => DB::raw('COALESCE(is_active, 1)'),
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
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
}
