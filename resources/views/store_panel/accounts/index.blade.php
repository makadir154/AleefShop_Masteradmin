@extends('store-panel::layouts.app')

@section('content')
<div class="sp-compact-page mx-auto max-w-[1600px]">
    <div class="sp-page-head flex flex-wrap items-center justify-between gap-2 mb-2">
        <div>
            <h1 class="font-black">Chart of Accounts</h1>
            <p class="text-gray-500">Create and manage posting accounts by account section.</p>
        </div>
        <div class="flex flex-wrap gap-1">
            <a href="{{ route('store-panel.accounting.journals.index') }}" class="sp-btn">Journal / Voucher</a>
            <a href="{{ route('store-panel.accounting.reports.index') }}" class="sp-btn">Financial Reports</a>
            <button type="button" class="sp-btn" onclick="openAccountModal()">+ Add Account</button>
        </div>
    </div>

    @if(session('success'))<div class="border bg-green-50 p-2 text-green-800 mb-2">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="border bg-red-50 p-2 text-red-800 mb-2">{{ $errors->first() }}</div>@endif

    <div class="flex flex-wrap gap-1 mb-2" id="tabs">
        @foreach($tabs as $key=>$label)
            <button type="button" data-tab="{{ $key }}" class="coa-tab sp-btn {{ $loop->first ? 'is-active' : '' }}">{{ $label }}</button>
        @endforeach
    </div>

    @php
        $groupPresets = [
            'GROUP-ASSET-CASH' => ['label'=>'Cash','type'=>'cash','method'=>'cash'],
            'GROUP-ASSET-BANK' => ['label'=>'Bank','type'=>'bank','method'=>'bank'],
            'GROUP-ASSET-MOBILE' => ['label'=>'Mobile Bank','type'=>'asset','method'=>'mobile'],
            'GROUP-ASSET-CARD' => ['label'=>'Card / Gateway','type'=>'asset','method'=>'card'],
            'GROUP-ASSET-RECEIVABLE' => ['label'=>'Receivable','type'=>'asset','method'=>''],
            'GROUP-ASSET-EQUIPMENT' => ['label'=>'Equipment','type'=>'asset','method'=>''],
            'GROUP-ASSET-INVENTORY' => ['label'=>'Inventory','type'=>'asset','method'=>''],
            'GROUP-ASSET-STAFF' => ['label'=>'Staff Advance','type'=>'asset','method'=>''],
            'GROUP-LIABILITY-PAYABLE' => ['label'=>'Payable','type'=>'liability','method'=>''],
            'GROUP-LIABILITY-TAX' => ['label'=>'Tax','type'=>'liability','method'=>''],
            'GROUP-EQUITY' => ['label'=>'Equity','type'=>'equity','method'=>''],
            'GROUP-INCOME-SALES' => ['label'=>'Sales Income','type'=>'income','method'=>''],
            'GROUP-INCOME-COURIER' => ['label'=>'Courier Income','type'=>'income','method'=>''],
            'GROUP-INCOME-OTHER' => ['label'=>'Other Income','type'=>'income','method'=>''],
            'GROUP-EXPENSE-GENERAL' => ['label'=>'Expense','type'=>'expense','method'=>''],
            'GROUP-EXPENSE-PURCHASE' => ['label'=>'Purchase Expense','type'=>'expense','method'=>''],
            'GROUP-EXPENSE-COS' => ['label'=>'Cost of Sales','type'=>'expense','method'=>''],
            'GROUP-EXPENSE-INVENTORY' => ['label'=>'Inventory Expense','type'=>'expense','method'=>''],
        ];
    @endphp

    @foreach($tabs as $tabKey=>$tabLabel)
        <div data-panel="{{ $tabKey }}" class="coa-panel {{ $loop->first ? '' : 'hidden' }} space-y-2">
            @foreach($groups[$tabKey] as $group)
                @php $preset = $groupPresets[$group->code] ?? ['label'=>$group->name,'type'=>$group->type,'method'=>'']; @endphp
                <section class="coa-group border bg-white">
                    <div class="coa-group-head flex items-center justify-between gap-2 px-2 py-1.5 text-white">
                        <strong>{{ $group->name }}</strong>
                        <span>Current Balance</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full coa-table">
                            <tbody>
                            @forelse($group->children as $a)
                                <tr>
                                    <td class="font-medium">{{ $a->name }} @if($a->account_no)<span class="text-gray-500">({{ $a->account_no }})</span>@endif</td>
                                    <td class="text-gray-500">{{ $a->code }}</td>
                                    <td class="text-right font-bold">{{ number_format((float)$a->current_balance,2) }}</td>
                                    <td class="text-right whitespace-nowrap">
                                        <a href="{{ route('store-panel.accounting.reports.index', ['report' => 'general-ledger', 'account_id' => $a->id]) }}" class="coa-action" title="View Ledger">View Ledger</a>
                                        @if(!$a->is_system)
                                            <button type="button" class="edit-account coa-action" data-account="{{ base64_encode(json_encode(['id'=>$a->id,'parent_id'=>$a->parent_id,'payment_method_id'=>$a->payment_method_id,'name'=>$a->name,'type'=>$a->type,'account_no'=>$a->account_no,'provider'=>$a->provider,'note'=>$a->note,'status'=>$a->status])) }}">Edit</button>
                                            <form method="POST" action="{{ route('store-panel.accounts.destroy',$a) }}" class="inline" onsubmit="return confirm('Delete this ledger account?')">@csrf @method('DELETE')<button type="submit" class="coa-action">Delete</button></form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-gray-500">No posting account in this section.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($group->code !== 'GROUP-ASSET-CASH' || $group->children->isEmpty())
                        <div class="px-2 py-1.5 border-t">
                            <button type="button" class="sp-btn add-group-account"
                                data-parent="{{ $group->id }}"
                                data-type="{{ $preset['type'] }}"
                                data-method-type="{{ $preset['method'] }}"
                                data-label="{{ $preset['label'] }}">+ Add New {{ $preset['label'] }}</button>
                        </div>
                    @endif
                </section>
            @endforeach
        </div>
    @endforeach
