<form method="GET" class="rs-report-toolbar no-print border-2 border-gray-200 bg-white p-4">
    <?php $__currentLoopData = request()->except(['date_range','from_date','to_date','page']); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key=>$value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php if(is_scalar($value)): ?><input type="hidden" name="<?php echo e($key); ?>" value="<?php echo e($value); ?>"><?php endif; ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <div class="grid gap-3 md:grid-cols-6 items-end">
        <div class="md:col-span-2">
            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-gray-500">Date Range</label>
            <select name="date_range" id="dateRangeMode" class="h-10 w-full border-2 border-gray-200 px-3">
                <?php $__currentLoopData = $dateModes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value=>$label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($value); ?>" <?php if($range['mode']===$value): echo 'selected'; endif; ?>><?php echo e($label); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <div class="custom-range <?php echo e($range['mode']==='custom'?'':'hidden'); ?>">
            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-gray-500">From</label>
            <input type="date" name="from_date" value="<?php echo e(request('from_date',$range['from_date'])); ?>" class="h-10 w-full border-2 border-gray-200 px-3">
        </div>
        <div class="custom-range <?php echo e($range['mode']==='custom'?'':'hidden'); ?>">
            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-gray-500">To</label>
            <input type="date" name="to_date" value="<?php echo e(request('to_date',$range['to_date'])); ?>" class="h-10 w-full border-2 border-gray-200 px-3">
        </div>
        <button class="h-10 bg-green-900 px-5 font-semibold text-white">Generate</button>
        <a href="<?php echo e(url()->current()); ?>" class="h-10 border-2 border-gray-900 px-5 flex items-center justify-center font-semibold">Reset</a>
    </div>
</form>
<?php $__env->startPush('script'); ?>
<script>document.addEventListener('change',e=>{if(e.target.id==='dateRangeMode'){document.querySelectorAll('.custom-range').forEach(x=>x.classList.toggle('hidden',e.target.value!=='custom'));}});</script>
<?php $__env->stopPush(); ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/accounting/partials/date_filter.blade.php ENDPATH**/ ?>