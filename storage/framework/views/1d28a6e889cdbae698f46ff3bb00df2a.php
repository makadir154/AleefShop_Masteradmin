<?php $__env->startSection('content'); ?>
    <?php ($defaultPurchaseDate = now()->toDateString()); ?>
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">

            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Purchases</h1>
                    <p class="text-gray-500">Track inventory purchases, stock in, and supplier orders.</p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="<?php echo e(route('store-panel.purchase.pos')); ?>"
                        class="inline-flex items-center justify-center h-10 px-4 font-semibold bg-white hover:bg-gray-50 transition-colors border-2 border-gray-200"
                        target="_blank">
                        + New Purchase
                    </a>
                    <button id="btnRepairWarehouseStock" type="button"
                        class="inline-flex items-center justify-center h-10 px-4 font-semibold bg-white hover:bg-gray-50 transition-colors border-2 border-gray-200">
                        Repair Warehouse Stock
                    </button>
                </div>
            </div>

            <div class="border-2 border-gray-200 bg-white">

                
                <div class="p-4 lg:p-5 border-b border-gray-200 space-y-2">
                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-6 gap-2 items-center">
                        
                        <div class="relative min-w-0">
                            <input id="searchInput" type="text" placeholder="Search PO number..."
                                class="w-full h-10 px-3 border border-gray-300 rounded-md focus:outline-none focus:border-teal-700 focus:ring-1 focus:ring-teal-700">
                        </div>

                        
                        <div class="min-w-0">
                            <select id="supplierSelect"
                                class="w-full h-10 px-3 border border-gray-300 rounded-md focus:outline-none focus:border-teal-700 bg-white">
                                <option value="">All Suppliers</option>
                                <?php $__currentLoopData = $suppliers ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($s->id); ?>">
                                        <?php echo e($s->name); ?><?php echo e($s->phone ? ' - ' . $s->phone : ''); ?>

                                    </option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>

                        
                        <div class="min-w-0">
                            <select id="statusFilter"
                                class="w-full h-10 px-3 border border-gray-300 rounded-md bg-white font-medium focus:outline-none focus:border-teal-700">
                                <option value="">All Status</option>
                                <option value="pending">Pending</option>
                                <option value="ordered">Ordered</option>
                                <option value="received">Received</option>
                            </select>
                        </div>

                        
                        <div class="min-w-0">
                            <input id="fromDate" type="date" value="<?php echo e($defaultPurchaseDate); ?>"
                                aria-label="From date"
                                class="w-full h-10 px-3 border border-gray-300 rounded-md focus:outline-none focus:border-teal-700 bg-white">
                        </div>

                        
                        <div class="min-w-0">
                            <input id="toDate" type="date" value="<?php echo e($defaultPurchaseDate); ?>"
                                aria-label="To date"
                                class="w-full h-10 px-3 border border-gray-300 rounded-md focus:outline-none focus:border-teal-700 bg-white">
                        </div>

                        
                        <div class="flex min-w-0 gap-2">
                            <select id="perPageSelect"
                                class="h-10 min-w-0 flex-1 px-3 border border-gray-300 rounded-md focus:outline-none focus:border-teal-700 bg-white">
                                <?php $__currentLoopData = [10, 20, 30, 40, 50, 100]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($n); ?>" <?php if($n == 10): echo 'selected'; endif; ?>><?php echo e($n); ?> / page</option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>

                            <button id="btnReset" type="button"
                                class="h-10 px-4 rounded-md bg-teal-700 text-white hover:bg-teal-800 font-semibold whitespace-nowrap">
                                Reset
                            </button>
                        </div>
                    </div>

                    <div class="text-sm text-gray-500 text-right" id="totalText">Loading...</div>
                </div>

                <div class="p-4 lg:p-6">
                    <div class="border-2 border-gray-200 overflow-x-auto">
                        <table class="w-full min-w-[1180px] text-sm text-left" data-no-sl="1">
                            <colgroup>
                                <col style="width: 56px">
                                <col style="width: 210px">
                                <col style="width: 140px">
                                <col style="width: 210px">
                                <col style="width: 110px">
                                <col style="width: 120px">
                                <col>
                                <col style="width: 160px">
                                <col style="width: 150px">
                            </colgroup>
                            <thead class="bg-gray-100 text-gray-900">
                                <tr>
                                    <th class="px-4 py-3 font-bold text-center whitespace-nowrap">SL</th>
                                    <th class="px-4 py-3 font-bold">PO</th>
                                    <th class="px-4 py-3 font-bold">Date</th>
                                    <th class="px-4 py-3 font-bold">Supplier</th>
                                    <th class="px-4 py-3 font-bold">Items</th>
                                    <th class="px-4 py-3 font-bold">Status</th>
                                    <th class="px-4 py-3 font-bold">Note</th>
                                    <th class="px-4 py-3 font-bold text-right">Total</th>
                                    <th class="px-4 py-3 font-bold text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="purchaseTbody" class="divide-y divide-gray-200"></tbody>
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
                    <button class="px-3 h-9 bg-green-900 text-white hover:bg-gray-800">Yes, Continue</button>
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

            const defaultPurchaseDate = <?php echo json_encode($defaultPurchaseDate, 15, 512) ?>;

            let currentQ = "";
            let currentStatus = "";
            let currentSupplier = "";
            let currentFrom = defaultPurchaseDate;
            let currentTo = defaultPurchaseDate;
            let currentPerPage = 10;

            function loadList(page = 1) {
                currentPage = Math.max(1, parseInt(page, 10) || 1);
                if (req) req.abort();

                $("#purchaseTbody").html(
                    `<tr><td colspan="9" class="px-4 py-8 text-center text-gray-500">Loading...</td></tr>`);
                $("#paginationWrap").empty();

                const activeRequest = $.ajax({
                    url: "<?php echo e(route('store-panel.purchases.fetch')); ?>",
                    method: "GET",
                    dataType: "json",
                    cache: false,
                    data: {
                        page: currentPage,
                        q: currentQ,
                        status: currentStatus,
                        supplier_id: currentSupplier,
                        from_date: currentFrom,
                        to_date: currentTo,
                        per_page: currentPerPage
                    }
                });
                req = activeRequest;

                activeRequest
                    .done(res => {
                        if (!res || res.ok !== true || typeof res.rows_html !== "string") {
                            $("#purchaseTbody").html(
                                `<tr><td colspan="9" class="px-4 py-8 text-center text-red-600">The server returned an invalid purchase-list response. Please refresh and try again.</td></tr>`);
                            return toast("Invalid response while loading purchases", "error");
                        }

                        $("#purchaseTbody").html(res.rows_html);
                        $("#paginationWrap").html(res.pagination_html || "");
                        $("#totalText").text(`${Number(res.total || 0)} total`);
                        $("#pageInfo").text(`Page ${res.current_page || 1} of ${res.last_page || 1} • ${res.per_page || currentPerPage}/page`);
                    })
                    .fail((xhr, textStatus) => {
                        if (textStatus === "abort") return;

                        const statusCode = xhr && xhr.status ? xhr.status : 0;
                        const message = statusCode
                            ? `Unable to load purchases (HTTP ${statusCode}). Please check the server error log.`
                            : "Unable to connect while loading purchases. Check your connection and try again.";

                        $("#purchaseTbody").html(
                            `<tr><td colspan="9" class="px-4 py-8 text-center text-red-600">${message}</td></tr>`);
                        $("#totalText").text("Unable to load purchases");
                        $("#pageInfo").empty();
                        toast(message, "error");
                    })
                    .always(() => {
                        if (req === activeRequest) req = null;
                    });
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

            $("#statusFilter").on("change", function() {
                currentStatus = $(this).val() || "";
                loadList(1);
            });

            $("#supplierSelect").on("change", function() {
                currentSupplier = $(this).val() || "";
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
                $("#statusFilter").val("");
                $("#supplierSelect").val("");
                $("#fromDate").val(defaultPurchaseDate);
                $("#toDate").val(defaultPurchaseDate);
                $("#perPageSelect").val("10");

                currentQ = "";
                currentStatus = "";
                currentSupplier = "";
                currentFrom = defaultPurchaseDate;
                currentTo = defaultPurchaseDate;
                currentPerPage = 10;

                loadList(1);
            });

            $(document).on("click", "[data-page]", function(e) {
                e.preventDefault();
                const p = parseInt($(this).attr("data-page"), 10);
                if (!isNaN(p)) loadList(p);
            });

            $("#btnRepairWarehouseStock").on("click", function() {
                const $button = $(this);

                confirmToast("Reconcile every warehouse stock balance from the stock movement ledger?", function() {
                    $button.prop("disabled", true).addClass("opacity-60");

                    $.post("<?php echo e(route('store-panel.purchase.repair')); ?>")
                        .done(res => {
                            if (!res.ok) return toast(res.message || "Repair failed", "error");
                            toast(`${res.message || "Repair completed"} ${res.fixed_count || 0} row(s) updated.`);
                            loadList(currentPage);
                        })
                        .fail(xhr => toast(xhr.responseJSON?.message || "Repair failed", "error"))
                        .always(() => $button.prop("disabled", false).removeClass("opacity-60"));
                });
            });

            $(document).on("click", "[data-delete]", function() {
                const id = $(this).data("id");
                const po = $(this).data("po");

                confirmToast(`Delete purchase "${po}"? This will revert stock if received.`, function() {
                    $.ajax({
                            url: `<?php echo e(url('/store-erp/purchases')); ?>/${id}`,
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

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/purchases/index.blade.php ENDPATH**/ ?>