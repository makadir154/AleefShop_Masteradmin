<?php $__env->startSection('content'); ?>
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Suppliers</h1>
                    <p class="text-gray-500">Manage supplier information and accounts.</p>
                </div>
                <div class="flex gap-2">
                    <a href="<?php echo e(route('store-panel.suppliers.create')); ?>"
                        class="inline-flex items-center justify-center h-10 px-4 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                        + Add Supplier
                    </a>
                </div>
            </div>

            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="text-lg font-bold">Supplier Directory</h3>

                    <div class="relative w-64">
                        <span class="absolute left-2 top-2.5 h-4 w-4 text-gray-500">🔍</span>
                        <input id="searchInput" type="text" placeholder="Search suppliers..."
                            class="w-full h-10 pl-8 border-2 border-gray-200 focus:outline-none focus:border-gray-900">
                    </div>
                </div>

                <div class="p-6">
                    <div class="border-2 border-gray-200 overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-100 text-gray-900">
                                <tr>
                                    <th class="px-4 py-3 font-bold">Supplier</th>
                                    <th class="px-4 py-3 font-bold">Contact</th>

                                    <th class="px-4 py-3 font-bold text-right">Opening</th>
                                    <th class="px-4 py-3 font-bold text-right">Purchases</th>
                                    <th class="px-4 py-3 font-bold text-right">Returns</th>

                                    <th class="px-4 py-3 font-bold text-right">Total Bill</th>
                                    <th class="px-4 py-3 font-bold text-right">Paid</th>
                                    <th class="px-4 py-3 font-bold text-right">Balance</th>

                                    <th class="px-4 py-3 font-bold text-right">Actions</th>
                                </tr>
                            </thead>

                            <tbody id="supplierTbody" class="divide-y divide-gray-200">
                                
                            </tbody>
                        </table>

                    </div>

                    <div class="mt-4 flex items-center justify-between gap-4">
                        <div class="text-sm text-gray-500" id="totalText">Loading...</div>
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
                currentQ = "",
                req = null;

            function loadList(page = 1) {
                currentPage = page;
                if (req) req.abort();

                $("#supplierTbody").html(
                    `<tr><td colspan="0" class="px-4 py-6 text-center text-gray-500">Loading...</td></tr>`);

                req = $.get("<?php echo e(route('store-panel.suppliers.fetch')); ?>", {
                        page: currentPage,
                        q: currentQ
                    })
                    .done(res => {
                        if (!res.ok) return toast("Failed to load suppliers", "error");
                        $("#supplierTbody").html(res.rows_html);
                        $("#paginationWrap").html(res.pagination_html);
                        $("#totalText").text(`${res.total} total`);
                    })
                    .fail(() => toast("Failed to load suppliers", "error"));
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

            $(document).on("click", "[data-delete]", function() {
                const id = $(this).data("id");
                const name = $(this).data("name");

                confirmToast(`Delete supplier "${name}"?`, function() {
                    $.ajax({
                            url: `<?php echo e(url('/suppliers')); ?>/${id}`,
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

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/store_panel/suppliers/index.blade.php ENDPATH**/ ?>