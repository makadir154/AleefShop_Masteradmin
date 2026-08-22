@php
    $s = $shipment;
    $fmt = fn($n) => number_format((float) ($n ?? 0), 2, '.', '');
@endphp

<div class="flex-1 overflow-auto bg-[#f4f7fb] p-4 lg:p-6">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

    <style>
        :root {
            --c-p: #107980;
            --c-pd: #0d665d;
            --c-soft: rgba(0, 134, 143, .08);
            --c-line: #dbe3ea;
            --c-text: #0f172a;
            --c-muted: #64748b
        }

        .c-card {
            background: #fff;
            border: 1px solid var(--c-line);
            border-radius: 22px;
            box-shadow: 0 14px 34px rgba(15, 23, 42, .07)
        }

        .c-title {
            font-size: 26px;
            font-weight: 950;
            letter-spacing: -.03em;
            color: var(--c-text)
        }

        .c-sub {
            font-size: 12px;
            font-weight: 700;
            color: var(--c-muted)
        }

        .c-in,
        .c-sel,
        .c-text {
            width: 100%;
            min-height: 38px;
            border: 1px solid #cbd5e1;
            border-radius: 13px;
            padding: 0 11px;
            font-weight: 750;
            font-size: 13px;
            outline: 0;
            background: #fff
        }

        .c-text {
            min-height: 76px;
            padding: 10px 11px;
            resize: vertical
        }

        .c-in:focus,
        .c-sel:focus,
        .c-text:focus {
            border-color: var(--c-p);
            box-shadow: 0 0 0 4px var(--c-soft)
        }

        .c-label {
            font-size: 12px;
            font-weight: 900;
            color: #334155;
            margin-bottom: 5px;
            display: block
        }

        .c-err {
            font-size: 12px;
            color: #dc2626;
            margin-top: 4px;
            display: none
        }

        .c-btn {
            height: 40px;
            border-radius: 13px;
            border: 1px solid #cbd5e1;
            background: #fff;
            padding: 0 14px;
            font-size: 13px;
            font-weight: 900;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px
        }

        .c-btn:hover {
            background: #f8fafc
        }

        .c-btn-p {
            background: var(--c-p);
            border-color: var(--c-p);
            color: #fff
        }

        .c-btn-p:hover {
            background: var(--c-pd);
            color: #fff
        }

        .c-btn-d {
            background: #fff1f2;
            color: #be123c;
            border-color: #fecdd3
        }

        .c-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: 1px solid var(--c-line);
            border-radius: 999px;
            background: #f8fafc;
            padding: 6px 10px;
            font-size: 11px;
            font-weight: 950
        }

        .drop {
            position: absolute;
            left: 0;
            right: 0;
            top: 43px;
            z-index: 2000;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 18px;
            box-shadow: 0 20px 50px rgba(15, 23, 42, .16);
            max-height: 280px;
            overflow: auto;
            display: none
        }

        .drop.show {
            display: block
        }

        .drop-item {
            padding: 10px 12px;
            border-bottom: 1px solid #eef2f7;
            cursor: pointer
        }

        .drop-item:hover {
            background: var(--c-soft)
        }

        .money-card {
            background: linear-gradient(135deg, #064e3b, #107980);
            color: #fff;
            border-radius: 22px;
            padding: 16px;
            box-shadow: 0 16px 36px rgba(0, 134, 143, .22)
        }

        .step-card {
            border: 1px solid var(--c-line);
            border-radius: 18px;
            background: #fff;
            padding: 16px
        }

        .section-title {
            font-size: 15px;
            font-weight: 950;
            color: #0f172a;
            margin-bottom: 2px
        }

        .charge-mode {
            height: 38px;
            border-radius: 14px;
            font-size: 12px;
            font-weight: 950;
            color: #475569;
            background: transparent;
            transition: .15s ease;
            border: 0;
            cursor: pointer
        }

        .charge-mode.is-active {
            background: #fff;
            color: var(--c-p);
            box-shadow: 0 8px 18px rgba(15, 23, 42, .08)
        }

        .summary-panel {
            background: linear-gradient(135deg, #064e3b, #107980);
            color: #fff;
            border-radius: 24px;
            padding: 18px;
            box-shadow: 0 18px 38px rgba(0, 134, 143, .22)
        }

        .charge-help-box {
            border-radius: 18px;
            padding: 12px;
            border: 1px solid #d1fae5;
            background: #ecfdf5
        }

        .charge-help-box.manual {
            border-color: #fed7aa;
            background: #fff7ed
        }

        .sticky-summary {
            position: sticky;
            top: 16px
        }

        .hidden {
            display: none !important
        }
    </style>

    <div class="mx-auto max-w-[1550px] space-y-5">
        <div class="c-card p-5 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <div class="c-title">{{ $mode === 'edit' ? 'Edit Courier Shipment' : 'Book Courier Shipment' }}</div>
                <div class="c-sub">Book courier shipments with sender wallet, route selection, auto/manual charge and payment in one clean flow.</div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('store-panel.courier.shipments.index') }}" class="c-btn">← Shipment List</a>
                @if ($s)
                    <a href="{{ route('store-panel.courier.shipments.print', $s) }}" target="_blank" class="c-btn">Print</a>
                @endif
                <button type="button" id="btnSaveTop"
                    class="c-btn c-btn-p">{{ $mode === 'edit' ? 'Update Shipment' : 'Save & Print' }}</button>
            </div>
        </div>

        <div class="grid gap-5 xl:grid-cols-12">
            <div class="xl:col-span-8 space-y-5">
                <div class="c-card p-5">
                    <div class="flex items-start justify-between gap-3 mb-4">
                        <div>
                            <div class="section-title">Sender Information</div>
                            <div class="c-sub">Search from users table. Sender details remain editable after selection.
                            </div>
                        </div>
                        <span class="c-pill">{{ number_format((float) ($pointRate ?? 100), 3) }} points = @storeCurrency()1</span>
                    </div>
                    <input type="hidden" id="sender_user_id"
                        value="{{ old('sender_user_id', $s->sender_user_id ?? '') }}">
                    <div class="relative mb-4">
                        <label class="c-label">Search Sender/User</label>
                        <input id="senderSearch" class="c-in" placeholder="Search by name, phone, email or code"
                            autocomplete="off">
                        <div id="senderResults" class="drop"></div>
                    </div>
                    <div class="grid gap-3 md:grid-cols-3">
                        <div><label class="c-label">Sender Name *</label><input id="sender_name" class="c-in"
                                value="{{ old('sender_name', $s->sender_name ?? '') }}">
                            <div class="c-err" data-err="sender_name"></div>
                        </div>
                        <div><label class="c-label">Sender Phone *</label><input id="sender_phone" class="c-in"
                                value="{{ old('sender_phone', $s->sender_phone ?? '') }}">
                            <div class="c-err" data-err="sender_phone"></div>
                        </div>
                        <div><label class="c-label">Sender Email</label><input id="sender_email" class="c-in"
                                value="{{ old('sender_email', $s->sender_email ?? '') }}">
                            <div class="c-err" data-err="sender_email"></div>
                        </div>
                    </div>
                    <div class="grid gap-3 md:grid-cols-3 mt-3">
                        <div class="md:col-span-2"><label class="c-label">Sender Address</label><input
                                id="sender_address" class="c-in"
                                value="{{ old('sender_address', $s->sender_address ?? '') }}">
                            <div class="c-err" data-err="sender_address"></div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div><label class="c-label">City</label><input id="sender_city" class="c-in"
                                    value="{{ old('sender_city', $s->sender_city ?? '') }}"></div>
                            <div><label class="c-label">Area</label><input id="sender_area" class="c-in"
                                    value="{{ old('sender_area', $s->sender_area ?? '') }}"></div>
                        </div>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2 mt-4">
                        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-3">
                            <div class="c-sub">Sender Point Balance</div>
                            <div class="text-2xl font-black text-[#107980]" id="senderPointBalance">0</div>
                        </div>
                        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-3">
                            <div class="c-sub">Point Value</div>
                            <div class="text-2xl font-black text-[#107980]" id="senderPointValue">@storeCurrency()0.00</div>
                        </div>
                    </div>
                </div>

                <div class="c-card p-5">
                    <div class="section-title">Receiver Information</div>
                    <div class="c-sub mb-4">Receiver is manual. No customer/user selection is required.</div>
                    <div class="grid gap-3 md:grid-cols-2">
                        <div><label class="c-label">Receiver Name *</label><input id="receiver_name" class="c-in"
                                value="{{ old('receiver_name', $s->receiver_name ?? '') }}">
                            <div class="c-err" data-err="receiver_name"></div>
                        </div>
                        <div><label class="c-label">Receiver Mobile *</label><input id="receiver_phone" class="c-in"
                                value="{{ old('receiver_phone', $s->receiver_phone ?? '') }}">
                            <div class="c-err" data-err="receiver_phone"></div>
                        </div>
                    </div>
                    <div class="grid gap-3 md:grid-cols-3 mt-3">
                        <div class="md:col-span-2"><label class="c-label">Receiver Address *</label>
                            <textarea id="receiver_address" class="c-text">{{ old('receiver_address', $s->receiver_address ?? '') }}</textarea>
                            <div class="c-err" data-err="receiver_address"></div>
                        </div>
                        <div class="grid gap-3">
                            <div><label class="c-label">City</label><input id="receiver_city" class="c-in"
                                    value="{{ old('receiver_city', $s->receiver_city ?? '') }}"></div>
                            <div><label class="c-label">Area</label><input id="receiver_area" class="c-in"
                                    value="{{ old('receiver_area', $s->receiver_area ?? '') }}"></div>
                        </div>
                    </div>
                </div>

                <div class="c-card p-5">
                    <div class="section-title">Parcel & Route</div>
                    <div class="c-sub mb-4">Set service, branch route, parcel details and COD information.</div>
                    <div class="grid gap-3 md:grid-cols-4">
                        <div><label class="c-label">Booking Date *</label><input id="booking_date" type="date"
                                class="c-in"
                                value="{{ old('booking_date', optional($s?->booking_date)->format('Y-m-d') ?: date('Y-m-d')) }}">
                            <div class="c-err" data-err="booking_date"></div>
                        </div>
                        <div><label class="c-label">Priority *</label><select id="priority" class="c-sel">
                                <option value="normal" @selected(($s->priority ?? 'normal') === 'normal')>Normal</option>
                                <option value="urgent" @selected(($s->priority ?? '') === 'urgent')>Urgent</option>
                            </select>
                            <div class="c-err" data-err="priority"></div>
                        </div>
                        <div><label class="c-label">Payment Type *</label><select id="payment_type" class="c-sel">
                                <option value="prepaid" @selected(($s->payment_type ?? 'prepaid') === 'prepaid')>Prepaid</option>
                                <option value="cod" @selected(($s->payment_type ?? '') === 'cod')>COD</option>
                                <option value="credit" @selected(($s->payment_type ?? '') === 'credit')>Credit</option>
                            </select>
                            <div class="c-err" data-err="payment_type"></div>
                        </div>
                        <div><label class="c-label">Parcel Type *</label><select id="parcel_type" class="c-sel">
                                @foreach (['parcel', 'document', 'fragile', 'food', 'other'] as $type)
                                    <option value="{{ $type }}" @selected(($s->parcel_type ?? 'parcel') === $type)>
                                        {{ ucfirst($type) }}</option>
                                @endforeach
                            </select>
                            <div class="c-err" data-err="parcel_type"></div>
                        </div>
                    </div>
                    <div class="grid gap-3 md:grid-cols-2 mt-3">
                        <div><label class="c-label">Pickup Branch</label><select id="pickup_branch_id"
                                class="c-sel">
                                <option value="">Select pickup branch</option>
                                @foreach ($branches as $b)
                                    <option value="{{ $b->id }}" @selected(($s->pickup_branch_id ?? '') == $b->id)>
                                        {{ $b->name }} — {{ $b->code }}</option>
                                @endforeach
                            </select>
                            <div class="c-err" data-err="pickup_branch_id"></div>
                        </div>
                        <div><label class="c-label">Destination Branch</label><select id="destination_branch_id"
                                class="c-sel">
                                <option value="">Select destination branch</option>
                                @foreach ($branches as $b)
                                    <option value="{{ $b->id }}" @selected(($s->destination_branch_id ?? '') == $b->id)>
                                        {{ $b->name }} — {{ $b->code }}</option>
                                @endforeach
                            </select>
                            <div class="c-err" data-err="destination_branch_id"></div>
                        </div>
                    </div>
                    <div class="grid gap-3 md:grid-cols-4 mt-3">
                        <div><label class="c-label">Service</label><select id="courier_service_id" class="c-sel">
                                <option value="">Select service</option>
                                @foreach ($services as $svc)
                                    <option value="{{ $svc->id }}" @selected(($s->courier_service_id ?? '') == $svc->id)>
                                        {{ $svc->name }} — {{ $svc->code }}</option>
                                @endforeach
                            </select>
                            <div class="c-err" data-err="courier_service_id"></div>
                        </div>
                        <div><label class="c-label">Weight KG *</label><input id="weight" class="c-in"
                                type="number" step="0.01" min="0"
                                value="{{ old('weight', $s->weight ?? 1) }}">
                            <div class="c-err" data-err="weight"></div>
                        </div>
                        <div><label class="c-label">Quantity *</label><input id="quantity" class="c-in"
                                type="number" min="1" value="{{ old('quantity', $s->quantity ?? 1) }}">
                            <div class="c-err" data-err="quantity"></div>
                        </div>
                        <div><label class="c-label">Declared Value</label><input id="declared_value" class="c-in"
                                type="number" step="0.01" min="0"
                                value="{{ old('declared_value', $s->declared_value ?? '') }}">
                            <div class="c-err" data-err="declared_value"></div>
                        </div>
                    </div>
                    <div class="grid gap-3 md:grid-cols-3 mt-3">
                        <div class="md:col-span-2"><label class="c-label">Parcel Description</label><input
                                id="parcel_description" class="c-in"
                                value="{{ old('parcel_description', $s->parcel_description ?? '') }}"
                                placeholder="Product/parcel details"></div>
                        <div><label class="c-label">COD Amount</label><input id="cod_amount" class="c-in"
                                type="number" step="0.01" min="0"
                                value="{{ old('cod_amount', $s->cod_amount ?? '') }}">
                            <div class="c-err" data-err="cod_amount"></div>
                        </div>
                    </div>
                    <div class="mt-3"><label class="c-label">Note</label>
                        <textarea id="note" class="c-text" placeholder="Internal note / handling instruction">{{ old('note', $s->note ?? '') }}</textarea>
                        <div class="c-err" data-err="note"></div>
                    </div>
                </div>
            </div>

            <aside class="xl:col-span-4 space-y-5">
                <div class="c-card p-5 sticky-summary border-t-4 border-t-[#107980]">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="section-title">Charge & Bill Summary</div>
                            <div class="c-sub">Auto calculate by service rate or enter custom/random charge manually.</div>
                        </div>
                        <span class="c-pill bg-emerald-50 text-[#107980]">Editable</span>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-2 rounded-2xl bg-slate-100 p-1">
                        <button type="button" id="chargeAutoMode" class="charge-mode is-active">Auto Rate</button>
                        <button type="button" id="chargeManualMode" class="charge-mode">Manual Price</button>
                    </div>

                    <input type="hidden" id="charge_mode"
                        value="{{ old('charge_mode', $mode === 'edit' ? 'manual' : 'auto') }}">

                    <div id="autoRateBox" class="charge-help-box mt-4">
                        <div class="text-xs font-black text-[#107980]">Auto calculation</div>
                        <div id="rateFormula" class="mt-1 text-xs font-bold text-slate-600">
                            Select service and weight to calculate base + per kg charge.
                        </div>
                        <button type="button" id="btnCalc" class="c-btn mt-3 w-full">Auto Calculate Charge</button>
                    </div>

                    <div id="manualRateBox" class="charge-help-box manual mt-4 hidden">
                        <div class="text-xs font-black text-orange-700">Manual/custom price mode</div>
                        <div class="mt-1 text-xs font-bold text-slate-600">
                            Enter any custom delivery amount. Service/weight/COD changes will not overwrite it.
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <div>
                            <label class="c-label">Delivery / Custom Charge</label>
                            <input id="delivery_charge" type="number" step="0.01" min="0"
                                value="{{ old('delivery_charge', $s->delivery_charge ?? '') }}"
                                class="c-in text-right font-mono">
                            <div class="c-err" data-err="delivery_charge"></div>
                        </div>
                        <div>
                            <label class="c-label">COD Charge</label>
                            <input id="cod_charge" type="number" step="0.01" min="0"
                                value="{{ old('cod_charge', $s->cod_charge ?? '') }}"
                                class="c-in text-right font-mono">
                            <div class="c-err" data-err="cod_charge"></div>
                        </div>
                    </div>

                    <div class="summary-panel mt-4">
                        <div class="text-xs font-black uppercase opacity-80">Total Charge</div>
                        <div id="totalPreview" class="mt-2 text-4xl font-black tracking-tight">@storeCurrency()0.00</div>
                        <div class="mt-4 grid grid-cols-2 gap-3 text-xs font-bold opacity-90">
                            <div>
                                <div>Point Discount</div>
                                <div id="pointDiscountMini">@storeCurrency()0.00</div>
                            </div>
                            <div class="text-right">
                                <div>Payable</div>
                                <div id="payableMini">@storeCurrency()0.00</div>
                            </div>
                            <div>
                                <div>Earned Points</div>
                                <div id="earnedPointMini">0.000</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="c-card p-5">
                    <div class="section-title">Payment</div>
                    <div class="c-sub mb-3">Use sender point wallet or receive cash/online payment.</div>
                    <label class="flex items-center gap-2 font-black text-[#107980]"><input type="checkbox"
                            id="usePoints"> Use sender point wallet</label>
                    <div class="grid grid-cols-12 gap-2 mt-3">
                        <div class="col-span-8"><label class="c-label">Redeem Points</label><input
                                id="point_redeemed" type="number" min="0" step="1"
                                value="{{ old('point_redeemed', $s->point_redeemed ?? 0) }}"
                                class="c-in text-right font-mono" disabled></div>
                        <div class="col-span-4"><label class="c-label">&nbsp;</label><button type="button"
                                id="btnMaxPoints" class="c-btn w-full" disabled>Max</button></div>
                    </div>
                    <div class="mt-3 rounded-2xl bg-slate-50 border p-3 space-y-2 text-sm font-bold">
                        <div class="flex justify-between"><span>Point Discount</span><span
                                id="pointDiscountTxt">@storeCurrency()0.00</span></div>
                        <div class="flex justify-between"><span>Payable</span><span id="payableTxt">@storeCurrency()0.00</span></div>
                    </div>
                    <div class="grid gap-3 md:grid-cols-2 mt-3">
                        <div><label class="c-label">Paid Amount</label><input id="paid_amount" type="number"
                                step="0.01" min="0"
                                value="{{ old('paid_amount', $mode === 'edit' ? '' : 0) }}"
                                class="c-in text-right font-mono">
                            <div class="c-err" data-err="paid_amount"></div>
                        </div>
                        <div><label class="c-label">Payment Account</label><select id="payment_account_id" class="c-sel">
                                <option value="">Select cash / bank / mobile bank account</option>
                                @foreach (($paymentAccounts ?? collect()) as $account)
                                    <option value="{{ $account->id }}" @selected((string) old('payment_account_id', $s->payment_account_id ?? '') === (string) $account->id)>
                                        {{ $account->name }}{{ $account->account_no ? ' · '.$account->account_no : '' }}{{ $account->provider ? ' · '.$account->provider : '' }}
                                    </option>
                                @endforeach
                            </select><div class="c-err" data-err="payment_account_id"></div></div>
                    </div>
                    <div class="mt-3"><label class="c-label">Payment Reference</label><input id="payment_reference"
                            class="c-in" value="{{ old('payment_reference', $s->payment_reference ?? '') }}"
                            placeholder="Txn/Card ref optional"></div>
                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <button type="button" id="btnFullPaid" class="c-btn">Full Paid</button>
                        <button type="button" id="btnCredit" class="c-btn">Credit/Due</button>
                    </div>
                </div>

                <div class="c-card p-5">
                    <div class="section-title">Final Action</div>
                    <div class="c-sub mb-3">Save booking and print the shipment slip.</div>
                    <button id="btnSave"
                        class="c-btn c-btn-p w-full">{{ $mode === 'edit' ? 'Update Shipment' : 'Save Shipment & Print' }}</button>
                </div>
            </aside>
        </div>
    </div>
