<?php $__env->startSection('content'); ?>
<div class="flex-1 overflow-auto p-4 lg:p-8">
    <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

    <div class="mx-auto space-y-6">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">Stock Transfers</h1>
                <p class="text-gray-500">Smart warehouse to warehouse/store transfers with stock movement, approvals, receive flow and print.</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="<?php echo e(route('store-panel.inventory.stock-transfers.create')); ?>" target="_blank"
                   class="inline-flex items-center justify-center h-10 px-4 font-semibold bg-green-900 text-white hover:bg-gray-800 transition-colors border-2 border-green-900">
                    + New Transfer
                </a>
            </div>
        </div>

        <?php echo $__env->make('store-panel::inventory._flash', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        <div class="border-2 border-gray-200 bg-white">
            <div class="p-4 lg:p-6 border-b border-gray-200 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="w-full">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
                        <div class="relative w-full">
                            <span class="absolute left-2 top-2.5 h-4 w-4 text-gray-500">🔍</span>
                            <input id="searchInput" type="text" placeholder="Search transfer number..."
                                class="w-full h-10 pl-8 border-2 border-gray-200 focus:outline-none focus:border-gray-900">
                        </div>

                        <select id="transferTypeFilter" class="w-full h-10 px-3 border-2 border-gray-200 bg-white font-semibold focus:outline-none focus:border-gray-900">
                            <option value="">All Transfer Types</option>
                            <option value="warehouse_to_warehouse">Warehouse → Warehouse</option>
                            <option value="warehouse_to_store">Warehouse → Store</option>
                        </select>

                        <select id="fromWarehouseFilter" class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">
                            <option value="">All From Warehouses</option>
                            <?php $__currentLoopData = $warehouses ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($warehouse->id); ?>"><?php echo e($warehouse->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>

                        <select id="toWarehouseFilter" class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">
                            <option value="">All To Warehouses</option>
                            <?php $__currentLoopData = $warehouses ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($warehouse->id); ?>"><?php echo e($warehouse->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>

                        <select id="statusFilter" class="w-full h-10 px-3 border-2 border-gray-200 bg-white font-semibold focus:outline-none focus:border-gray-900">
                            <option value="">All Status</option>
                            <?php $__currentLoopData = ['pending', 'approved', 'shipped', 'received', 'cancelled']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($status); ?>"><?php echo e(ucfirst($status)); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>

                        <input id="fromDate" type="date" class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">
                        <input id="toDate" type="date" class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">

                        <div class="flex gap-2">
                            <select id="perPageSelect" class="flex-1 h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">
                                <?php $__currentLoopData = [10, 20, 30, 40, 50, 100]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($n); ?>" <?php if($n == 10): echo 'selected'; endif; ?>><?php echo e($n); ?> / page</option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                            <button id="btnReset" class="h-10 px-4 border-2 border-gray-200 hover:bg-gray-50 font-medium whitespace-nowrap">Reset</button>
                        </div>
                    </div>
                </div>

                <div class="text-sm text-gray-500 whitespace-nowrap" id="totalText">Loading...</div>
            </div>

            <div class="p-4 lg:p-6">
                <div class="border-2 border-gray-200 overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-100 text-gray-900">
                            <tr>
                                <th class="px-4 py-3 font-bold">#</th>
                                <th class="px-4 py-3 font-bold">Transfer</th>
                                <th class="px-4 py-3 font-bold">Date</th>
                                <th class="px-4 py-3 font-bold">From</th>
                                <th class="px-4 py-3 font-bold">To</th>
                                <th class="px-4 py-3 font-bold text-center">Items</th>
                                <th class="px-4 py-3 font-bold text-right">Qty</th>
                                <th class="px-4 py-3 font-bold text-right">Amount</th>
                                <th class="px-4 py-3 font-bold">Status</th>
                                <th class="px-4 py-3 font-bold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="transferTbody" class="divide-y divide-gray-200"></tbody>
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
(function () {
    $.ajaxSetup({ headers: { "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content") } });

    function toast(msg, type = "success") {
        const color = type === "error" ? "border-red-200 text-red-700" : "border-green-200 text-green-700";
        const $t = $(`<div class="px-4 py-3 border-2 text-sm bg-white shadow ${color} flex items-center justify-between gap-3"><div>${msg}</div><button class="text-gray-500 hover:text-gray-900">✕</button></div>`);
        $t.find("button").on("click", () => $t.remove());
        $("#toastContainer").append($t);
        setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
    }

    function confirmToast(message, yesText, onYes) {
        const $t = $(`<div class="px-4 py-3 border-2 border-gray-200 text-sm bg-white shadow max-w-sm">
            <div class="font-semibold text-gray-900 mb-1">Confirm</div>
            <div class="text-gray-700 mb-3">${message}</div>
            <div class="flex gap-2 justify-end">
                <button class="px-3 h-9 border-2 border-gray-200 hover:bg-gray-50">Cancel</button>
                <button class="px-3 h-9 bg-green-900 text-white hover:bg-gray-800">${yesText}</button>
            </div>
        </div>`);
        $t.find("button").eq(0).on("click", () => $t.remove());
        $t.find("button").eq(1).on("click", () => { $t.remove(); onYes && onYes(); });
        $("#toastContainer").append($t);
    }

    let currentPage = 1, req = null;
    const state = { q: "", status: "", transfer_type: "", from_warehouse_id: "", to_warehouse_id: "", from_date: "", to_date: "", per_page: 10 };

    function loadList(page = 1) {
        currentPage = page;
        if (req) req.abort();
        $("#transferTbody").html(`<tr><td colspan="10" class="px-4 py-8 text-center text-gray-500">Loading...</td></tr>`);
        req = $.get("<?php echo e(route('store-panel.inventory.stock-transfers.fetch')); ?>", { page: currentPage, ...state });
        req.done(function (res) {
            if (!res.ok) return toast("Load failed", "error");
            $("#transferTbody").html(res.rows_html);
            $("#paginationWrap").html(res.pagination_html);
            $("#totalText").text(`${res.total} transfer(s)`);
            $("#pageInfo").text(`Page ${res.current_page} of ${res.last_page}`);
        }).fail(function () {
            $("#transferTbody").html(`<tr><td colspan="10" class="px-4 py-8 text-center text-red-600">Load failed.</td></tr>`);
        });
    }

    let timer = null;
    function reloadSoon() { clearTimeout(timer); timer = setTimeout(() => loadList(1), 180); }

    $("#searchInput").on("input", function () { state.q = $(this).val(); reloadSoon(); });
    $("#statusFilter").on("change", function () { state.status = $(this).val(); loadList(1); });
    $("#transferTypeFilter").on("change", function () { state.transfer_type = $(this).val(); loadList(1); });
    $("#fromWarehouseFilter").on("change", function () { state.from_warehouse_id = $(this).val(); loadList(1); });
    $("#toWarehouseFilter").on("change", function () { state.to_warehouse_id = $(this).val(); loadList(1); });
    $("#fromDate").on("change", function () { state.from_date = $(this).val(); loadList(1); });
    $("#toDate").on("change", function () { state.to_date = $(this).val(); loadList(1); });
    $("#perPageSelect").on("change", function () { state.per_page = $(this).val(); loadList(1); });

    $("#btnReset").on("click", function () {
        Object.keys(state).forEach(k => state[k] = k === 'per_page' ? 10 : "");
        $("#searchInput,#fromDate,#toDate").val("");
        $("#statusFilter,#transferTypeFilter,#fromWarehouseFilter,#toWarehouseFilter").val("");
        $("#perPageSelect").val("10");
        loadList(1);
    });

    $(document).on("click", "#paginationWrap [data-page]", function () { loadList(Number($(this).data("page"))); });

    function postAction(url, method, message) {
        $.ajax({ url, type: method }).done(function (res) {
            toast(res.message || message);
            loadList(currentPage);
        }).fail(function (xhr) {
            toast(xhr?.responseJSON?.message || "Action failed", "error");
        });
    }

    $(document).on("click", "[data-approve]", function () { postAction($(this).data("url"), "POST", "Approved"); });
    $(document).on("click", "[data-ship]", function () {
        const url = $(this).data("url");
        confirmToast("Ship this transfer? Source warehouse stock will be reduced.", "Ship", () => postAction(url, "POST", "Shipped"));
    });
    $(document).on("click", "[data-receive]", function () {
        const url = $(this).data("url");
        confirmToast("Receive this transfer? Destination stock will be added.", "Receive", () => postAction(url, "POST", "Received"));
    });
    $(document).on("click", "[data-delete]", function () {
        const url = $(this).data("url");
        confirmToast("Delete this transfer?", "Delete", () => postAction(url, "DELETE", "Deleted"));
    });

    loadList();
})();
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/inventory/stock_transfers/index.blade.php ENDPATH**/ ?>