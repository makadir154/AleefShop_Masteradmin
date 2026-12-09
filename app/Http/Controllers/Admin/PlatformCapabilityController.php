<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Services\PlatformCapabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class PlatformCapabilityController extends Controller
{
    private function authorizeSuperAdmin(): void
    {
        abort_unless(
            auth('admin')->check() && (int) auth('admin')->user()->role_id === 1,
            403,
            'Only the Global Super Admin can change platform-wide modules and features.'
        );
    }

    public function index()
    {
        $this->authorizeSuperAdmin();

        $modules = Module::query()->orderBy('module_name')->get();
        $saved = Schema::hasTable('platform_feature_controls')
            ? DB::table('platform_feature_controls')
                ->where('scope_type', 'global')
                ->where('scope_id', 0)
                ->pluck('is_enabled', 'capability_key')
            : collect();

        $featureGroups = [];
        foreach (PlatformCapabilityService::catalog() as $group => $items) {
            $featureGroups[$group] = array_map(function (array $item) use ($saved) {
                $item['enabled'] = array_key_exists($item['key'], $saved->all())
                    ? (bool) $saved[$item['key']]
                    : true;
                return $item;
            }, $items);
        }

        return view('admin-views.platform-capabilities.index', compact('modules', 'featureGroups'));
    }

    public function update(Request $request)
    {
        $this->authorizeSuperAdmin();

        $data = $request->validate([
            'modules' => ['nullable', 'array'],
            'modules.*.id' => ['required', 'integer', 'distinct', 'exists:modules,id'],
            'modules.*.enabled' => ['required', 'boolean'],
            'features' => ['nullable', 'array'],
            'features.*.key' => ['required', 'string', 'distinct', 'max:140'],
            'features.*.enabled' => ['required', 'boolean'],
        ]);

        $knownKeys = collect(PlatformCapabilityService::catalog())
            ->flatten(1)
            ->pluck('key')
            ->all();

        foreach (($data['features'] ?? []) as $feature) {
            if (! in_array($feature['key'], $knownKeys, true)) {
                throw ValidationException::withMessages([
                    'features' => 'Unknown platform feature key: '.$feature['key'],
                ]);
            }
        }

        DB::transaction(function () use ($data) {
            foreach (($data['modules'] ?? []) as $moduleInput) {
                $module = Module::query()->lockForUpdate()->findOrFail((int) $moduleInput['id']);
                $before = (int) $module->status === 1;
                $after = (bool) $moduleInput['enabled'];

                if ($before === $after) {
                    continue;
                }

                $module->status = $after ? '1' : '0';
                $module->save();

                $this->audit('platform.module.global_toggled', Module::class, (int) $module->id, [
                    'enabled' => $before,
                ], [
                    'enabled' => $after,
                    'module_type' => $module->module_type,
                ]);
            }

            foreach (($data['features'] ?? []) as $feature) {
                $key = $feature['key'];
                $before = PlatformCapabilityService::isEnabled($key);
                $after = (bool) $feature['enabled'];

                if ($before === $after) {
                    continue;
                }

                PlatformCapabilityService::setGlobalEnabled(
                    $key,
                    $after,
                    auth('admin')->id()
                );

                $this->audit('platform.feature.global_toggled', 'platform_feature_controls', null, [
                    'capability_key' => $key,
                    'enabled' => $before,
                ], [
                    'capability_key' => $key,
                    'enabled' => $after,
                    'scope' => 'global',
                ]);
            }
        });

        return redirect()
            ->route('admin.business-settings.platform-capabilities.index')
            ->with('success', 'Global platform module and feature controls saved.');
    }

    private function audit(string $eventKey, string $subjectType, ?int $subjectId, array $before, array $after): void
    {
        if (! Schema::hasTable('aleefshop_audit_events')) {
            return;
        }

        DB::table('aleefshop_audit_events')->insert([
            'event_key' => $eventKey,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'actor_id' => auth('admin')->id(),
            'actor_type' => 'admin',
            'before_data' => json_encode($before),
            'after_data' => json_encode($after),
            'reason' => 'Global Super Admin capability configuration change.',
            'occurred_at' => now(),
        ]);
    }
}
