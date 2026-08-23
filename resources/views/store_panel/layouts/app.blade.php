@php
    $r = restaurant();
    $user = \App\StorePanel\Helpers\storeConfigHelper::actor();
    $currentStore = \App\StorePanel\Helpers\storeConfigHelper::store();
    $availableStores = \App\StorePanel\Helpers\storeConfigHelper::vendorStores();
    $moduleLabel = \App\StorePanel\Helpers\storeConfigHelper::moduleLabel();
    $currencyCode = \App\StorePanel\Helpers\storeConfigHelper::currencyCode();
    $isAdminContext = \App\StorePanel\Helpers\storeConfigHelper::isAdmin();
    $storePointBalance = (float) ($currentStore?->coin ?? 0);
    $moduleType = \App\StorePanel\Helpers\storeConfigHelper::moduleType();
    $storeCategory = strtolower((string) ($currentStore?->store_category ?? ''));
    $isRestaurantContext = in_array($moduleType, ['restaurant','food'], true) || str_contains($storeCategory, 'food');
    if ($moduleType === 'ecommerce') {
        $quickPosRoute = 'store-panel.ecommerce.orders.create';
        $quickPosLabel = 'New Order';
    } elseif ($moduleType === 'pharmacy') {
        $quickPosRoute = 'store-panel.pos-register-flow.start';
        $quickPosLabel = 'Pharmacy POS';
    } elseif ($isRestaurantContext) {
        $quickPosRoute = 'store-panel.pos-register-flow.start';
        $quickPosLabel = 'Order';
    } else {
        $quickPosRoute = \App\StorePanel\Helpers\storeConfigHelper::posRouteName() ?: 'store-panel.pos.index';
        $quickPosLabel = 'POS';
    }

    $countries = [
        ['name' => 'All Countries', 'code' => '', 'flag' => '🌐'],
        ['name' => 'Bangladesh (BDT)', 'code' => 'BD', 'flag' => '🇧🇩'],
        ['name' => 'India (INR)', 'code' => 'IN', 'flag' => '🇮🇳'],
        ['name' => 'Pakistan (PKR)', 'code' => 'PK', 'flag' => '🇵🇰'],
        ['name' => 'United Arab Emirates (AED)', 'code' => 'AE', 'flag' => '🇦🇪'],
        ['name' => 'United States (USD)', 'code' => 'US', 'flag' => '🇺🇸'],
    ];

    $languages = [['name' => 'En', 'code' => 'en']];
@endphp

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}" />

    <title>{{ $currentStore?->name ?? 'Store' }} - {{ $moduleLabel }} ERP</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{ asset('store-panel/assets/style.css') }}">
    <link rel="stylesheet" href="{{ asset('store-panel/assets/compact-theme.css') }}">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="{{ asset('store-panel/assets/js/jquery.min.js') }}"></script>

    @stack('style')
    @include('store-panel::layouts.partials.suggestion-readability')
</head>

