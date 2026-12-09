@extends('store-panel::layouts.app')

@section('content')
<div class="flex-1 overflow-auto p-4 lg:p-6">
    <div class="mx-auto max-w-6xl space-y-5">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-black text-gray-900">POS Negative Stock Controls</h1>
                <p class="mt-1 text-sm text-gray-500">Allow approved cashiers to complete physical-product sales when GRN or stock posting is delayed.</p>
            </div>
            <a href="{{ route('store-panel.pos.index') }}" class="border border-gray-300 bg-white px-4 py-2 text-sm font-bold">Back to POS</a>
        </div>

        <div class="border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <strong>Controlled exception:</strong> Negative stock is limited to inventory-tracked physical products, enabled registers and explicitly assigned users or employee roles. Digital and service items are excluded.
        </div>

        <div id="policyMessage" class="hidden border p-3 text-sm"></div>

        <form id="negativeStockForm" class="space-y-5">
            <section class="border border-gray-200 bg-white p-4">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h2 class="font-black text-gray-900">Store policy</h2>
                        <p class="text-xs text-gray-500">Store Admin controls the master switch.</p>
                    </div>
                    <label class="inline-flex items-center gap-2 text-sm font-bold">
                        <input id="policyEnabled" type="checkbox" class="h-5 w-5">
                        Enable negative stock sales
                    </label>
                </div>
            </section>

            <section class="border border-gray-200 bg-white p-4 space-y-3">
                <div>
                    <h2 class="font-black text-gray-900">POS register access</h2>
                    <p class="text-xs text-gray-500">Enable only the registers where this exception is allowed.</p>
                </div>
                <div id="registerList" class="grid gap-2 md:grid-cols-2">
                    <p class="text-sm text-gray-500">Loading registers…</p>
                </div>
            </section>

            <section class="border border-gray-200 bg-white p-4 space-y-3">
                <div>
                    <h2 class="font-black text-gray-900">Cashier / seller authorization</h2>
                    <p class="text-xs text-gray-500">Assign a registered employee role or a specific authenticated user to an enabled register.</p>
                </div>
                <div class="grid gap-2 md:grid-cols-4">
                    <select id="assignmentRegister" class="h-10 border border-gray-300 px-2 text-sm">
                        <option value="">Select register</option>
                    </select>
                    <select id="assignmentType" class="h-10 border border-gray-300 px-2 text-sm">
                        <option value="user">Specific user</option>
                        <option value="role">Employee role</option>
                    </select>
                    <select id="actorType" class="h-10 border border-gray-300 px-2 text-sm">
                        <option value="vendor_employee">Vendor employee</option>
                        <option value="vendor">Vendor account</option>
                        <option value="admin">Admin account</option>
                    </select>
                    <input id="subjectId" type="number" min="1" step="1" required placeholder="Registered user / role ID" class="h-10 border border-gray-300 px-3 text-sm">
                </div>
                <p class="text-xs text-gray-500">Role assignments are supported for vendor employees only. Confirm IDs from your Store staff and role records before saving.</p>
                <button id="addAssignment" type="button" class="border border-gray-300 px-3 py-2 text-sm font-bold">+ Add authorization</button>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead><tr class="border-b bg-gray-50 text-xs uppercase text-gray-500"><th class="p-2">Register</th><th class="p-2">Type</th><th class="p-2">ID</th><th class="p-2">Actor guard</th><th class="p-2">Action</th></tr></thead>
                        <tbody id="assignmentRows"><tr><td colspan="5" class="p-3 text-gray-500">No authorizations loaded.</td></tr></tbody>
                    </table>
                </div>
            </section>

            <div class="flex justify-end">
                <button id="savePolicy" type="submit" class="bg-gray-900 px-5 py-3 text-sm font-black text-white">Save POS configuration</button>
            </div>
        </form>
    </div>
</div>

