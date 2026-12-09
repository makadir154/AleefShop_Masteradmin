@extends('store-panel::layouts.app')

@section('content')
<div class="flex-1 overflow-auto p-4 lg:p-6">
    <div class="mx-auto max-w-6xl space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-black tracking-tight text-gray-900">POS Negative Stock Settings</h1>
                <p class="mt-1 text-sm text-gray-500">Authorize registered cashiers and sellers to complete physical-product sales before stock receipt is posted.</p>
            </div>
            <a href="{{ route('store-panel.pos-registers.index') }}" class="inline-flex h-10 items-center border border-gray-200 bg-white px-4 text-sm font-bold text-gray-700">Manage POS Registers</a>
        </div>

        <div id="policyMessage" class="hidden border px-4 py-3 text-sm" role="status" aria-live="polite"></div>

        <section class="border border-gray-200 bg-white p-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-black text-gray-900">Store-wide control</h2>
                    <p class="mt-1 max-w-3xl text-sm text-gray-500">When enabled, negative stock is permitted only for inventory-tracked physical products on selected registers and only for authorized active vendor employees.</p>
                </div>
                <label class="flex shrink-0 items-center gap-3 rounded-lg border border-gray-200 px-4 py-3">
                    <input id="policyEnabled" type="checkbox" class="h-5 w-5 accent-green-800">
                    <span class="text-sm font-bold text-gray-900">Enable negative-stock sales</span>
                </label>
            </div>
        </section>

        <section class="border border-gray-200 bg-white">
            <div class="border-b border-gray-200 px-4 py-3">
                <h2 class="font-black text-gray-900">Register configuration</h2>
                <p class="mt-1 text-xs text-gray-500">Switch this on only for the POS registers where a delayed GRN / PO receipt should not block a sale.</p>
            </div>
            <div id="registerList" class="grid gap-3 p-4 sm:grid-cols-2">
                <p class="text-sm text-gray-500">Loading POS registers…</p>
            </div>
        </section>

        <section class="border border-gray-200 bg-white">
            <div class="border-b border-gray-200 px-4 py-3">
                <h2 class="font-black text-gray-900">Cashier / seller assignment</h2>
                <p class="mt-1 text-xs text-gray-500">Select an active employee or an employee role assigned to this Store. Access is limited to the selected register.</p>
            </div>
            <div class="grid gap-3 p-4 md:grid-cols-4">
                <label class="text-sm font-bold text-gray-700">POS Register
                    <select id="assignmentRegister" class="mt-1 h-10 w-full border border-gray-200 bg-white px-3 text-sm"></select>
                </label>
                <label class="text-sm font-bold text-gray-700">Assignment type
                    <select id="assignmentType" class="mt-1 h-10 w-full border border-gray-200 bg-white px-3 text-sm">
                        <option value="role">Employee role</option>
                        <option value="user">Individual employee</option>
                    </select>
                </label>
                <label class="text-sm font-bold text-gray-700"><span id="subjectLabel">Employee role</span>
                    <select id="subjectId" class="mt-1 h-10 w-full border border-gray-200 bg-white px-3 text-sm"></select>
                </label>
                <div class="flex items-end">
                    <button id="addAssignment" type="button" class="h-10 w-full bg-gray-900 px-4 text-sm font-black text-white hover:bg-gray-800">Add permission</button>
                </div>
            </div>
            <div class="overflow-x-auto border-t border-gray-200">
                <table class="w-full min-w-[650px] text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Employee / Role</th>
                            <th class="px-4 py-3">POS Register</th>
                            <th class="px-4 py-3">Permission status</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody id="assignmentList">
                        <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500">Loading permissions…</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <strong>Stock ledger behaviour</strong>
            <p class="mt-1">A permitted sale records the normal stock-out movement in the warehouse bound to the active POS session. A later posted GRN / purchase receipt or approved stock adjustment records a separate stock-in movement in its selected warehouse. The original sale movement is never overwritten.</p>
        </section>

        <div class="flex flex-wrap justify-end gap-2">
            <button id="reloadPolicy" type="button" class="h-10 border border-gray-200 bg-white px-4 text-sm font-bold text-gray-700">Reload</button>
            <button id="savePolicy" type="button" class="h-10 bg-green-900 px-5 text-sm font-black text-white hover:bg-green-800">Save POS configuration</button>
        </div>
    </div>