<body class="app-shell min-h-screen flex">

    {{-- ================= Mobile Overlay ================= --}}
    <div id="mobile-overlay" class="mobile-overlay"></div>

    {{-- ================= Mobile Sidebar ================= --}}
    <aside id="mobile-sidebar" class="mobile-sidebar lg:hidden flex flex-col">
        <div class="flex-1 overflow-y-auto">
            @include('store-panel::layouts.partials.sidebar-nav')
        </div>
    </aside>

    {{-- ================= Desktop Sidebar ================= --}}
    <aside class="app-sidebar w-64 hidden lg:flex flex-col flex-shrink-0">
        <div class="flex-1 overflow-y-auto">
            @include('store-panel::layouts.partials.sidebar-nav')
        </div>
    </aside>

    {{-- ================= Main Content ================= --}}
    <main class="app-main flex-1 flex flex-col min-w-0 overflow-hidden">

        {{-- ================= Top Header ================= --}}
        <header class="app-topbar flex items-center justify-between px-4 lg:px-6">

            {{-- Left --}}
            <div class="flex items-center gap-3 min-w-0">
                <button id="mobile-menu-button" class="lg:hidden p-2 rounded-lg hover:bg-slate-100">
                    <i data-lucide="menu" class="h-5 w-5"></i>
                </button>

               {{--  <button class="hidden lg:inline-flex sidebar-collapse-btn">
                    <i data-lucide="panel-left-close" class="h-5 w-5"></i>
                </button> --}}
            </div>

            {{-- Right Controls --}}
            <div class="flex items-center gap-2 lg:gap-4">

                <div class="hidden lg:flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 h-10 text-sm font-bold text-slate-700">
                    <span>{{ $moduleLabel }}</span>
                    <span class="text-slate-300">|</span>
                    <span>{{ $currencyCode }}</span>
                </div>

                @if (\Illuminate\Support\Facades\Route::has('store-panel.point-wallet.index'))
                    <a href="{{ route('store-panel.point-wallet.index') }}"
                        @class([
                            'hidden sm:inline-flex h-10 items-center gap-2 rounded-xl border px-3 text-sm font-black',
                            'border-rose-300 bg-rose-50 text-rose-800 hover:bg-rose-100' => $storePointBalance < 0,
                            'border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100' => $storePointBalance >= 0,
                        ])
                        title="Open point wallet history">
                        <i data-lucide="coins" class="h-4 w-4"></i>
                        <span>{{ number_format($storePointBalance, 3) }} Points</span>
                    </a>
                @endif

                {{-- Store Switcher --}}
                @if (($availableStores ?? collect())->count() > 1)
                    <form method="POST" action="{{ route('store-panel.store-context.switch') }}" class="hidden sm:block">
                        @csrf
                        <select name="store_id" onchange="this.form.submit()"
                            class="h-10 rounded-xl border border-slate-200 bg-white px-3 text-sm font-bold text-slate-700">
                            @foreach ($availableStores as $storeOption)
                                <option value="{{ $storeOption->id }}" @selected(($currentStore?->id ?? null) == $storeOption->id)>
                                    {{ $storeOption->name }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif

                {{-- Country Dropdown --}}
              {{--   <div class="relative top-dropdown-wrap">
                    <button type="button" class="top-control top-dropdown-btn">
                        <span class="text-lg leading-none">🇧🇩</span>
                        <span class="hidden sm:inline">Bangladesh</span>
                        <i data-lucide="chevron-down" class="h-4 w-4"></i>
                    </button>

                    <div class="control-dropdown hidden">
                        @foreach ($countries as $country)
                            <a href="#"
                                class="control-dropdown-item {{ $country['code'] === 'BD' ? 'active' : '' }}">
                                <span class="text-lg w-6">{{ $country['flag'] }}</span>
                                <span>{{ $country['name'] }}</span>

                                @if ($country['code'] === 'BD')
                                    <span class="control-dropdown-check">✓</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div> --}}

                {{-- Language Dropdown --}}
              {{--   <div class="relative top-dropdown-wrap">
                    <button type="button" class="top-control top-dropdown-btn">
                        <i data-lucide="globe-2" class="h-4 w-4"></i>
                        <span>En</span>
                        <i data-lucide="chevron-down" class="h-4 w-4"></i>
                    </button>

                    <div class="control-dropdown sm hidden">
                        @foreach ($languages as $language)
                            <a href="#"
                                class="control-dropdown-item {{ $language['code'] === 'en' ? 'active' : '' }}">
                                <span>{{ $language['name'] }}</span>
                                <span class="control-dropdown-check">✓</span>
                            </a>
                        @endforeach
                    </div>
                </div> --}}

                {{-- Mail Icon --}}
             {{--    <button type="button" class="top-icon-circle">
                    <i data-lucide="mail" class="h-5 w-5"></i>
                </button> --}}

                @if ($isAdminContext)
                    <form method="POST" action="{{ route('admin.store-panel.leave') }}">
                        @csrf
                        <button type="submit" class="h-10 rounded-xl border border-slate-300 bg-white px-3 text-sm font-bold text-slate-700 hover:bg-slate-50">
                            Back to Admin
                        </button>
                    </form>
                @endif

                @if($quickPosRoute && \Illuminate\Support\Facades\Route::has($quickPosRoute))
                    <a href="{{ route($quickPosRoute) }}" @if($moduleType !== 'ecommerce') target="_blank" rel="noopener noreferrer" @endif class="sp-top-pos-btn" title="{{ $moduleType === 'ecommerce' ? 'Create a new order' : 'Open '.$quickPosLabel.' in new tab' }}">
                        <i data-lucide="external-link" class="h-4 w-4"></i><span>{{ $quickPosLabel }}</span>
                    </a>
                @endif

                {{-- User Info --}}
                <div class="hidden md:flex top-user">
                    <div class="min-w-0 text-right">
                        <div class="top-user-name">
                            {{ $user?->name ?? 'User Name' }}
                        </div>
                        <div class="top-user-email">
                            {{ $user?->email ?? 'user@email.com' }}
                        </div>
                    </div>

                    <div class="top-avatar">
                        <i data-lucide="user-round" class="h-5 w-5"></i>
                    </div>
                </div>

            </div>
        </header>

        {{-- ================= Page Content ================= --}}
        <div class="flex-1 overflow-y-auto flex flex-col">
            <div class="flex-1">@yield('content')</div>
            @include('store-panel::layouts.partials.footer')
        </div>

    </main>

    {{-- Sidebar JS --}}
    <script src="{{ asset('store-panel/assets/menu.js') }}"></script>
    <script src="{{ asset('store-panel/assets/compact-ui.js') }}"></script>

    <script>
        lucide.createIcons();

        document.querySelectorAll('.top-dropdown-btn').forEach((btn) => {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();

                const wrapper = this.closest('.top-dropdown-wrap');
                const menu = wrapper.querySelector('.control-dropdown');

                document.querySelectorAll('.control-dropdown').forEach((dropdown) => {
                    if (dropdown !== menu) dropdown.classList.add('hidden');
                });

                menu.classList.toggle('hidden');
            });
        });

        document.addEventListener('click', function() {
            document.querySelectorAll('.control-dropdown').forEach((dropdown) => {
                dropdown.classList.add('hidden');
            });
        });
    </script>

    @stack('script')
</body>

</html>
