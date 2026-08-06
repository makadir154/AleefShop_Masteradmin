<?php $__env->startSection('content'); ?>
<div class="flex-1 overflow-auto p-4 lg:p-8">
  <div class="max-w-3xl mx-auto space-y-4">

    <div class="flex items-center justify-between">
      <h1 class="text-3xl font-bold"><?php echo e($mode==='create' ? 'Add Deposit' : 'Edit Deposit'); ?></h1>
      <a href="<?php echo e(route('store-panel.cash.deposits.index')); ?>" class="h-10 px-5 border-2 border-gray-900 inline-flex items-center">Back</a>
    </div>

    <?php if($errors->any()): ?>
      <div class="p-3 border-2 border-red-600 bg-red-50">
        <ul class="list-disc pl-5"><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($e); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul>
      </div>
    <?php endif; ?>

    <form method="POST" action="<?php echo e($action); ?>" class="bg-white border-2 border-gray-200 p-5 space-y-4">
      <?php echo csrf_field(); ?>
      <?php if($mode==='edit'): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>

      <div>
        <label class="block text-sm font-medium mb-2">Account</label>
        <select name="account_id" class="w-full h-10 px-3 border-2 border-gray-200" required>
          <option value="">Select</option>
          <?php $__currentLoopData = $accounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($a->id); ?>" <?php if(old('account_id', $tx->account_id ?? '')==$a->id): echo 'selected'; endif; ?>><?php echo e($a->name); ?></option>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
      </div>

      <div>
        <label class="block text-sm font-medium mb-2">Deposit From Account <span class="text-gray-400">(optional)</span></label>
        <select name="source_account_id" class="w-full h-10 px-3 border-2 border-gray-200">
          <option value="">External cash / no source account</option>
          <?php $__currentLoopData = $accounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($a->id); ?>" <?php if(old('source_account_id', $sourceAccountId ?? '')==$a->id): echo 'selected'; endif; ?>><?php echo e($a->name); ?></option>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <p class="text-xs text-gray-500 mt-1">Choose a bank/cash account to create a balanced debit and credit entry.</p>
      </div>

      <div class="grid sm:grid-cols-2 gap-3">
        <div>
          <label class="block text-sm font-medium mb-2">Amount</label>
          <input name="amount" type="number" step="0.01" min="0.01" class="w-full h-10 px-3 border-2 border-gray-200"
                 value="<?php echo e(old('amount', $tx->amount ?? '')); ?>" required>
        </div>
        <div>
          <label class="block text-sm font-medium mb-2">Date</label>
          <input name="tx_date" type="date" class="w-full h-10 px-3 border-2 border-gray-200"
                 value="<?php echo e(old('tx_date', $tx->tx_date ?? date('Y-m-d'))); ?>" required>
        </div>
      </div>

      <div class="grid sm:grid-cols-2 gap-3">
        <div>
          <label class="block text-sm font-medium mb-2">Reference No</label>
          <input name="reference_no" type="text" class="w-full h-10 px-3 border-2 border-gray-200"
                 value="<?php echo e(old('reference_no', $tx->reference_no ?? '')); ?>">
        </div>
        <div>
          <label class="block text-sm font-medium mb-2">Remark</label>
          <input name="remark" type="text" class="w-full h-10 px-3 border-2 border-gray-200"
                 value="<?php echo e(old('remark', $tx->remark ?? '')); ?>">
        </div>
      </div>

      <div class="flex justify-end gap-2">
        <button class="h-10 px-6 bg-green-900 text-white"><?php echo e($mode==='create' ? 'Save' : 'Update'); ?></button>
      </div>
    </form>

  </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/store_panel/account_cash/deposit_form.blade.php ENDPATH**/ ?>