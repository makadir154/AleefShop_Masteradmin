<?php $__env->startSection('content'); ?>
<div class="sp-compact-page mx-auto max-w-[1600px]">
    <div class="sp-page-head flex flex-wrap items-center justify-between gap-2 mb-2">
        <div>
            <h1 class="font-black">Chart of Accounts</h1>
            <p class="text-gray-500">Create and manage posting accounts by account section.</p>
        </div>
        <div class="flex flex-wrap gap-1">
            <a href="<?php echo e(route('store-panel.accounting.journals.index')); ?>" class="sp-btn">Journal / Voucher</a>
            <a href="<?php echo e(route('store-panel.accounting.reports.index')); ?>" class="sp-btn">Financial Reports</a>
            <button type="button" class="sp-btn" onclick="openAccountModal()">+ Add Account</button>
        </div>
    </div>

    <?php if(session('success')): ?><div class="border bg-green-50 p-2 text-green-800 mb-2"><?php echo e(session('success')); ?></div><?php endif; ?>
    <?php if($errors->any()): ?><div class="border bg-red-50 p-2 text-red-800 mb-2"><?php echo e($errors->first()); ?></div><?php endif; ?>

    <div class="flex flex-wrap gap-1 mb-2" id="tabs">
        <?php $__currentLoopData = $tabs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key=>$label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <button type="button" data-tab="<?php echo e($key); ?>" class="coa-tab sp-btn <?php echo e($loop->first ? 'is-active' : ''); ?>"><?php echo e($label); ?></button>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    <?php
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
    ?>

    <?php $__currentLoopData = $tabs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tabKey=>$tabLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div data-panel="<?php echo e($tabKey); ?>" class="coa-panel <?php echo e($loop->first ? '' : 'hidden'); ?> space-y-2">
            <?php $__currentLoopData = $groups[$tabKey]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php $preset = $groupPresets[$group->code] ?? ['label'=>$group->name,'type'=>$group->type,'method'=>'']; ?>
                <section class="coa-group border bg-white">
                    <div class="coa-group-head flex items-center justify-between gap-2 px-2 py-1.5 text-white">
                        <strong><?php echo e($group->name); ?></strong>
                        <span>Current Balance</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full coa-table">
                            <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $group->children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <tr>
                                    <td class="font-medium"><?php echo e($a->name); ?> <?php if($a->account_no): ?><span class="text-gray-500">(<?php echo e($a->account_no); ?>)</span><?php endif; ?></td>
                                    <td class="text-gray-500"><?php echo e($a->code); ?></td>
                                    <td class="text-right font-bold"><?php echo e(number_format((float)$a->current_balance,2)); ?></td>
                                    <td class="text-right whitespace-nowrap">
                                        <a href="<?php echo e(route('store-panel.accounts.ledger',$a)); ?>" class="coa-action" title="Ledger">Ledger</a>
                                        <?php if(!$a->is_system): ?>
                                            <button type="button" class="edit-account coa-action" data-account="<?php echo e(base64_encode(json_encode(['id'=>$a->id,'parent_id'=>$a->parent_id,'payment_method_id'=>$a->payment_method_id,'name'=>$a->name,'type'=>$a->type,'account_no'=>$a->account_no,'provider'=>$a->provider,'note'=>$a->note,'status'=>$a->status]))); ?>">Edit</button>
                                            <form method="POST" action="<?php echo e(route('store-panel.accounts.destroy',$a)); ?>" class="inline" onsubmit="return confirm('Delete this ledger account?')"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button type="submit" class="coa-action">Delete</button></form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr><td colspan="4" class="text-gray-500">No posting account in this section.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if($group->code !== 'GROUP-ASSET-CASH' || $group->children->isEmpty()): ?>
                        <div class="px-2 py-1.5 border-t">
                            <button type="button" class="sp-btn add-group-account"
                                data-parent="<?php echo e($group->id); ?>"
                                data-type="<?php echo e($preset['type']); ?>"
                                data-method-type="<?php echo e($preset['method']); ?>"
                                data-label="<?php echo e($preset['label']); ?>">+ Add New <?php echo e($preset['label']); ?></button>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>

