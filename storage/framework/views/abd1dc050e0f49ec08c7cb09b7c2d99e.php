<?php $__env->startSection('content'); ?>
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">

        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Sales</h1>
                    <p class="text-gray-500">Track sales invoices and customer credit.</p>
                </div>

                <div class="flex gap-2">
                    <a href="<?php echo e(route('store-panel.pos.index')); ?>"
                        class="inline-flex items-center justify-center h-10 px-4 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors"
                        target="_blank">
                        + New Sale
                    </a>
                </div>
            </div>

            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div class="flex flex-col md:flex-row gap-3 w-full lg:w-auto">
                        <div class="relative w-full md:w-[260px]">
                            <span class="absolute left-2 top-2.5 h-4 w-4 text-gray-500">🔍</span>
                            <input id="searchInput" type="text" placeholder="Invoice no..."
                                class="w-full h-10 pl-8 border-2 border-gray-200 focus:outline-none focus:border-gray-900">
                        </div>

                        <div class="w-full md:w-[240px]">
                            <select id="customerSelect"
                                class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">
                                <option value="">All Customers</option>
                                <?php $__currentLoopData = $customers ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($c->id); ?>">
                                        <?php echo e($c->name); ?><?php echo e($c->phone ? ' - ' . $c->phone : ''); ?>

                                    </option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>

                        <div class="w-full md:w-[180px]">
                            <input id="fromDate" type="date"
                                class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">
                        </div>

                        <div class="w-full md:w-[180px]">
                            <input id="toDate" type="date"
                                class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">
                        </div>

                        <div class="w-full md:w-[160px]">
                            <select id="perPageSelect"
                                class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">
                                <?php $__currentLoopData = [10, 20, 30, 40, 50, 100]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($n); ?>" <?php if($n == 10): echo 'selected'; endif; ?>><?php echo e($n); ?> / page</option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>

                        <button id="btnReset" class="h-10 px-4 border-2 border-gray-200 hover:bg-gray-50 font-medium">
                            Reset
                        </button>
                    </div>

                    <div class="text-sm text-gray-500" id="totalText">Loading...</div>
                </div>

                <div class="p-6">
                    <div class="border-2 border-gray-200 overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-100 text-gray-900">
                                <tr>
                                    <th class="px-4 py-3 font-bold">SL</th>
                                    <th class="px-4 py-3 font-bold">Sale</th>
                                    <th class="px-4 py-3 font-bold">Customer</th>
                                    <th class="px-4 py-3 font-bold">Type</th>
                                    <th class="px-4 py-3 font-bold">Status</th>
                                    <th class="px-4 py-3 font-bold text-right">Total</th>
                                    <th class="px-4 py-3 font-bold text-right">Paid</th>
                                    <th class="px-4 py-3 font-bold text-right">Due</th>
                                    <th class="px-4 py-3 font-bold text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="saleTbody" class="divide-y divide-gray-200"></tbody>
                        </table>
                    </div>

                    <div class="mt-4 flex items-center justify-between gap-4">
                        <div class="text-sm text-gray-500" id="pageInfo"></div>
                        <div id="paginationWrap"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="viewModal" class="fixed inset-0 z-[9999] hidden">
        <div class="absolute inset-0 bg-black/50"></div>
        <div class="relative mx-auto mt-8 w-[96vw] max-w-5xl bg-white border-2 border-gray-200 shadow">
            <div class="p-4 border-b border-gray-200 flex items-center justify-between">
                <div class="font-bold text-lg">Sale Details</div>
                <button class="h-10 w-10 border-2 border-gray-200 hover:bg-gray-50 font-bold"
                    data-close="viewModal">✕</button>
            </div>
            <div id="viewModalBody" class="p-4">
                <div class="text-center text-gray-500 py-10">Loading...</div>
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
                const color = (type === "error") ? "border-red-200 text-red-700" :
                    "border-green-200 text-green-700";
                const $t = $(`
                    <div class="${base} ${color} flex items-center justify-between gap-3">
                        <div>${msg}</div>
                        <button class="text-gray-500 hover:text-gray-900">✕</button>
                    </div>
                `);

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
                    if (onYes) onYes();
                });

                $c.append($t);
            }

            function openModal(id) {
                $("#" + id).removeClass("hidden");
            }

            function closeModal(id) {
                $("#" + id).addClass("hidden");
            }

            $(document).on("click", "[data-close]", function() {
                closeModal($(this).data("close"));
            });

            $("#viewModal").on("click", function(e) {
                if (e.target === this) closeModal("viewModal");
            });

            let currentPage = 1;
            let currentQ = "";
            let currentCustomer = "";
            let currentFrom = "";
            let currentTo = "";
            let currentPerPage = 10;
            let req = null;

            function loadList(page = 1) {
                currentPage = page;

                if (req) {
                    req.abort();
                }

                $("#saleTbody").html(
                    `<tr><td colspan="9" class="px-4 py-6 text-center text-gray-500">Loading...</td></tr>`
                );

                req = $.get("<?php echo e(route('store-panel.sales.fetch')); ?>", {
                        page: currentPage,
                        q: currentQ,
                        customer_id: currentCustomer,
                        from_date: currentFrom,
                        to_date: currentTo,
                        per_page: currentPerPage
                    })
                    .done(res => {
                        if (!res.ok) {
                            return toast("Failed to load sales", "error");
                        }

                        $("#saleTbody").html(res.rows_html);
                        $("#paginationWrap").html(res.pagination_html);
                        $("#totalText").text(`${res.total} total`);
                    })
                    .fail(xhr => {
                        if (xhr.statusText !== "abort") {
                            toast("Failed to load sales", "error");
                        }
                    });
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

            $("#customerSelect").on("change", function() {
                currentCustomer = $(this).val();
                loadList(1);
            });

            $("#fromDate").on("change", function() {
                currentFrom = $(this).val();
                loadList(1);
            });

            $("#toDate").on("change", function() {
                currentTo = $(this).val();
                loadList(1);
            });

            $("#perPageSelect").on("change", function() {
                currentPerPage = parseInt($(this).val(), 10) || 10;
                loadList(1);
            });

            $("#btnReset").on("click", function() {
                $("#searchInput").val("");
                $("#customerSelect").val("");
                $("#fromDate").val("");
                $("#toDate").val("");
                $("#perPageSelect").val("10");

                currentQ = "";
                currentCustomer = "";
                currentFrom = "";
                currentTo = "";
                currentPerPage = 10;

                loadList(1);
            });

            $(document).on("click", "[data-page]", function(e) {
                e.preventDefault();
                const p = parseInt($(this).attr("data-page"), 10);
                if (!isNaN(p)) {
                    loadList(p);
                }
            });

            $(document).on("click", "[data-delete]", function() {
                const id = $(this).data("id");
                const inv = $(this).data("inv");

                confirmToast(`Delete sale "${inv}"?`, function() {
                    $.ajax({
                            url: `<?php echo e(url('/sales')); ?>/${id}`,
                            method: "POST",
                            data: {
                                _method: "DELETE"
                            }
                        })
                        .done(res => {
                            if (!res.ok) {
                                return toast("Delete failed", "error");
                            }

                            toast(res.message || "Deleted");
                            loadList(currentPage);
                        })
                        .fail(() => toast("Delete failed", "error"));
                });
            });

            $(document).on("click", "[data-view]", async function() {
                const id = $(this).data("id");

                openModal("viewModal");
                $("#viewModalBody").html(`<div class="text-center text-gray-500 py-10">Loading...</div>`);

                try {
                    const res = await $.get(`<?php echo e(url('/sales')); ?>/${id}`);
                    if (!res.ok) {
                        throw new Error("bad");
                    }
                    $("#viewModalBody").html(res.html);
                } catch (e) {
                    $("#viewModalBody").html(
                        `<div class="text-center text-red-600 py-10">Failed to load</div>`
                    );
                }
            });
        })();
    </script>
<?php $__env->stopPush(); ?>
<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/store_panel/sales/index.blade.php ENDPATH**/ ?>