<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Ongoing Orders</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --p: #00645f;
            --pd: #004e4a;
            --bg: #f4f7fb;
            --line: #e2e8f0;
            --text: #0f172a;
            --muted: #64748b
        }

        * {
            box-sizing: border-box
        }

        body {
            margin: 0;
            background: var(--bg);
            font-family: Inter, system-ui, Arial;
            color: var(--text);
            font-size: 14px
        }

        .r-wrap {
            min-height: 100vh;
            padding: 14px
        }

        .r-card {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 18px;
            box-shadow: 0 10px 28px rgba(15, 23, 42, .06)
        }

        .r-btn {
            height: 40px;
            border-radius: 12px;
            border: 1px solid var(--line);
            background: #fff;
            padding: 0 14px;
            font-weight: 900;
            font-size: 13px
        }

        .r-btn:hover {
            background: #f8fafc
        }

        .r-btn-p {
            background: var(--p);
            border-color: var(--p);
            color: #fff
        }

        .r-btn-p:hover {
            background: var(--pd);
            color: #fff
        }

        .r-btn-d {
            background: #fff1f2;
            color: #be123c;
            border-color: #fecdd3
        }

        .r-in {
            height: 40px;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 0 12px;
            width: 100%;
            outline: 0;
            font-weight: 700
        }

        .r-in:focus {
            border-color: var(--p);
            box-shadow: 0 0 0 3px rgba(0, 100, 95, .1)
        }

        .r-topnav {
            display: flex;
            gap: 10px;
            margin-bottom: 14px;
            flex-wrap: wrap
        }

        .r-topnav a {
            text-decoration: none;
            color: #334155;
            border: 1px solid var(--line);
            background: #fff;
            border-radius: 14px;
            padding: 11px 16px;
            font-weight: 900
        }

        .r-topnav a.active {
            background: var(--p);
            border-color: var(--p);
            color: #fff
        }

        .r-title {
            font-size: 24px;
            font-weight: 900;
            letter-spacing: -.03em
        }

        .r-sub {
            font-size: 12px;
            color: var(--muted);
            font-weight: 700
        }

        .grid-pos {
            display: grid;
            grid-template-columns: 300px minmax(0, 1fr)430px;
            gap: 14px
        }

        .food-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
            gap: 12px
        }

        .food {
            border: 1px solid var(--line);
            border-radius: 16px;
            background: #fff;
            overflow: hidden
        }

        .food-img {
            height: 88px;
            background: linear-gradient(135deg, #fde68a, #fecaca, #dbeafe);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden
        }

        .food-img img {
            width: 100%;
            height: 100%;
            object-fit: cover
        }

        .table-pill,
        .cat-pill {
            border: 1px solid var(--line);
            background: #fff;
            border-radius: 12px;
            padding: 9px 12px;
            font-size: 12px;
            font-weight: 900
        }

        .cat-pill.active,
        .table-pill.active {
            background: rgba(0, 100, 95, .1);
            color: var(--p);
            border-color: rgba(0, 100, 95, .25)
        }

        .order-row {
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 10px;
            background: #fff
        }

        .qty {
            display: grid;
            grid-template-columns: 30px 50px 30px;
            border: 1px solid var(--line);
            border-radius: 10px;
            overflow: hidden
        }

        .qty button {
            border: 0;
            font-weight: 900;
            background: #f8fafc
        }

        .qty input {
            border: 0;
            text-align: center;
            font-weight: 900;
            outline: 0
        }

        .money {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px
        }

        .grand {
            background: #0f172a;
            color: #fff;
            border-radius: 14px;
            padding: 12px;
            display: flex;
            justify-content: space-between;
            font-weight: 900;
            font-size: 18px
        }

        .badge {
            display: inline-flex;
            border: 1px solid var(--line);
            border-radius: 999px;
            padding: 5px 10px;
            font-size: 11px;
            font-weight: 900
        }

        .b-red {
            background: #fef2f2;
            color: #b91c1c;
            border-color: #fecaca
        }

        .b-green {
            background: #ecfdf5;
            color: #047857;
            border-color: #bbf7d0
        }

        .b-warn {
            background: #fffbeb;
            color: #b45309;
            border-color: #fde68a
        }

        .b-blue {
            background: #eff6ff;
            color: #1d4ed8;
            border-color: #bfdbfe
        }

        .modal {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, .45);
            display: none;
            z-index: 9999
        }

        .modal.show {
            display: block
        }

        .modal-box {
            background: #fff;
            border-radius: 20px;
            border: 1px solid var(--line);
            width: min(620px, 94vw);
            margin: 50px auto;
            padding: 18px;
            box-shadow: 0 30px 80px rgba(0, 0, 0, .25)
        }

        .dd {
            position: absolute;
            z-index: 3000;
            left: 0;
            right: 0;
            top: 42px;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 14px;
            box-shadow: 0 20px 50px rgba(15, 23, 42, .12);
            max-height: 260px;
            overflow: auto;
            display: none
        }

        .dd.show {
            display: block
        }

        .dd-item {
            padding: 9px 12px;
            border-bottom: 1px solid #f1f5f9;
            cursor: pointer
        }

        .dd-item:hover {
            background: rgba(0, 100, 95, .08)
        }

        .point-box {
            border: 1px solid rgba(0, 100, 95, .22);
            background: rgba(0, 100, 95, .06);
            border-radius: 14px;
            padding: 10px
        }

        .toast {
            position: fixed;
            right: 18px;
            top: 18px;
            z-index: 99999;
            background: var(--p);
            color: #fff;
            padding: 12px 14px;
            border-radius: 14px;
            font-weight: 900;
            box-shadow: 0 18px 40px rgba(15, 23, 42, .18)
        }

        @media(max-width:1200px) {
            .grid-pos {
                grid-template-columns: 1fr
            }

            .sticky {
                position: static !important
            }
        }
    </style>
