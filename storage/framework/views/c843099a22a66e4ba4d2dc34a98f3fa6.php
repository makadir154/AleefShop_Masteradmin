<?php $__env->startSection('content'); ?>
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">

            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Purchase Returns</h1>
                    <p class="text-gray-500">Return items to supplier (by PO or direct return).</p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="<?php echo e(route('store-panel.purchase_returns.pos')); ?>"
                        class="inline-flex items-center justify-center h-10 px-4 font-semibold bg-white hover:bg-gray-50 transition-colors border-2 border-gray-200"
                        target="_blank">
                        + New Return
                    </a>
                </div>
            </div>

            <div class="border-2 border-gray-200 bg-white">

                
                
                <div class="p-4 lg:p-6 border-b border-gray-200">

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">

                        
                        
                        <div class="relative w-full">
                            <input id="searchInput" type="text" placeholder="Return no / PO..."
                                class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900">
                        </div>

                        
                        <div class="w-full">
                            <select id="supplierSelect"
                                class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">
                                <option value="">All Suppliers</option>
                                <?php $__currentLoopData = $suppliers ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($s->id); ?>">
                                        <?php echo e($s->name); ?><?php echo e($s->phone ? ' - ' . $s->phone : ''); ?>

                                    </option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>

                        
                        <div class="w-full">
                            <select id="typeFilter"
                                class="w-full h-10 border-2 border-gray-200 bg-white px-3 font-semibold focus:outline-none focus:border-gray-900">
                                <option value="">All Types</option>
                                <option value="by_purchase">By Purchase</option>
                                <option value="direct">Direct</option>
                            </select>
                        </div>

                        
                        
                        <div class="w-full">
                            <select id="statusFilter"
                                class="w-full h-10 border-2 border-gray-200 bg-white px-3 font-semibold focus:outline-none focus:border-gray-900">
                                <option value="">All Status</option>
                                <option value="draft">Draft</option>
                                <option value="returned">Returned</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>

                        
                        <div class="flex gap-3">
                            <input id="fromDate" type="date"
                                class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">

                            <input id="toDate" type="date"
                                class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">
                        </div>

                        
                        <div class="flex gap-2">
                            <select id="perPageSelect"
                                class="flex-1 h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">
                                <?php $__currentLoopData = [10, 20, 30, 40, 50, 100]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($n); ?>" <?php if($n == 10): echo 'selected'; endif; ?>><?php echo e($n); ?> /
                                        page</option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>

                            <button id="btnReset"
                                class="h-10 px-4 border-2 border-gray-200 hover:bg-gray-50 font-medium whitespace-nowrap">
                                Reset
                            </button>
                        </div>

                    </div>

                </div>

                
                <div class="p-4 lg:p-6">
                    <div class="border-2 border-gray-200 overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-100 text-gray-900">
                                <tr>
                                    <th class="px-4 py-3 font-bold">#</th>
                                    <th class="px-4 py-3 font-bold">Return</th>
                                    <th class="px-4 py-3 font-bold">Date</th>
                                    <th class="px-4 py-3 font-bold">Supplier</th>
                                    <th class="px-4 py-3 font-bold">Type</th>
                                    <th class="px-4 py-3 font-bold">Items</th>
                                    <th class="px-4 py-3 font-bold">Status</th>
                                    <th class="px-4 py-3 font-bold">Note</th>
                                    <th class="px-4 py-3 font-bold text-right">Total</th>
                                    <th class="px-4 py-3 font-bold text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="returnTbody" class="divide-y divide-gray-200"></tbody>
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

            let currentPage = 1,
                req = null;

            let currentQ = "";
            let currentSupplier = "";
            let currentType = "";
            let currentStatus = "";
            let currentFrom = "";
            let currentTo = "";
            let currentPerPage = 10;

            function loadList(page = 1) {
                currentPage = page;
                if (req) req.abort();

                $("#returnTbody").html(
                    `<tr><td colspan="10" class="px-4 py-8 text-center text-gray-500">Loading...</td></tr>`);

                req = $.get("<?php echo e(route('store-panel.purchase_returns.fetch')); ?>", {
                        page: currentPage,
                        q: currentQ,
                        supplier_id: currentSupplier,
                        return_type: currentType,
                        status: currentStatus,
                        from_date: currentFrom,
                        to_date: currentTo,
                        per_page: currentPerPage
                    })
                    .done(res => {
                        if (!res.ok) return toast("Failed to load returns", "error");
                        $("#returnTbody").html(res.rows_html);
                        $("#paginationWrap").html(res.pagination_html);
                        $("#totalText").text(`${res.total} total`);
                        $("#pageInfo").text(`Page ${res.current_page} of ${res.last_page} • ${res.per_page}/page`);
                    })
                    .fail(() => toast("Failed to load returns", "error"));
            }

            loadList(1);

            let t = null;
            $("#searchInput").on("input", function() {
                clearTimeout(t);
                t = setTimeout(() => {
                    currentQ = ($(this).val() || "").trim();
                    loadList(1);
                }, 250);
            });

            $("#supplierSelect").on("change", function() {
                currentSupplier = $(this).val() || "";
                loadList(1);
            });
            $("#typeFilter").on("change", function() {
                currentType = $(this).val() || "";
                loadList(1);
            });
            $("#statusFilter").on("change", function() {
                currentStatus = $(this).val() || "";
                loadList(1);
            });
            $("#fromDate").on("change", function() {
                currentFrom = $(this).val() || "";
                loadList(1);
            });
            $("#toDate").on("change", function() {
                currentTo = $(this).val() || "";
                loadList(1);
            });

            $("#perPageSelect").on("change", function() {
                currentPerPage = parseInt($(this).val(), 10) || 10;
                loadList(1);
            });

            $("#btnReset").on("click", function() {
                $("#searchInput").val("");
                $("#supplierSelect").val("");
                $("#typeFilter").val("");
                $("#statusFilter").val("");
                $("#fromDate").val("");
                $("#toDate").val("");
                $("#perPageSelect").val("10");

                currentQ = "";
                currentSupplier = "";
                currentType = "";
                currentStatus = "";
                currentFrom = "";
                currentTo = "";
                currentPerPage = 10;

                loadList(1);
            });

            $(document).on("click", "[data-page]", function(e) {
                e.preventDefault();
                const p = parseInt($(this).attr("data-page"), 10);
                if (!isNaN(p)) loadList(p);
            });

            // OPTIONAL delete button handler
            $(document).on("click", "[data-delete]", function() {
                const id = $(this).data("id");
                const no = $(this).data("no");

                confirmToast(`Delete return "${no}"? If status is Returned, stock will be reverted.`,
                    function() {
                        $.ajax({
                                url: `<?php echo e(url('/store-erp/purchase-returns')); ?>/${id}`,
                                method: "POST",
                                data: {
                                    _method: "DELETE"
                                }
                            })
                            .done(res => {
                                if (!res.ok) return toast(res.message || "Delete failed", "error");
                                toast(res.message || "Deleted");
                                loadList(currentPage);
                            })
                            .fail(() => toast("Delete failed", "error"));
                    });
            });

        })();
    </script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/purchase_returns/index.blade.php ENDPATH**/ ?>