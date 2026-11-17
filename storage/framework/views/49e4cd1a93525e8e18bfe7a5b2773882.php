<?php $__env->startSection('content'); ?>
<div class="flex-1 overflow-auto bg-slate-100 p-4 lg:p-8">
    <div class="mx-auto max-w-5xl space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                <div>
                    <div class="text-xs font-black uppercase tracking-[.18em] text-teal-700">Smart POS Register</div>
                    <h1 class="mt-1 text-2xl font-black text-slate-900"><?php echo e($posLabel); ?> Counter</h1>
                    <p class="mt-1 text-sm text-slate-500">Select the physical counter and opening cash before entering POS.</p>
                </div>
                <div class="flex gap-2">
                    <a href="<?php echo e(route('store-panel.pos-registers.index')); ?>" class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-black text-slate-700">Register Setup</a>
                    <a href="<?php echo e(route('store-panel.pos-registers.sessions')); ?>" class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-black text-slate-700">Register History</a>
                </div>
            </div>
        </div>

        <div id="messageBox" class="hidden rounded-xl border p-3 text-sm font-bold"></div>

        <?php if($selectionMode): ?>
            <form id="openRegisterForm" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h2 class="text-lg font-black">Choose Register for This Screen</h2>
                        <p class="mt-1 text-sm text-slate-500">Each browser screen stays linked to the selected counter. Your open counters can be continued; another cashier's counter is locked.</p>
                    </div>
                    <span class="rounded-full bg-teal-50 px-3 py-1 text-xs font-black text-teal-700">MULTI-SCREEN MODE</span>
                </div>

                <div class="mt-5 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                    <?php $__currentLoopData = $registers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $register): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            $session = $register->openSession;
                            $owned = $session && in_array((int) $session->id, $ownedSessionIds ?? [], true);
                        ?>
                        <?php if($owned): ?>
                            <div class="rounded-xl border border-emerald-300 bg-emerald-50 p-4">
                                <div class="font-black text-slate-900"><?php echo e($register->name); ?></div>
                                <div class="mt-1 text-xs text-slate-500"><?php echo e($register->location ?: 'No location set'); ?></div>
                                <div class="mt-3 text-xs font-black text-emerald-700">YOUR OPEN SESSION #<?php echo e($session->id); ?></div>
                                <div class="mt-4 grid grid-cols-2 gap-2">
                                    <a href="<?php echo e(route($posRoute, array_merge($posQuery ?? [], ['register_session_id' => $session->id]))); ?>" class="inline-flex h-9 items-center justify-center rounded-lg bg-teal-700 px-3 text-xs font-black text-white">Use Counter</a>
                                    <a href="<?php echo e(route('store-panel.pos-register-flow.start', array_merge($posQuery ?? [], ['manage' => 1, 'register_session_id' => $session->id]))); ?>" class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-black text-slate-700">Close / Report</a>
                                </div>
                            </div>
                        <?php elseif($session): ?>
                            <div class="rounded-xl border border-red-200 bg-red-50 p-4 opacity-75">
                                <div class="font-black text-slate-900"><?php echo e($register->name); ?></div>
                                <div class="mt-1 text-xs text-slate-500"><?php echo e($register->location ?: 'No location set'); ?></div>
                                <div class="mt-3 text-xs font-black text-red-700">IN USE BY ANOTHER CASHIER</div>
                            </div>
                        <?php else: ?>
                            <label class="relative cursor-pointer rounded-xl border border-slate-300 bg-white p-4 hover:border-teal-600">
                                <input type="radio" name="pos_register_id" value="<?php echo e($register->id); ?>" class="absolute right-4 top-4 accent-teal-700">
                                <div class="pr-7 font-black text-slate-900"><?php echo e($register->name); ?></div>
                                <div class="mt-1 text-xs text-slate-500"><?php echo e($register->location ?: 'No location set'); ?></div>
                                <div class="mt-3 text-xs font-black text-emerald-700">AVAILABLE — OPEN NEW SESSION</div>
                            </label>
                        <?php endif; ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>

                <?php if($registers->contains(fn ($register) => ! $register->openSession)): ?>
                    <div class="mt-5 grid gap-4 md:grid-cols-[1fr_auto] md:items-end">
                        <div>
                            <label class="block text-sm font-black text-slate-700">Opening Cash Amount</label>
                            <input id="openingCash" type="number" min="0" step="0.01" required value="0" class="mt-2 h-11 w-full rounded-lg border border-slate-300 px-3 text-right text-lg font-black">
                        </div>
                        <button id="openRegisterButton" type="submit" class="h-11 rounded-lg bg-teal-700 px-8 font-black text-white">Open Selected Register</button>
                    </div>
                <?php endif; ?>
            </form>
        <?php elseif($openSession): ?>
            <div class="grid gap-5 lg:grid-cols-2">
                <div class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <div class="text-xs font-black uppercase tracking-wider text-emerald-700">Current Session Open</div>
                            <h2 class="mt-1 text-xl font-black"><?php echo e($openSession->register?->name ?? ('Register #'.$openSession->pos_register_id)); ?></h2>
                        </div>
                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-black text-emerald-700">OPEN</span>
                    </div>
                    <dl class="mt-5 grid grid-cols-2 gap-3 text-sm">
                        <div class="rounded-xl bg-slate-50 p-3"><dt class="text-slate-500">Session</dt><dd class="mt-1 font-black">#<?php echo e($openSession->id); ?></dd></div>
                        <div class="rounded-xl bg-slate-50 p-3"><dt class="text-slate-500">Opening Cash</dt><dd class="mt-1 font-black"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::formatAmount($openSession->opening_cash)); ?></dd></div>
                        <div class="col-span-2 rounded-xl bg-slate-50 p-3"><dt class="text-slate-500">Opened</dt><dd class="mt-1 font-black"><?php echo e(optional($openSession->opened_at)->format('d M Y, h:i A')); ?></dd></div>
                    </dl>
                    <a href="<?php echo e(route($posRoute, array_merge($posQuery ?? [], ['register_session_id' => $openSession->id]))); ?>" class="mt-5 inline-flex h-11 w-full items-center justify-center rounded-lg bg-teal-700 px-5 font-black text-white">Continue to <?php echo e($posLabel); ?></a>
                </div>

                <form id="closeRegisterForm" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-lg font-black">Submit / Close Register</h2>
                    <p class="mt-1 text-sm text-slate-500">Review the live collection, count the drawer cash, then close. The report opens in a new tab.</p>
                    <div id="closePreview" class="mt-4 rounded-xl border border-teal-200 bg-teal-50 p-3 text-sm text-slate-700">
                        <div class="text-xs font-black uppercase tracking-wider text-teal-700">Loading collection summary…</div>
                    </div>
                    <label class="mt-5 block text-sm font-black text-slate-700">Counted Closing Cash</label>
                    <input id="closingCash" type="number" min="0" step="0.01" required value="0" class="mt-2 h-11 w-full rounded-lg border border-slate-300 px-3 text-right text-lg font-black">
                    <label class="mt-4 block text-sm font-black text-slate-700">Closing Note</label>
                    <textarea id="closingNote" rows="3" class="mt-2 w-full rounded-lg border border-slate-300 p-3" placeholder="Optional handover note"></textarea>
                    <button id="closeRegisterButton" type="submit" class="mt-4 h-11 w-full rounded-lg bg-slate-900 px-5 font-black text-white">Close and View Report</button>
                </form>
            </div>
        <?php else: ?>
            <form id="openRegisterForm" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-black">Choose Counter</h2>
                        <p class="mt-1 text-sm text-slate-500">A counter already opened by another cashier cannot be selected.</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-black text-slate-600"><?php echo e($registers->count()); ?> ACTIVE</span>
                </div>

                <div class="mt-5 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                    <?php $__empty_1 = true; $__currentLoopData = $registers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $register): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php ($occupied = (bool) $register->openSession); ?>
                        <label class="relative rounded-xl border p-4 <?php echo e($occupied ? 'cursor-not-allowed border-slate-200 bg-slate-100 opacity-70' : 'cursor-pointer border-slate-300 bg-white hover:border-teal-600'); ?>">
                            <input type="radio" name="pos_register_id" value="<?php echo e($register->id); ?>" class="absolute right-4 top-4 accent-teal-700" <?php if($occupied): echo 'disabled'; endif; ?> <?php if(!$occupied && $registers->where('openSession', null)->count() === 1): echo 'checked'; endif; ?>>
                            <div class="pr-7 font-black text-slate-900"><?php echo e($register->name); ?></div>
                            <div class="mt-1 text-xs text-slate-500"><?php echo e($register->location ?: 'No location set'); ?></div>
                            <div class="mt-3 text-xs font-black <?php echo e($occupied ? 'text-red-600' : 'text-emerald-700'); ?>"><?php echo e($occupied ? 'IN USE' : 'AVAILABLE'); ?></div>
                        </label>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <div class="col-span-full rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800">
                            No active POS register exists. Create a register first.
                        </div>
                    <?php endif; ?>
                </div>

                <?php if($registers->isNotEmpty()): ?>
                    <div class="mt-5 grid gap-4 md:grid-cols-[1fr_auto] md:items-end">
                        <div>
                            <label class="block text-sm font-black text-slate-700">Opening Cash Amount</label>
                            <input id="openingCash" type="number" min="0" step="0.01" required value="0" class="mt-2 h-11 w-full rounded-lg border border-slate-300 px-3 text-right text-lg font-black">
                        </div>
                        <button id="openRegisterButton" type="submit" class="h-11 rounded-lg bg-teal-700 px-8 font-black text-white">Open Register & Enter <?php echo e($posLabel); ?></button>
                    </div>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('script'); ?>