</head>

<body>
    <div class="r-wrap">@include('store-panel::restaurant_pos.nav')
        <div class="r-card p-4 mb-4 flex flex-col md:flex-row justify-between gap-3">
            <div>
                <div class="r-title">Ongoing Orders</div>
                <div class="r-sub">Running dine-in, takeaway and delivery cards</div>
            </div><input id="search" class="r-in max-w-md" placeholder="Search order/customer">
        </div>
        <div id="cards" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4"></div>
    </div>
    <div id="payModal" class="modal">
        <div class="modal-box">
            <div class="flex justify-between items-center mb-3">
                <div>
                    <div class="r-title">Payment</div>
                    <div class="r-sub">Complete order payment using account and optional points</div>
                </div><button class="r-btn" onclick="payModal.classList.remove('show')">✕</button>
            </div><input type="hidden" id="payOrderId">
            <div id="payCustomerBox" class="point-box mb-2">
                <div class="font-black" id="payCustomerName">Walk-in Customer</div>
                <div class="r-sub" id="payCustomerMeta">No user selected</div>
            </div>
            <div class="grid grid-cols-2 gap-2 mb-2">
                <div><label class="r-sub">Due Amount</label><input id="payDue" class="r-in" readonly></div>
                <div><label class="r-sub">Available Points</label><input id="payPointBalance" class="r-in" readonly>
                </div>
            </div>
            <div class="point-box mb-2"><label class="inline-flex items-center gap-2 font-black text-[var(--p)]"><input
                        type="checkbox" id="usePoints"> Use point wallet</label>
                <div class="grid grid-cols-12 gap-2 mt-2">
                    <div class="col-span-8"><input id="redeemPoints" class="r-in" type="number" min="0"
                            step="1" value="0" disabled></div>
                    <div class="col-span-4"><button id="maxPoints" class="r-btn w-full" disabled>Max</button></div>
                </div>
                <div class="r-sub mt-1">Point discount: <b id="pointDiscountTxt">@storeCurrency()0.00</b> • Payable: <b
                        id="payableTxt">@storeCurrency()0.00</b></div>
            </div><label class="r-sub">Paid Amount</label><input id="paid_amount" class="r-in mb-2" type="number"
                min="0" step="0.01"><label class="r-sub">Account</label><select id="account_id"
                class="r-in mb-2">
                <option value="">Select account</option>
                @foreach ($accounts as $a)
                    <option value="{{ $a->id }}">
                        {{ $a->name }}{{ $a->account_no ? ' — ' . $a->account_no : '' }}</option>
                @endforeach
            </select>
            <label class="r-sub">Payment Method</label><select id="payment_method" class="r-in mb-2">
                @foreach ($methods as $m)
                    <option value="{{ $m->name }}">{{ $m->name }}</option>
                @endforeach
            </select><label class="r-sub">Reference</label><input id="payment_reference" class="r-in mb-4"
                placeholder="Txn/Card ref optional"><button id="confirmPay" class="r-btn r-btn-p w-full">Confirm Payment
                & Print Slip</button>
        </div>
    </div>
    <script>
        const CSRF = document.querySelector('meta[name="csrf-token"]').content,
            POINT_RATE = {{ $pointRate ?? 100 }};
        let payOrder = null;

        function money(n) {
            return Number(n || 0).toFixed(2)
        }

        function taka(n) {
            return '@storeCurrency()' + money(n)
        }

        function toast(m) {
            let d = document.createElement('div');
            d.className = 'toast';
            d.innerText = m;
            document.body.appendChild(d);
            setTimeout(() => d.remove(), 2500)
        }

        function load() {
            fetch("{{ route('store-panel.restaurant.pos.ongoing.orders') }}?q=" + encodeURIComponent(search.value)).then(r => r.json())
                .then(res => cards.innerHTML = res.html)
        }
        let t;
        search.oninput = () => {
            clearTimeout(t);
            t = setTimeout(load, 200)
        };
        document.addEventListener('click', e => {
            let pay = e.target.closest('[data-pay-order]');
            if (pay) {
                fetch("{{ url('/store-erp/restaurant-pos/orders') }}/" + pay.dataset.payOrder).then(r => r.json()).then(
                res => {
                    if (res.ok) openPayment(res.order)
                })
            }
            let del = e.target.closest('[data-delete-order]');
            if (del && confirm('Cancel this order?')) fetch("{{ url('/store-erp/restaurant-pos/orders') }}/" + del.dataset
                .deleteOrder, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': CSRF,
                        'Accept': 'application/json'
                    }
                }).then(r => r.json()).then(load);
            let edit = e.target.closest('[data-edit-order]');
            if (edit) location.href = "{{ route('store-panel.restaurant.pos.order') }}?edit=" + edit.dataset.editOrder
        });

        function pointCalc() {
            let due = Number(payDue.value || 0),
                bal = payOrder?.customer?.point_balance || 0;
            let use = usePoints.checked ? Math.min(Number(redeemPoints.value || 0), bal, Math.floor(due * POINT_RATE)) : 0;
            let disc = use / POINT_RATE,
                payable = Math.max(0, due - disc);
            pointDiscountTxt.innerText = taka(disc);
            payableTxt.innerText = taka(payable);
            if (document.activeElement !== paid_amount) paid_amount.value = payable.toFixed(2);
            return {
                points: use,
                discount: disc,
                payable
            }
        }

        function openPayment(order) {
            payOrder = order;
            payOrderId.value = order.id;
            payDue.value = money(order.due_amount);
            payCustomerName.innerText = order.customer ? order.customer.display_name : 'Walk-in Customer';
            payCustomerMeta.innerText = order.customer ? ([order.customer.phone, order.customer.email].filter(Boolean).join(
                ' • ') || 'No contact') : 'No user selected';
            payPointBalance.value = order.customer ? Number(order.customer.point_balance || 0).toFixed(3) : '0';
            usePoints.checked = false;
            redeemPoints.value = 0;
            redeemPoints.disabled = true;
            maxPoints.disabled = true;
            paid_amount.value = money(order.due_amount);
            payment_reference.value = '';
            pointCalc();
            payModal.classList.add('show')
        }
        usePoints.onchange = () => {
            redeemPoints.disabled = !usePoints.checked;
            maxPoints.disabled = !usePoints.checked;
            pointCalc()
        };
        redeemPoints.oninput = pointCalc;
        maxPoints.onclick = () => {
            let due = Number(payDue.value || 0),
                bal = payOrder?.customer?.point_balance || 0;
            redeemPoints.value = Math.min(bal, Math.floor(due * POINT_RATE));
            pointCalc()
        };
        confirmPay.onclick = () => {
            let p = pointCalc();
            fetch("{{ url('/store-erp/restaurant-pos/orders') }}/" + payOrderId.value + "/pay", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    paid_amount: paid_amount.value,
                    account_id: account_id.value || null,
                    payment_method: payment_method.value,
                    payment_reference: payment_reference.value,
                    point_redeemed: p.points,
                    point_discount_amount: p.discount
                })
            }).then(r => r.json()).then(res => {
                if (!res.ok) {
                    toast(res.message || Object.values(res.errors || {})?.[0]?.[0] || 'Payment failed');
                    return
                }
                if (res.print_url) window.open(res.print_url, '_blank');
                payModal.classList.remove('show');
                load()
            })
        };
        load();
        setInterval(load, 30000);
    </script>
</body>
</html>
