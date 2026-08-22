@extends('store-panel::layouts.app')

@section('content')
<div class="sp-compact-page max-w-[1500px] mx-auto">
    <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>
    <div class="sp-page-head">
        <div>
            <h1>Pay Expense</h1>
            <p>Rapid-style multi-row expense entry. Pay multiple expense ledgers in one save.</p>
        </div>
        <a href="{{ route('store-panel.expenses.index') }}" class="sp-btn">Expense List</a>
    </div>

    <form id="expenseForm" class="sp-form-panel" enctype="multipart/form-data">
        <div class="sp-form-grid sp-form-grid-5 mb-2">
            <div class="sp-field">
                <label>Date</label>
                <input name="expense_date" type="date" value="{{ old('expense_date', date('Y-m-d')) }}" required>
            </div>
            <div class="sp-field">
                <label>Pay From Account</label>
                <select name="account_id" class="searchable" data-placeholder="Search account" required>
                    <option value="">Select account</option>
                    @foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}{{ $a->account_no?' · '.$a->account_no:'' }}{{ $a->provider?' · '.$a->provider:'' }}</option>@endforeach
                </select>
            </div>
            <div class="sp-field">
                <label>Paid To</label>
                <input name="paid_to" maxlength="120" placeholder="Recipient / payee">
            </div>
            <div class="sp-field">
                <label>Reference No.</label>
                <input name="reference_no" maxlength="60" placeholder="Auto if blank">
            </div>
        </div>

        <div id="expenseErrors" class="sp-report-error hidden mb-2"></div>

        <div class="sp-table-card">
            <div class="overflow-x-auto">
                <table class="sp-table min-w-[900px]" id="expenseEntryTable">
                    <colgroup><col style="width:30%"><col style="width:48%"><col style="width:16%"><col style="width:6%"></colgroup>
                    <thead><tr><th>Expense Account</th><th>Description / Note</th><th class="text-right">Amount</th><th>Action</th></tr></thead>
                    <tbody id="expenseRows"></tbody>
                    <tfoot><tr><td colspan="2" class="text-right font-bold">Total</td><td><input id="expenseTotal" value="0.00" readonly class="text-right font-bold"></td><td><button type="button" id="addExpenseRow" class="sp-btn">+ Add Row</button></td></tr></tfoot>
                </table>
            </div>
        </div>

        <div class="sp-form-grid sp-form-grid-3 mt-2">
            <div class="sp-field sp-col-span-2">
                <label>Receipt / Invoice</label>
                <input name="receipt" type="file" accept="image/jpeg,image/png,image/webp">
                <span class="sp-muted">Optional image, max 4MB. One receipt can cover all rows in this voucher.</span>
            </div>
        </div>

        <div class="sp-form-actions">
            <a href="{{ route('store-panel.expenses.index') }}" class="sp-btn">Cancel</a>
            <button type="submit" class="sp-btn" id="btnSave" data-mode="list">Save Expense</button>
            <button type="submit" class="sp-btn" id="btnSaveNew" data-mode="new">Save & New</button>
        </div>
    </form>
</div>

<template id="expenseRowTemplate">
<tr>
    <td>
        <select name="items[__INDEX__][ledger_account_id]" class="searchable" data-placeholder="Search expense account" required>
            <option value="">Select expense account</option>
            @foreach($expenseLedgers as $ledger)<option value="{{ $ledger->id }}">{{ $ledger->code }} — {{ $ledger->name }}</option>@endforeach
        </select>
    </td>
    <td><input name="items[__INDEX__][description]" maxlength="255" placeholder="Expense note / description" required></td>
    <td><input name="items[__INDEX__][amount]" type="number" min="0.01" step="0.01" placeholder="0.00" class="text-right" data-expense-amount required></td>
    <td><button type="button" class="sp-btn" data-remove-expense>Delete</button></td>
</tr>
</template>
@endsection

@push('script')
<script>
(() => {
    const form = document.getElementById('expenseForm');
    const body = document.getElementById('expenseRows');
    const template = document.getElementById('expenseRowTemplate');
    const total = document.getElementById('expenseTotal');
    const errorBox = document.getElementById('expenseErrors');
    let index = 0;
    let submitMode = 'list';

    const recalc = () => {
        const amount = [...body.querySelectorAll('[data-expense-amount]')].reduce((sum, input) => sum + Number(input.value || 0), 0);
        total.value = amount.toFixed(2);
    };

    const bindRow = row => {
        row.querySelector('[data-expense-amount]')?.addEventListener('input', recalc);
        row.querySelector('[data-remove-expense]')?.addEventListener('click', () => {
            if (body.children.length <= 1) {
                row.querySelectorAll('input').forEach(input => input.value = '');
                row.querySelectorAll('select').forEach(select => { select.value = ''; select.dispatchEvent(new Event('sync')); });
            } else row.remove();
            recalc();
        });
        window.enhanceSelects?.(row);
    };

    const addRow = () => {
        body.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', index++));
        bindRow(body.lastElementChild);
        recalc();
    };

    document.getElementById('addExpenseRow').addEventListener('click', addRow);
    document.getElementById('btnSave').addEventListener('click', () => submitMode = 'list');
    document.getElementById('btnSaveNew').addEventListener('click', () => submitMode = 'new');

    const showError = errors => {
        const messages = Object.values(errors || {}).flat();
        errorBox.innerHTML = messages.length ? messages.map(m => `<div>${m}</div>`).join('') : 'Please check the expense entry.';
        errorBox.classList.remove('hidden');
    };

    const toast = message => {
        const el = document.createElement('div');
        el.className = 'px-3 py-2 bg-white border shadow text-sm';
        el.textContent = message;
        document.getElementById('toastContainer').appendChild(el);
        setTimeout(() => el.remove(), 2500);
    };

    form.addEventListener('submit', async event => {
        event.preventDefault();
        errorBox.classList.add('hidden');
        const buttons = form.querySelectorAll('button[type=submit]');
        buttons.forEach(b => b.disabled = true);
        try {
            const response = await fetch(`{{ route('store-panel.expenses.store') }}`, {
                method: 'POST',
                body: new FormData(form),
                headers: {'Accept':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]')?.content || ''},
                credentials: 'same-origin'
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.ok) { showError(data.errors || {form:[data.message || 'Unable to save expense.']}); return; }
            toast(data.message || 'Expense saved.');
            if (submitMode === 'new') {
                form.reset();
                body.innerHTML = '';
                index = 0;
                addRow();
                document.querySelector('[name=expense_date]').value = new Date().toISOString().slice(0,10);
                window.enhanceSelects?.(form);
                form.querySelectorAll('select[data-enhanced]').forEach(select => {
                    select.dispatchEvent(new Event('sync'));
                });
            } else {
                window.location.href = `{{ route('store-panel.expenses.index') }}`;
            }
        } catch (error) {
            showError({form:[error.message || 'Request failed.']});
        } finally {
            buttons.forEach(b => b.disabled = false);
        }
    });

    addRow();
})();
</script>
@endpush