<script>
(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const message = document.getElementById('messageBox');
    const showMessage = (text, error = false) => {
        if (!message) return;
        message.textContent = text;
        message.className = `rounded-xl border p-3 text-sm font-bold ${error ? 'border-red-200 bg-red-50 text-red-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700'}`;
    };
    const request = async (url, payload) => {
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf},
            body: JSON.stringify(payload)
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok || data.ok === false) throw new Error(data.message || Object.values(data.errors || {})?.[0]?.[0] || 'Request failed.');
        return data;
    };
    const posUrl = sessionId => {
        const url = new URL(<?php echo json_encode(route($posRoute, $posQuery ?? []), 512) ?>, window.location.origin);
        url.searchParams.set('register_session_id', String(sessionId));
        return url.toString();
    };

    document.getElementById('openRegisterForm')?.addEventListener('submit', async event => {
        event.preventDefault();
        const register = document.querySelector('input[name="pos_register_id"]:checked');
        if (!register) return showMessage('Select an available register counter.', true);
        const button = document.getElementById('openRegisterButton');
        button.disabled = true;
        try {
            const data = await request(<?php echo json_encode(route('store-panel.pos-register-flow.open'), 15, 512) ?>, {
                pos_register_id: Number(register.value),
                opening_cash: Math.max(0, Number(document.getElementById('openingCash').value || 0))
            });
            window.location.assign(posUrl(data.session.id));
        } catch (error) {
            showMessage(error.message, true);
            button.disabled = false;
        }
    });

    document.getElementById('closeRegisterForm')?.addEventListener('submit', async event => {
        event.preventDefault();
        const button = document.getElementById('closeRegisterButton');
        const reportTab = window.open('', '_blank');
        button.disabled = true;
        try {
            const data = await request(<?php echo json_encode(route('store-panel.pos-register-flow.close'), 15, 512) ?>, {
                session_id: Number(<?php echo json_encode($openSession?->id, 15, 512) ?>),
                closing_cash: Math.max(0, Number(document.getElementById('closingCash').value || 0)),
                closing_note: document.getElementById('closingNote').value.trim() || null
            });
            if (reportTab) reportTab.location.href = data.report_url;
            else window.open(data.report_url, '_blank');
            window.location.assign(<?php echo json_encode(route('store-panel.pos-register-flow.start'), 15, 512) ?>);
        } catch (error) {
            if (reportTab) reportTab.close();
            showMessage(error.message, true);
            button.disabled = false;
        }
    });

    const preview = document.getElementById('closePreview');
    if (preview) {
        fetch(<?php echo json_encode(route('store-panel.pos-register-flow.preview', ['session_id' => $openSession?->id]), 512) ?>, {
            credentials: 'same-origin', headers: {'Accept': 'application/json'}
        }).then(response => response.json()).then(data => {
            if (!data.ok) throw new Error(data.message || 'Unable to load collection.');
            const s = data.summary;
            const money = value => Number(value || 0).toFixed(2);
            preview.innerHTML = `<div class="grid grid-cols-2 gap-x-4 gap-y-2"><span>Total transactions</span><b class="text-right">${s.transaction_count || 0}</b><span>Total sales</span><b class="text-right">${money(s.sales_total)}</b><span class="text-base font-black text-teal-800">Total collection</span><b class="text-right text-base text-teal-800">${money(s.collection_total)}</b><span>Cash collection</span><b class="text-right">${money(s.cash_sales_total)}</b><span>Expected drawer cash</span><b class="text-right">${money(s.expected_cash)}</b></div>`;
            document.getElementById('closingCash').value = money(s.expected_cash);
        }).catch(error => {
            preview.className = 'mt-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm font-bold text-red-700';
            preview.textContent = error.message;
        });
    }
})();
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/pos_registers/start.blade.php ENDPATH**/ ?>