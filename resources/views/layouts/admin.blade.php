@if(request()->header('X-GSM-UI-Render') === 'fragment')
<div data-gsm-fragment-meta
    data-title="{{ trim(strip_tags($__env->yieldContent('title', ''))) }}"
    data-body-class="app-body backoffice-body gsm-clean-v4 gsm-polished-v5 gsmbit-complete-v6 gsmbit-readable-v7 gsmbit-polish-v8 gsmbit-reference-v9 gsmbit-portal-v10 gsmbit-portal-v11"
    data-main-class="{{ trim($__env->yieldContent('main_class', '')) }}"
    data-portal="admin" hidden></div>
<div data-gsm-fragment-content>@yield('content')</div>
<div data-gsm-fragment-drawers>@stack('drawer-templates')</div>
@stack('scripts')
@else
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    <title>@yield('title', 'Administration') ·
        {{ ($siteSettings ?? collect())->get('general.brand_name', config('app.name', 'Gsmbit Pro')) }}</title>
    <script nonce="{{ $cspNonce ?? '' }}"
        data-theme-boot>(function () { try { var t = localStorage.getItem('gsmbit-theme'); document.documentElement.dataset.theme = t === 'dark' || t === 'light' ? t : (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light') } catch (e) { document.documentElement.dataset.theme = 'light' } })();</script>
    <link href="{{ asset('assets/css/theme.css') }}?v=51.3" rel="stylesheet">
    @stack('head')
</head>

<body
    class="app-body backoffice-body gsm-clean-v4 gsm-polished-v5 gsmbit-complete-v6 gsmbit-readable-v7 gsmbit-polish-v8 gsmbit-reference-v9 gsmbit-portal-v10 gsmbit-portal-v11"
    data-portal="admin">
    @include('components.flash')
    <div class="app-shell gsm-admin gsm-backoffice admin-shell-v3">
        <aside class="sidebar">
            <div class="sidebar-brand">
                <a class="brand" href="{{ route('admin.dashboard') }}">
                    <svg aria-hidden="true" class="brand-mark" fill="none" focusable="false" viewbox="0 0 556 581"
                        xmlns="http://www.w3.org/2000/svg">
                        <path
                            d="M535.261 571.692C534.183 572.075 532.702 572.557 531.752 573.156C527.088 576.05 520.847 578.401 515.293 578.677C506.377 579.125 497.081 578.875 488.134 578.875H435.013L297.261 578.872L129.788 578.869L74.4532 578.872C60.9183 578.872 43.1887 580.614 30.9947 575.221C17.045 569.054 7.70172 554.546 3.65372 540.276C0.782818 530.157 0.947842 516.863 0.94608 506.341L0.950948 484.761L0.961924 426.051L0.959396 223.128L0.949428 113.691L0.944509 78.439C0.945201 71.1183 0.718523 63.295 1.2187 55.9652C2.66347 36.6756 10.7328 16.0875 27.9099 5.66842C33.1875 2.4672 35.1188 1.95286 41.3741 1.47688C48.4707 0.93684 55.4596 1.10771 62.5565 1.11114L92.1891 1.11321L192.601 1.11349L406.555 1.11578L476.265 1.11105C488.696 1.10484 501.052 1.09432 513.554 1.16264C522.873 0.956965 532.058 5.14416 538.622 11.6754C545.393 18.4141 551.509 27.4921 553.929 36.8169C554.562 39.2541 555.288 41.7123 556 44.1518V535.212C555.021 538.171 554.479 541.476 553.362 544.449C550.236 552.776 545.669 561.193 539.32 567.499C537.865 568.943 536.316 569.933 535.261 571.692Z"
                            fill="#0f172a"></path>
                        <path
                            d="M275.347 48.6327C281.164 48.1308 294.618 48.507 300.873 48.5067L351.128 48.4874L445.926 48.4704C463.619 48.471 481.578 48.3291 499.257 48.5527C499.728 54.498 499.464 66.2272 499.475 72.4213L499.501 119.013L499.521 148.641C499.523 152.494 499.742 161.058 499.206 164.563C483.207 164.849 466.141 164.554 450.071 164.552L350.842 164.537L313.811 164.532C301.922 164.531 291.693 164.192 279.859 165.952C264.148 168.365 248.979 173.503 235.036 181.136C203.416 198.472 181.567 225.419 171.502 260.036C162.123 292.954 166.036 328.239 182.4 358.302C205.188 399.968 248.746 426.034 296.232 426.417C306.813 426.595 317.604 426.255 328.196 426.414C330.565 426.451 338.136 426.153 339.863 426.655L340.11 427.214C339.759 455.112 340.377 483.274 339.988 511.201C339.895 517.873 340.167 524.676 340.025 531.283C327.217 531.547 313.471 531.289 300.592 531.357C288.436 531.422 273.613 531.391 261.548 530.313C210.894 526.25 162.899 505.964 124.685 472.465C78.6243 431.651 50.5367 374.302 46.5293 312.889C36.9002 171.738 133.451 57.9712 275.347 48.6327Z"
                            fill="#ffffff"></path>
                        <path
                            d="M318.489 262.534C329.294 262.16 341.668 262.448 352.561 262.449L415.358 262.455L469.863 262.469C479.022 262.471 490.27 262.162 499.243 262.582L499.484 397.653L499.475 434.022C499.481 440.108 499.552 446.17 499.376 452.255C498.477 482.891 475.241 505.961 444.871 507.927C430.043 508.803 415.533 503.118 404.45 493.388C393.625 483.705 386.905 470.258 385.657 455.787C385.101 449.628 385.441 440.675 385.433 434.315L385.22 398.881C385.197 393.361 385.294 387.681 385.212 382.169C385.047 381.159 385.115 380.388 383.833 380.334C378.832 380.118 373.663 380.405 368.651 380.407L339.237 380.339C332.443 380.317 324.747 380.617 318.021 380.01C271.074 375.778 247.637 320.903 277.817 284.154C287.931 271.791 302.583 264.003 318.489 262.534Z"
                            fill="#ffffff"></path>
                    </svg>
                    <span
                        class="brand-word"><strong>{{ ($siteSettings ?? collect())->get('general.brand_name', config('app.name', 'Gsmbit Pro')) }}</strong><small>Administration</small></span>
                </a>
                <button aria-label="Close navigation" class="icon-btn sidebar-close" type="button"><i
                        class="fa-solid fa-xmark"></i></button>
            </div>
            <nav class="sidebar-nav" data-auto-active="">
                <div class="sidebar-section-label">OVERVIEW</div>
                <a class="nav-item" href="{{ route('admin.dashboard') }}"><i
                        class="fa-solid fa-table-columns"></i><span>Dashboard</span></a>
                <div class="sidebar-section-label secondary">COMMERCE</div>
                <div class="nav-group"><button class="nav-group-title" type="button"><i
                            class="fa-solid fa-receipt"></i><span>Orders</span><i
                            class="fa-solid fa-chevron-down"></i></button>
                    <div class="nav-sub">
                        <a href="{{ route('admin.orders') }}">All Orders</a><a href="{{ route('admin.orders') }}">Order
                            History</a><a href="{{ route('admin.invoices') }}">Invoices</a><a
                            href="{{ route('admin.refunds') }}">Refunds</a>
                    </div>
                </div>
                <div class="nav-group"><button class="nav-group-title" type="button"><i
                            class="fa-solid fa-box-open"></i><span>Products &amp; Services</span><i
                            class="fa-solid fa-chevron-down"></i></button>
                    <div class="nav-sub">
                        <a href="{{ route('admin.products') }}">Products</a><a
                            href="{{ route('admin.products.archive') }}">Archived Products</a><a
                            href="{{ route('admin.categories') }}">Categories</a><a
                            href="{{ route('admin.service-types') }}">Service Types</a><a
                            href="{{ route('admin.inventory') }}">Digital Inventory</a><a
                            href="{{ route('admin.pricing') }}">Pricing</a><a
                            href="{{ route('admin.discounts') }}">Discounts</a>
                    </div>
                </div>
                <div class="nav-group"><button class="nav-group-title" type="button"><i
                            class="fa-solid fa-users"></i><span>Clients</span><i
                            class="fa-solid fa-chevron-down"></i></button>
                    <div class="nav-sub">
                        <a href="{{ route('admin.clients') }}">All Clients</a><a
                            href="{{ route('admin.groups') }}">Client Groups</a><a
                            href="{{ route('admin.wallets') }}">Client Wallets</a>
                    </div>
                </div>
                <div class="sidebar-section-label secondary">OPERATIONS</div>
                <div class="nav-group"><button class="nav-group-title" type="button"><i
                            class="fa-solid fa-code-branch"></i><span>Supplier</span><i
                            class="fa-solid fa-chevron-down"></i></button>
                    <div class="nav-sub">
                        <a href="{{ route('admin.suppliers') }}">Supplier APIs</a><a
                            href="{{ route('admin.routing-rules') }}">Routing Rules</a><a
                            href="{{ route('admin.automation-queue') }}">Automation Queue</a>
                    </div>
                </div>
                <a class="nav-item" href="{{ route('admin.payments') }}"><i
                        class="fa-solid fa-credit-card"></i><span>Payments</span></a>
                <div class="nav-group support-nav-group"><button class="nav-group-title" type="button"><i
                            class="fa-solid fa-headset"></i><span>Support</span><i
                            class="fa-solid fa-chevron-down"></i></button>
                    <div class="nav-sub">
                        <a href="{{ route('admin.support-inbox') }}">Inbox</a><a
                            href="{{ route('admin.support-tickets') }}">Tickets</a><a
                            href="{{ route('admin.support-tickets') }}">Ticket Conversation</a><a
                            href="{{ route('admin.support-knowledge-base') }}">Knowledge Base</a>
                    </div>
                </div>
                <div class="sidebar-section-label secondary">EXPERIENCE &amp; INSIGHTS</div>
                <a class="nav-item" href="{{ route('admin.website-builder') }}" target="_blank" rel="noopener"><i
                        class="fa-solid fa-window-maximize"></i><span>Website
                        Builder</span></a>
                <div class="nav-group reports-nav-group"><button class="nav-group-title" type="button"><i
                            class="fa-solid fa-chart-simple"></i><span>Reports</span><i
                            class="fa-solid fa-chevron-down"></i></button>
                    <div class="nav-sub"><a href="{{ route('admin.reports') }}">Report Overview</a><a
                            href="{{ route('admin.report-orders') }}">Order
                            Report</a><a href="{{ route('admin.report-products') }}">Product Report</a><a
                            href="{{ route('admin.report-transactions') }}">Transaction Report</a><a
                            href="{{ route('admin.report-clients') }}">Client
                            Report</a><a href="{{ route('admin.report-suppliers') }}">Supplier Report</a><a
                            href="{{ route('admin.report-inventory') }}">Inventory Report</a></div>
                </div>
                <a class="nav-item" href="{{ route('admin.audit-logs') }}"><i
                        class="fa-solid fa-clock-rotate-left"></i><span>Audit
                        Logs</span></a>
                <div class="sidebar-section-label secondary">ADMINISTRATION</div>
                <div class="nav-group"><button class="nav-group-title" type="button"><i
                            class="fa-solid fa-user-shield"></i><span>Team &amp; Access</span><i
                            class="fa-solid fa-chevron-down"></i></button>
                    <div class="nav-sub">
                        <a href="{{ route('admin.staff') }}">Staff</a><a href="{{ route('admin.roles') }}">Roles</a>
                    </div>
                </div>
                <div class="nav-group"><button class="nav-group-title" type="button"><i
                            class="fa-solid fa-gear"></i><span>Settings</span><i
                            class="fa-solid fa-chevron-down"></i></button>
                    <div class="nav-sub">
                        <a href="{{ route('admin.settings') }}">General</a><a
                            href="{{ route('admin.settings-registration') }}">Registration</a><a
                            href="{{ route('admin.settings-security') }}">Security</a><a
                            href="{{ route('admin.settings-orders') }}">Order
                            Settings</a><a href="{{ route('admin.settings-currency-wallets') }}">Currency &amp;
                            Wallets</a><a href="{{ route('admin.settings-payments') }}">Payment Gateways</a><a
                            href="{{ route('admin.settings-notifications') }}">Notifications</a><a
                            href="{{ route('admin.settings-channels') }}">Channels</a><a
                            href="{{ route('admin.settings-shipping') }}">Delivery</a><a
                            href="{{ route('admin.settings-billing') }}">Billing</a>
                    </div>
                </div>
            </nav>

        </aside>
        <main class="main-area">
            <header class="topbar">
                <div class="admin-page-context">
                    <button aria-label="Toggle navigation" class="icon-btn menu-toggle" type="button"><i
                            class="fa-solid fa-bars"></i></button>
                    <div><small>ADMIN WORKSPACE</small><strong>@yield('title', 'Administration')</strong></div>
                </div>
                <div class="admin-top-actions">
                    <a class="icon-btn admin-storefront-link" href="{{ route('home') }}" target="_blank" rel="noopener"
                        aria-label="Open storefront" title="Open storefront"><i class="fa-solid fa-store"></i></a><a
                        class="icon-btn header-notification-button" href="{{ route('admin.notifications') }}"
                        aria-label="Notifications{{ ($unreadNotificationCount ?? 0) > 0 ? ' (' . $unreadNotificationCount . ' unread)' : '' }}"
                        title="Notifications">
                        <i class="fa-regular fa-bell"></i>
                        @if(($unreadNotificationCount ?? 0) > 0)<span
                        class="header-notification-badge">{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>@endif
                    </a>
                    <button aria-label="Switch color theme" class="icon-btn theme-toggle" data-theme-toggle=""
                        title="Switch light or dark theme" type="button"><i class="fa-regular fa-moon"></i></button>
                    <div class="admin-profile-menu" data-profile-menu>
                        <button class="admin-user-trigger" type="button" aria-label="Administrator menu"
                            aria-expanded="false" data-profile-trigger><span class="profile-user-icon"><i
                                    class="fa-regular fa-user" aria-hidden="true"></i></span>
                            <div>
                                <strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->roles->pluck('name')->first() ?? 'Administrator' }}</small>
                            </div><i class="fa-solid fa-chevron-down"></i>
                        </button>
                        <div class="admin-profile-dropdown" data-profile-dropdown hidden>
                            <a href="{{ route('admin.settings') }}"><i
                                    class="fa-solid fa-gear"></i><span>Settings</span></a>
                            <a href="{{ route('home') }}" target="_blank" rel="noopener"><i
                                    class="fa-solid fa-store"></i><span>Storefront</span></a>
                            <button class="profile-menu-link logout-action" type="submit" form="gsm-admin-logout"><i
                                    class="fa-solid fa-right-from-bracket"></i><span>Logout</span></button>
                        </div>
                    </div>
                </div>
            </header>
            <div class="content-area admin-content-v3">@yield('content')</div>
        </main>
    </div>
    @stack('drawer-templates')
    <div class="drawer-overlay" data-drawer-overlay=""></div>
    <aside class="drawer" data-drawer="" aria-hidden="true" aria-modal="true" role="dialog">
        <header>
            <div><span class="eyebrow" data-drawer-eyebrow="">QUICK ACTION</span>
                <h2 data-drawer-title="">Action</h2>
            </div><button aria-label="Close" class="icon-btn" data-close-drawer="" type="button"><i
                    class="fa-solid fa-xmark"></i></button>
        </header>
        <div class="drawer-body" data-drawer-body=""></div>
        <footer data-drawer-footer="">
            <button class="btn ghost" data-close-drawer="" type="button">Close</button>

            <button class="btn primary" data-laravel-drawer-submit="" type="submit" hidden>Save</button>
        </footer>
    </aside>
    <div class="modal-layer" data-modal-layer="" aria-hidden="true">
        <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="gsm-modal-title">
            <div class="modal-head"><strong id="gsm-modal-title" data-modal-title="">Custom field</strong><button
                    aria-label="Close modal" class="icon-btn" data-close-modal="" type="button"><i
                        class="fa-solid fa-xmark"></i></button></div>
            <div class="modal-body" data-modal-body=""></div>
            <div class="modal-foot"><button class="btn ghost" data-close-modal="" type="button">Cancel</button><button
                    class="btn primary" data-modal-submit="" type="button">Add</button></div>
        </div>
    </div>
    <div class="gsm-confirm-layer" data-gsm-confirm-layer aria-hidden="true">
        <div class="gsm-confirm-card" role="dialog" aria-modal="true" aria-labelledby="gsm-confirm-title">
            <div class="gsm-confirm-head">
                <div class="gsm-confirm-title-wrap"><span class="gsm-confirm-symbol"><i class="fa-solid fa-box-archive"
                            data-gsm-confirm-icon></i></span>
                    <h3 id="gsm-confirm-title" data-gsm-confirm-title>Confirm action</h3>
                </div>
                <button class="gsm-confirm-close" type="button" data-gsm-confirm-close
                    aria-label="Close confirmation"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="gsm-confirm-body" data-gsm-confirm-message>Are you sure you want to continue?</div>
            <div class="gsm-confirm-foot"><button type="button" data-gsm-confirm-close>Cancel</button><button
                    type="button" data-gsm-confirm-submit>Confirm</button></div>
        </div>
    </div>
    <div class="toast" data-toast="" role="status" aria-live="polite"><i
            class="fa-solid fa-circle-check"></i><span>Changes saved</span></div>
    <form id="gsm-admin-logout" method="post" action="{{ route('logout') }}" hidden>@csrf</form>
    <script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('assets/js/main.js') }}?v=51.0"></script>
    <script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('assets/js/theme.js') }}?v=51.0"></script>
    <script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('assets/js/app.js') }}?v=51.3"></script>@stack('scripts')
</body>

</html>
@endif
