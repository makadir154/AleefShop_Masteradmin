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
                <div>
                    <label class="block font-bold"><?php echo e($partyLabel); ?> *</label>
                    <select id="party" name="<?php echo e($partyField); ?>" class="w-full border searchable" data-searchable data-placeholder="<?php echo e($isCustomer ? 'Search customer name / phone / code' : 'Search '.$partyLabel); ?>" required>
                        <option value=""><?php echo e($isCustomer ? 'Select customer' : 'Select '.$partyLabel); ?></option>
                        <?php $__currentLoopData = $parties; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php ($partyName = $isCustomer ? ($p->display_name ?? $p->name ?? ('Customer #'.$p->id)) : ($p->name ?? ($p->company_name ?? ($partyLabel.' #'.$p->id)))); ?>
                            <option value="<?php echo e($p->id); ?>" <?php if((string)old($partyField,$partyId)===(string)$p->id): echo 'selected'; endif; ?>><?php echo e($partyName); ?><?php echo e(($p->code??null) ? ' · '.$p->code : ''); ?><?php echo e(($p->phone??null) ? ' · '.$p->phone : ''); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <?php if($isCustomer): ?>
                        <p class="sp-muted mt-1">Search and select the customer by name, customer code or phone number.</p>
                    <?php endif; ?>
                </div>
                <div><label class="block font-bold">Payment Account *</label><select id="account" name="account_id" class="w-full border searchable" data-searchable data-placeholder="Search cash / bank / mobile bank account" required><option value="">Select Account</option><?php $__currentLoopData = $accounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($a->id); ?>" data-code="<?php echo e(strtolower((string)($a->method?->code ?? $a->method?->type ?? $a->type ?? ''))); ?>" data-provider="<?php echo e(strtolower((string)($a->provider ?? ''))); ?>" <?php if((string)old('account_id',$payment?->account_id)===(string)$a->id): echo 'selected'; endif; ?>><?php echo e($a->code); ?> - <?php echo e($a->name); ?><?php echo e($a->account_no?' · '.$a->account_no:''); ?><?php echo e($a->provider?' · '.$a->provider:''); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select><div class="sp-muted mt-1">Cash, bank and mobile-bank transaction accounts only.</div></div>
                <div><label class="block font-bold"><?php echo e($isCustomer?'Received Amount':'Paid Amount'); ?> *</label><input id="amount" type="number" step="0.01" min="0.01" name="amount" value="<?php echo e(old('amount',$payment?->amount)); ?>" class="w-full border text-right font-black" required><div class="sp-muted mt-1">Amount above selected dues will be saved as advance.</div></div>
                <div><label class="block font-bold">Reference / Slip No</label><input name="reference" value="<?php echo e(old('reference',$payment?->reference)); ?>" class="w-full border"></div>
                <div class="mobile-extra"><label class="block font-bold">Mobile Number</label><input name="mobile_number" value="<?php echo e(old('mobile_number',$payment?->mobile_number)); ?>" class="w-full border"></div>
                <div class="mobile-extra"><label class="block font-bold">Transaction No</label><input name="transaction_no" value="<?php echo e(old('transaction_no',$payment?->transaction_no)); ?>" class="w-full border"></div>
                <div class="cheque-extra"><label class="block font-bold">Cheque No</label><input name="cheque_no" value="<?php echo e(old('cheque_no',$payment?->cheque_no)); ?>" class="w-full border"></div>
                <div class="cheque-extra"><label class="block font-bold">Bank Name</label><input name="cheque_bank_name" value="<?php echo e(old('cheque_bank_name',$payment?->cheque_bank_name)); ?>" class="w-full border"></div>
                <div class="cheque-extra"><label class="block font-bold">Branch Name</label><input name="cheque_branch_name" value="<?php echo e(old('cheque_branch_name',$payment?->cheque_branch_name)); ?>" class="w-full border"></div>
                <div class="cheque-extra grid grid-cols-2 gap-2"><div><label class="block font-bold">Issue Date</label><input type="date" name="cheque_issue_date" value="<?php echo e(old('cheque_issue_date',$payment?->cheque_issue_date?->format('Y-m-d'))); ?>" class="w-full border"></div><div><label class="block font-bold">Encash Date</label><input type="date" name="cheque_encash_date" value="<?php echo e(old('cheque_encash_date',$payment?->cheque_encash_date?->format('Y-m-d'))); ?>" class="w-full border"></div></div>
                <div><label class="block font-bold">Note</label><textarea name="notes" class="w-full border"><?php echo e(old('notes',$payment?->notes)); ?></textarea></div>
                <div class="space-y-1">
                    <label class="block font-bold">Attachment <span class="text-xs font-normal text-gray-500">(PDF, DOC, DOCX · Max 5 MB)</span></label>
                    <input type="file" name="attachment" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document" class="w-full border text-sm p-2 bg-white">
                    <p class="text-xs text-gray-500">Upload payment voucher, bank slip or supporting document.</p>
                    <?php if($kind==='supplier' && $payment?->attachment_path): ?>
                        <?php ($currentAttachmentName=$payment->attachment_original_name ?: basename($payment->attachment_path)); ?>
                        <div class="flex flex-wrap items-center gap-2 rounded border border-teal-200 bg-teal-50 px-3 py-2 text-sm">
                            <span class="font-semibold text-teal-800">Current file:</span>
                            <span class="min-w-0 truncate text-gray-700"><?php echo e($currentAttachmentName); ?></span>
                            <a href="<?php echo e(route('store-panel.supplier_payments.attachment',$payment)); ?>" class="font-bold text-teal-800 underline" target="_blank">Download</a>
                        </div>
                        <p class="text-xs text-gray-500">Choose another file to replace the current attachment. Leave empty to keep it.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="sp-payment-allocation">
                <div class="mb-1 flex items-center justify-between gap-2">
                    <div><strong>Outstanding Allocation</strong><div id="partyDueSummary" class="sp-muted">Select a <?php echo e(strtolower($partyLabel)); ?> to see outstanding documents.</div></div>
                    <button id="autoAllocate" type="button">Auto Allocate FIFO</button>
                </div>
                <div class="sp-table-scroll border">
                    <table class="w-full">
                        <thead class="bg-gray-100">
                            <tr>
                                <?php if($isCustomer): ?>
                                    <th class="w-[66px] text-center">Select</th>
                                <?php else: ?>
                                    <th class="w-[48px] text-center">SL</th>
                                    <th class="w-[66px] text-center">Select</th>
                                <?php endif; ?>
                                <th class="text-left">Date</th>
                                <th class="text-left"><?php echo e($isCustomer?'Invoice No':'Purchase No'); ?></th>
                                <th class="text-right">Total</th>
                                <th class="text-right">Due</th>
                                <th class="text-right"><?php echo e($isCustomer?'Amount':'Paid Amount'); ?></th>
                                <?php if($isCustomer): ?><th class="text-right">Discount</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody id="allocationRows">
                            <tr><td colspan="7" class="text-center text-gray-400">No party selected.</td></tr>
                        </tbody>
                    </table>
                </div>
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
 const kind=<?php echo json_encode($kind, 15, 512) ?>, partyField=<?php echo json_encode($partyField, 15, 512) ?>, paymentId=<?php echo json_encode($payment?->id, 15, 512) ?>, party=document.getElementById('party'), amount=document.getElementById('amount'), account=document.getElementById('account'), body=document.getElementById('allocationRows'), dueSummary=document.getElementById('partyDueSummary');
 let docs=<?php echo json_encode($documents->values(), 15, 512) ?>;

 function accountUI(){
   const opt=account.options[account.selectedIndex],code=((opt?.dataset.code||'')+' '+(opt?.dataset.provider||'')).toLowerCase();
   const mobile=['mobile','bkash','nagad','rocket'].some(x=>code.includes(x));
   const cheque=['cheque','check'].some(x=>code.includes(x));
   document.querySelectorAll('.mobile-extra').forEach(x=>x.style.display=mobile?'block':'none');
   document.querySelectorAll('.cheque-extra').forEach(x=>x.style.display=cheque?'block':'none');
 }

 function render(){
   body.innerHTML='';
   let due=0;
   docs.forEach((d,i)=>{
     due+=Number(d.due||0);
     const tr=document.createElement('tr');
     const current=Number(d.current_amount||0), currentDiscount=Number(d.current_discount||0), checked=current>0||currentDiscount>0;
     tr.className='border-t';
     tr.classList.toggle('bg-teal-50/40',checked);

     if(kind==='supplier'){
       tr.innerHTML=`<td class="text-center font-mono font-bold">${i+1}</td><td class="text-center"><input class="doc-select h-4 w-4 accent-[#107980]" type="checkbox" data-index="${i}" ${checked?'checked':''} aria-label="Select ${esc(d.label)}"></td><td>${esc(d.date||'—')}</td><td class="font-semibold">${esc(d.label)}<input type="hidden" name="allocations[${i}][key]" value="${esc(d.key)}"></td><td class="text-right font-mono">${money(d.total)}</td><td class="text-right font-mono font-bold">${money(d.due)}</td><td><input class="alloc w-[112px] border text-right font-mono font-bold float-right disabled:bg-gray-100 disabled:text-gray-400" data-index="${i}" type="number" step="0.01" min="0" max="${d.due}" name="allocations[${i}][amount]" value="${checked?money(current):''}" ${checked?'':'disabled'}></td>`;
     }else{
       tr.innerHTML=`<td class="text-center"><input class="doc-select h-4 w-4 accent-[#107980]" type="checkbox" data-index="${i}" ${checked?'checked':''} aria-label="Select ${esc(d.label)}"></td><td>${esc(d.date||'—')}</td><td class="font-semibold">${esc(d.label)}<input type="hidden" name="allocations[${i}][key]" value="${esc(d.key)}"></td><td class="text-right font-mono">${money(d.total)}</td><td class="text-right font-mono font-bold">${money(d.due)}</td><td><input class="alloc w-[95px] border text-right font-mono font-bold float-right disabled:bg-gray-100 disabled:text-gray-400" data-index="${i}" type="number" step="0.01" min="0" max="${d.due}" name="allocations[${i}][amount]" value="${checked?money(current):''}" ${checked?'':'disabled'}></td><td><input class="disc w-[85px] border text-right float-right disabled:bg-gray-100 disabled:text-gray-400" data-index="${i}" type="number" step="0.01" min="0" max="${d.due}" name="allocations[${i}][discount]" value="${checked&&currentDiscount?money(currentDiscount):''}" ${checked?'':'disabled'}></td>`;
     }
     body.appendChild(tr);
   });

   if(!docs.length) body.innerHTML='<tr><td colspan="7" class="text-center text-gray-400">No outstanding document found.</td></tr>';

   body.querySelectorAll('.doc-select').forEach(box=>box.addEventListener('change',()=>{
     const i=Number(box.dataset.index), row=box.closest('tr'), paid=row.querySelector('.alloc'), discount=row.querySelector('.disc');
     row.classList.toggle('bg-teal-50/40',box.checked);
     paid.disabled=!box.checked;
     if(discount) discount.disabled=!box.checked;

     if(box.checked){
       if(discount) discount.value='';
       paid.value=money(Number(docs[i]?.due||0));
     }else{
       paid.value='';
       if(discount) discount.value='';
     }
     syncGlobalAmountFromRows();
   }));

   body.querySelectorAll('.alloc').forEach(input=>input.addEventListener('input',()=>{
     const i=Number(input.dataset.index), row=input.closest('tr'), discount=row.querySelector('.disc');
     const dueAmount=Number(docs[i]?.due||0), disc=Number(discount?.value||0), maxCash=Math.max(0,dueAmount-disc);
     if(Number(input.value||0)>maxCash) input.value=money(maxCash);
     syncGlobalAmountFromRows();
   }));

   body.querySelectorAll('.disc').forEach(input=>input.addEventListener('input',()=>{
     const i=Number(input.dataset.index), row=input.closest('tr'), paid=row.querySelector('.alloc');
     const dueAmount=Number(docs[i]?.due||0), disc=Math.min(Number(input.value||0),dueAmount), maxCash=Math.max(0,dueAmount-disc);
     if(Number(input.value||0)>dueAmount) input.value=money(dueAmount);
     if(Number(paid.value||0)>maxCash) paid.value=money(maxCash);
     syncGlobalAmountFromRows();
   }));

   updateDueSummary(due);
   summary();
 }

 async function loadDocs(){
   if(!party.value){docs=[];render();return;}
   const base=kind==='customer'?<?php echo json_encode(route('store-panel.customer_payments.documents'), 15, 512) ?>:<?php echo json_encode(route('store-panel.supplier_payments.documents'), 15, 512) ?>;
   const u=new URL(base,location.origin);
   u.searchParams.set(partyField,party.value);
   if(paymentId) u.searchParams.set('payment_id',paymentId);
   const r=await fetch(u,{headers:{'Accept':'application/json'}});
   const j=await r.json();
   docs=j.items||[];
   render();
 }

 function updateDueSummary(totalDue){
   const selected=[...body.querySelectorAll('.doc-select:checked')];
   const selectedDue=selected.reduce((sum,x)=>sum+Number(docs[Number(x.dataset.index)]?.due||0),0);
   dueSummary.textContent=party.value
     ?`Outstanding: ${money(totalDue)} · ${docs.length} document(s) · Selected: ${selected.length} / ${money(selectedDue)}`
     :`Select a ${kind} to see outstanding documents.`;
 }

 function selectedPaidTotal(){
   return [...body.querySelectorAll('.doc-select:checked')].reduce((sum,box)=>{
     const paid=box.closest('tr').querySelector('.alloc');
     return sum+(parseFloat(paid?.value)||0);
   },0);
 }

 function syncGlobalAmountFromRows(){
   const total=selectedPaidTotal();
   amount.value=total>0?money(total):'';
   summary();
 }

 function summary(){
   const pay=parseFloat(amount.value)||0;
   const allocated=selectedPaidTotal();
   document.getElementById('sumPayment').textContent=money(pay);
   document.getElementById('sumAllocated').textContent=money(allocated);
   document.getElementById('sumAdvance').textContent=money(Math.max(0,pay-allocated));
   updateDueSummary(docs.reduce((s,d)=>s+Number(d.due||0),0));
 }

 function auto(){
   let left=parseFloat(amount.value)||0;
   if(left<=0) return;
   body.querySelectorAll('.doc-select').forEach((box)=>{
     const i=Number(box.dataset.index), row=box.closest('tr'), paid=row.querySelector('.alloc'), discount=row.querySelector('.disc'), dueAmount=Number(docs[i]?.due||0);
     const take=Math.min(left,dueAmount);
     box.checked=take>0;
     row.classList.toggle('bg-teal-50/40',box.checked);
     paid.disabled=!box.checked;
     if(discount){discount.disabled=!box.checked;discount.value='';}
     paid.value=take>0?money(take):'';
     left=Math.max(0,left-take);
   });
   syncGlobalAmountFromRows();
 }

 function money(v){return Number(v||0).toFixed(2)}
 function esc(v){return String(v??'').replace(/[&<>'"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]));}

 party.addEventListener('change',()=>{if(!paymentId) amount.value='';loadDocs();});
 amount.addEventListener('input',summary);
 account.addEventListener('change',accountUI);
 document.getElementById('autoAllocate').addEventListener('click',auto);
 accountUI();
 render();
 if(party.value&&!docs.length) loadDocs();
})();
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/payments/form.blade.php ENDPATH**/ ?>