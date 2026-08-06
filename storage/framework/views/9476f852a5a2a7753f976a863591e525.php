<?php $__env->startSection('content'); ?>
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>
        <div class="mx-auto space-y-6">
            
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Products</h1>
                    <p class="text-gray-500">
                        Manage store products, barcode, stock, pricing, tax and currency.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="<?php echo e(route('store-panel.products.create')); ?>"
                        class="inline-flex items-center justify-center h-10 px-4 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                        + Add Product
                    </a>
                </div>
            </div>

            <div class="bg-white">

                
                <div class="p-6 border-b border-gray-200 space-y-4">
                    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-3 w-full">

                            
                            <div class="relative">
                                <span class="absolute left-2 top-2.5 h-4 w-4 text-gray-500">🔍</span>
                                <input id="searchInput" type="text" placeholder="Name / SKU / Code / Barcode / Currency"
                                    class="w-full h-10 pl-8 border-2 border-gray-200 focus:outline-none focus:border-gray-900">
                            </div>

                            
                            <div>
                                <select id="categorySelect"
                                    class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">
                                    <option value="">All Categories</option>

                                    <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($c->id); ?>"><?php echo e($c->name); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>

                            
                            <div>
                                <input id="fromDateInput" type="date"
                                    class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white"
                                    title="From date">
                            </div>

                            
                            <div>
                                <input id="toDateInput" type="date"
                                    class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white"
                                    title="To date">
                            </div>

                            
                            <div>
                                <select id="perPageSelect"
                                    class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">
                                    <?php $__currentLoopData = [10, 20, 30, 40, 50, 100]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($n); ?>" <?php if($n == 100): echo 'selected'; endif; ?>>
                                            <?php echo e($n); ?> / page
                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 shrink-0">
                            <button id="resetFilterBtn" type="button"
                                class="h-10 px-4 border-2 border-gray-200 hover:bg-gray-50 transition-colors">
                                Reset
                            </button>

                            <div class="text-sm text-gray-500 min-w-[90px] text-right" id="totalText">
                                Loading...
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        
        <div class="p-6">
            <div class="border-2 border-gray-200 overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-100 text-gray-900">
                        <tr>
                            <th class="px-3 py-3 font-bold w-[55px] min-w-[55px]">Sl</th>
                            <th class="px-4 py-3 font-bold min-w-[220px]">Product</th>
                            <th class="px-4 py-3 font-bold min-w-[130px]">Code / SKU</th>
                            <th class="px-4 py-3 font-bold min-w-[120px]">Barcode</th>
                            <th class="px-4 py-3 font-bold min-w-[140px]">Category</th>
                            <th class="px-4 py-3 font-bold min-w-[90px]">Unit</th>
                            <th class="px-4 py-3 font-bold min-w-[110px] text-right">Cost Price</th>
                            <th class="px-4 py-3 font-bold min-w-[120px] text-right"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::isB2b() ? 'B2B Price' : 'Retail Price'); ?></th>
                            <th class="px-4 py-3 font-bold min-w-[110px] text-right">Stock</th>
                            <th class="px-4 py-3 font-bold min-w-[150px]">Status / Flags</th>
                            <th class="px-4 py-3 font-bold min-w-[120px] text-right">Actions</th>
                        </tr>
                    </thead>

                    <tbody id="productTbody" class="divide-y divide-gray-200">
                        
                    </tbody>
                </table>
            </div>

            <div id="paginationWrap" class="mt-4"></div>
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

            function esc(s) {
                return (s || "").toString()
                    .replaceAll("&", "&amp;")
                    .replaceAll("<", "&lt;")
                    .replaceAll(">", "&gt;")
                    .replaceAll('"', "&quot;")
                    .replaceAll("'", "&#039;");
            }

            function toast(msg, type = "success") {
                const $c = $("#toastContainer");
                const base = "px-4 py-3 border-2 text-sm bg-white shadow";
                const color = type === "error" ?
                    "border-red-200 text-red-700" :
                    "border-green-200 text-green-700";

                const $t = $(`
                    <div class="${base} ${color} flex items-center justify-between gap-3">
                        <div>${esc(msg)}</div>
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
                    <div class="px-4 py-3 border-2 border-gray-200 text-sm bg-white shadow max-w-sm">
                        <div class="font-semibold text-gray-900 mb-1">Confirm Delete</div>
                        <div class="text-gray-700 mb-3">${esc(message)}</div>
                        <div class="flex gap-2 justify-end">
                            <button type="button" class="px-3 h-9 border-2 border-gray-200 hover:bg-gray-50">
                                Cancel
                            </button>
                            <button type="button" class="px-3 h-9 bg-red-700 text-white hover:bg-red-800">
                                Yes, Delete
                            </button>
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
            let currentCategory = "";
            let currentFromDate = "";
            let currentToDate = "";
            let currentPerPage = 100;
            let req = null;
            let searchTimer = null;

            function loadingRow() {
                $("#productTbody").html(`
                    <tr>
                        <td colspan="11" class="px-4 py-8 text-center text-gray-500">
                            Loading products...
                        </td>
                    </tr>
                `);
            }

            function emptyRow() {
                $("#productTbody").html(`
                    <tr>
                        <td colspan="11" class="px-4 py-8 text-center text-gray-500">
                            No products found.
                        </td>
                    </tr>
                `);
            }

            function loadList(page = 1) {
                currentPage = page;

                if (req) {
                    req.abort();
                }

                loadingRow();

                req = $.get("<?php echo e(route('store-panel.products.fetch')); ?>", {
                        page: currentPage,
                        q: currentQ,
                        category_id: currentCategory,
                        from_date: currentFromDate,
                        to_date: currentToDate,
                        per_page: currentPerPage,
                    })
                    .done(res => {
                        if (!res?.ok) {
                            toast("Failed to load products", "error");
                            emptyRow();
                            return;
                        }

                        if (!res.rows_html || parseInt(res.total || 0, 10) === 0) {
                            emptyRow();
                        } else {
                            $("#productTbody").html(res.rows_html);
                        }

                        $("#paginationWrap").html(res.pagination_html || "");
                        $("#totalText").text(`${res.total || 0} total`);
                    })
                    .fail(xhr => {
                        if (xhr.statusText === "abort") {
                            return;
                        }

                        toast("Failed to load products", "error");
                        emptyRow();
                        $("#paginationWrap").html("");
                        $("#totalText").text("0 total");
                    });
            }

            function refreshFilters() {
                currentQ = $("#searchInput").val().trim();
                currentCategory = $("#categorySelect").val();
                currentFromDate = $("#fromDateInput").val();
                currentToDate = $("#toDateInput").val();
                currentPerPage = parseInt($("#perPageSelect").val(), 10) || 10;

                loadList(1);
            }

            loadList(1);

            $("#searchInput").on("input", function() {
                clearTimeout(searchTimer);

                searchTimer = setTimeout(() => {
                    currentQ = $(this).val().trim();
                    loadList(1);
                }, 300);
            });

            $("#categorySelect, #fromDateInput, #toDateInput, #perPageSelect").on("change", function() {
                refreshFilters();
            });

            $("#resetFilterBtn").on("click", function() {
                $("#searchInput").val("");
                $("#categorySelect").val("");
                $("#fromDateInput").val("");
                $("#toDateInput").val("");
                $("#perPageSelect").val("100");

                currentQ = "";
                currentCategory = "";
                currentFromDate = "";
                currentToDate = "";
                currentPerPage = 100;

                loadList(1);
            });

            $(document).on("click", "[data-page]", function(e) {
                e.preventDefault();

                const p = parseInt($(this).attr("data-page"), 10);

                if (!isNaN(p) && p > 0) {
                    loadList(p);
                }
            });

            $(document).on("click", "[data-delete]", function() {
                const id = $(this).data("id");
                const name = $(this).data("name") || "this product";

                confirmToast(`Delete product "${name}"? This action cannot be undone.`, function() {
                    $.ajax({
                            url: `<?php echo e(url('/products')); ?>/${id}`,
                            method: "POST",
                            data: {
                                _method: "DELETE"
                            }
                        })
                        .done(res => {
                            if (!res?.ok) {
                                toast(res?.message || "Delete failed", "error");
                                return;
                            }

                            toast(res.message || "Product deleted");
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

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/store_panel/products/index.blade.php ENDPATH**/ ?>