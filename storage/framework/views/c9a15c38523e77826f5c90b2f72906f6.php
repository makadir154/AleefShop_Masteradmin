<div class="sp-rapid-filter-row">
<?php $__currentLoopData = $fields; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <?php
        $type = $field['type'] ?? 'text';
        $name = $field['name'] ?? '';
        $value = request($name, $field['default'] ?? '');
    ?>

    <?php if($type === 'period'): ?>
        <?php
            $dateMode = request('date_mode', '');
        ?>
        <div class="sp-field sp-period-mode">
            <label for="rapid-date-mode"><?php echo e($field['label'] ?? 'Date Range'); ?></label>
            <select id="rapid-date-mode" name="date_mode" data-no-search data-report-date-mode>
                <option value="">Select Date Range</option>
                <option value="monthly" <?php if($dateMode === 'monthly'): echo 'selected'; endif; ?>>Monthly</option>
                <option value="yearly" <?php if($dateMode === 'yearly'): echo 'selected'; endif; ?>>Yearly</option>
                <option value="custom" <?php if($dateMode === 'custom'): echo 'selected'; endif; ?>>Custom Date</option>
                <option value="today" <?php if($dateMode === 'today'): echo 'selected'; endif; ?>>Today</option>
            </select>
        </div>

        <div class="sp-field" data-period-panel="monthly">
            <label for="rapid-month">Month</label>
            <input id="rapid-month" type="month" name="month" value="<?php echo e(request('month', now()->format('Y-m'))); ?>">
        </div>

        <div class="sp-field" data-period-panel="yearly">
            <label for="rapid-year">Year</label>
            <select id="rapid-year" name="year" data-no-search>
                <?php for($year = now()->year + 1; $year >= now()->year - 15; $year--): ?>
                    <option value="<?php echo e($year); ?>" <?php if((int) request('year', now()->year) === $year): echo 'selected'; endif; ?>><?php echo e($year); ?></option>
                <?php endfor; ?>
            </select>
        </div>

        <div class="sp-field" data-period-panel="custom">
            <label for="rapid-from">From Date</label>
            <input id="rapid-from" type="date" name="from" value="<?php echo e(request('from', now()->startOfMonth()->toDateString())); ?>">
        </div>

        <div class="sp-field" data-period-panel="custom">
            <label for="rapid-to">To Date</label>
            <input id="rapid-to" type="date" name="to" value="<?php echo e(request('to', now()->toDateString())); ?>">
        </div>
    <?php elseif($type === 'select'): ?>
        <div class="sp-field">
            <label for="rapid-<?php echo e($name); ?>"><?php echo e($field['label']); ?></label>
            <select id="rapid-<?php echo e($name); ?>" name="<?php echo e($name); ?>" class="searchable" data-searchable data-placeholder="<?php echo e($field['placeholder'] ?? 'Select'); ?>">
                <option value=""><?php echo e($field['placeholder'] ?? 'Select'); ?></option>
                <?php $__currentLoopData = $options[$field['source']] ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $option): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($option['id']); ?>" <?php if((string) $value === (string) $option['id']): echo 'selected'; endif; ?>><?php echo e($option['text']); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
    <?php elseif($type === 'check'): ?>
        <label class="sp-report-check">
            <input type="hidden" name="<?php echo e($name); ?>" value="0">
            <input type="checkbox" name="<?php echo e($name); ?>" value="1" <?php if(request()->has($name) ? request()->boolean($name) : ($field['default'] ?? false)): echo 'checked'; endif; ?>>
            <span><?php echo e($field['label']); ?></span>
        </label>
    <?php elseif($type === 'radio'): ?>
        <fieldset class="sp-report-radio">
            <legend><?php echo e($field['label']); ?></legend>
            <div>
                <?php $__currentLoopData = $field['options']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $optionValue => $optionLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <label><input type="radio" name="<?php echo e($name); ?>" value="<?php echo e($optionValue); ?>" <?php if((string) $value === (string) $optionValue): echo 'checked'; endif; ?>> <?php echo e($optionLabel); ?></label>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </fieldset>
    <?php elseif($type === 'month'): ?>
        <div class="sp-field">
            <label for="rapid-<?php echo e($name); ?>"><?php echo e($field['label']); ?></label>
            <input id="rapid-<?php echo e($name); ?>" type="month" name="<?php echo e($name); ?>" value="<?php echo e(request($name, now()->format('Y-m'))); ?>">
        </div>
    <?php elseif($type === 'date'): ?>
        <div class="sp-field">
            <label for="rapid-<?php echo e($name); ?>"><?php echo e($field['label']); ?></label>
            <input id="rapid-<?php echo e($name); ?>" type="date" name="<?php echo e($name); ?>" value="<?php echo e(request($name, now()->toDateString())); ?>">
        </div>
    <?php endif; ?>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/reports/rapid/partials/filters.blade.php ENDPATH**/ ?>