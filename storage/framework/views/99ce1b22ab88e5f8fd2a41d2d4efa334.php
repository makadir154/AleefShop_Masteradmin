<?php $__env->startSection('content'); ?>
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="max-w-7xl mx-auto space-y-6">

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Kitchen Production</h1>
                    <p class="text-gray-500">Track production amount with date & status.</p>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">

                
                <div class="lg:col-span-1 space-y-6">
                    <div class="border-2 border-gray-200 bg-white h-full">
                        <div class="p-6 border-b border-gray-200">
                            <h3 class="text-lg font-bold flex items-center gap-2">🏭 Record Production</h3>
                        </div>

                        <form id="prodForm" class="p-6 space-y-4">
                            <input type="hidden" id="prod_id" value="">

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Date</label>
                                <input id="production_date" type="date" value="<?php echo e(date('Y-m-d')); ?>"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="production_date"></p>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Amount</label>
                                <input id="amount" type="number" step="0.01" placeholder="0.00"
                                    class="w-full h-10 border-2 border-gray-200 px-3 text-right font-mono font-bold focus:outline-none focus:border-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="amount"></p>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Status</label>
                                <select id="status"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <option value="completed" selected>Completed</option>
                                    <option value="in_progress">In Progress</option>
                                </select>
                                <p class="text-sm text-red-600 hidden" data-err="status"></p>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Notes</label>
                                <input id="notes" type="text" placeholder="Optional remarks..."
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="notes"></p>
                            </div>

                            <div class="grid grid-cols-2 gap-3 pt-2">
                                <button id="btnSave"
                                    class="w-full h-10 bg-green-900 text-white font-medium hover:bg-gray-800 transition-colors flex items-center justify-center">
                                    + Save
                                </button>
                                <button type="button" id="btnReset"
                                    class="w-full h-10 border-2 border-gray-200 hover:bg-gray-50 font-medium">
                                    Reset
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                
                <div class="lg:col-span-2 space-y-6">
                    <div class="border-2 border-gray-200 bg-white h-full">
                        <div class="p-6 border-b border-gray-200 flex items-center justify-between gap-4">
                            <div>
                                <h3 class="text-lg font-bold">Recent Production Logs</h3>
                                <div class="text-sm text-gray-600 mt-1">
                                    Total Amount:
                                    <span id="sumAmount" class="font-mono font-bold">0.00</span>
                                </div>
                            </div>

                            <div class="relative w-56">
                                <span class="absolute left-2 top-2.5 h-4 w-4 text-gray-500">🔍</span>
                                <input id="searchInput" type="text" placeholder="Search..."
                                    class="w-full h-10 pl-8 border-2 border-gray-200 focus:outline-none focus:border-gray-900">
                            </div>
                        </div>

                        <div class="p-6">
                            <div class="border-2 border-gray-200 overflow-x-auto">
                                <table class="w-full text-sm text-left">
                                    <thead class="bg-gray-100 text-gray-900">
                                        <tr>
                                            <th class="px-4 py-3 font-bold">Date</th>
                                            <th class="px-4 py-3 font-bold">Notes</th>
                                            <th class="px-4 py-3 font-bold">Status</th>
                                            <th class="px-4 py-3 font-bold text-right">Amount</th>
                                            <th class="px-4 py-3 font-bold text-right">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="prodTbody" class="divide-y divide-gray-200"></tbody>
                                </table>
                            </div>

                            <div class="mt-4 flex items-center justify-between">
                                <div class="text-sm text-gray-500" id="totalText">Loading...</div>
                                <div id="paginationWrap"></div>
                            </div>
                        </div>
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

            function toast(msg, type = "success") {
                const $c = $("#toastContainer");
                const base = "px-4 py-3 border-2 text-sm bg-white shadow";
                const color = (type === "error") ? "border-red-200 text-red-700" : "border-green-200 text-green-700";
                const $t = $(`<div class="${base} ${color} flex items-center justify-between gap-3">
            <div>${msg}</div><button class="text-gray-500 hover:text-gray-900">✕</button></div>`);
                $t.find("button").on("click", () => $t.remove());
                $c.append($t);
                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
            }

            function confirmToast(message, onYes) {
                const $c = $("#toastContainer");
                const $t = $(`
            <div class="px-4 py-3 border-2 border-gray-200 text-sm bg-white shadow">
                <div class="font-semibold text-gray-900 mb-1">Confirm</div>
                <div class="text-gray-700 mb-3">${message}</div>
                <div class="flex gap-2 justify-end">
                    <button class="px-3 h-9 border-2 border-gray-200 hover:bg-gray-50">Cancel</button>
                    <button class="px-3 h-9 bg-green-900 text-white hover:bg-gray-800">Yes, Delete</button>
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

            function clearErrors() {
                $("[data-err]").addClass("hidden").text("");
            }

            function showErrors(errors) {
                clearErrors();
                Object.keys(errors || {}).forEach(k => {
                    $(`[data-err="${k}"]`).removeClass("hidden").text(errors[k][0]);
                });
            }

            function fmtMoney(n) {
                const x = parseFloat(n || 0);
                return x.toFixed(2);
            }

            // -------- list (ajax) --------
            let currentPage = 1,
                currentQ = "",
                req = null;

            function loadList(page = 1) {
                currentPage = page;
                if (req) req.abort();

                $("#prodTbody").html(
                    `<tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">Loading...</td></tr>`);

                req = $.get("<?php echo e(route('store-panel.kitchen_production.fetch')); ?>", {
                        page: currentPage,
                        q: currentQ
                    })
                    .done(res => {
                        if (!res.ok) return toast("Failed to load logs", "error");
                        $("#prodTbody").html(res.rows_html);
                        $("#paginationWrap").html(res.pagination_html);
                        $("#totalText").text(`${res.total} total`);
                        $("#sumAmount").text(fmtMoney(res.summary?.total_amount));
                    })
                    .fail(() => toast("Failed to load logs", "error"));
            }
            loadList(1);

            let t = null;
            $("#searchInput").on("input", function() {
                clearTimeout(t);
                t = setTimeout(() => {
                    currentQ = $(this).val().trim();
                    loadList(1);
                }, 300);
            });

            $(document).on("click", "[data-page]", function(e) {
                e.preventDefault();
                const p = parseInt($(this).attr("data-page"), 10);
                if (!isNaN(p)) loadList(p);
            });

            // -------- form helpers --------
            function resetForm() {
                $("#prod_id").val("");
                $("#production_date").val("<?php echo e(date('Y-m-d')); ?>");
                $("#amount").val("");
                $("#status").val("completed");
                $("#notes").val("");
                $("#btnSave").html('+ Save');
                clearErrors();
            }
            $("#btnReset").on("click", resetForm);

            function getPayload() {
                return {
                    production_date: $("#production_date").val(),
                    amount: $("#amount").val(),
                    status: $("#status").val(),
                    notes: $("#notes").val(),
                };
            }

            // store/update
            $("#prodForm").on("submit", function(e) {
                e.preventDefault();
                clearErrors();

                const id = $("#prod_id").val();
                const isEdit = !!id;

                const url = isEdit ? `<?php echo e(url('/store-erp/kitchen-production')); ?>/${id}` :
                    `<?php echo e(route('store-panel.kitchen_production.store')); ?>`;
                const data = isEdit ? {
                    ...getPayload(),
                    _method: "PUT"
                } : getPayload();

                $("#btnSave").prop("disabled", true).addClass("opacity-60");

                $.ajax({
                        url,
                        method: "POST",
                        data
                    })
                    .done(res => {
                        if (!res.ok) return toast("Something went wrong", "error");
                        toast(res.message || (isEdit ? "Updated" : "Saved"));
                        resetForm();
                        loadList(currentPage);
                    })
                    .fail(xhr => {
                        if (xhr.status === 422) {
                            showErrors(xhr.responseJSON.errors);
                            toast("Please fix the errors", "error");
                        } else {
                            toast("Request failed", "error");
                        }
                    })
                    .always(() => {
                        $("#btnSave").prop("disabled", false).removeClass("opacity-60");
                    });
            });

            // edit click
            $(document).on("click", "[data-edit]", function() {
                clearErrors();

                $("#prod_id").val($(this).data("id"));
                $("#production_date").val($(this).data("date"));
                $("#amount").val($(this).data("amount"));
                $("#status").val($(this).data("status"));
                $("#notes").val($(this).data("notes"));

                $("#btnSave").text("Update");
                toast("Edit mode enabled");
            });

            // delete click
            $(document).on("click", "[data-delete]", function() {
                const id = $(this).data("id");

                confirmToast(`Delete this production record?`, function() {
                    $.ajax({
                            url: `<?php echo e(url('/store-erp/kitchen-production')); ?>/${id}`,
                            method: "POST",
                            data: {
                                _method: "DELETE"
                            }
                        })
                        .done(res => {
                            if (!res.ok) return toast("Delete failed", "error");
                            toast(res.message || "Deleted");
                            loadList(currentPage);
                        })
                        .fail(() => toast("Delete failed", "error"));
                });
            });

        })();
    </script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/kitchen_production/index.blade.php ENDPATH**/ ?>