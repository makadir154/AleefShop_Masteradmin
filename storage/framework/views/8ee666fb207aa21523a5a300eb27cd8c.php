<?php $__env->startSection('content'); ?>
    <div class="flex-1 overflow-auto p-4 lg:p-8">

        
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="max-w-7xl mx-auto space-y-6">

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Salary Sheets</h1>
                    <p class="text-gray-500">Monthly staff salary sheets (gross / paid / due).</p>
                </div>
                <a href="<?php echo e(route('store-panel.salary-sheets.create')); ?>"
                    class="inline-flex items-center justify-center h-10 px-4 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                    + Create Sheet
                </a>
            </div>

            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="text-lg font-bold">History</h3>
                </div>

                <div class="p-6">
                    <div class="border-2 border-gray-200 overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-100 text-gray-900">
                                <tr>
                                    <th class="px-4 py-3 font-bold">Month</th>
                                    <th class="px-4 py-3 font-bold">Date</th>
                                    <th class="px-4 py-3 font-bold">Remark</th>

                                    <th class="px-4 py-3 font-bold text-right">Gross</th>
                                    <th class="px-4 py-3 font-bold text-right">Paid</th>
                                    <th class="px-4 py-3 font-bold text-right">Due</th>

                                    <th class="px-4 py-3 font-bold text-right">Actions</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-200">
                                <?php $__empty_1 = true; $__currentLoopData = $sheets; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <?php
                                        $gross = (float) ($s->total_gross ?? 0);
                                        $paid = (float) (($s->total_advance ?? 0) + ($s->total_payment ?? 0));
                                        $due = (float) ($s->total_due ?? 0);
                                    ?>

                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-3 font-mono font-medium">
                                            <?php echo e($s->salary_month); ?>

                                        </td>

                                        <td class="px-4 py-3">
                                            <?php echo e($s->sheet_date?->format('Y-m-d')); ?>

                                        </td>

                                        <td class="px-4 py-3 text-gray-600">
                                            <?php echo e($s->remark); ?>

                                        </td>

                                        <td class="px-4 py-3 text-right font-mono font-semibold">
                                            <?php echo e(number_format($gross, 2)); ?>

                                        </td>

                                        <td class="px-4 py-3 text-right font-mono">
                                            <?php echo e(number_format($paid, 2)); ?>

                                        </td>

                                        <td class="px-4 py-3 text-right font-mono">
                                            <span class="<?php echo e($due >= 0 ? 'text-green-700' : 'text-red-700'); ?> font-bold">
                                                <?php echo e(number_format($due, 2)); ?>

                                            </span>
                                            <div class="text-[11px] text-gray-500">
                                                <?php echo e($due >= 0 ? 'Payable' : 'Overpaid'); ?>

                                            </div>
                                        </td>

                                        <td class="px-4 py-3 text-right">
                                            <div class="inline-flex gap-2">

                                                <a class="h-9 px-3 border-2 border-gray-200 hover:bg-gray-50 flex items-center"
                                                    href="<?php echo e(route('store-panel.salary-sheets.show', $s)); ?>">
                                                    View
                                                </a>

                                                
                                                <a class="h-9 px-3 border-2 border-gray-200 hover:bg-gray-50 flex items-center"
                                                    href="<?php echo e(route('store-panel.salary-sheets.edit', $s)); ?>">
                                                    Edit
                                                </a>

                                                
                                                <a class="h-9 px-3 bg-green-900 text-white hover:bg-gray-800 flex items-center"
                                                    target="_blank" href="<?php echo e(route('store-panel.salary-sheets.print', $s)); ?>">
                                                    Print
                                                </a>

                                                
                                                <button type="button"
                                                    class="h-9 px-3 border-2 border-red-200 text-red-700 hover:bg-red-50 flex items-center"
                                                    data-delete-url="<?php echo e(route('store-panel.salary-sheets.destroy', $s)); ?>"
                                                    data-month="<?php echo e($s->salary_month); ?>">
                                                    Delete
                                                </button>

                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <tr>
                                        <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                                            No sheets found
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        <?php echo e($sheets->links()); ?>

                    </div>
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('script'); ?>
    <script>
        (function() {
            $.ajaxSetup({
                headers: {
                    "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content")
                }
            });

            // ---------- Toast ----------
            function toast(msg, type = "success") {
                const $c = $("#toastContainer");
                const base = "px-4 py-3 border-2 text-sm bg-white shadow";
                const color = type === "error" ?
                    "border-red-200 text-red-700" :
                    "border-green-200 text-green-700";

                const $t = $(`<div class="${base} ${color} flex items-center justify-between gap-3">
            <div>${msg}</div>
            <button class="text-gray-500 hover:text-gray-900">✕</button>
        </div>`);

                $t.find("button").on("click", () => $t.remove());
                $c.append($t);
                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
            }

            // ---------- Confirm Toast ----------
            function confirmToast(message, onYes) {
                const $c = $("#toastContainer");
                const $t = $(`
            <div class="px-4 py-3 border-2 border-gray-200 text-sm bg-white shadow">
                <div class="font-semibold text-gray-900 mb-1">Confirm</div>
                <div class="text-gray-700 mb-3">${message}</div>
                <div class="flex gap-2 justify-end">
                    <button type="button" class="px-3 h-9 border-2 border-gray-200 hover:bg-gray-50">Cancel</button>
                    <button type="button" class="px-3 h-9 bg-green-900 text-white hover:bg-gray-800">Yes, Delete</button>
                </div>
            </div>
        `);

                $t.find("button").eq(0).on("click", () => $t.remove());
                $t.find("button").eq(1).on("click", () => {
                    $t.remove();
                    onYes && onYes();
                });

                $c.append($t);
            }

            // ---------- Delete ----------
            $(document).on("click", "[data-delete-url]", function() {
                const url = $(this).data("delete-url");
                const month = $(this).data("month");

                confirmToast(`Delete salary sheet for <b>${month}</b>?`, function() {
                    $.ajax({
                            url: url,
                            method: "POST",
                            data: {
                                _method: "DELETE"
                            }
                        })
                        .done(res => {
                            if (!res.ok) return toast("Delete failed", "error");
                            toast(res.message || "Deleted");
                            window.location.reload();
                        })
                        .fail(() => toast("Delete failed", "error"));
                });
            });
        })();
    </script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/salary_sheets/index.blade.php ENDPATH**/ ?>