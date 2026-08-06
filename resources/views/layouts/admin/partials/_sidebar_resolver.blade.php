@php
    /*
     |--------------------------------------------------------------------------
     | AleefMart admin sidebar resolver
     |--------------------------------------------------------------------------
     | This file is included by a static view name from app.blade.php. Therefore
     | the layout never depends on an externally supplied $sidebarView variable.
     */
    $currentModuleType = $module_type ?? config('module.current_module_type');

    if (request()->is('admin/payment/configuration*') || request()->is('admin/sms/configuration*')) {
        $currentModuleType = 'settings';
    }

    $normalizedModuleType = strtolower(trim((string) $currentModuleType));
    $normalizedModuleType = str_replace(['-', ' '], '_', $normalizedModuleType);

    $sidebarAliases = [
        'restaurant' => 'food',
        'resturent' => 'food',
        'restaurant_service' => 'food',
        'courier' => 'parcel',
        'courier_service' => 'parcel',
        'e_commerce' => 'ecommerce',
        'online_store' => 'ecommerce',
    ];

    $resolvedSidebarType = $sidebarAliases[$normalizedModuleType] ?? $normalizedModuleType;
    $resolvedSidebarView = $resolvedSidebarType !== ''
        ? "layouts.admin.partials._sidebar_{$resolvedSidebarType}"
        : 'layouts.admin.partials._sidebar';

    if (!\Illuminate\Support\Facades\View::exists($resolvedSidebarView)) {
        $resolvedSidebarView = 'layouts.admin.partials._sidebar';
    }
@endphp

@include($resolvedSidebarView)
