<?php $__env->startSection('content'); ?>
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div class="max-w-4xl mx-auto space-y-6">

            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">
                        <?php echo e($mode === 'edit' ? 'Edit Cash Withdraw' : 'Cash Withdraw'); ?>

                    </h1>
                    <p class="text-gray-500 mt-1">Withdraw cash from any account.</p>
                </div>

                <div class="flex gap-2">
                    <a href="<?php echo e(route('store-panel.cash.withdraws.index')); ?>"
                        class="h-10 px-5 inline-flex items-center border-2 border-gray-900 hover:bg-gray-50 font-medium">
                        Back
                    </a>
                    <a href="<?php echo e(route('store-panel.cash.ledger')); ?>"
                        class="h-10 px-5 inline-flex items-center border-2 border-gray-200 hover:border-gray-900 hover:bg-gray-50 font-medium">
                        Ledger
                    </a>
                </div>
            </div>

            <?php if(session('success')): ?>
                <div class="p-3 border-2 border-green-600 bg-green-50"><?php echo e(session('success')); ?></div>
            <?php endif; ?>

            <?php if($errors->any()): ?>
                <div class="p-3 border-2 border-red-600 bg-red-50">
                    <ul class="list-disc pl-5">
                        <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li><?php echo e($e); ?></li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?php echo e($action); ?>" class="bg-white border-2 border-gray-200 p-5 space-y-4">
                <?php echo csrf_field(); ?>
                <?php if($mode === 'edit'): ?>
                    <?php echo method_field('PUT'); ?>
                <?php endif; ?>

                <div>
                    <label class="block text-sm font-medium mb-2">Account</label>
                    <select name="account_id"
                        class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none" required>
                        <option value="">Select account</option>
                        <?php $__currentLoopData = $accounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($a->id); ?>" <?php if(old('account_id', $tx->account_id ?? '') == $a->id): echo 'selected'; endif; ?>>
                                <?php echo e($a->name); ?>

                            </option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>

                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium mb-2">Amount</label>
                        <input name="amount" type="number" step="0.01" min="0.01"
                            value="<?php echo e(old('amount', $tx->amount ?? '')); ?>"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none"
                            required>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2">Date</label>
                        <input name="tx_date" type="date"
                            value="<?php echo e(old('tx_date', isset($tx) && !empty($tx->tx_date) ? \Illuminate\Support\Carbon::parse($tx->tx_date)->format('Y-m-d') : now()->format('Y-m-d'))); ?>"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none"
                            required>
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium mb-2">Reference No (optional)</label>
                        <input name="reference_no" type="text"
                            value="<?php echo e(old('reference_no', $tx->reference_no ?? '')); ?>"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2">Remark (optional)</label>
                        <input name="remark" type="text" value="<?php echo e(old('remark', $tx->remark ?? '')); ?>"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <a href="<?php echo e(route('store-panel.cash.withdraws.index')); ?>"
                        class="h-10 px-6 border-2 border-gray-900 bg-white hover:bg-gray-50 font-medium inline-flex items-center">
                        Cancel
                    </a>

                    <button class="h-10 px-6 bg-green-900 hover:bg-gray-800 text-white font-medium">
                        <?php echo e($mode === 'edit' ? 'Update Withdraw' : 'Withdraw'); ?>

                    </button>
                </div>
            </form>

        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/account_cash/withdraw_form.blade.php ENDPATH**/ ?>