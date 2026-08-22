{{-- resources/views/restaurant/pos.blade.php --}}
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Restaurant POS • {{ restaurant('name', 'My Shop') }}</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        :root {
            --bg: #f4f7fb;
            --card: #ffffff;
            --line: #e2e8f0;
            --line2: #edf2f7;
            --muted: #64748b;
            --text: #0f172a;
            --dark: #107980;
            --dark-hover: #0d665d;
            --soft-dark: rgba(0, 134, 143, .09);
            --ok-bg: #ecfdf5;
            --ok-text: #047857;
            --warn-bg: #fffbeb;
            --warn-text: #b45309;
            --busy-bg: #fef2f2;
            --busy-text: #b91c1c;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            min-height: 100%;
        }

        body {
            margin: 0;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, "Segoe UI", Inter, Arial;
            background: var(--bg);
            color: var(--text);
            font-size: 14px;
        }

        .fw-black {
            font-weight: 900;
        }

        .r-pos-wrap {
            min-height: 100vh;
            padding: 14px;
        }

        .r-card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, .055);
        }

        .r-soft {
            background: #f8fafc;
            border: 1px solid var(--line);
            border-radius: 14px;
        }

        .r-in,
        .r-select {
            width: 100%;
            height: 40px;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 0 12px;
            outline: none;
            background: #fff;
            font-weight: 600;
            font-size: 13px;
        }

        .r-in:focus,
        .r-select:focus {
            border-color: var(--dark);
            box-shadow: 0 0 0 3px rgba(0, 134, 143, .10);
        }

        .r-btn {
            height: 40px;
            border-radius: 12px;
            border: 1px solid var(--line);
            background: #fff;
            padding: 0 13px;
            font-weight: 800;
            color: var(--text);
            transition: .16s ease;
            font-size: 13px;
        }

        .r-btn:hover {
            background: #f8fafc;
        }

        .r-btn-sm {
            height: 32px;
            border-radius: 10px;
            padding: 0 10px;
            font-size: 12px;
        }

        .r-btn-icon {
            width: 32px;
            height: 32px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .r-btn-dark {
            background: var(--dark);
            color: #fff;
            border-color: var(--dark);
        }

        .r-btn-dark:hover {
            background: var(--dark-hover);
            border-color: var(--dark-hover);
            color: #fff;
        }

        .r-btn-warn {
            background: #fff7ed;
            color: #9a3412;
            border-color: #fdba74;
        }

        .r-btn-danger {
            background: #fff1f2;
            color: #be123c;
            border-color: #fecdd3;
        }

        .r-btn-green-soft {
            background: var(--soft-dark);
            color: var(--dark);
            border-color: rgba(0, 134, 143, .20);
        }

        .r-title {
            font-size: 24px;
            font-weight: 900;
            letter-spacing: -.03em;
            color: var(--text);
            line-height: 1.1;
        }

        .r-sub {
            font-size: 12px;
            color: var(--muted);
            font-weight: 600;
        }

        .r-label {
            font-size: 11px;
            color: var(--muted);
            font-weight: 800;
            margin-bottom: 5px;
            display: block;
        }

        .r-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border-radius: 999px;
            padding: 4px 9px;
            font-size: 11px;
            font-weight: 900;
            border: 1px solid var(--line);
            line-height: 1;
        }

        .r-badge.free {
            background: var(--ok-bg);
            color: var(--ok-text);
            border-color: #bbf7d0;
        }

        .r-badge.busy {
            background: var(--busy-bg);
            color: var(--busy-text);
            border-color: #fecaca;
        }

        .r-badge.reserve {
            background: var(--warn-bg);
            color: var(--warn-text);
            border-color: #fde68a;
        }

        .r-badge.clean {
            background: #f1f5f9;
            color: #475569;
            border-color: #cbd5e1;
        }

        .r-badge.dark {
            background: var(--soft-dark);
            color: var(--dark);
            border-color: rgba(0, 134, 143, .18);
        }

        .r-grid {
            display: grid;
            grid-template-columns: 292px minmax(0, 1fr) 410px;
            gap: 14px;
            align-items: start;
        }

        @media (max-width: 1400px) {
            .r-grid {
                grid-template-columns: 270px minmax(0, 1fr) 380px;
            }
        }

        @media (max-width: 1200px) {
            .r-grid {
                grid-template-columns: 1fr;
            }

            .sticky-right {
                position: static !important;
            }
        }

        .mini-stat {
            border: 1px solid var(--line);
            background: linear-gradient(180deg, #fff, #f8fafc);
            border-radius: 15px;
            padding: 12px;
        }

        .table-card {
            border: 1px solid var(--line);
            border-radius: 15px;
            background: #fff;
            padding: 12px;
            transition: .16s ease;
            cursor: pointer;
        }

        .table-card:hover,
        .food-card:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 20px rgba(15, 23, 42, .06);
        }

        .menu-cat {
            border: 1px solid var(--line);
            background: #fff;
            border-radius: 999px;
            padding: 8px 13px;
            font-size: 12px;
            font-weight: 900;
            white-space: nowrap;
        }

        .menu-cat.active {
            background: var(--dark);
            color: #fff;
            border-color: var(--dark);
        }

        .food-card {
            border: 1px solid var(--line);
            border-radius: 16px;
            background: #fff;
            overflow: hidden;
            transition: .16s ease;
        }

        .food-thumb {
            height: 96px;
            background: linear-gradient(135deg, #fde68a, #fecaca, #dbeafe);
            border-bottom: 1px solid var(--line);
        }

        .sticky-right {
            position: sticky;
            top: 14px;
        }

        .scroll-y {
            overflow-y: auto;
        }

        .scroll-y::-webkit-scrollbar {
            width: 8px;
        }

        .scroll-y::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 999px;
        }

        .order-head {
            background: linear-gradient(135deg, var(--dark), #0f766e);
            color: #fff;
            border-radius: 16px;
            padding: 14px;
        }

        .order-head .r-sub {
            color: rgba(255, 255, 255, .78);
        }

        .order-tabs {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 7px;
            background: #f8fafc;
            border: 1px solid var(--line);
            padding: 6px;
            border-radius: 14px;
        }

        .order-tabs button {
            height: 34px;
            border: 0;
            border-radius: 10px;
            background: transparent;
            font-weight: 900;
            font-size: 12px;
            color: #475569;
        }

        .order-tabs button.active {
            background: #fff;
            color: var(--dark);
            box-shadow: 0 5px 14px rgba(15, 23, 42, .08);
        }

        .order-row {
            border: 1px solid var(--line2);
            background: #fff;
            border-radius: 14px;
            padding: 10px;
        }

        .order-row+.order-row {
            margin-top: 8px;
        }

        .order-item-name {
            font-size: 13px;
            font-weight: 900;
            line-height: 1.25;
        }

        .size-pill {
            height: 28px;
            border: 1px solid var(--line);
            background: #fff;
            border-radius: 999px;
            padding: 0 9px;
            font-size: 11px;
            font-weight: 900;
            color: #475569;
        }

        .size-pill.active {
            background: var(--soft-dark);
            color: var(--dark);
            border-color: rgba(0, 134, 143, .22);
        }

        .qty-control {
            display: inline-grid;
            grid-template-columns: 30px 42px 30px;
            height: 32px;
            border: 1px solid var(--line);
            border-radius: 11px;
            overflow: hidden;
            background: #fff;
        }

        .qty-control button {
            border: 0;
            background: #f8fafc;
            font-weight: 900;
            color: var(--text);
        }

        .qty-control input {
            width: 42px;
            border: 0;
            text-align: center;
            font-weight: 900;
            outline: 0;
            font-size: 13px;
        }

        .money-line {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 7px;
            font-size: 13px;
        }

        .money-line span:first-child {
            color: var(--muted);
            font-weight: 700;
        }

        .money-line strong {
            font-weight: 900;
        }

        .grand-total {
            background: #0f172a;
            color: #fff;
            border-radius: 14px;
            padding: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
    
        /* Compact Store Panel controls */
        input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
        select, .form-control:not(textarea), .form-select, .search-input {
            height:30px!important; min-height:30px!important; max-height:30px!important;
            padding-top:2px!important; padding-bottom:2px!important;
        }
        .btn:not(.search-select-toggle) {
            min-height:30px!important; max-height:30px!important; height:30px!important;
        }
</style>

<style id="store-panel-unified-controls">
body,button,input,select,textarea{font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif!important}
button:not(.search-select-toggle),.btn:not(.search-select-toggle),a.btn,a[role="button"],input[type="button"],input[type="submit"]{height:30px!important;min-height:30px!important;max-height:30px!important;padding:3px 9px!important;background:#107980!important;border-color:#107980!important;color:#fff!important;border-radius:3px!important;box-shadow:none!important;display:inline-flex!important;align-items:center!important;justify-content:center!important;line-height:22px!important}
button:not(.search-select-toggle):hover,.btn:not(.search-select-toggle):hover,a.btn:hover,a[role="button"]:hover,input[type="button"]:hover,input[type="submit"]:hover{background:#0d665d!important;border-color:#0d665d!important;color:#fff!important}
input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="hidden"]),select,.form-control:not(textarea),.form-select,.search-input{height:30px!important;min-height:30px!important;max-height:30px!important;border-radius:3px!important}
table th,table td{padding-top:4px!important;padding-bottom:4px!important}
</style>
    <link rel="stylesheet" href="{{ asset('store-panel/assets/standalone-theme.css') }}">
</head>

<body>
    @php
        $tables = [
            ['name' => 'T1', 'seats' => 2, 'status' => 'free', 'amount' => 0],
            ['name' => 'T2', 'seats' => 4, 'status' => 'busy', 'amount' => 1280],
            ['name' => 'T3', 'seats' => 4, 'status' => 'reserve', 'amount' => 0],
            ['name' => 'T4', 'seats' => 6, 'status' => 'busy', 'amount' => 2350],
            ['name' => 'T5', 'seats' => 2, 'status' => 'clean', 'amount' => 0],
            ['name' => 'VIP-1', 'seats' => 8, 'status' => 'busy', 'amount' => 4420],
        ];

        $categories = ['Popular', 'Rice', 'BBQ', 'Burger', 'Drinks', 'Dessert', 'Set Menu'];

        $items = [
            ['name' => 'Chicken Grill', 'price' => 390, 'tag' => 'Popular'],
            ['name' => 'Beef BBQ', 'price' => 560, 'tag' => 'BBQ'],
            ['name' => 'Fried Rice', 'price' => 220, 'tag' => 'Rice'],
            ['name' => 'Chicken Burger', 'price' => 280, 'tag' => 'Burger'],
            ['name' => 'Cold Coffee', 'price' => 180, 'tag' => 'Drinks'],
            ['name' => 'Brownie', 'price' => 160, 'tag' => 'Dessert'],
            ['name' => 'Family Combo', 'price' => 1190, 'tag' => 'Set Menu'],
            ['name' => 'Thai Soup', 'price' => 240, 'tag' => 'Popular'],
        ];

        $orderRows = [
            [
                'name' => 'Chicken Grill',
                'qty' => 2,
                'size' => 'Large',
                'note' => 'Less spicy',
                'price' => 390,
                'total' => 780,
            ],
            [
                'name' => 'Cold Coffee',
                'qty' => 2,
                'size' => 'Regular',
                'note' => 'No ice',
                'price' => 180,
                'total' => 360,
            ],
            [
                'name' => 'Brownie',
                'qty' => 1,
                'size' => 'Single',
                'note' => 'Serve later',
                'price' => 160,
                'total' => 160,
            ],
        ];
    @endphp

    <div class="r-pos-wrap">
        <div class="d-flex flex-column gap-2">

            <div class="r-card p-3">
                <div class="d-flex flex-column flex-xl-row align-items-xl-center justify-content-between gap-3">
                    <div>
                        <div class="r-title">Restaurant POS</div>
                        <div class="r-sub mt-1">Dine In • Takeaway • Delivery • KOT • Split Bill • Table Management
                        </div>
                    </div>

                    <div class="d-grid" style="grid-template-columns: repeat(4, minmax(125px,1fr)); gap:10px;">
                        <div class="mini-stat">
                            <div class="r-sub">Open Tables</div>
                            <div class="fw-black fs-5">12</div>
                        </div>
                        <div class="mini-stat">
                            <div class="r-sub">Running Orders</div>
                            <div class="fw-black fs-5">18</div>
                        </div>
                        <div class="mini-stat">
                            <div class="r-sub">Kitchen Queue</div>
                            <div class="fw-black fs-5">7</div>
                        </div>
                        <div class="mini-stat">
                            <div class="r-sub">Today Sales</div>
                            <div class="fw-black fs-5">@storeCurrency() 48,260</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="r-grid">

                <div class="d-flex flex-column gap-2">
                    <div class="r-card p-3">
                        <div class="fw-black fs-6">Service Type</div>
                        <div class="r-sub mb-2">Choose restaurant order mode</div>

                        <div class="d-grid" style="grid-template-columns:repeat(3,1fr); gap:8px;">
                            <button class="r-btn r-btn-dark">Dine In</button>
                            <button class="r-btn">Takeaway</button>
                            <button class="r-btn">Delivery</button>
                        </div>

                        <div class="mt-2 d-grid" style="grid-template-columns:1fr 1fr; gap:8px;">
                            <div>
                                <label class="r-label">Waiter</label>
                                <select class="r-select">
                                    <option>Rahim</option>
                                    <option>Karim</option>
                                    <option>Jamal</option>
                                </select>
                            </div>
                            <div>
                                <label class="r-label">Guests</label>
                                <input class="r-in" type="number" value="2" min="1">
                            </div>
                        </div>
                    </div>

                    <div class="r-card p-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div>
                                <div class="fw-black fs-6">Tables / Floor</div>
                                <div class="r-sub">Select table</div>
                            </div>
                            <button class="r-btn r-btn-sm">+ Add</button>
                        </div>

                        <input type="text" class="r-in mb-2" placeholder="Search table / floor">

                        <div class="d-grid" style="grid-template-columns:repeat(2,1fr); gap:9px;">
                            @foreach ($tables as $t)
                                <div class="table-card">
                                    <div class="d-flex align-items-start justify-content-between gap-2">
                                        <div>
                                            <div class="fw-black">{{ $t['name'] }}</div>
                                            <div class="r-sub">{{ $t['seats'] }} Seats</div>
                                        </div>

                                        @if ($t['status'] === 'free')
                                            <span class="r-badge free">Free</span>
                                        @elseif ($t['status'] === 'busy')
                                            <span class="r-badge busy">Busy</span>
                                        @elseif ($t['status'] === 'reserve')
                                            <span class="r-badge reserve">Book</span>
                                        @else
                                            <span class="r-badge clean">Clean</span>
                                        @endif
                                    </div>

                                    <div class="mt-2">
                                        <div class="r-sub">Bill</div>
                                        <div class="fw-black">@storeCurrency() {{ number_format($t['amount'], 2) }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="r-card p-3">
                        <div class="fw-black fs-6 mb-2">Quick Actions</div>
                        <div class="d-grid" style="grid-template-columns:repeat(2,1fr); gap:8px;">
                            <button class="r-btn r-btn-sm">Move</button>
                            <button class="r-btn r-btn-sm">Merge</button>
                            <button class="r-btn r-btn-sm">Split</button>
                            <button class="r-btn r-btn-sm">KOT</button>
                            <button class="r-btn r-btn-sm">Reserve</button>
                            <button class="r-btn r-btn-sm r-btn-warn">Clear</button>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-column gap-2">
                    <div class="r-card p-3">
                        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-2">
                            <div>
                                <div class="fw-black fs-6">Menu</div>
                                <div class="r-sub">Search and add items quickly</div>
                            </div>

                            <div class="d-flex gap-2" style="min-width: 330px;">
                                <input class="r-in" placeholder="Search item / code / barcode">
                                <button class="r-btn r-btn-green-soft">Search</button>
                            </div>
                        </div>

                        <div class="d-flex gap-2 mt-2" style="overflow:auto;">
                            @foreach ($categories as $i => $cat)
                                <button class="menu-cat {{ $i === 0 ? 'active' : '' }}">{{ $cat }}</button>
                            @endforeach
                        </div>
                    </div>

                    <div class="r-card p-3">
                        <div class="d-grid"
                            style="grid-template-columns:repeat(auto-fill,minmax(190px,1fr)); gap:10px;">
                            @foreach ($items as $it)
                                <div class="food-card">
                                    <div class="food-thumb"></div>
                                    <div class="p-3">
                                        <div class="d-flex align-items-start justify-content-between gap-2">
                                            <div>
                                                <div class="fw-black">{{ $it['name'] }}</div>
                                                <div class="r-sub">{{ $it['tag'] }}</div>
                                            </div>
                                            <div class="text-end">
                                                <div class="r-sub">Price</div>
                                                <div class="fw-black">@storeCurrency() {{ number_format($it['price'], 2) }}</div>
                                            </div>
                                        </div>

                                        <div class="d-flex gap-2 mt-2">
                                            <button class="r-btn r-btn-dark w-100">Add</button>
                                            <button class="r-btn r-btn-icon">+</button>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div>
                    <div class="sticky-right d-flex flex-column gap-2">
                        <div class="r-card p-3">
                            <div class="order-head mb-2">
                                <div class="d-flex align-items-start justify-content-between gap-2">
                                    <div>
                                        <div class="fw-black fs-5">Current Order</div>
                                        <div class="r-sub mt-1">#ORD-1024 • Table T2 • Dine In • Rahim</div>
                                    </div>
                                    <span class="r-badge free">Live</span>
                                </div>

                                <div class="d-grid mt-3" style="grid-template-columns:repeat(3,1fr); gap:8px;">
                                    <div>
                                        <div class="r-sub">Guests</div>
                                        <div class="fw-black">2 Person</div>
                                    </div>
                                    <div>
                                        <div class="r-sub">Started</div>
                                        <div class="fw-black">08:35 PM</div>
                                    </div>
                                    <div>
                                        <div class="r-sub">Items</div>
                                        <div class="fw-black">5 Qty</div>
                                    </div>
                                </div>
                            </div>

                            <div class="order-tabs mb-2">
                                <button class="active">Dine In</button>
                                <button>Takeaway</button>
                                <button>Delivery</button>
                                <button>Parcel</button>
                            </div>

                            <div class="d-grid mb-2" style="grid-template-columns:1fr 1fr; gap:8px;">
                                <div>
                                    <label class="r-label">Customer</label>
                                    <input class="r-in" placeholder="Optional customer">
                                </div>
                                <div>
                                    <label class="r-label">Phone</label>
                                    <input class="r-in" placeholder="01XXXXXXXXX">
                                </div>
                            </div>

                            <div class="d-grid mb-2" style="grid-template-columns:1fr 118px; gap:8px;">
                                <input class="r-in" placeholder="Kitchen / service note">
                                <button class="r-btn r-btn-green-soft">Add Note</button>
                            </div>

                            <div class="scroll-y pe-1" style="max-height:318px;">
                                @foreach ($orderRows as $row)
                                    <div class="order-row">
                                        <div class="d-flex align-items-start justify-content-between gap-2">
                                            <div class="min-w-0">
                                                <div class="order-item-name">{{ $row['name'] }}</div>
                                                <div class="r-sub mt-1">{{ $row['note'] }} • Unit @storeCurrency()
                                                    {{ number_format($row['price'], 2) }}</div>
                                            </div>
                                            <button class="r-btn r-btn-danger r-btn-icon">×</button>
                                        </div>

                                        <div class="d-flex flex-wrap gap-1 mt-2">
                                            <button
                                                class="size-pill {{ $row['size'] === 'Regular' ? 'active' : '' }}">Regular</button>
                                            <button
                                                class="size-pill {{ $row['size'] === 'Large' ? 'active' : '' }}">Large</button>
                                            <button class="size-pill">Extra</button>
                                            <button class="size-pill">+ Addon</button>
                                        </div>

                                        <div class="d-flex align-items-center justify-content-between mt-2">
                                            <div class="qty-control">
                                                <button>−</button>
                                                <input value="{{ $row['qty'] }}">
                                                <button>+</button>
                                            </div>
                                            <div class="text-end">
                                                <div class="r-sub">Line Total</div>
                                                <div class="fw-black">@storeCurrency() {{ number_format($row['total'], 2) }}</div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="r-soft p-3 mt-2">
                                <div class="money-line"><span>Subtotal</span><strong>@storeCurrency() 1,300.00</strong></div>
                                <div class="money-line"><span>Discount</span><strong>- @storeCurrency() 50.00</strong></div>
                                <div class="money-line"><span>Service Charge</span><strong>@storeCurrency() 65.00</strong></div>
                                <div class="money-line"><span>VAT</span><strong>@storeCurrency() 103.00</strong></div>
                                <div class="grand-total mt-2">
                                    <div>
                                        <div style="font-size:11px; opacity:.75; font-weight:800;">Grand Total</div>
                                        <div class="fw-black fs-5">@storeCurrency() 1,418.00</div>
                                    </div>
                                    <span class="r-badge dark">Due</span>
                                </div>
                            </div>

                            <div class="d-grid mt-2" style="grid-template-columns:repeat(3,1fr); gap:8px;">
                                <button class="r-btn r-btn-sm">Hold</button>
                                <button class="r-btn r-btn-sm">KOT</button>
                                <button class="r-btn r-btn-sm">Split</button>
                                <button class="r-btn r-btn-sm">Discount</button>
                                <button class="r-btn r-btn-sm">Print</button>
                                <button class="r-btn r-btn-sm r-btn-warn">Cancel</button>
                            </div>

                            <button class="r-btn r-btn-dark w-100 mt-2" style="height:48px; font-size:15px;">
                                Checkout / Final Print
                            </button>
                        </div>

                        <div class="r-card p-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <div class="fw-black fs-6">Kitchen Queue</div>
                                <button class="r-btn r-btn-sm">View All</button>
                            </div>
                            <div class="d-flex flex-column gap-2">
                                <div class="r-soft p-2">
                                    <div class="d-flex justify-content-between"><strong>KOT #1201</strong><span
                                            class="r-badge reserve">Pending</span></div>
                                    <div class="r-sub mt-1">Table T4 • 4 items</div>
                                </div>
                                <div class="r-soft p-2">
                                    <div class="d-flex justify-content-between"><strong>KOT #1202</strong><span
                                            class="r-badge busy">Cooking</span></div>
                                    <div class="r-sub mt-1">Takeaway • 3 items</div>
                                </div>
                                <div class="r-soft p-2">
                                    <div class="d-flex justify-content-between"><strong>KOT #1203</strong><span
                                            class="r-badge free">Ready</span></div>
                                    <div class="r-sub mt-1">VIP-1 • 5 items</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    @include('store-panel::layouts.partials.footer')
</body>

</html>
