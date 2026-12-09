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

        // Module availability is a capability per existing Module record.
        // Do not create a second module master or persist duplicate module rows.
        if (Schema::hasTable('modules')) {
            foreach (DB::table('modules')->orderBy('id')->get(['id', 'module_name', 'module_type']) as $module) {
                $key = 'module.available.'.(int) $module->id;
                $catalog[$key] = [
                    'key' => $key,
                    'label' => 'Module: '.$module->module_name,
                    'description' => 'Availability policy for the existing '.$module->module_type.' module.',
                    'group' => 'Business Modules',
                    'registered' => true,
                    'is_active' => true,
                    'dynamic' => true,
                ];
            }
        }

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
     * Synchronize code-owned capabilities. Existing admin activation state
     * is preserved; module.available.* keys remain linked to modules master.
     */
    public function synchronize(): int
    {
        if (! Schema::hasTable('platform_capabilities')) {
            throw new \RuntimeException('Run the AleefShop capability registry migration first.');
        }

        $count = 0;
        foreach (PlatformCapabilityService::catalog() as $group => $items) {
            foreach ($items as $item) {
                DB::table('platform_capabilities')->insertOrIgnore([
                    'capability_key' => $item['key'],
                    'group_name' => $group,
                    'label' => $item['label'],
                    'description' => $item['description'] ?? null,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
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

        if (! empty($capability['dynamic']) && preg_match('/^module\\.available\\.([1-9][0-9]*)$/', $key, $matches)) {
            return Schema::hasTable('modules')
                && (string) DB::table('modules')->where('id', (int) $matches[1])->value('status') === '1';
        }

        if (! Schema::hasTable('platform_capabilities') || empty($capability['registered'])) {
            return true;
        }

        return (bool) $capability['is_active'];
    }
}
