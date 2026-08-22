<?php $__env->startSection('content'); ?>
    <div class="flex-1 overflow-auto p-4 lg:p-8">

        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Sale Returns</h1>
                    <p class="text-gray-500">Track returns, refunds, exchange settlements and prints.</p>
                </div>

                <div class="flex gap-2">
                    <a href="<?php echo e(route('store-panel.pos_return.screen')); ?>"
                        class="inline-flex items-center justify-center h-10 px-4 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors"
                        target="_blank">
                        + New Return
                    </a>
                </div>
            </div>

            <div class="border-2 border-gray-200 bg-white">
                
                <div class="p-6 border-b border-gray-200 space-y-3">

                    
                    <div class="flex flex-col lg:flex-row lg:items-center gap-3">
                        
                        <div class="relative w-full lg:w-[320px]">
                            <span class="absolute left-2 top-2.5 h-4 w-4 text-gray-500">🔍</span>
                            <input id="searchInput" type="text" placeholder="Return no / Invoice..."
                                class="w-full h-10 pl-8 border-2 border-gray-200 focus:outline-none focus:border-gray-900">
                        </div>

                        
                        <div class="w-full lg:w-[300px]">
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

                        
                        <div class="w-full lg:w-[200px]">
                            <select id="modeSelect"
                                class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">
                                <option value="">All Modes</option>
                                <option value="refund">Refund</option>
                                <option value="exchange">Exchange</option>
                                <option value="adjustment">Adjustment</option>
                            </select>
                        </div>

                        
                        <div class="w-full lg:w-[200px]">
                            <select id="statusSelect"
                                class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">
                                <option value="">All Status</option>
                                <option value="confirmed">Confirmed</option>
                                <option value="draft">Draft</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>

                    
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div class="flex flex-col md:flex-row gap-3 w-full lg:w-auto">
                            
                            <div class="w-full md:w-[200px]">
                                <input id="fromDate" type="date"
                                    class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">
                            </div>

                            
                            <div class="w-full md:w-[200px]">
                                <input id="toDate" type="date"
                                    class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">
                            </div>

                            
                            <div class="w-full md:w-[170px]">
                                <select id="perPageSelect"
                                    class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">
                                    <?php $__currentLoopData = [10, 20, 30, 40, 50, 100]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($n); ?>" <?php if($n == 10): echo 'selected'; endif; ?>><?php echo e($n); ?>

                                            / page</option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>

                            
                            <button id="btnReset"
                                class="h-10 px-4 border-2 border-gray-200 hover:bg-gray-50 font-medium w-full md:w-auto">
                                Reset
                            </button>
                        </div>

                        <div class="text-sm text-gray-500" id="totalText">Loading...</div>
                    </div>

                </div>


                
                <div class="p-6">
                    <div class="border-2 border-gray-200 overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-100 text-gray-900">
                                <tr>
                                    <th class="px-4 py-3 font-bold">Return</th>
                                    <th class="px-4 py-3 font-bold">Customer</th>
                                    <th class="px-4 py-3 font-bold">Invoice</th>
                                    <th class="px-4 py-3 font-bold">Mode</th>
                                    <th class="px-4 py-3 font-bold">Status</th>
                                    <th class="px-4 py-3 font-bold text-right">Total</th>
                                    <th class="px-4 py-3 font-bold">Cashier</th>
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
            <div>${msg}</div><button class="text-gray-500 hover:text-gray-900">✕</button>
        </div>`);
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

            let currentPage = 1;
            let currentQ = "";
            let currentCustomer = "";
            let currentMode = "";
            let currentStatus = "";
            let currentFrom = "";
            let currentTo = "";
            let currentPerPage = 10;
            let req = null;

            function setPageInfo(meta) {
                if (!meta) {
                    $("#pageInfo").text("");
                    return;
                }
                const from = meta.from ?? 0;
                const to = meta.to ?? 0;
                const total = meta.total ?? 0;
                $("#pageInfo").text(`Showing ${from}-${to} of ${total}`);
            }

            function loadList(page = 1) {
                currentPage = page;
                if (req) req.abort();

                $("#returnTbody").html(
                    `<tr><td colspan="8" class="px-4 py-6 text-center text-gray-500">Loading...</td></tr>`
                );

                req = $.get("<?php echo e(route('store-panel.sale_returns.fetch')); ?>", {
                        page: currentPage,
                        q: currentQ,
                        customer_id: currentCustomer,
                        mode: currentMode,
                        status: currentStatus,
                        from_date: currentFrom,
                        to_date: currentTo,
                        per_page: currentPerPage
                    })
                    .done(res => {
                        if (!res.ok) return toast("Failed to load sale returns", "error");

                        $("#returnTbody").html(res.rows_html);
                        $("#paginationWrap").html(res.pagination_html);

                        $("#totalText").text(`${res.total} total`);

                        // ✅ need meta from backend (recommended)
                        if (res.meta) setPageInfo(res.meta);
                        else $("#pageInfo").text(`Page ${currentPage}`);
                    })
                    .fail(() => toast("Failed to load sale returns", "error"));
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

            $("#modeSelect").on("change", function() {
                currentMode = $(this).val();
                loadList(1);
            });

            $("#statusSelect").on("change", function() {
                currentStatus = $(this).val();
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
                $("#modeSelect").val("");
                $("#statusSelect").val("");
                $("#fromDate").val("");
                $("#toDate").val("");
                $("#perPageSelect").val("10");

                currentQ = "";
                currentCustomer = "";
                currentMode = "";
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

            // Delete
            $(document).on("click", "[data-delete]", function() {
                const id = $(this).data("id");
                const no = $(this).data("no");

                confirmToast(`Delete return "${no}"?`, function() {
                    $.ajax({
                            url: `<?php echo e(url('/store-erp/sale-returns')); ?>/${id}`,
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

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/sale_returns/index.blade.php ENDPATH**/ ?>