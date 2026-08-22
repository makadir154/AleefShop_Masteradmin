<?php $__env->startSection('content'); ?>
<?php
    $isCustomer=$kind==='customer';
    $editing=(bool)$payment;
    $pageTitle=($editing?'Edit ':'New ').($isCustomer?'Customer Payment':'Supplier Payment');
?>
<div class="sp-payment-page">
    <div class="mb-2 flex items-center justify-between gap-2">
        <div><h1 class="text-3xl font-black"><?php echo e($pageTitle); ?></h1><p class="sp-muted">Rapid Sale-style payment allocation. Any unallocated amount remains as party advance.</p></div>
        <a href="<?php echo e(route('store-panel.'.$kind.'_payments.index')); ?>" class="sp-action-ghost">Payment List</a>
    </div>
    <?php if($errors->any()): ?><div class="mb-2 border border-red-300 bg-red-50 p-2 text-red-700"><ul class="list-disc pl-5"><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($e); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul></div><?php endif; ?>

    <form method="POST" enctype="multipart/form-data" action="<?php echo e($payment?route('store-panel.'.$kind.'_payments.update',$payment):route('store-panel.'.$kind.'_payments.store')); ?>" class="sp-payment-editor" data-payment-form>
        <?php echo csrf_field(); ?> <?php if($payment): ?><?php echo method_field('PUT'); ?><?php endif; ?>
        <div class="sp-payment-grid">
            <div class="sp-payment-fields">
                <div><label class="block font-bold">Date *</label><input type="date" name="payment_date" value="<?php echo e(old('payment_date',$payment?->payment_date?->format('Y-m-d')??now()->toDateString())); ?>" class="w-full border" required></div>
                <div><label class="block font-bold"><?php echo e($partyLabel); ?> *</label><select id="party" name="<?php echo e($partyField); ?>" class="w-full border searchable" data-searchable data-placeholder="Select <?php echo e($partyLabel); ?>" required><option value="">Select <?php echo e($partyLabel); ?></option><?php $__currentLoopData = $parties; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($p->id); ?>" <?php if((string)old($partyField,$partyId)===(string)$p->id): echo 'selected'; endif; ?>><?php echo e($p->name); ?><?php echo e(($p->code??null)?' · '.$p->code:''); ?><?php echo e(($p->phone??null)?' · '.$p->phone:''); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
                <div><label class="block font-bold">Payment Method *</label><select id="method" name="payment_method_id" class="w-full border searchable" data-searchable required><option value="">Select Method</option><?php $__currentLoopData = $methods; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($m->id); ?>" data-code="<?php echo e(strtolower($m->code??$m->type)); ?>" <?php if((string)old('payment_method_id',$payment?->payment_method_id)===(string)$m->id): echo 'selected'; endif; ?>><?php echo e($m->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
                <div><label class="block font-bold">Cash / Bank Account *</label><select id="account" name="account_id" class="w-full border searchable" data-searchable required><option value="">Select Account</option><?php $__currentLoopData = $accounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($a->id); ?>" data-method="<?php echo e($a->payment_method_id); ?>" <?php if((string)old('account_id',$payment?->account_id)===(string)$a->id): echo 'selected'; endif; ?>><?php echo e($a->code); ?> - <?php echo e($a->name); ?><?php echo e($a->account_no?' · '.$a->account_no:''); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
                <div><label class="block font-bold"><?php echo e($isCustomer?'Received Amount':'Paid Amount'); ?> *</label><input id="amount" type="number" step="0.01" min="0.01" name="amount" value="<?php echo e(old('amount',$payment?->amount)); ?>" class="w-full border text-right font-black" required><div class="sp-muted mt-1">Amount above selected dues will be saved as advance.</div></div>
                <div><label class="block font-bold">Reference / Slip No</label><input name="reference" value="<?php echo e(old('reference',$payment?->reference)); ?>" class="w-full border"></div>
                <div class="mobile-extra"><label class="block font-bold">Mobile Number</label><input name="mobile_number" value="<?php echo e(old('mobile_number',$payment?->mobile_number)); ?>" class="w-full border"></div>
                <div class="mobile-extra"><label class="block font-bold">Transaction No</label><input name="transaction_no" value="<?php echo e(old('transaction_no',$payment?->transaction_no)); ?>" class="w-full border"></div>
                <div class="cheque-extra"><label class="block font-bold">Cheque No</label><input name="cheque_no" value="<?php echo e(old('cheque_no',$payment?->cheque_no)); ?>" class="w-full border"></div>
                <div class="cheque-extra"><label class="block font-bold">Bank Name</label><input name="cheque_bank_name" value="<?php echo e(old('cheque_bank_name',$payment?->cheque_bank_name)); ?>" class="w-full border"></div>
                <div class="cheque-extra"><label class="block font-bold">Branch Name</label><input name="cheque_branch_name" value="<?php echo e(old('cheque_branch_name',$payment?->cheque_branch_name)); ?>" class="w-full border"></div>
                <div class="cheque-extra grid grid-cols-2 gap-2"><div><label class="block font-bold">Issue Date</label><input type="date" name="cheque_issue_date" value="<?php echo e(old('cheque_issue_date',$payment?->cheque_issue_date?->format('Y-m-d'))); ?>" class="w-full border"></div><div><label class="block font-bold">Encash Date</label><input type="date" name="cheque_encash_date" value="<?php echo e(old('cheque_encash_date',$payment?->cheque_encash_date?->format('Y-m-d'))); ?>" class="w-full border"></div></div>
                <div><label class="block font-bold">Note</label><textarea name="notes" class="w-full border"><?php echo e(old('notes',$payment?->notes)); ?></textarea></div>
                <div><label class="block font-bold">Attachment</label><input type="file" name="attachment" class="w-full border text-xs"></div>
            </div>

            <div class="sp-payment-allocation">
                <div class="mb-1 flex items-center justify-between gap-2">
                    <div><strong>Outstanding Allocation</strong><div id="partyDueSummary" class="sp-muted">Select a <?php echo e(strtolower($partyLabel)); ?> to see outstanding documents.</div></div>
                    <button id="autoAllocate" type="button">Auto Allocate FIFO</button>
                </div>
                <div class="sp-table-scroll border"><table class="w-full"><thead class="bg-gray-100"><tr><th class="text-left">Date</th><th class="text-left"><?php echo e($isCustomer?'Invoice No':'Purchase No'); ?></th><th class="text-right">Total</th><th class="text-right">Due</th><th class="text-right">Amount</th><?php if($isCustomer): ?><th class="text-right">Discount</th><?php endif; ?></tr></thead><tbody id="allocationRows"><tr><td colspan="<?php echo e($isCustomer?6:5); ?>" class="text-center text-gray-400">No party selected.</td></tr></tbody></table></div>
            </div>
        </div>

        <div class="sp-payment-summary">
            <div><div class="sp-muted">Payment Amount</div><strong id="sumPayment">0.00</strong></div>
            <div><div class="sp-muted">Allocated</div><strong id="sumAllocated">0.00</strong></div>
            <div><div class="sp-muted">Advance / Unallocated</div><strong id="sumAdvance">0.00</strong></div>
        </div>
        <div class="sp-payment-actions">
            <a href="<?php echo e(route('store-panel.'.$kind.'_payments.index')); ?>" class="sp-action-ghost">Cancel</a>
            <button type="submit"><?php echo e($editing?'Update':'Save'); ?></button>
            <?php if (! ($editing)): ?><button type="submit" name="save_new" value="1">Save &amp; New</button><?php endif; ?>
        </div>
    </form>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('script'); ?>
