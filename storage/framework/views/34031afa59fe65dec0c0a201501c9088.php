<?php $__env->startSection('content'); ?>
<div class="flex-1 overflow-auto p-4 lg:p-8">

    <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

    <div class="mx-auto space-y-6">
        <div class="flex justify-between items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">Restaurant Orders</h1>
                <p class="text-gray-500">Manage running, kitchen, paid and cancelled orders.</p>
            </div>

            <a href="<?php echo e(route('store-panel.restaurant.pos.order')); ?>"
               class="h-10 px-4 bg-green-900 text-white inline-flex items-center font-medium">
                + New Order
            </a>
        </div>

        <div class="border-2 border-gray-200 bg-white">
            <div class="p-6 border-b border-gray-200 flex flex-col lg:flex-row gap-3 justify-between">
                <div class="flex flex-col md:flex-row gap-3 w-full">
                    <input id="searchInput" type="text" placeholder="Order no / customer / phone..."
                        class="w-full md:w-[280px] h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900">

                    <select id="statusSelect"
                        class="w-full md:w-[180px] h-10 px-3 border-2 border-gray-200 bg-white">
                        <option value="">All Status</option>
                        <option value="running">Running</option>
                        <option value="sent_to_kitchen">Sent Kitchen</option>
                        <option value="preparing">Preparing</option>
                        <option value="ready">Ready</option>
                        <option value="served">Served</option>
                        <option value="paid">Paid</option>
                        <option value="cancelled">Cancelled</option>
                    </select>

                    <input id="fromDate" type="date"
                        class="w-full md:w-[170px] h-10 px-3 border-2 border-gray-200">

                    <input id="toDate" type="date"
                        class="w-full md:w-[170px] h-10 px-3 border-2 border-gray-200">

                    <select id="perPageSelect"
                        class="w-full md:w-[150px] h-10 px-3 border-2 border-gray-200 bg-white">
                        <?php $__currentLoopData = [10,20,30,50,100]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($n); ?>"><?php echo e($n); ?> / page</option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>

                    <button id="btnReset" class="h-10 px-4 border-2 border-gray-200 hover:bg-gray-50">
                        Reset
                    </button>
                </div>

                <div id="totalText" class="text-sm text-gray-500 whitespace-nowrap">Loading...</div>
            </div>

            <div class="p-6">
                <div class="border-2 border-gray-200 overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-100 text-gray-900">
                            <tr>
                                <th class="px-4 py-3 font-bold">SL</th>
                                <th class="px-4 py-3 font-bold">Order</th>
                                <th class="px-4 py-3 font-bold">Customer</th>
                                <th class="px-4 py-3 font-bold">Table</th>
                                <th class="px-4 py-3 font-bold">Waiter</th>
                                <th class="px-4 py-3 font-bold">Status</th>
                                <th class="px-4 py-3 font-bold text-right">Total</th>
                                <th class="px-4 py-3 font-bold text-right">Paid</th>
                                <th class="px-4 py-3 font-bold text-right">Due</th>
                                <th class="px-4 py-3 font-bold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="orderTbody" class="divide-y divide-gray-200"></tbody>
                    </table>
                </div>

                <div class="mt-4 flex items-center justify-between gap-4">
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
    $.ajaxSetup({
        headers: { "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content") }
    });

    function toast(msg, type = "success") {
        const color = type === "error" ? "border-red-200 text-red-700" : "border-green-200 text-green-700";
        const $t = $(`
            <div class="px-4 py-3 border-2 ${color} text-sm bg-white shadow flex justify-between gap-3">
                <div>${msg}</div>
                <button>✕</button>
            </div>
        `);

        $t.find("button").on("click", () => $t.remove());
        $("#toastContainer").append($t);
        setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2500);
    }

    function confirmToast(message, onYes) {
        const $t = $(`
            <div class="px-4 py-3 border-2 border-gray-200 text-sm bg-white shadow">
                <div class="font-bold mb-1">Confirm</div>
                <div class="mb-3">${message}</div>
                <div class="flex gap-2 justify-end">
                    <button class="px-3 h-9 border-2 border-gray-200">Cancel</button>
                    <button class="px-3 h-9 bg-red-600 text-white">Yes, Delete</button>
                </div>
            </div>
        `);

        $t.find("button").eq(0).on("click", () => $t.remove());
        $t.find("button").eq(1).on("click", () => {
            $t.remove();
            onYes();
        });

        $("#toastContainer").append($t);
    }

    let currentPage = 1;
    let req = null;
    let timer = null;

    function loadList(page = 1) {
        currentPage = page;

        if (req) req.abort();

        $("#orderTbody").html(`<tr><td colspan="10" class="px-4 py-8 text-center text-gray-500">Loading...</td></tr>`);

        req = $.get("<?php echo e(route('store-panel.restaurant.orders.fetch')); ?>", {
            page,
            q: $("#searchInput").val().trim(),
            status: $("#statusSelect").val(),
            from_date: $("#fromDate").val(),
            to_date: $("#toDate").val(),
            per_page: $("#perPageSelect").val()
        })
        .done(res => {
            if (!res.ok) return toast("Failed to load orders", "error");

            $("#orderTbody").html(res.rows_html);
            $("#paginationWrap").html(res.pagination_html);
            $("#totalText").text(`${res.total} total`);
        })
        .fail(xhr => {
            if (xhr.statusText !== "abort") toast("Failed to load orders", "error");
        });
    }

    loadList();

    $("#searchInput").on("input", function () {
        clearTimeout(timer);
        timer = setTimeout(() => loadList(1), 300);
    });

    $("#statusSelect, #fromDate, #toDate, #perPageSelect").on("change", () => loadList(1));

    $("#btnReset").on("click", function () {
        $("#searchInput").val("");
        $("#statusSelect").val("");
        $("#fromDate").val("");
        $("#toDate").val("");
        $("#perPageSelect").val("10");
        loadList(1);
    });

    $(document).on("click", "[data-page]", function (e) {
        e.preventDefault();
        const p = parseInt($(this).attr("data-page"), 10);
        if (!isNaN(p)) loadList(p);
    });

    $(document).on("click", "[data-delete-order]", function () {
        const id = $(this).data("id");
        const order = $(this).data("order");

        confirmToast(`Delete order "${order}"?`, function () {
            $.ajax({
                url: `<?php echo e(url('/store-erp/restaurant-orders')); ?>/${id}`,
                method: "POST",
                data: { _method: "DELETE" }
            })
            .done(res => {
                if (!res.ok) return toast(res.message || "Delete failed", "error");

                toast(res.message || "Deleted");
                loadList(currentPage);
            })
            .fail(xhr => {
                toast(xhr.responseJSON?.message || "Delete failed", "error");
            });
        });
    });
})();
</script>
<?php $__env->stopPush(); ?>
<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/restaurant_orders/index.blade.php ENDPATH**/ ?>