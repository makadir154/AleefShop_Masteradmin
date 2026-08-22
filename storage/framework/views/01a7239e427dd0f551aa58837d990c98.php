<?php $__env->startSection('content'); ?>


<div class="flex-1 overflow-auto p-4 lg:p-8">
  <div class="max-w-7xl mx-auto space-y-6">

    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
      <div>
        <h1 class="text-3xl font-bold text-gray-900">Cash Ledger</h1>
        <p class="text-gray-500 mt-1">All deposits, withdraws and transfers.</p>
      </div>
      <div class="flex gap-2 flex-wrap">
        <a href="<?php echo e(route('store-panel.cash.deposits.create')); ?>"
           class="h-10 px-4 inline-flex items-center border-2 border-gray-900 hover:bg-gray-50 font-medium">
          Deposit
        </a>
        <a href="<?php echo e(route('store-panel.cash.withdraws.create')); ?>"
           class="h-10 px-4 inline-flex items-center border-2 border-gray-900 hover:bg-gray-50 font-medium">
          Withdraw
        </a>
        <a href="<?php echo e(route('store-panel.cash.transfers.create')); ?>"
           class="h-10 px-4 inline-flex items-center border-2 border-gray-900 hover:bg-gray-50 font-medium">
          Transfer
        </a>
      </div>
    </div>

    
    <form class="bg-white border-2 border-gray-200 p-4 flex flex-col lg:flex-row gap-3 lg:items-end">
      <div class="flex-1">
        <label class="block text-xs font-medium mb-1">Account</label>
        <select name="account_id"
                class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
          <option value="">All</option>
          <?php $__currentLoopData = $accounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($a->id); ?>" <?php if((string)($accountId ?? '') === (string)$a->id): echo 'selected'; endif; ?>><?php echo e($a->name); ?></option>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
      </div>

      <div>
        <label class="block text-xs font-medium mb-1">Type</label>
        <select name="type"
                class="h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
          <option value="">All</option>
          <option value="cash_deposit" <?php if(($type ?? '') === 'cash_deposit'): echo 'selected'; endif; ?>>Cash Deposit</option>
          <option value="cash_withdraw" <?php if(($type ?? '') === 'cash_withdraw'): echo 'selected'; endif; ?>>Cash Withdraw</option>
          <option value="transfer" <?php if(($type ?? '') === 'transfer'): echo 'selected'; endif; ?>>Transfer</option>
        </select>
      </div>

      <div>
        <label class="block text-xs font-medium mb-1">From</label>
        <input type="date" name="from" value="<?php echo e($from ?? ''); ?>"
               class="h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
      </div>

      <div>
        <label class="block text-xs font-medium mb-1">To</label>
        <input type="date" name="to" value="<?php echo e($to ?? ''); ?>"
               class="h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
      </div>

      <div class="flex gap-2">
        <button class="h-10 px-5 bg-green-900 hover:bg-gray-800 text-white font-medium">Filter</button>
        <a href="<?php echo e(route('store-panel.cash.ledger')); ?>"
           class="h-10 px-5 inline-flex items-center border-2 border-gray-200 hover:border-gray-900 hover:bg-gray-50 font-medium">
          Reset
        </a>
      </div>
    </form>

    
    <div class="bg-white border-2 border-gray-200 overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b-2 border-gray-200">
          <tr>
            <th class="text-left py-3 px-4 font-bold">Date</th>
            <th class="text-left py-3 px-4 font-bold">Account</th>
            <th class="text-left py-3 px-4 font-bold">Type</th>
            <th class="text-left py-3 px-4 font-bold">Remark</th>
            <th class="text-left py-3 px-4 font-bold">Ref</th>
            <th class="text-right py-3 px-4 font-bold">Debit</th>
            <th class="text-right py-3 px-4 font-bold">Credit</th>
            <th class="text-left py-3 px-4 font-bold">Transfer</th>
            <th class="text-right py-3 px-4 font-bold">Running</th>
          </tr>
        </thead>

        <tbody class="divide-y divide-gray-200">
          <?php $running = null; ?>

          <?php $__empty_1 = true; $__currentLoopData = $q; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <?php
              // Type badge label
              $typeLabel = match($t->type){
                'cash_deposit' => 'Deposit',
                'cash_withdraw' => 'Withdraw',
                'transfer' => 'Transfer',
                default => $t->type
              };

              // Transfer from/to show
              $pair = $t->group_uuid ? ($transferPairs[$t->group_uuid] ?? null) : null;
              $fromName = $pair['debit']?->account?->name ?? null;
              $toName   = $pair['credit']?->account?->name ?? null;

              // Running balance only when single account selected
              if (!empty($accountId) && (string)$t->account_id === (string)$accountId) {
                  if ($running === null) $running = 0;
                  if ($t->dc === 'credit') $running += (float)$t->amount;
                  else $running -= (float)$t->amount;
              }
            ?>

            <tr class="hover:bg-gray-50">
              <td class="py-3 px-4"><?php echo e(optional($t->tx_date)->format('Y-m-d')); ?></td>

              <td class="py-3 px-4"><?php echo e($t->account?->name ?? '-'); ?></td>

              <td class="py-3 px-4">
                <span class="px-2 py-1 text-xs border-2 border-gray-200 inline-flex
                  <?php if($t->type==='cash_deposit'): ?> border-green-200 text-green-700
                  <?php elseif($t->type==='cash_withdraw'): ?> border-red-200 text-red-700
                  <?php elseif($t->type==='transfer'): ?> border-blue-200 text-blue-700
                  <?php endif; ?>
                ">
                  <?php echo e($typeLabel); ?>

                </span>
              </td>

              <td class="py-3 px-4"><?php echo e($t->remark ?? '-'); ?></td>

              <td class="py-3 px-4 font-mono text-xs"><?php echo e($t->reference_no ?? '-'); ?></td>

              <td class="py-3 px-4 text-right font-mono">
                <?php echo e($t->dc === 'debit' ? number_format((float)$t->amount,2) : '-'); ?>

              </td>

              <td class="py-3 px-4 text-right font-mono">
                <?php echo e($t->dc === 'credit' ? number_format((float)$t->amount,2) : '-'); ?>

              </td>

              <td class="py-3 px-4 text-xs">
                <?php if($t->type === 'transfer' && $t->group_uuid): ?>
                  <span class="font-medium"><?php echo e($fromName ?? '-'); ?></span>
                  <span class="mx-1 text-gray-400">→</span>
                  <span class="font-medium"><?php echo e($toName ?? '-'); ?></span>
                  <div class="font-mono text-[11px] text-gray-400"><?php echo e($t->group_uuid); ?></div>
                <?php else: ?>
                  <span class="text-gray-400">-</span>
                <?php endif; ?>
              </td>

              <td class="py-3 px-4 text-right font-mono">
                <?php if(!empty($accountId) && (string)$t->account_id === (string)$accountId): ?>
                  <?php echo e(number_format((float)$running, 2)); ?>

                <?php else: ?>
                  <span class="text-gray-400">-</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr>
              <td colspan="9" class="py-8 px-4 text-center text-gray-500">No transactions found.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="pt-2">
      <?php echo e($q->links()); ?>

    </div>

  </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/account_cash/ledger.blade.php ENDPATH**/ ?>