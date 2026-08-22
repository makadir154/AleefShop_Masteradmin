<?php $__env->startSection('content'); ?>
<div class="sp-rapid-report-page" data-rapid-report-page>
    <div class="sp-page-head">
        <div>
            <h1><?php echo e($title); ?></h1>
            <p>Select filters and click Generate. The report loads inside this page by AJAX without browser reload.</p>
        </div>
        <a class="sp-btn" href="<?php echo e(route('store-panel.rapid_reports.show')); ?>">All Reports</a>
    </div>

    <form id="rapidReportFilter"
          class="sp-rapid-toolbar"
          action="#"
          method="GET"
          onsubmit="return false;"
          data-rapid-report-form
          data-report-url="<?php echo e(route('store-panel.rapid_reports.data', ['report' => $report])); ?>">
        <input type="hidden" name="generated" value="1">
        <?php echo $__env->make('store-panel::reports.rapid.partials.filters', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        <div class="sp-rapid-actions">
            <button class="sp-btn" id="rapidGenerate" type="button" data-report-generate>Generate</button>
            <a id="rapidPrint" class="sp-btn is-disabled" target="_blank" href="#" aria-disabled="true">Print</a>
            <a id="rapidExcel" class="sp-btn is-disabled" href="#" aria-disabled="true">Excel</a>
            <button class="sp-btn" id="rapidReset" type="button" data-report-reset>Reset</button>
        </div>
    </form>

    <div id="rapidReportError" class="sp-report-error hidden" role="alert"></div>

    <div id="rapidReportFrame" class="sp-rapid-frame is-empty" data-ready="0">
        <div class="sp-rapid-viewer no-print">
            <button type="button" title="First page" disabled>|◀</button>
            <button type="button" title="Previous page" disabled>◀</button>
            <span class="sp-viewer-page">1 of 1</span>
            <button type="button" title="Next page" disabled>▶</button>
            <button type="button" title="Last page" disabled>▶|</button>
            <span class="sp-viewer-divider"></span>
            <button type="button" id="reportRefresh" title="Refresh" disabled>↻</button>
            <a id="viewerPrint" class="sp-viewer-button is-disabled" target="_blank" href="#" aria-disabled="true">Print</a>
            <a id="viewerExcel" class="sp-viewer-button is-disabled" href="#" aria-disabled="true">Excel</a>
            <input id="reportFind" class="sp-viewer-find" type="search" placeholder="Find" disabled>
            <button type="button" id="reportFindNext" disabled>Find</button>
            <span class="sp-viewer-spacer"></span>
            <span id="reportRowCount">0 row(s)</span>
        </div>

        <div id="rapidReportPaperWrap" class="sp-rapid-paper-wrap" aria-live="polite">
            <section class="rapid-report-paper sp-report-awaiting">
                <div>
                    <strong>Report Viewer</strong>
                    <span><?php echo e(\App\StorePanel\Support\RapidReportCatalog::validationMessage($report)); ?></span>
                </div>
            </section>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('script'); ?>
<script src="<?php echo e(asset('store-panel/assets/rapid-reports.js')); ?>?v=20260819-2"></script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/reports/rapid/show.blade.php ENDPATH**/ ?>