<script>
(() => {
    const base = @json(url('/store-erp/pos-settings/negative-stock-policy'));
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || @json(csrf_token());
    const registers = new Map();
    let assignments = [];
    const $ = id => document.getElementById(id);
    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
    function message(text, good = false) {
        const el = $('policyMessage');
        el.textContent = text;
        el.className = 'border p-3 text-sm ' + (good ? 'border-green-200 bg-green-50 text-green-800' : 'border-red-200 bg-red-50 text-red-800');
    }
    function renderAssignments() {
        $('assignmentRows').innerHTML = assignments.length ? assignments.map((a, i) => {
            const reg = registers.get(Number(a.pos_register_id));
            return '<tr class="border-b"><td class="p-2">'+escapeHtml(reg?.name || a.pos_register_id)+'</td><td class="p-2">'+escapeHtml(a.subject_type)+'</td><td class="p-2">'+escapeHtml(a.subject_id)+'</td><td class="p-2">'+escapeHtml(a.actor_type)+'</td><td class="p-2"><button type="button" data-remove="'+i+'" class="font-bold text-red-700">Remove</button></td></tr>';
        }).join('') : '<tr><td colspan="5" class="p-3 text-gray-500">No authorizations added.</td></tr>';
    }
    function renderRegisters(rows) {
        $('registerList').innerHTML = rows.map(r => {
            registers.set(Number(r.id), r);
            return '<label class="flex items-center justify-between gap-3 border border-gray-200 p-3"><span><strong>'+escapeHtml(r.name)+'</strong><small class="block text-gray-500">'+escapeHtml(r.status)+'</small></span><span class="flex items-center gap-2 text-xs font-bold"><input type="checkbox" data-register="'+r.id+'" '+(r.allow_negative_stock ? 'checked' : '')+' class="h-4 w-4"> Allow shortage sale</span></label>';
        }).join('');
        $('assignmentRegister').innerHTML = '<option value="">Select register</option>' + rows.map(r => '<option value="'+r.id+'">'+escapeHtml(r.name)+'</option>').join('');
    }
    async function load() {
        try {
            const response = await fetch(base, {headers:{'Accept':'application/json'}});
            const payload = await response.json();
            if (!response.ok || !payload.ok) throw new Error(payload.message || 'Unable to load configuration.');
            $('policyEnabled').checked = payload.policy.enabled;
            renderRegisters(payload.registers || []);
            assignments = (payload.assignments || []).map(a => ({pos_register_id:Number(a.pos_register_id),subject_type:a.subject_type,subject_id:Number(a.subject_id),actor_type:a.actor_type,is_active:!!a.is_active}));
            renderAssignments();
        } catch (e) { message(e.message || 'Unable to load POS settings.'); }
    }
    $('assignmentType').addEventListener('change', () => {
        if ($('assignmentType').value === 'role') $('actorType').value = 'vendor_employee';
        $('actorType').disabled = $('assignmentType').value === 'role';
    });
    $('addAssignment').addEventListener('click', () => {
        const registerId = Number($('assignmentRegister').value);
        const subjectId = Number($('subjectId').value);
        const subjectType = $('assignmentType').value;
        const actorType = $('actorType').value;
        if (!registerId || !Number.isInteger(subjectId) || subjectId < 1) return message('Select a register and enter a valid registered user or role ID.');
        if (subjectType === 'role' && actorType !== 'vendor_employee') return message('Employee roles must use the vendor_employee guard.');
        if (assignments.some(a => a.pos_register_id === registerId && a.subject_type === subjectType && a.subject_id === subjectId && a.actor_type === actorType)) return message('This authorization already exists.');
        assignments.push({pos_register_id:registerId,subject_type:subjectType,subject_id:subjectId,actor_type:actorType,is_active:true});
        $('subjectId').value = '';
        renderAssignments();
    });
    $('assignmentRows').addEventListener('click', e => {
        const button = e.target.closest('[data-remove]');
        if (!button) return;
        assignments.splice(Number(button.dataset.remove), 1);
        renderAssignments();
    });
    $('negativeStockForm').addEventListener('submit', async e => {
        e.preventDefault();
        const button = $('savePolicy');
        button.disabled = true;
        const payload = {
            enabled:$('policyEnabled').checked,
            registers:[...document.querySelectorAll('[data-register]')].map(el => ({id:Number(el.dataset.register),allow_negative_stock:el.checked})),
            assignments
        };
        try {
            const response = await fetch(base, {method:'PUT',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify(payload)});
            const result = await response.json();
            if (!response.ok || !result.ok) throw new Error(result.message || Object.values(result.errors || {}).flat().join(' ') || 'Save failed.');
            message(result.message || 'Configuration saved.', true);
            await load();
        } catch (e) { message(e.message || 'Unable to save configuration.'); }
        finally { button.disabled = false; }
    });
    load();
})();
</script>
@endsection
