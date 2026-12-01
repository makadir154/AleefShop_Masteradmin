<?php $__env->startSection('content'); ?>
    <div class="flex-1 overflow-auto bg-slate-50 p-4 lg:p-6">
        <?php echo $__env->make('store-panel::ecommerce.partials.toast', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        <style>
            .e-card {
                background: #fff;
                border: 1px solid #e5e7eb;
                border-radius: 14px;
                box-shadow: 0 10px 25px rgba(15, 23, 42, .04)
            }

            .e-btn {
                min-height: 34px;
                border-radius: 9px;
                padding: 0 11px;
                font-size: 12px;
                font-weight: 800;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 6px;
                border: 1px solid #d1d5db;
                background: #fff;
                color: #111827;
                white-space: nowrap
            }

            .e-btn:hover {
                background: #f9fafb
            }

            .e-btn-p {
                background: #111827;
                border-color: #111827;
                color: #fff
            }

            .e-btn-p:hover {
                background: #030712;
                color: #fff
            }

            .e-in {
                width: 100%;
                min-height: 34px;
                border: 1px solid #d1d5db;
                border-radius: 9px;
                padding: 0 10px;
                font-size: 12px;
                font-weight: 700;
                outline: none;
                background: #fff;
                color: #111827
            }

            .e-in:focus {
                border-color: #111827;
                box-shadow: 0 0 0 3px rgba(17, 24, 39, .08)
            }

            .e-label {
                display: block;
                margin-bottom: 4px;
                font-size: 11px;
                font-weight: 900;
                text-transform: uppercase;
                color: #6b7280;
                letter-spacing: .03em
            }

            .e-modal {
                position: fixed;
                inset: 0;
                background: rgba(15, 23, 42, .45);
                display: none;
                z-index: 9999;
                padding: 18px
            }

            .e-modal.show {
                display: flex;
                align-items: flex-start;
                justify-content: center
            }

            .e-modal-box {
                background: #fff;
                border-radius: 14px;
                border: 1px solid #e5e7eb;
                width: min(520px, 96vw);
                margin-top: 45px;
                padding: 16px;
                box-shadow: 0 24px 70px rgba(15, 23, 42, .22)
            }

            .e-badge {
                display: inline-flex;
                align-items: center;
                border: 1px solid #e5e7eb;
                border-radius: 999px;
                background: #f9fafb;
                padding: 3px 8px;
                font-size: 11px;
                font-weight: 900;
                color: #374151
            }

            .pagination {
                display: flex;
                gap: 4px;
                flex-wrap: wrap
            }

            .pagination a,
            .pagination span {
                min-width: 30px;
                height: 30px;
                border: 1px solid #e5e7eb;
                border-radius: 8px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 12px;
                font-weight: 800;
                background: #fff
            }

            .pagination .active span,
            .pagination span[aria-current="page"] {
                background: #111827;
                color: #fff;
                border-color: #111827
            }
        </style>

        <div class="mx-auto max-w-[1500px] space-y-4">
            <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                <div>
                    <h1 class="text-xl font-black tracking-tight text-slate-950">Delivery Assignment</h1>
                    <p class="text-xs font-semibold text-slate-500">Assign delivery men, tracking number and delivery status
                        to e-commerce orders.</p>
                </div>
                <div class="flex gap-2">
                    <a href="<?php echo e(route('store-panel.ecommerce.orders.index')); ?>" class="e-btn">← Orders</a>
                    <button type="button" id="btnReload" class="e-btn e-btn-p">Reload</button>
                </div>
            </div>

            <div class="grid gap-3 md:grid-cols-4">
                <div class="e-card p-4">
                    <div class="text-[11px] font-black uppercase text-slate-500">Total Orders</div>
                    <div id="cardTotal" class="mt-1 text-2xl font-black text-slate-950">0</div>
                </div>
                <div class="e-card p-4">
                    <div class="text-[11px] font-black uppercase text-slate-500">Filtered Status</div>
                    <div id="cardStatus" class="mt-1 text-base font-black text-slate-950">All</div>
                </div>
                <div class="e-card p-4">
                    <div class="text-[11px] font-black uppercase text-slate-500">Delivery Men</div>
                    <div class="mt-1 text-2xl font-black text-slate-950"><?php echo e($deliveryMen->count()); ?></div>
                </div>
                <div class="e-card p-4">
                    <div class="text-[11px] font-black uppercase text-slate-500">Module</div>
                    <div class="mt-1 text-base font-black text-slate-950">Ready</div>
                </div>
            </div>

            <div class="e-card overflow-hidden">
                <div
                    class="flex flex-col gap-3 border-b border-slate-200 p-4 md:flex-row md:items-center md:justify-between">
                    <div>
                        <div class="text-sm font-black text-slate-950">Orders for Assignment</div>
                        <div class="text-xs font-semibold text-slate-500">Use Assign button to set rider and update shipment
                            status.</div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <select id="deliveryStatus" class="e-in w-44">
                            <option value="">All Status</option>
                            <option value="pending">Pending</option>
                            <option value="ready">Ready</option>
                            <option value="out_for_delivery">Out for Delivery</option>
                            <option value="delivered">Delivered</option>
                            <option value="failed">Failed</option>
                            <option value="returned">Returned</option>
                        </select>
                        <input id="search" class="e-in w-72" placeholder="Search order/customer/phone/tracking">
                    </div>
                </div>

                <div class="overflow-x-auto p-4">
                    <table class="w-full text-xs">
                        <thead class="bg-slate-100 text-slate-600">
                            <tr>
                                <th class="p-2 text-left font-black">SL</th>
                                <th class="p-2 text-left font-black">Order</th>
                                <th class="p-2 text-left font-black">Customer</th>
                                <th class="p-2 text-right font-black">Amount</th>
                                <th class="p-2 text-center font-black">Delivery</th>
                                <th class="p-2 text-left font-black">Assigned</th>
                                <th class="p-2 text-left font-black">Tracking</th>
                                <th class="p-2 text-right font-black">Action</th>
                            </tr>
                        </thead>
                        <tbody id="tbody"></tbody>
                    </table>
                    <div class="mt-4 flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                        <div id="totalText" class="text-xs font-bold text-slate-500"></div>
                        <div id="paginationWrap"></div>
                    </div>
                </div>
            </div>
        </div>

        <div id="assignModal" class="e-modal">
            <div class="e-modal-box">
                <div class="mb-4 flex items-start justify-between gap-3 border-b pb-3">
                    <div>
                        <div class="text-lg font-black text-slate-950">Assign Delivery</div>
                        <div class="text-xs font-bold text-slate-500" id="assignOrderText">Order</div>
                    </div>
                    <button type="button" id="btnCloseModal" class="e-btn">✕</button>
                </div>

                <input type="hidden" id="assignOrderId">

                <div class="grid gap-3 md:grid-cols-2">
                    <div>
                        <label class="e-label">Delivery Man</label>
                        <select id="delivery_man_id" class="e-in">
                            <option value="">Select delivery man</option>
                            <?php $__currentLoopData = $deliveryMen; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dm): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($dm->id); ?>">
                                    <?php echo e(trim(($dm->f_name ?? '') . ' ' . ($dm->l_name ?? '')) ?: 'Delivery Man #' . $dm->id); ?>

                                    — <?php echo e($dm->phone); ?>

                                </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div>
                        <label class="e-label">Delivery Status</label>
                        <select id="assign_delivery_status" class="e-in">
                            <option value="pending">Pending</option>
                            <option value="ready">Ready</option>
                            <option value="out_for_delivery">Out for Delivery</option>
                            <option value="delivered">Delivered</option>
                            <option value="failed">Failed</option>
                            <option value="returned">Returned</option>
                        </select>
                    </div>
                </div>

                <div class="mt-3">
                    <label class="e-label">Tracking No</label>
                    <input id="tracking_no" class="e-in" placeholder="Optional. Auto generated if empty.">
                </div>

                <div class="mt-3 grid gap-3 md:grid-cols-2">
                    <div>
                        <label class="e-label">COD Collection Account</label>
                        <select id="assign_cod_account_id" class="e-in"><option value="">Only required when Delivered has due</option><?php $__currentLoopData = $paymentAccounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($a->id); ?>"><?php echo e($a->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                    </div>
                    <div>
                        <label class="e-label">Refund From Account</label>
                        <select id="assign_refund_account_id" class="e-in"><option value="">Original payment account / select if needed</option><?php $__currentLoopData = $paymentAccounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($a->id); ?>"><?php echo e($a->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                    </div>
                </div>

                <div class="mt-3">
                    <label class="e-label">Reason</label>
                    <input id="assign_reason" class="e-in" placeholder="Required for Failed / Returned">
                </div>
                <div class="mt-3">
                    <label class="e-label">Refund Reference</label>
                    <input id="assign_refund_reference" class="e-in" placeholder="Optional bank/mobile/reference no">
                </div>
                <div class="mt-3">
                    <label class="e-label">Delivery Note</label>
                    <textarea id="assign_note" class="e-in min-h-[74px] py-2" placeholder="Optional delivery instruction or note"></textarea>
                </div>

                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" id="btnCancelAssign" class="e-btn">Cancel</button>
                    <button type="button" id="confirmAssign" class="e-btn e-btn-p">Save Assignment</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        (() => {
            const CSRF = document.querySelector('meta[name="csrf-token"]').content;
            const fetchUrl = <?php echo json_encode(route('store-panel.ecommerce.delivery_assignments.fetch'), 15, 512) ?>;
            const assignUrlTpl = <?php echo json_encode(route('store-panel.ecommerce.delivery_assignments.assign', ['order' => '__ORDER_ID__']), 512) ?>;
            const el = id => document.getElementById(id);

            let q = '';
            let deliveryStatus = '';
            let page = 1;
            let timer = null;

            function toast(message, type = 'success') {
                if (window.showToast) {
                    window.showToast(message, type);
                    return;
                }
                alert(message);
            }

            function statusText(value) {
                return value ? value.replaceAll('_', ' ').replace(/\b\w/g, c => c.toUpperCase()) : 'All';
            }

            async function load(p = 1) {
                page = p;
                el('tbody').innerHTML =
                    '<tr><td colspan="8" class="p-6 text-center text-slate-500 font-bold">Loading...</td></tr>';

                try {
                    const url = fetchUrl + '?page=' + encodeURIComponent(p) + '&q=' + encodeURIComponent(q) +
                        '&delivery_status=' + encodeURIComponent(deliveryStatus);
                    const res = await fetch(url, {
                        headers: {
                            Accept: 'application/json'
                        }
                    });
                    const data = await res.json();

                    if (!res.ok || !data.ok) {
                        throw data;
                    }

                    el('tbody').innerHTML = data.rows_html || '';
                    el('paginationWrap').innerHTML = data.pagination_html || '';
                    el('totalText').textContent = (data.total || 0) + ' total';
                    el('cardTotal').textContent = data.total || 0;
                    el('cardStatus').textContent = statusText(deliveryStatus);
                } catch (e) {
                    el('tbody').innerHTML =
                        '<tr><td colspan="8" class="p-6 text-center text-red-600 font-bold">Failed to load delivery assignments.</td></tr>';
                    toast(e.message || 'Failed to load delivery assignments.', 'error');
                }
            }

            function openModal(button) {
                el('assignOrderId').value = button.dataset.assignOrder || '';
                el('assignOrderText').textContent = button.dataset.orderNo || 'Order';
                el('delivery_man_id').value = button.dataset.deliveryMan || '';
                el('assign_delivery_status').value = button.dataset.deliveryStatus || 'assigned';
                el('tracking_no').value = button.dataset.tracking || '';
                el('assign_note').value = button.dataset.note || '';
                el('assign_reason').value = '';
                el('assign_cod_account_id').value = '';
                el('assign_refund_account_id').value = '';
                el('assign_refund_reference').value = '';
                el('assignModal').classList.add('show');
            }

            function closeModal() {
                el('assignModal').classList.remove('show');
            }

            async function saveAssignment() {
                const orderId = el('assignOrderId').value;
                if (!orderId) return;

                const btn = el('confirmAssign');
                btn.disabled = true;
                btn.textContent = 'Saving...';

                try {
                    const res = await fetch(assignUrlTpl.replace('__ORDER_ID__', orderId), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': CSRF,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            delivery_man_id: el('delivery_man_id').value || null,
                            delivery_status: el('assign_delivery_status').value,
                            tracking_no: el('tracking_no').value,
                            note: el('assign_note').value,
                            reason: el('assign_reason').value,
                            cod_account_id: el('assign_cod_account_id').value || null,
                            refund_account_id: el('assign_refund_account_id').value || null,
                            refund_reference: el('assign_refund_reference').value || null,
                            idempotency_key: 'delivery-' + orderId + '-' + el('assign_delivery_status').value
                        })
                    });

                    const data = await res.json();
                    if (!res.ok || !data.ok) {
                        throw data;
                    }

                    toast(data.message || 'Delivery assignment saved.');
                    closeModal();
                    load(page);
                } catch (e) {
                    const firstError = e.errors ? Object.values(e.errors)[0][0] : null;
                    toast(firstError || e.message || 'Assign failed.', 'error');
                } finally {
                    btn.disabled = false;
                    btn.textContent = 'Save Assignment';
                }
            }

            el('search').addEventListener('input', e => {
                clearTimeout(timer);
                timer = setTimeout(() => {
                    q = e.target.value.trim();
                    load(1);
                }, 300);
            });

            el('deliveryStatus').addEventListener('change', e => {
                deliveryStatus = e.target.value;
                load(1);
            });

            el('btnReload').addEventListener('click', () => load(page));
            el('btnCloseModal').addEventListener('click', closeModal);
            el('btnCancelAssign').addEventListener('click', closeModal);
            el('confirmAssign').addEventListener('click', saveAssignment);

            el('assignModal').addEventListener('click', e => {
                if (e.target === el('assignModal')) closeModal();
            });

            document.addEventListener('click', e => {
                const assignBtn = e.target.closest('[data-assign-order]');
                if (assignBtn) {
                    e.preventDefault();
                    openModal(assignBtn);
                    return;
                }

                const pageLink = e.target.closest('#paginationWrap a[href]');
                if (pageLink) {
                    e.preventDefault();
                    const url = new URL(pageLink.href);
                    load(parseInt(url.searchParams.get('page') || '1'));
                }
            });

            load();
        })();
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/ecommerce/delivery_assignments/index.blade.php ENDPATH**/ ?>