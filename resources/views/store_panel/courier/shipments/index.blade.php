@extends('store-panel::layouts.app')
@push('style')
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
            font-size: 28px;
            font-weight: 950;
            letter-spacing: -.04em;
            color: var(--c-text)
        }

        .c-sub {
            font-size: 12px;
            font-weight: 700;
            color: var(--c-muted)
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

        .c-in,
        .c-sel,
        .c-text {
            width: 100%;
            height: 40px;
            border: 1px solid #cbd5e1;
            border-radius: 13px;
            padding: 0 11px;
            font-weight: 750;
            font-size: 13px;
            outline: 0;
            background: #fff
        }

        .c-text {
            height: auto;
            min-height: 88px;
            padding: 10px 11px
        }

        .c-in:focus,
        .c-sel:focus,
        .c-text:focus {
            border-color: var(--c-p);
            box-shadow: 0 0 0 4px var(--c-soft)
        }

        .status {
            display: inline-flex;
            border-radius: 999px;
            padding: 5px 10px;
            font-size: 11px;
            font-weight: 950;
            border: 1px solid #e2e8f0
        }

        .st-green {
            background: #ecfdf5;
            color: #047857;
            border-color: #bbf7d0
        }

        .st-blue {
            background: #eff6ff;
            color: #1d4ed8;
            border-color: #bfdbfe
        }

        .st-warn {
            background: #fffbeb;
            color: #b45309;
            border-color: #fde68a
        }

        .st-red {
            background: #fef2f2;
            color: #b91c1c;
            border-color: #fecaca
        }

        .st-gray {
            background: #f8fafc;
            color: #475569;
            border-color: #e2e8f0
        }

        .modal {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, .52);
            z-index: 9999;
            display: none;
            padding: 20px
        }

        .modal.show {
            display: block
        }

        .modal-box {
            background: #fff;
            border-radius: 24px;
            max-width: 620px;
            margin: 50px auto;
            border: 1px solid #e2e8f0;
            box-shadow: 0 28px 90px rgba(15, 23, 42, .24);
            overflow: hidden
        }

        .action-menu {
            display: none;
            position: fixed;
            width: 208px;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 20px 50px rgba(15, 23, 42, .18);
            z-index: 10000;
            overflow: hidden;
            text-align: left
        }

        .action-menu.show {
            display: block
        }
    </style>