</div>

<div id="accountModal" class="fixed inset-0 z-[9999] hidden bg-black/40 p-3 overflow-y-auto">
    <div class="sp-modal-dialog mx-auto mt-8 w-full max-w-[980px] overflow-hidden rounded-xl bg-white border shadow-xl">
        <form method="POST" id="accountForm" action="{{ route('store-panel.accounts.store') }}">
            @csrf
            <input type="hidden" name="_method" id="accountMethod" value="POST">
            <input type="hidden" name="account_kind" value="ledger">
            <div class="flex items-center justify-between border-b px-3 py-2"><strong id="accountTitle">Add Account</strong><button type="button" class="sp-btn" onclick="closeAccountModal()">Close</button></div>
            <div class="grid md:grid-cols-2 gap-x-5 gap-y-3 p-5 coa-account-form">
                <div class="coa-form-field"><label>Account Section</label><select name="parent_id" id="a_parent" required>@foreach($parents as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
                <div class="coa-form-field"><label>Account Type</label><select name="type" id="a_type" required>@foreach(['asset'=>'Asset','cash'=>'Cash','bank'=>'Bank','liability'=>'Liability','equity'=>'Equity','income'=>'Income','expense'=>'Expense'] as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                <div class="coa-form-field"><label>Account Name</label><input name="name" id="a_name" required></div>
                <div class="coa-form-field"><label>Account Code</label><input name="code" id="a_code" placeholder="Auto if blank"></div>
                <div class="coa-form-field"><label>Payment Method</label><select name="payment_method_id" id="a_method"><option value="">Not linked</option>@foreach($methods as $m)<option value="{{ $m->id }}" data-type="{{ strtolower((string)$m->type) }}" data-code="{{ strtolower((string)$m->code) }}">{{ $m->name }}</option>@endforeach</select></div>
                <div class="coa-form-field"><label>Account / Mobile No.</label><input name="account_no" id="a_no"></div>
                <div class="coa-form-field"><label>Bank / Provider</label><input name="provider" id="a_provider"></div>
                <div class="coa-form-field" id="openingWrap"><label>Opening Balance</label><input name="opening_balance" id="a_opening" type="number" step="0.01" value="0"></div>
                <div class="coa-form-field"><label>Status</label><select name="status" id="a_status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
                <div class="coa-form-field"><label>Note</label><input name="note" id="a_note"></div>
            </div>
            <div class="flex justify-end gap-1 border-t p-2"><button type="button" class="sp-btn" onclick="closeAccountModal()">Cancel</button><button type="submit" class="sp-btn">Save Account</button></div>
        </form>
    </div>
</div>
@endsection

@push('style')
<style>
.coa-group-head{background:#107980}.coa-table td{border:1px solid #d8e0e0;padding:5px 7px}.coa-table td:nth-child(1){width:38%}.coa-table td:nth-child(2){width:26%}.coa-table td:nth-child(3){width:18%}.coa-action{display:inline-flex;align-items:center;height:26px;padding:2px 6px;border:1px solid #107980;color:#107980;background:#fff;font-weight:700;margin-left:2px}.coa-action:hover{background:#107980;color:#fff}.coa-tab.is-active{background:#107980!important;color:#fff!important}
.coa-form-field label{display:block;margin-bottom:6px;font-size:12px;font-weight:800;color:#334155}.coa-form-field input,.coa-form-field select{display:block;width:100%;height:42px;border:1px solid #cbd5e1;border-radius:7px;background:#fff;padding:0 12px;line-height:42px}.coa-form-field input:focus,.coa-form-field select:focus{outline:2px solid rgba(16,121,128,.18);border-color:#107980}.coa-account-form .search-select{width:100%}
</style>
@endpush

@push('script')
<script>
const accountModal=document.getElementById('accountModal'), accountForm=document.getElementById('accountForm'), accountBase=`{{ route('store-panel.accounts.index') }}`;
function methodByType(type){const options=[...document.getElementById('a_method').options];const found=options.find(o=>o.dataset.type===type||o.dataset.code===type);return found?found.value:''}
function openAccountModal(a=null,preset={}){
    accountModal.classList.remove('hidden');
    document.getElementById('accountTitle').textContent=a?'Edit Account':`Add ${preset.label||'Account'}`;
    accountForm.action=a?`${accountBase}/${a.id}`:`{{ route('store-panel.accounts.store') }}`;
    document.getElementById('accountMethod').value=a?'PUT':'POST';
    document.getElementById('a_parent').value=a?.parent_id||preset.parent||document.getElementById('a_parent').value;
    document.getElementById('a_type').value=a?.type||preset.type||'asset';
    document.getElementById('a_name').value=a?.name||'';
    document.getElementById('a_code').value=''; document.getElementById('a_code').disabled=!!a;
    document.getElementById('a_method').value=a?.payment_method_id||methodByType(preset.methodType||'');
    document.getElementById('a_no').value=a?.account_no||''; document.getElementById('a_provider').value=a?.provider||'';
    document.getElementById('a_status').value=a?.status||'active'; document.getElementById('a_note').value=a?.note||'';
    document.getElementById('a_opening').value='0'; document.getElementById('openingWrap').classList.toggle('hidden',!!a);
    window.enhanceSelects?.(accountForm);
    accountForm.querySelectorAll('select').forEach(s=>s.dispatchEvent(new Event('sync')));
}
function closeAccountModal(){accountModal.classList.add('hidden')}
document.querySelectorAll('.add-group-account').forEach(b=>b.addEventListener('click',()=>openAccountModal(null,{parent:b.dataset.parent,type:b.dataset.type,methodType:b.dataset.methodType,label:b.dataset.label})));
document.querySelectorAll('.edit-account').forEach(b=>b.addEventListener('click',()=>openAccountModal(JSON.parse(atob(b.dataset.account)))));
document.querySelectorAll('.coa-tab').forEach(b=>b.addEventListener('click',()=>{document.querySelectorAll('.coa-tab').forEach(x=>x.classList.remove('is-active'));b.classList.add('is-active');document.querySelectorAll('.coa-panel').forEach(p=>p.classList.toggle('hidden',p.dataset.panel!==b.dataset.tab));}));
@if($errors->any()) openAccountModal(); @endif
</script>
@endpush