</div>
@endsection

@push('script')
<script>
(() => {
    const loadUrl = @json(route('store-panel.pos-settings.negative-stock-policy.show'));
    const saveUrl = @json(route('store-panel.pos-settings.negative-stock-policy.update'));
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const state = { registers: [], roles: [], employees: [], assignments: [] };
    const $ = id => document.getElementById(id);
    const byId = (rows, id) => rows.find(row => Number(row.id) === Number(id));
    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));

    function message(text, error = false) {
        const box = $('policyMessage');
        box.textContent = text;
        box.className = 'border px-4 py-3 text-sm ' + (error
            ? 'border-red-200 bg-red-50 text-red-800'
            : 'border-green-200 bg-green-50 text-green-800');
    }

    function clearMessage() {
        $('policyMessage').textContent = '';
        $('policyMessage').className = 'hidden border px-4 py-3 text-sm';
    }

    function setOptions(select, rows, placeholder, labeler) {
        select.replaceChildren(new Option(placeholder, ''));
        rows.forEach(row => select.add(new Option(labeler(row), String(row.id))));
    }

    function renderRegisters() {
        const wrap = $('registerList');
        const assignmentRegister = $('assignmentRegister');
        wrap.replaceChildren();
        setOptions(assignmentRegister, state.registers, 'Select register', row => row.name + ' (#' + row.id + ')');

        if (!state.registers.length) {
            const empty = document.createElement('p');
            empty.className = 'text-sm text-gray-500';
            empty.textContent = 'No POS registers are configured for this Store.';
            wrap.append(empty);
            return;
        }

        state.registers.forEach(register => {
            const label = document.createElement('label');
            label.className = 'flex items-center justify-between gap-3 border border-gray-200 p-3';
            const text = document.createElement('span');
            const name = document.createElement('strong');
            name.className = 'block text-sm text-gray-900';
            name.textContent = register.name;
            const meta = document.createElement('small');
            meta.className = 'block text-xs text-gray-500';
            meta.textContent = (register.status || 'unknown') + ' · Register #' + register.id;
            text.append(name, meta);
            const toggleWrap = document.createElement('span');
            toggleWrap.className = 'flex items-center gap-2 text-xs font-bold text-gray-700';
            const toggle = document.createElement('input');
            toggle.type = 'checkbox';
            toggle.className = 'h-5 w-5 accent-green-800';
            toggle.dataset.registerId = register.id;
            toggle.checked = Boolean(register.allow_negative_stock);
            toggle.setAttribute('aria-label', 'Allow negative stock on ' + register.name);
            toggleWrap.append(toggle, document.createTextNode('Allow shortage sale'));
            label.append(text, toggleWrap);
            wrap.append(label);
        });
    }

    function renderSubjectOptions() {
        const isRole = $('assignmentType').value === 'role';
        $('subjectLabel').textContent = isRole ? 'Employee role' : 'Registered employee';
        const rows = isRole ? state.roles : state.employees;
        setOptions($('subjectId'), rows, isRole ? 'Select role' : 'Select employee', row =>
            isRole ? row.name + ' (#' + row.id + ')' : row.name + ' · ' + (row.employee_code || ('Employee #' + row.id))
        );
    }

    function subjectLabel(assignment) {
        if (assignment.subject_type === 'role') {
            return 'Role: ' + (byId(state.roles, assignment.subject_id)?.name || ('#' + assignment.subject_id));
        }
        const employee = byId(state.employees, assignment.subject_id);
        return 'Employee: ' + (employee?.name || ('#' + assignment.subject_id));
    }

    function renderAssignments() {
        const body = $('assignmentList');
        body.replaceChildren();
        if (!state.assignments.length) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.colSpan = 4;
            cell.className = 'px-4 py-6 text-center text-gray-500';
            cell.textContent = 'No cashier / seller permissions assigned.';
            row.append(cell);
            body.append(row);
            return;
        }

        state.assignments.forEach((assignment, index) => {
            const row = document.createElement('tr');
            row.className = 'border-t border-gray-100';
            const person = document.createElement('td');
            person.className = 'px-4 py-3 font-semibold text-gray-900';
            person.textContent = subjectLabel(assignment);
            const register = document.createElement('td');
            register.className = 'px-4 py-3 text-gray-700';
            register.textContent = byId(state.registers, assignment.pos_register_id)?.name || ('Register #' + assignment.pos_register_id);
            const status = document.createElement('td');
            status.className = 'px-4 py-3';
            const active = document.createElement('input');
            active.type = 'checkbox';
            active.className = 'h-4 w-4 accent-green-800';
            active.checked = Boolean(assignment.is_active);
            active.setAttribute('aria-label', 'Enable permission for ' + person.textContent);
            active.addEventListener('change', () => { assignment.is_active = active.checked; });
            status.append(active, document.createTextNode(' Active'));
            const action = document.createElement('td');
            action.className = 'px-4 py-3 text-right';
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'text-sm font-bold text-red-700 hover:underline';
            remove.textContent = 'Remove';
            remove.addEventListener('click', () => {
                state.assignments.splice(index, 1);
                renderAssignments();
            });
            action.append(remove);
            row.append(person, register, status, action);
            body.append(row);
        });
    }

    async function load() {
        clearMessage();
        try {
            const response = await fetch(loadUrl, { headers: { 'Accept': 'application/json' } });
            const data = await response.json();
            if (!response.ok || !data.ok) throw new Error(data.message || 'Unable to load POS settings.');
            state.registers = data.registers || [];
            state.roles = data.roles || [];
            state.employees = data.employees || [];
            state.assignments = (data.assignments || []).map(item => ({
                pos_register_id: Number(item.pos_register_id),
                subject_type: item.subject_type,
                subject_id: Number(item.subject_id),
                actor_type: 'vendor_employee',
                is_active: Boolean(item.is_active)
            }));
            $('policyEnabled').checked = Boolean(data.policy?.enabled);
            renderRegisters();
            renderSubjectOptions();
            renderAssignments();
        } catch (error) {
            message(error.message || 'Unable to load POS settings.', true);
        }
    }

    $('assignmentType').addEventListener('change', renderSubjectOptions);

    $('addAssignment').addEventListener('click', () => {
        const registerId = Number($('assignmentRegister').value);
        const subjectId = Number($('subjectId').value);
        const subjectType = $('assignmentType').value;
        if (!registerId || !subjectId) return message('Select a POS register and an employee or role.', true);
        if (state.assignments.some(item =>
            item.subject_type === subjectType &&
            Number(item.subject_id) === subjectId &&
            Number(item.pos_register_id) === registerId
        )) return message('This authorization already exists.', true);

        state.assignments.push({
            pos_register_id: registerId,
            subject_type: subjectType,
            subject_id: subjectId,
            actor_type: 'vendor_employee',
            is_active: true
        });
        renderAssignments();
        clearMessage();
    });

    $('reloadPolicy').addEventListener('click', load);

    $('savePolicy').addEventListener('click', async () => {
        clearMessage();
        const button = $('savePolicy');
        button.disabled = true;
        button.textContent = 'Saving…';
        const payload = {
            enabled: $('policyEnabled').checked,
            registers: [...document.querySelectorAll('[data-register-id]')].map(input => ({
                id: Number(input.dataset.registerId),
                allow_negative_stock: input.checked
            })),
            assignments: state.assignments.map(item => ({
                pos_register_id: Number(item.pos_register_id),
                subject_type: item.subject_type,
                subject_id: Number(item.subject_id),
                actor_type: 'vendor_employee',
                is_active: Boolean(item.is_active)
            }))
        };
        try {
            const response = await fetch(saveUrl, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify(payload)
            });
            const result = await response.json();
            if (!response.ok || !result.ok) {
                const firstError = Object.values(result.errors || {}).flat()[0];
                throw new Error(firstError || result.message || 'Unable to save POS settings.');
            }
            message(result.message || 'POS configuration saved.');
            await load();
        } catch (error) {
            message(error.message || 'Unable to save POS settings.', true);
        } finally {
            button.disabled = false;
            button.textContent = 'Save POS configuration';
        }
    });

    load();
})();
</script>
@endpush