</div>

@push('script')
    <script>
        (function() {
            const CSRF = document.querySelector('meta[name="csrf-token"]').content;
            const POINT_RATE = Number('{{ $pointRate ?? 100 }}');
            const routes = {
                customerSearch: '{{ route('store-panel.courier.shipments.customers.search') }}',
                serviceCharge: '{{ route('store-panel.courier.shipments.service_charge') }}',
                action: '{{ $actionUrl }}',
                index: '{{ route('store-panel.courier.shipments.index') }}'
            };
            const method = '{{ $method }}';
            const $ = id => document.getElementById(id);
            const money = n => '@storeCurrency()' + Number(n || 0).toFixed(2);
            const clean = s => String(s || '').replace(/[&<>"']/g, m => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            } [m]));
            let senderPointBalance = 0;
            let estimatedEarnedPoint = Number('{{ $s->point_earned ?? 0 }}');

            function toast(msg, type = 'success') {
                const div = document.createElement('div');
                div.className =
                    `px-4 py-3 border bg-white shadow text-sm font-bold ${type==='error'?'border-red-200 text-red-700':'border-green-200 text-green-700'}`;
                div.textContent = msg;
                $('toastContainer').appendChild(div);
                setTimeout(() => div.remove(), 3000);
            }

            function clearErrors() {
                document.querySelectorAll('[data-err]').forEach(e => {
                    e.style.display = 'none';
                    e.textContent = '';
                });
            }

            function showErrors(errors) {
                clearErrors();
                Object.keys(errors || {}).forEach(k => {
                    const e = document.querySelector(`[data-err="${k}"]`);
                    if (e) {
                        e.style.display = 'block';
                        e.textContent = errors[k][0];
                    }
                });
            }

            function chargeMode() {
                return $('charge_mode') ? ($('charge_mode').value || 'auto') : 'auto';
            }

            function setChargeMode(mode, shouldCalculate = true) {
                if (!$('charge_mode')) return;

                $('charge_mode').value = mode;

                if ($('chargeAutoMode')) $('chargeAutoMode').classList.toggle('is-active', mode === 'auto');
                if ($('chargeManualMode')) $('chargeManualMode').classList.toggle('is-active', mode === 'manual');
                if ($('autoRateBox')) $('autoRateBox').classList.toggle('hidden', mode !== 'auto');
                if ($('manualRateBox')) $('manualRateBox').classList.toggle('hidden', mode !== 'manual');

                if (!shouldCalculate) return;

                if (mode === 'auto') {
                    autoCalc();
                } else {
                    calcPayment();
                }
            }

            function totalCharge() {
                return Number($('delivery_charge').value || 0) + Number($('cod_charge').value || 0);
            }

            function maxPoints() {
                return Math.min(Math.floor(senderPointBalance), Math.floor(totalCharge() * POINT_RATE));
            }

            function calcPayment() {
                const total = totalCharge();
                const pts = $('usePoints').checked ? Math.min(Number($('point_redeemed').value || 0), maxPoints()) : 0;
                const pointDiscount = +(pts / POINT_RATE).toFixed(2);
                const payable = Math.max(0, total - pointDiscount);

                $('totalPreview').textContent = money(total);
                $('pointDiscountTxt').textContent = money(pointDiscount);
                $('payableTxt').textContent = money(payable);

                if ($('pointDiscountMini')) $('pointDiscountMini').textContent = money(pointDiscount);
                if ($('payableMini')) $('payableMini').textContent = money(payable);
                if ($('earnedPointMini')) $('earnedPointMini').textContent = Number(estimatedEarnedPoint || 0).toFixed(3);

                return {
                    total,
                    pts,
                    pointDiscount,
                    payable
                };
            }

            function setSender(c) {
                $('sender_user_id').value = c.id || '';
                $('sender_name').value = c.display_name || c.name || '';
                $('sender_phone').value = c.phone || '';
                $('sender_email').value = c.email || '';
                $('sender_address').value = c.address || '';
                $('sender_city').value = c.city || '';
                $('sender_area').value = c.area || '';
                $('senderSearch').value = c.display_name || c.name || '';
                senderPointBalance = Number(c.point_balance || 0);
                $('senderPointBalance').textContent = senderPointBalance.toFixed(3);
                $('senderPointValue').textContent = money(c.point_value || 0);
                $('senderResults').classList.remove('show');
                calcPayment();
            }
            let senderTimer;
            $('senderSearch').addEventListener('input', e => {
                clearTimeout(senderTimer);
                const q = e.target.value.trim();
                if (!q) {
                    $('senderResults').classList.remove('show');
                    return;
                }
                senderTimer = setTimeout(async () => {
                    const res = await fetch(routes.customerSearch + '?q=' + encodeURIComponent(q), {
                        headers: {
                            Accept: 'application/json'
                        }
                    }).then(r => r.json());
                    $('senderResults').innerHTML = '';
                    (res.items || []).forEach(c => {
                        const d = document.createElement('div');
                        d.className = 'drop-item';
                        d.innerHTML =
                            `<div class="font-black">${clean(c.display_name||c.name)}</div><div class="text-xs text-slate-500 font-bold">${clean(c.phone||'No phone')} • Points: ${Number(c.point_balance||0).toFixed(3)} • ${money(c.point_value||0)}</div>`;
                        d.onclick = () => setSender(c);
                        $('senderResults').appendChild(d);
                    });
                    $('senderResults').classList.toggle('show', !!(res.items || []).length);
                }, 250);
            });
            document.addEventListener('click', e => {
                if (!e.target.closest('#senderSearch') && !e.target.closest('#senderResults')) $(
                    'senderResults').classList.remove('show');
            });

            async function autoCalc() {
                if (chargeMode() !== 'auto') {
                    calcPayment();
                    return;
                }

                const qs = new URLSearchParams({
                    courier_service_id: $('courier_service_id').value,
                    weight: $('weight').value,
                    cod_amount: $('cod_amount').value
                });

                const res = await fetch(routes.serviceCharge + '?' + qs, {
                    headers: {
                        Accept: 'application/json'
                    }
                }).then(r => r.json());

                if (res.ok) {
                    $('delivery_charge').value = Number(res.delivery_charge || 0).toFixed(2);
                    $('cod_charge').value = Number(res.cod_charge || 0).toFixed(2);
                    estimatedEarnedPoint = Number(res.earned_point || 0);

                    if ($('rateFormula')) {
                        $('rateFormula').textContent = res.formula || 'Charge calculated from selected service.';
                    }

                    calcPayment();
                }
            }

            $('chargeAutoMode').onclick = () => setChargeMode('auto');
            $('chargeManualMode').onclick = () => setChargeMode('manual');

            ['courier_service_id', 'weight', 'cod_amount'].forEach(id => {
                $(id).addEventListener('change', () => {
                    if (chargeMode() === 'auto') {
                        autoCalc();
                    } else {
                        calcPayment();
                    }
                });

                $(id).addEventListener('input', () => {
                    if (chargeMode() === 'auto') {
                        autoCalc();
                    } else {
                        calcPayment();
                    }
                });
            });

            ['delivery_charge', 'cod_charge', 'point_redeemed'].forEach(id => {
                $(id).addEventListener('input', () => {
                    if (id === 'delivery_charge' || id === 'cod_charge') {
                        setChargeMode('manual', false);
                    }
                    calcPayment();
                });
            });

            $('btnCalc').onclick = () => setChargeMode('auto');

            $('usePoints').onchange = () => {
                const on = $('usePoints').checked;
                $('point_redeemed').disabled = !on;
                $('btnMaxPoints').disabled = !on;
                calcPayment();
            };
            $('btnMaxPoints').onclick = () => {
                $('point_redeemed').value = maxPoints();
                calcPayment();
            };
            $('btnFullPaid').onclick = () => {
                const p = calcPayment();
                $('paid_amount').value = p.payable.toFixed(2);
            };
            $('btnCredit').onclick = () => {
                $('paid_amount').value = '0';
                $('payment_type').value = 'credit';
            };

            function payload() {
                const p = calcPayment();
                return {
                    booking_date: $('booking_date').value,
                    sender_user_id: $('sender_user_id').value || null,
                    sender_name: $('sender_name').value,
                    sender_phone: $('sender_phone').value,
                    sender_email: $('sender_email').value,
                    sender_address: $('sender_address').value,
                    sender_city: $('sender_city').value,
                    sender_area: $('sender_area').value,
                    receiver_name: $('receiver_name').value,
                    receiver_phone: $('receiver_phone').value,
                    receiver_address: $('receiver_address').value,
                    receiver_city: $('receiver_city').value,
                    receiver_area: $('receiver_area').value,
                    pickup_branch_id: $('pickup_branch_id').value || null,
                    destination_branch_id: $('destination_branch_id').value || null,
                    courier_service_id: $('courier_service_id').value || null,
                    parcel_type: $('parcel_type').value,
                    parcel_description: $('parcel_description').value,
                    weight: $('weight').value,
                    quantity: $('quantity').value,
                    declared_value: $('declared_value').value,
                    cod_amount: $('cod_amount').value,
                    delivery_charge: $('delivery_charge').value,
                    cod_charge: $('cod_charge').value,
                    priority: $('priority').value,
                    payment_type: $('payment_type').value,
                    paid_amount: $('paid_amount').value,
                    payment_account_id: $('payment_account_id').value || null,
                    payment_reference: $('payment_reference').value,
                    point_redeemed: p.pts,
                    point_discount_amount: p.pointDiscount,
                    note: $('note').value,
                    _method: method === 'PUT' ? 'PUT' : undefined,
                };
            }
            async function save() {
                clearErrors();
                $('btnSave').disabled = true;
                $('btnSave').textContent = 'Saving...';
                try {
                    const res = await fetch(routes.action, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': CSRF,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(payload())
                    });
                    const data = await res.json();
                    if (!res.ok) throw data;
                    toast(data.message || 'Saved');
                    if (data.print_url) window.open(data.print_url, '_blank');
                    setTimeout(() => location.href = data.redirect_url || routes.index, 700);
                } catch (e) {
                    showErrors(e.errors || {});
                    toast(e.message || Object.values(e.errors || {})?.[0]?.[0] || 'Save failed', 'error');
                    $('btnSave').disabled = false;
                    $('btnSave').textContent =
                        '{{ $mode === 'edit' ? 'Update Shipment' : 'Save Shipment & Print' }}';
                }
            }
            $('btnSave').onclick = save;
            $('btnSaveTop').onclick = save;

            setChargeMode(chargeMode(), false);
            calcPayment();
        })();
    </script>
@endpush
