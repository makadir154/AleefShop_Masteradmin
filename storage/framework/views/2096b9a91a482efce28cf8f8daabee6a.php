<?php $__env->startSection('content'); ?>
<div class="flex-1 overflow-auto p-4 lg:p-8 bg-gray-50">
<div class="mx-auto max-w-[1500px] space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div><h1 class="text-3xl font-black text-gray-900">Journal / Voucher</h1><p class="text-gray-500">Double-entry vouchers linked to every Store Panel transaction.</p></div>
        <button onclick="document.getElementById('journalModal').classList.remove('hidden')" class="h-10 bg-green-900 px-5 font-bold text-white">+ New Journal Voucher</button>
    </div>
    <?php echo $__env->make('store-panel::accounting.partials.date_filter', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <div class="border-2 border-gray-200 bg-white">
      <div class="p-4 border-b-2 border-gray-200 flex justify-between"><b>Journal Register</b><span class="text-sm text-gray-500"><?php echo e($range['label']); ?></span></div>
      <div class="overflow-x-auto"><table class="w-full text-sm"><thead class="bg-gray-100"><tr><th class="p-3 text-left">Date</th><th class="p-3 text-left">Journal No</th><th class="p-3 text-left">Type / Source</th><th class="p-3 text-left">Reference</th><th class="p-3 text-left">Description</th><th class="p-3 text-right">Debit</th><th class="p-3 text-right">Credit</th><th class="p-3"></th></tr></thead><tbody>
      <?php $__empty_1 = true; $__currentLoopData = $journals; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $j): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><tr class="border-t"><td class="p-3"><?php echo e(optional($j->journal_date)->format('d-m-Y')); ?></td><td class="p-3 font-bold"><?php echo e($j->journal_no); ?></td><td class="p-3"><?php echo e(ucfirst($j->journal_type)); ?><div class="text-xs text-gray-500"><?php echo e($j->source_type); ?></div></td><td class="p-3"><?php echo e($j->source_no ?: '-'); ?></td><td class="p-3"><?php echo e($j->description); ?></td><td class="p-3 text-right font-semibold"><?php echo e(number_format($j->total_debit,2)); ?></td><td class="p-3 text-right font-semibold"><?php echo e(number_format($j->total_credit,2)); ?></td><td class="p-3 text-right"><a class="underline font-semibold" href="<?php echo e(route('store-panel.accounting.journals.show',$j)); ?>">View</a></td></tr>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="8" class="p-10 text-center text-gray-500">No journal found.</td></tr><?php endif; ?>
      </tbody></table></div><div class="p-4"><?php echo e($journals->links()); ?></div>
    </div>
</div></div>
<div id="journalModal" class="fixed inset-0 z-[9999] hidden bg-black/40 p-4 overflow-y-auto">
 <div class="mx-auto mt-8 max-w-4xl bg-white border-2 border-gray-900 shadow-2xl">
  <form method="POST" action="<?php echo e(route('store-panel.accounting.journals.store')); ?>"><?php echo csrf_field(); ?>
  <div class="p-4 border-b-2 flex justify-between"><b class="text-xl">New Journal Voucher</b><button type="button" onclick="document.getElementById('journalModal').classList.add('hidden')">✕</button></div>
  <div class="p-5 space-y-4">
   <?php if($errors->any()): ?><div class="border-2 border-red-300 bg-red-50 p-3 text-sm text-red-700"><?php echo e($errors->first()); ?></div><?php endif; ?>
   <div class="grid md:grid-cols-4 gap-3"><input type="date" name="journal_date" value="<?php echo e(old('journal_date',date('Y-m-d'))); ?>" class="h-10 border-2 px-3" required><select name="journal_type" class="h-10 border-2 px-3"><option value="manual">Journal</option><option value="receipt">Receipt</option><option value="payment">Payment</option><option value="contra">Contra</option></select><input name="reference" placeholder="Reference" class="h-10 border-2 px-3"><input name="description" placeholder="Description" class="h-10 border-2 px-3" required></div>
   <div class="overflow-x-auto"><table class="w-full text-sm" id="voucherLines"><thead class="bg-gray-100"><tr><th class="p-2 text-left">Account</th><th class="p-2">Narration</th><th class="p-2 w-32">Debit</th><th class="p-2 w-32">Credit</th><th class="w-10"></th></tr></thead><tbody></tbody></table></div>
   <button type="button" id="addLine" class="border-2 border-gray-900 px-4 py-2 font-semibold">+ Add Line</button>
  </div><div class="border-t-2 p-4 flex justify-end gap-2"><button type="button" onclick="document.getElementById('journalModal').classList.add('hidden')" class="border-2 px-5 py-2">Cancel</button><button class="bg-green-900 text-white px-6 py-2 font-bold">Post Journal</button></div></form>
 </div>
</div>
<?php $__env->stopSection(); ?>
<?php $__env->startPush('script'); ?>
<script>
(()=>{let i=0;const body=document.querySelector('#voucherLines tbody');const options=`<?php $__currentLoopData = $accounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($a->id); ?>"><?php echo e(addslashes(($a->code?:'').' - '.$a->name)); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>`;
function add(){const n=i++;body.insertAdjacentHTML('beforeend',`<tr class="border-t"><td class="p-2"><select name="lines[${n}][account_id]" class="w-full h-9 border-2 px-2" required><option value="">Select account</option>${options}</select></td><td class="p-2"><input name="lines[${n}][narration]" class="w-full h-9 border-2 px-2"></td><td class="p-2"><input name="lines[${n}][debit]" type="number" min="0" step="0.01" value="0" class="w-full h-9 border-2 px-2 text-right"></td><td class="p-2"><input name="lines[${n}][credit]" type="number" min="0" step="0.01" value="0" class="w-full h-9 border-2 px-2 text-right"></td><td><button type="button" onclick="this.closest('tr').remove()">✕</button></td></tr>`)}
document.getElementById('addLine').onclick=add;add();add();<?php if($errors->any()): ?>document.getElementById('journalModal').classList.remove('hidden');<?php endif; ?>})();
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/accounting/journals/index.blade.php ENDPATH**/ ?>