@endpush
@section('content')
    <div class="flex-1 overflow-auto bg-[#f4f7fb] p-4 lg:p-6">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>


        <div class="mx-auto max-w-[1700px] space-y-5">
            <div class="c-card p-5 flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
                <div>
                    <div class="c-title">Courier Shipments</div>
                    <div class="c-sub">International-style booking, tracking, sender points, inquiry, payment and shipment
                        status management.</div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('store-panel.courier.shipments.create') }}" class="c-btn c-btn-p">+ Book Shipment</a>
                    <a href="{{ route('store-panel.courier.branches.index') }}" class="c-btn">Branches</a>
                    <a href="{{ route('store-panel.courier.services.index') }}" class="c-btn">Services</a>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-6">
                @foreach ([['Total Charge', 'sumTotalCharge'], ['COD', 'sumCod'], ['Paid', 'sumPaid'], ['Due', 'sumDue'], ['Delivered', 'sumDelivered'], ['Active', 'sumActive']] as $card)
                    <div class="c-card p-4">
                        <div class="c-sub">{{ $card[0] }}</div>
                        <div class="font-mono text-2xl font-black mt-1" id="{{ $card[1] }}">0.00</div>
                    </div>
                @endforeach
            </div>

            <div class="c-card overflow-hidden">
                <div class="p-5 border-b border-slate-200">
                    <div class="grid gap-3 xl:grid-cols-6">
                        <div class="xl:col-span-2"><input id="searchInput" class="c-in"
                                placeholder="Search tracking, sender, receiver, phone..."></div>
                        <select id="statusFilter" class="c-sel">
                            <option value="">All Status</option>
                            @foreach ($statuses as $st)
                                <option value="{{ $st }}">{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                            @endforeach
                        </select>
                        <select id="paymentFilter" class="c-sel">
                            <option value="">All Payment</option>
                            <option value="unpaid">Unpaid</option>
                            <option value="partial">Partial</option>
                            <option value="paid">Paid</option>
                        </select>
                        <select id="branchFilter" class="c-sel">
                            <option value="">All Branch</option>
                            @foreach ($branches as $b)
                                <option value="{{ $b->id }}">{{ $b->name }}</option>
                            @endforeach
                        </select>
                        <select id="serviceFilter" class="c-sel">
                            <option value="">All Service</option>
                            @foreach ($services as $svc)
                                <option value="{{ $svc->id }}">{{ $svc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="p-5 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-slate-600 uppercase text-xs tracking-wide">
                            <tr>
                                <th class="px-4 py-3 text-center">SL</th>
                                <th class="px-4 py-3 text-left">Tracking</th>
                                <th class="px-4 py-3 text-left">Sender</th>
                                <th class="px-4 py-3 text-left">Receiver</th>
                                <th class="px-4 py-3 text-left">Route</th>
                                <th class="px-4 py-3 text-left">Status</th>
                                <th class="px-4 py-3 text-right">Charge</th>
                                <th class="px-4 py-3 text-right">Due</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="tbody" class="divide-y divide-slate-100"></tbody>
                    </table>
                    <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="c-sub" id="totalText">Loading...</div>
                        <div id="paginationWrap"></div>
                    </div>
                </div>
            </div>
        </div>

        <div id="payModal" class="modal">
            <div class="modal-box">
                <div class="p-5 border-b flex justify-between items-start gap-3">
                    <div>
                        <div class="text-xl font-black">Payment</div>
                        <div class="c-sub" id="payTracking">-</div>
                    </div><button class="c-btn" onclick="payModal.classList.remove('show')">✕</button>
                </div>
                <div class="p-5 space-y-3">
                    <input type="hidden" id="payShipmentId">
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="c-sub">Due</label><input id="payDue" class="c-in text-right font-mono"
                                readonly></div>
                        <div><label class="c-sub">Sender Points</label><input id="payPoints"
                                class="c-in text-right font-mono" readonly></div>
                    </div>
                    <label class="flex items-center gap-2 font-black text-[#107980]"><input type="checkbox"
                            id="payUsePoints"> Use sender point wallet</label>
                    <div class="grid grid-cols-12 gap-2"><input id="payRedeemPoints"
                            class="c-in col-span-8 text-right font-mono" type="number" min="0" step="1"
                            value="0" disabled><button id="payMaxPoints" class="c-btn col-span-4" disabled>Max</button>
                    </div>
                    <div class="rounded-2xl bg-slate-50 border p-3 text-sm font-bold space-y-1">
                        <div class="flex justify-between"><span>Point Discount</span><span
                                id="payPointDiscount">@storeCurrency()0.00</span></div>
                        <div class="flex justify-between"><span>Payable</span><span id="payPayable">@storeCurrency()0.00</span></div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="c-sub">Paid Amount</label><input id="payPaid"
                                class="c-in text-right font-mono" type="number" min="0" step="0.01"></div>
                        <div><label class="c-sub">Payment Account</label><select id="payAccount" class="c-sel">
                                <option value="">Select cash / bank / mobile bank account</option>
                                @foreach (($paymentAccounts ?? collect()) as $account)
                                    <option value="{{ $account->id }}">{{ $account->name }}{{ $account->account_no ? ' · '.$account->account_no : '' }}{{ $account->provider ? ' · '.$account->provider : '' }}</option>
                                @endforeach
                            </select></div>
                    </div>
                    <div><label class="c-sub">Reference</label><input id="payRef" class="c-in"
                            placeholder="Txn/card reference optional"></div>
                    <button id="payConfirm" class="c-btn c-btn-p w-full">Confirm Payment & Print</button>
                </div>
            </div>
        </div>

        <div id="statusModal" class="modal">
            <div class="modal-box">
                <div class="p-5 border-b flex justify-between">
                    <div>
                        <div class="text-xl font-black">Change Status</div>
                        <div class="c-sub" id="statusTracking">-</div>
                    </div><button class="c-btn" onclick="statusModal.classList.remove('show')">✕</button>
                </div>
                <div class="p-5 space-y-3">
                    <input type="hidden" id="statusShipmentId">
                    <select id="statusValue" class="c-sel">
                        @foreach ($statuses as $st)
                            <option value="{{ $st }}">{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                        @endforeach
                    </select>
                    <input id="statusLocation" class="c-in" placeholder="Current location">
                    <textarea id="statusNote" class="c-text" placeholder="Tracking/status note"></textarea>
                    <button id="statusConfirm" class="c-btn c-btn-p w-full">Update Status</button>
                </div>
            </div>
        </div>

        <div id="inquiryModal" class="modal">
            <div class="modal-box">
                <div class="p-5 border-b flex justify-between">
                    <div>
                        <div class="text-xl font-black">Inquiry / Complaint</div>
                        <div class="c-sub" id="inqTracking">-</div>
                    </div><button class="c-btn" onclick="inquiryModal.classList.remove('show')">✕</button>
                </div>
                <div class="p-5 space-y-3">
                    <input type="hidden" id="inqShipmentId">
                    <div class="grid grid-cols-2 gap-3"><input id="inqName" class="c-in"
                            placeholder="Customer name"><input id="inqPhone" class="c-in"
                            placeholder="Customer phone"></div>
                    <input id="inqSubject" class="c-in" placeholder="Inquiry subject">
                    <textarea id="inqMessage" class="c-text" placeholder="Inquiry details"></textarea>
                    <button id="inqConfirm" class="c-btn c-btn-p w-full">Save Inquiry</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script>
        (function() {
            const CSRF = document.querySelector('meta[name="csrf-token"]').content,
                POINT_RATE = Number('{{ $pointRate ?? 100 }}');
            let page = 1,
                q = '',
                status = '',
                payment_status = '',
                branch_id = '',
                service_id = '',
                req = null,
                payOrder = null;
            const money = n => '@storeCurrency()' + Number(n || 0).toFixed(2);

            function toast(msg, type = 'success') {
                const d = document.createElement('div');
                d.className =
                    `px-4 py-3 border bg-white shadow text-sm font-bold ${type==='error'?'border-red-200 text-red-700':'border-green-200 text-green-700'}`;
                d.textContent = msg;
                toastContainer.appendChild(d);
                setTimeout(() => d.remove(), 2800)
            }

            function setSummary(s) {
                sumTotalCharge.textContent = Number(s?.total_charge || 0).toFixed(2);
                sumCod.textContent = Number(s?.cod_amount || 0).toFixed(2);
                sumPaid.textContent = Number(s?.paid_amount || 0).toFixed(2);
                sumDue.textContent = Number(s?.due_amount || 0).toFixed(2);
                sumDelivered.textContent = s?.delivered || 0;
                sumActive.textContent = s?.active || 0
            }

            function load(p = 1) {
                page = p;
                if (req) req.abort();
                tbody.innerHTML =
                    '<tr><td colspan="9" class="px-4 py-8 text-center text-slate-500 font-bold">Loading...</td></tr>';
                const qs = new URLSearchParams({
                    page,
                    q,
                    status,
                    payment_status,
                    branch_id,
                    service_id
                });
                req = fetch('{{ route('store-panel.courier.shipments.fetch') }}?' + qs, {
                    headers: {
                        Accept: 'application/json'
                    }
                }).then(r => r.json()).then(res => {
                    tbody.innerHTML = res.rows_html;
                    paginationWrap.innerHTML = res.pagination_html;
                    totalText.textContent = res.total + ' total';
                    setSummary(res.summary)
                }).catch(err => {
                    if (err.name !== 'AbortError') toast('Failed to load shipments', 'error')
                })
            }
            let timer;
            searchInput.oninput = e => {
                clearTimeout(timer);
                timer = setTimeout(() => {
                    q = e.target.value.trim();
                    load(1)
                }, 250)
            };
            statusFilter.onchange = e => {
                status = e.target.value;
                load(1)
            };
            paymentFilter.onchange = e => {
                payment_status = e.target.value;
                load(1)
            };
            branchFilter.onchange = e => {
                branch_id = e.target.value;
                load(1)
            };
            serviceFilter.onchange = e => {
                service_id = e.target.value;
                load(1)
            };
            function closeActionMenus() {
                document.querySelectorAll('[data-action-menu].show').forEach(menu => {
                    menu.classList.remove('show');
                    menu.style.top = '';
                    menu.style.left = '';
                });
            }

            function openActionMenu(btn) {
                const wrap = btn.closest('[data-action-wrap]');
                const menu = wrap?.querySelector('[data-action-menu]');
                if (!menu) return;

                const alreadyOpen = menu.classList.contains('show');
                closeActionMenus();
                if (alreadyOpen) return;

                menu.classList.add('show');

                const rect = btn.getBoundingClientRect();
                const menuWidth = menu.offsetWidth || 208;
                const left = Math.max(8, Math.min(rect.right - menuWidth, window.innerWidth - menuWidth - 8));
                const top = rect.bottom + 6;

                menu.style.left = left + 'px';
                menu.style.top = top + 'px';
            }

            document.addEventListener('click', e => {
                let actionToggle = e.target.closest('[data-action-toggle]');
                if (actionToggle) {
                    e.preventDefault();
                    e.stopPropagation();
                    openActionMenu(actionToggle);
                    return;
                }

                if (!e.target.closest('[data-action-menu]')) {
                    closeActionMenus();
                }

                let pg = e.target.closest('[data-page]');
                if (pg) {
                    e.preventDefault();
                    closeActionMenus();
                    load(Number(pg.dataset.page));
                }

                let del = e.target.closest('[data-delete]');
                if (del && confirm('Delete ' + del.dataset.tracking + '?')) fetch(
                    '{{ url('/store-erp/courier/shipments') }}/' + del.dataset.delete, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': CSRF,
                            'Accept': 'application/json'
                        }
                    }).then(r => r.json()).then(x => {
                    closeActionMenus();
                    toast(x.message || 'Deleted');
                    load(page)
                });

                let pay = e.target.closest('[data-pay]');
                if (pay) {
                    closeActionMenus();
                    openPay(pay.dataset.pay);
                }

                let st = e.target.closest('[data-status]');
                if (st) {
                    closeActionMenus();
                    statusShipmentId.value = st.dataset.status;
                    statusTracking.textContent = st.dataset.tracking;
                    statusValue.value = st.dataset.current;
                    statusModal.classList.add('show')
                }

                let iq = e.target.closest('[data-inquiry]');
                if (iq) {
                    closeActionMenus();
                    inqShipmentId.value = iq.dataset.inquiry;
                    inqTracking.textContent = iq.dataset.tracking;
                    inquiryModal.classList.add('show')
                }
            });

            window.addEventListener('resize', closeActionMenus);
            window.addEventListener('scroll', closeActionMenus, true);
            async function openPay(id) {
                const res = await fetch('{{ url('/store-erp/courier/shipments') }}/' + id, {
                    headers: {
                        Accept: 'application/json'
                    }
                }).then(r => r.json());
                if (!res.ok) return toast('Shipment not found', 'error');
                payOrder = res.shipment;
                payShipmentId.value = payOrder.id;
                payTracking.textContent = payOrder.tracking_no;
                payDue.value = Number(payOrder.due_amount || 0).toFixed(2);
                payPoints.value = Number(payOrder.point_balance || 0).toFixed(3);
                payUsePoints.checked = false;
                payRedeemPoints.value = 0;
                payRedeemPoints.disabled = true;
                payMaxPoints.disabled = true;
                payPaid.value = Number(payOrder.due_amount || 0).toFixed(2);
                payCalc();
                payModal.classList.add('show')
            }

            function payCalc() {
                let due = Number(payDue.value || 0),
                    bal = Number(payOrder?.point_balance || 0),
                    pts = payUsePoints.checked ? Math.min(Number(payRedeemPoints.value || 0), bal, Math.floor(due *
                        POINT_RATE)) : 0,
                    disc = pts / POINT_RATE,
                    payable = Math.max(0, due - disc);
                payPointDiscount.textContent = money(disc);
                payPayable.textContent = money(payable);
                return {
                    pts,
                    disc,
                    payable
                }
            }
            payUsePoints.onchange = () => {
                payRedeemPoints.disabled = !payUsePoints.checked;
                payMaxPoints.disabled = !payUsePoints.checked;
                payCalc()
            };
            payRedeemPoints.oninput = payCalc;
            payMaxPoints.onclick = () => {
                payRedeemPoints.value = Math.min(Number(payOrder?.point_balance || 0), Math.floor(Number(payDue
                    .value || 0) * POINT_RATE));
                payCalc()
            };
            payConfirm.onclick = () => {
                let p = payCalc();
                fetch('{{ url('/store-erp/courier/shipments') }}/' + payShipmentId.value + '/payment', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        paid_amount: payPaid.value,
                        payment_account_id: payAccount.value || null,
                        payment_reference: payRef.value,
                        point_redeemed: p.pts,
                        point_discount_amount: p.disc
                    })
                }).then(r => r.json()).then(x => {
                    if (!x.ok) return toast(x.message || 'Payment failed', 'error');
                    if (x.print_url) window.open(x.print_url, '_blank');
                    payModal.classList.remove('show');
                    toast(x.message || 'Payment updated');
                    load(page)
                })
            };
            statusConfirm.onclick = () => {
                fetch('{{ url('/store-erp/courier/shipments') }}/' + statusShipmentId.value + '/status', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        status: statusValue.value,
                        location: statusLocation.value,
                        note: statusNote.value
                    })
                }).then(r => r.json()).then(x => {
                    if (!x.ok) return toast(x.message || 'Status failed', 'error');
                    statusModal.classList.remove('show');
                    toast(x.message || 'Status updated');
                    load(page)
                })
            };
            inqConfirm.onclick = () => {
                fetch('{{ url('/store-erp/courier/shipments') }}/' + inqShipmentId.value + '/inquiry', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        customer_name: inqName.value,
                        customer_phone: inqPhone.value,
                        subject: inqSubject.value,
                        message: inqMessage.value
                    })
                }).then(r => r.json()).then(x => {
                    if (!x.ok) return toast(x.message || 'Inquiry failed', 'error');
                    inquiryModal.classList.remove('show');
                    toast(x.message || 'Inquiry saved');
                    load(page)
                })
            };
            load();
        })();
    </script>
@endpush