<script>
(function(){
 const kind=<?php echo json_encode($kind, 15, 512) ?>, partyField=<?php echo json_encode($partyField, 15, 512) ?>, paymentId=<?php echo json_encode($payment?->id, 15, 512) ?>, party=document.getElementById('party'), amount=document.getElementById('amount'), method=document.getElementById('method'), account=document.getElementById('account'), body=document.getElementById('allocationRows'), dueSummary=document.getElementById('partyDueSummary');
 let docs=<?php echo json_encode($documents->values(), 15, 512) ?>;
 function methodUI(){const opt=method.options[method.selectedIndex],code=(opt?.dataset.code||'').toLowerCase();document.querySelectorAll('.mobile-extra').forEach(x=>x.style.display=['mobile','bkash','nagad','rocket'].includes(code)?'block':'none');document.querySelectorAll('.cheque-extra').forEach(x=>x.style.display=['cheque','check'].includes(code)?'block':'none');[...account.options].forEach((o,i)=>{if(!i)return;o.hidden=!!method.value&&o.dataset.method&&o.dataset.method!==method.value;});if(account.selectedOptions[0]?.hidden){account.value='';account.dispatchEvent(new Event('sync'));}}
 function render(){body.innerHTML='';let due=0;docs.forEach((d,i)=>{due+=Number(d.due||0);const tr=document.createElement('tr');tr.className='border-t';tr.innerHTML=`<td>${esc(d.date||'')}</td><td class="font-semibold">${esc(d.label)}<input type="hidden" name="allocations[${i}][key]" value="${esc(d.key)}"></td><td class="text-right">${money(d.total)}</td><td class="text-right font-bold">${money(d.due)}</td><td><input class="alloc w-[95px] border text-right float-right" type="number" step="0.01" min="0" max="${d.due}" name="allocations[${i}][amount]" value="${d.current_amount||''}"></td>${kind==='customer'?`<td><input class="disc w-[85px] border text-right float-right" type="number" step="0.01" min="0" max="${d.due}" name="allocations[${i}][discount]" value="${d.current_discount||''}"></td>`:''}`;body.appendChild(tr);});if(!docs.length)body.innerHTML=`<tr><td colspan="${kind==='customer'?6:5}" class="text-center text-gray-400">No outstanding document found.</td></tr>`;dueSummary.textContent=party.value?`Outstanding: ${money(due)} · ${docs.length} document(s)`:`Select a ${kind} to see outstanding documents.`;body.querySelectorAll('input').forEach(x=>x.addEventListener('input',summary));summary();}
 async function loadDocs(){if(!party.value){docs=[];render();return;}const base=kind==='customer'?<?php echo json_encode(route('store-panel.customer_payments.documents'), 15, 512) ?>:<?php echo json_encode(route('store-panel.supplier_payments.documents'), 15, 512) ?>;const u=new URL(base,location.origin);u.searchParams.set(partyField,party.value);if(paymentId)u.searchParams.set('payment_id',paymentId);const r=await fetch(u,{headers:{'Accept':'application/json'}});const j=await r.json();docs=j.items||[];render();}
 function summary(){const pay=parseFloat(amount.value)||0, allocated=[...document.querySelectorAll('.alloc')].reduce((s,x)=>s+(parseFloat(x.value)||0),0);document.getElementById('sumPayment').textContent=money(pay);document.getElementById('sumAllocated').textContent=money(allocated);document.getElementById('sumAdvance').textContent=money(Math.max(0,pay-allocated));}
 function auto(){let left=parseFloat(amount.value)||0;document.querySelectorAll('.alloc').forEach((x,i)=>{const take=Math.min(left,parseFloat(docs[i]?.due)||0);x.value=take>0?take.toFixed(2):'';left-=take;});summary();}
 function money(v){return Number(v||0).toFixed(2)} function esc(v){return String(v??'').replace(/[&<>'"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]));}
 party.addEventListener('change',loadDocs);amount.addEventListener('input',summary);method.addEventListener('change',methodUI);document.getElementById('autoAllocate').addEventListener('click',auto);methodUI();render();if(party.value&&!docs.length)loadDocs();
})();
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/payments/form.blade.php ENDPATH**/ ?>