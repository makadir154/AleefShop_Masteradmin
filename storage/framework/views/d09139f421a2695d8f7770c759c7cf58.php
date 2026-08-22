<?php $__env->startSection('content'); ?>
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">

            <div class="flex items-center gap-4">
                <a href="<?php echo e(route('store-panel.salary-sheets.index')); ?>"
                    class="inline-flex items-center justify-center h-10 w-10 border-2 border-gray-200 hover:bg-gray-50 transition-colors">←</a>
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Create Salary Sheet</h1>
                    <p class="text-gray-500">Auto adjustment from previous month due/overpay.</p>
                </div>
            </div>

            <form id="sheetForm" class="grid gap-6 lg:grid-cols-3">
                
                <div class="lg:col-span-2 space-y-6">

                    <div class="border-2 border-gray-200 bg-white">
                        <div class="p-6 border-b border-gray-200 flex items-center justify-between">
                            <h3 class="text-lg font-bold">Staff Salaries</h3>
                            <div class="text-sm text-gray-500">Active staff: <?php echo e($staff->count()); ?></div>
                        </div>

                        <div class="p-6">
                            <div class="border-2 border-gray-200 overflow-x-auto">
                                <table class="w-full text-sm text-left">
                                    <thead class="bg-gray-100 text-gray-900">
                                        <tr>
                                            <th class="px-4 py-3 font-bold">Staff</th>
                                            <th class="px-4 py-3 font-bold text-right">Basic</th>
                                            <th class="px-4 py-3 font-bold text-right">Bonus</th>
                                            <th class="px-4 py-3 font-bold text-right">Deduction</th>
                                            <th class="px-4 py-3 font-bold text-right">Adj (Prev)</th>
                                            <th class="px-4 py-3 font-bold text-right">Gross</th>
                                            <th class="px-4 py-3 font-bold text-right">Advance</th>
                                            <th class="px-4 py-3 font-bold text-right">Paid</th>
                                            <th class="px-4 py-3 font-bold text-right">Due</th>
                                        </tr>
                                    </thead>

                                    <tbody class="divide-y divide-gray-200" id="itemsBody">
                                        <?php $__empty_1 = true; $__currentLoopData = $staff; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $st): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                            <?php
                                                $basic = (float) $st->monthly_salary;
                                                $adj = (float) ($carry[$st->id] ?? 0);
                                            ?>

                                            <tr class="salaryRow hover:bg-gray-50">
                                                <td class="px-4 py-3">
                                                    <div class="font-medium"><?php echo e($st->first_name); ?> <?php echo e($st->last_name); ?></div>
                                                    <div class="text-xs text-gray-500 font-mono"><?php echo e($st->employee_code); ?></div>

                                                    <input type="hidden" name="items[<?php echo e($i); ?>][staff_id]" value="<?php echo e($st->id); ?>">
                                                    <input type="hidden" class="basicInput" name="items[<?php echo e($i); ?>][basic_salary]" value="<?php echo e($basic); ?>">
                                                    <input type="hidden" class="adjInput" name="items[<?php echo e($i); ?>][adjustment]" value="<?php echo e($adj); ?>">
                                                </td>

                                                <td class="px-4 py-3 text-right font-mono">
                                                    <span class="basicText"><?php echo e(number_format($basic, 2)); ?></span>
                                                </td>

                                                <td class="px-4 py-3 text-right">
                                                    <input type="number" step="0.01" min="0"
                                                        class="bonusInput w-28 h-10 border-2 border-gray-200 px-2 text-right focus:outline-none focus:border-gray-900 font-mono"
                                                        name="items[<?php echo e($i); ?>][bonus]" value="0">
                                                </td>

                                                <td class="px-4 py-3 text-right">
                                                    <input type="number" step="0.01" min="0"
                                                        class="deductionInput w-28 h-10 border-2 border-gray-200 px-2 text-right focus:outline-none focus:border-gray-900 font-mono"
                                                        name="items[<?php echo e($i); ?>][deduction]" value="0">
                                                </td>

                                                <td class="px-4 py-3 text-right font-mono">
                                                    <span class="adjText"><?php echo e(number_format($adj, 2)); ?></span>
                                                    <?php if($adj != 0): ?>
                                                        <div class="text-[11px] text-gray-500">
                                                            <?php echo e($adj > 0 ? 'Prev Due +' : 'Overpay -'); ?>

                                                        </div>
                                                    <?php endif; ?>
                                                </td>

                                                <td class="px-4 py-3 text-right font-mono">
                                                    <span class="grossText">0.00</span>
                                                </td>

                                                
                                                <td class="px-4 py-3 text-right font-mono">
                                                    <span class="advText">0.00</span>
                                                </td>

                                                
                                                <td class="px-4 py-3 text-right font-mono">
                                                    <span class="paidText">0.00</span>
                                                </td>

                                                <td class="px-4 py-3 text-right font-mono">
                                                    <span class="dueText">0.00</span>
                                                </td>
                                            </tr>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                            <tr>
                                                <td colspan="9" class="px-4 py-8 text-center text-gray-500">No active staff</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>

                            <p class="text-sm text-red-600 hidden mt-3" id="err_items"></p>
                        </div>
                    </div>

                </div>

                
                <div class="space-y-6">

                    <div class="border-2 border-gray-200 bg-white">
                        <div class="p-6 border-b border-gray-200">
                            <h3 class="text-lg font-bold">Sheet Info</h3>
                        </div>

                        <div class="p-6 space-y-4">
                            <div class="space-y-2">
                                <label class="text-sm font-medium">Sheet Date</label>
                                <input name="sheet_date" type="date" value="<?php echo e(now()->format('Y-m-d')); ?>"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="sheet_date"></p>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Salary Month (Unique)</label>
                                <input name="salary_month" type="month" value="<?php echo e(now()->format('Y-m')); ?>"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="salary_month"></p>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Remark</label>
                                <input name="remark" type="text" placeholder="Optional..."
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="remark"></p>
                            </div>

                            <button id="btnSave"
                                class="w-full h-12 bg-green-900 text-white font-bold hover:bg-gray-800 transition-colors">
                                Save & Print
                            </button>

                            <p class="text-xs text-gray-500">After save, print will open automatically.</p>
                        </div>
                    </div>

                    <div class="border-2 border-gray-200 bg-white">
                        <div class="p-6 border-b border-gray-200">
                            <h3 class="text-lg font-bold">Totals</h3>
                            <p class="text-xs text-gray-500">Live calculation (server will recalc on save).</p>
                        </div>

                        <div class="p-6 space-y-3">
                            <div class="flex items-center justify-between border-2 border-gray-200 bg-gray-50 px-4 py-3">
                                <div>
                                    <div class="text-xs text-gray-500">Total Gross</div>
                                    <div id="tGross" class="text-xl font-bold font-mono">0.00</div>
                                </div>
                            </div>

                            <div class="flex items-center justify-between border-2 border-gray-200 bg-gray-50 px-4 py-3">
                                <div>
                                    <div class="text-xs text-gray-500">Total Advance</div>
                                    <div id="tAdvance" class="text-xl font-bold font-mono">0.00</div>
                                </div>
                            </div>

                            <div class="flex items-center justify-between border-2 border-gray-200 bg-gray-50 px-4 py-3">
                                <div>
                                    <div class="text-xs text-gray-500">Total Paid</div>
                                    <div id="tPaid" class="text-xl font-bold font-mono">0.00</div>
                                </div>
                            </div>

                            <div class="flex items-center justify-between border-2 border-gray-200 bg-gray-50 px-4 py-3">
                                <div>
                                    <div class="text-xs text-gray-500">Total Due</div>
                                    <div id="tDue" class="text-xl font-bold font-mono">0.00</div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </form>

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

            function toast(msg, type = "success") {
                const $c = $("#toastContainer");
                const base = "px-4 py-3 border-2 text-sm bg-white shadow";
                const color = (type === "error") ? "border-red-200 text-red-700" : "border-green-200 text-green-700";
                const $t = $(`<div class="${base} ${color} flex items-center justify-between gap-3">
                    <div>${msg}</div><button class="text-gray-500 hover:text-gray-900">✕</button>
                </div>`);
                $t.find("button").on("click", () => $t.remove());
                $c.append($t);
                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
            }

            function clearErrors() {
                $("[data-err]").addClass("hidden").text("");
                $("#err_items").addClass("hidden").text("");
            }

            function showErrors(errors) {
                clearErrors();
                Object.keys(errors || {}).forEach(k => {
                    if (k.startsWith('items')) {
                        $("#err_items").removeClass("hidden").text("Please check salary rows.");
                    } else {
                        $(`[data-err="${k}"]`).removeClass("hidden").text(errors[k][0]);
                    }
                });
            }

            function num(v) {
                v = parseFloat(v || "0");
                return isNaN(v) ? 0 : v;
            }

            function calcRow($tr) {
                const basic = num($tr.find(".basicInput").val());
                const bonus = num($tr.find(".bonusInput").val());
                const deduction = num($tr.find(".deductionInput").val());
                const adj = num($tr.find(".adjInput").val());

                const gross = (basic + bonus + adj) - deduction;

                // ✅ No payment/advance in this module
                const advance = 0;
                const paid = 0;
                const due = gross - (advance + paid);

                $tr.find(".grossText").text(gross.toFixed(2));
                $tr.find(".advText").text(advance.toFixed(2));
                $tr.find(".paidText").text(paid.toFixed(2));
                $tr.find(".dueText").text(due.toFixed(2));

                return {
                    gross,
                    advance,
                    paid,
                    due
                };
            }

            function calcAll() {
                let tg = 0,
                    ta = 0,
                    tp = 0,
                    td = 0;

                $(".salaryRow").each(function() {
                    const r = calcRow($(this));
                    tg += r.gross;
                    ta += r.advance;
                    tp += r.paid;
                    td += r.due;
                });

                $("#tGross").text(tg.toFixed(2));
                $("#tAdvance").text(ta.toFixed(2));
                $("#tPaid").text(tp.toFixed(2));
                $("#tDue").text(td.toFixed(2));
            }

            // ✅ only bonus/deduction changes affect sheet
            $(document).on("input", ".bonusInput,.deductionInput", calcAll);
            calcAll();

            $("#sheetForm").on("submit", function(e) {
                e.preventDefault();
                clearErrors();

                const form = $(this);
                const btn = $("#btnSave");

                btn.prop("disabled", true).addClass("opacity-60");

                $.ajax({
                        url: "<?php echo e(route('store-panel.salary-sheets.store')); ?>",
                        method: "POST",
                        data: form.serialize(),
                    })
                    .done(res => {
                        if (!res.ok) return toast("Something went wrong", "error");

                        toast(res.message || "Saved");
                        if (res.print_url) window.open(res.print_url, "_blank");

                        setTimeout(() => window.location.href = "<?php echo e(route('store-panel.salary-sheets.index')); ?>", 600);
                    })
                    .fail(xhr => {
                        if (xhr.status === 422) {
                            showErrors(xhr.responseJSON.errors);
                            toast("Fix the errors", "error");
                        } else {
                            toast("Request failed", "error");
                        }
                    })
                    .always(() => {
                        btn.prop("disabled", false).removeClass("opacity-60");
                    });
            });

        })();
    </script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/salary_sheets/create.blade.php ENDPATH**/ ?>