<div id="accountModal" class="fixed inset-0 z-[9999] hidden bg-black/40 p-3 overflow-y-auto">
    <div class="sp-modal-dialog mx-auto mt-8 w-full max-w-[980px] overflow-hidden rounded-xl bg-white border shadow-xl">
        <form method="POST" id="accountForm" action="<?php echo e(route('store-panel.accounts.store')); ?>">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="_method" id="accountMethod" value="POST">
            <input type="hidden" name="account_kind" value="ledger">
            <div class="flex items-center justify-between border-b px-3 py-2"><strong id="accountTitle">Add Account</strong><button type="button" class="sp-btn" onclick="closeAccountModal()">Close</button></div>
            <div class="grid md:grid-cols-2 gap-x-5 gap-y-3 p-5 coa-account-form">
                <div class="coa-form-field"><label>Account Section</label><select name="parent_id" id="a_parent" required><?php $__currentLoopData = $parents; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($p->id); ?>"><?php echo e($p->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
                <div class="coa-form-field"><label>Account Type</label><select name="type" id="a_type" required><?php $__currentLoopData = ['asset'=>'Asset','cash'=>'Cash','bank'=>'Bank','liability'=>'Liability','equity'=>'Equity','income'=>'Income','expense'=>'Expense']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k=>$v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>"><?php echo e($v); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
                <div class="coa-form-field"><label>Account Name</label><input name="name" id="a_name" required></div>
                <div class="coa-form-field"><label>Account Code</label><input name="code" id="a_code" placeholder="Auto if blank"></div>
                <div class="coa-form-field"><label>Payment Method</label><select name="payment_method_id" id="a_method"><option value="">Not linked</option><?php $__currentLoopData = $methods; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($m->id); ?>" data-type="<?php echo e(strtolower((string)$m->type)); ?>" data-code="<?php echo e(strtolower((string)$m->code)); ?>"><?php echo e($m->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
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
<?php $__env->stopSection(); ?>

<?php $__env->startPush('style'); ?>
<style>
.coa-group-head{background:#107980}.coa-table td{border:1px solid #d8e0e0;padding:5px 7px}.coa-table td:nth-child(1){width:38%}.coa-table td:nth-child(2){width:26%}.coa-table td:nth-child(3){width:18%}.coa-action{display:inline-flex;align-items:center;height:26px;padding:2px 6px;border:1px solid #107980;color:#107980;background:#fff;font-weight:700;margin-left:2px}.coa-action:hover{background:#107980;color:#fff}.coa-tab.is-active{background:#107980!important;color:#fff!important}
.coa-form-field label{display:block;margin-bottom:6px;font-size:12px;font-weight:800;color:#334155}.coa-form-field input,.coa-form-field select{display:block;width:100%;height:42px;border:1px solid #cbd5e1;border-radius:7px;background:#fff;padding:0 12px;line-height:42px}.coa-form-field input:focus,.coa-form-field select:focus{outline:2px solid rgba(16,121,128,.18);border-color:#107980}.coa-account-form .search-select{width:100%}
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startPush('script'); ?>
<script>
const accountModal=document.getElementById('accountModal'), accountForm=document.getElementById('accountForm'), accountBase=`<?php echo e(route('store-panel.accounts.index')); ?>`;
function methodByType(type){const options=[...document.getElementById('a_method').options];const found=options.find(o=>o.dataset.type===type||o.dataset.code===type);return found?found.value:''}
function openAccountModal(a=null,preset={}){
    accountModal.classList.remove('hidden');
    document.getElementById('accountTitle').textContent=a?'Edit Account':`Add ${preset.label||'Account'}`;
    accountForm.action=a?`${accountBase}/${a.id}`:`<?php echo e(route('store-panel.accounts.store')); ?>`;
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
<?php if($errors->any()): ?> openAccountModal(); <?php endif; ?>
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/accounts/index.blade.php ENDPATH**/ ?>