<?php
    $store = \App\StorePanel\Helpers\storeConfigHelper::store();
?>
<section class="rapid-report-paper border-2 border-gray-300 bg-white p-5 shadow-sm md:p-8">
  <header class="mb-5 border-b-2 border-gray-900 pb-4 text-center">
    <h2 class="text-2xl font-black"><?php echo e($store?->name ?? config('app.name')); ?></h2>
    <?php if($store?->address): ?><div class="text-xs text-gray-500"><?php echo e($store->address); ?></div><?php endif; ?>
    <h3 class="mt-3 text-xl font-black"><?php echo e($title); ?></h3>
    <div class="text-sm text-gray-600"><?php echo e($result['range']??''); ?></div>
  </header>
  <?php if(($result['layout']??'table')==='sections'): ?>
    <?php $__empty_1 = true; $__currentLoopData = $result['sections']??[]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $section): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
      <div class="mb-7 break-inside-avoid"><div class="mb-2 flex items-end justify-between border-b pb-2"><h4 class="font-black"><?php echo e($section['title']??''); ?></h4><?php if(!empty($section['meta'])): ?><div class="text-xs"><?php $__currentLoopData = $section['meta']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k=>$v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><span class="ml-3"><b><?php echo e($k); ?>:</b> <?php echo e(is_numeric($v)?number_format((float)$v,2):$v); ?></span><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div><?php endif; ?></div>
      <?php echo $__env->make('store-panel::reports.rapid.partials.table',['headings'=>$section['headings']??[],'rows'=>$section['rows']??[],'money'=>$section['money_headings']??[]], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
      <?php if(!empty($section['summary'])): ?><div class="mt-2 flex flex-wrap justify-end gap-4 text-sm"><?php $__currentLoopData = $section['summary']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k=>$v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><span><b><?php echo e($k); ?>:</b> <?php echo e(is_numeric($v)?number_format((float)$v,2):$v); ?></span><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div><?php endif; ?></div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><div class="p-10 text-center text-gray-400">No data found.</div><?php endif; ?>
  <?php else: ?>
    <?php echo $__env->make('store-panel::reports.rapid.partials.table',['headings'=>$result['headings']??[],'rows'=>$result['rows']??[],'money'=>$result['money_headings']??[]], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  <?php endif; ?>
  <?php if(!empty($result['summary'])): ?><div class="mt-5 flex flex-wrap justify-end gap-3 border-t-2 pt-3"><?php $__currentLoopData = $result['summary']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k=>$v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div class="min-w-36 border bg-gray-50 px-3 py-2 text-right"><div class="text-[10px] font-bold uppercase text-gray-500"><?php echo e($k); ?></div><div class="font-black"><?php echo e(is_numeric($v)?number_format((float)$v,2):$v); ?></div></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div><?php endif; ?>
  <footer class="mt-8 flex justify-between border-t pt-3 text-[10px] text-gray-400"><span>Generated: <?php echo e(now()->format('d M Y h:i A')); ?></span><span><?php echo e($title); ?></span></footer>
</section>
<style>@media print{.rapid-report-paper{border:0!important;box-shadow:none!important;padding:0!important}.break-inside-avoid{break-inside:avoid}thead{display:table-header-group}tr{break-inside:avoid}}</style>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/reports/rapid/partials/paper.blade.php ENDPATH**/ ?>