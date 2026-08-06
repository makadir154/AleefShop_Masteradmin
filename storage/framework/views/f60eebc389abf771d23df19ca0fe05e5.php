<?php $__env->startSection('content'); ?>
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Customers</h1>
                    <p class="text-gray-500">
                        Manage customers from the users table, wallet, loyalty and ledger accounts.
                    </p>
                </div>

                <div class="flex gap-2">
                    <a href="<?php echo e(route('store-panel.customers.create')); ?>"
                        class="inline-flex items-center justify-center h-10 px-4 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                        + Add Customer
                    </a>
                </div>
            </div>

            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200 space-y-4">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <div>
                            <h3 class="text-lg font-bold">Customer Directory</h3>
                            <p class="text-sm text-gray-500">Search by name, code, phone, email, area, city or ref code.</p>
                        </div>

                        <div class="flex flex-col md:flex-row gap-3 w-full lg:w-auto">
                            <div class="relative w-full md:w-[360px]">
                                <span class="absolute left-2 top-2.5 h-4 w-4 text-gray-500">🔍</span>
                                <input id="searchInput" type="text"
                                    placeholder="Search customers..."
                                    class="w-full h-10 pl-8 border-2 border-gray-200 focus:outline-none focus:border-gray-900">
                            </div>

                            <div class="w-full md:w-[160px]">
                                <select id="perPageSelect"
                                    class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">
                                    <?php $__currentLoopData = [10, 20, 30, 40, 50, 100]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($n); ?>" <?php if($n == 20): echo 'selected'; endif; ?>><?php echo e($n); ?> / page</option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>

                            <button id="resetFilterBtn" type="button"
                                class="h-10 px-4 border-2 border-gray-200 hover:bg-gray-50 transition-colors">
                                Reset
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs text-gray-500">
                        <div class="border border-gray-200 p-3">
                            <div class="font-semibold text-gray-800">Ledger</div>
                            <div>Opening + credit - paid - return</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="font-semibold text-gray-800">Wallet</div>
                            <div>Wallet balance + currency wallets</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="font-semibold text-gray-800">Loyalty</div>
                            <div>Customer loyalty points</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="font-semibold text-gray-800">Users Table</div>
                            <div>Data saved in users table</div>
                        </div>
                    </div>
                </div>

                <div class="p-6">
                    <div class="border-2 border-gray-200 overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-100 text-gray-900">
                                <tr>
                                    <th class="px-4 py-3 font-bold min-w-[220px]">Customer</th>
                                    <th class="px-4 py-3 font-bold min-w-[190px]">Contact</th>
                                    <th class="px-4 py-3 font-bold min-w-[140px]">Account</th>
                                    <th class="px-4 py-3 font-bold min-w-[130px] text-right">Wallet</th>
                                    <th class="px-4 py-3 font-bold min-w-[120px] text-right">Loyalty</th>
                                    <th class="px-4 py-3 font-bold min-w-[120px] text-right">Opening</th>
                                    <th class="px-4 py-3 font-bold min-w-[120px] text-right">Cash Sale</th>
                                    <th class="px-4 py-3 font-bold min-w-[120px] text-right">Credit Sale</th>
                                    <th class="px-4 py-3 font-bold min-w-[140px] text-right">Paid / Return</th>
                                    <th class="px-4 py-3 font-bold min-w-[120px] text-right">Due</th>
                                    <th class="px-4 py-3 font-bold min-w-[130px]">Status</th>
                                    <th class="px-4 py-3 font-bold min-w-[170px] text-right">Actions</th>
                                </tr>
                            </thead>

                            <tbody id="customerTbody" class="divide-y divide-gray-200">
                                
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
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
                const color = type === "error" ? "border-red-200 text-red-700" : "border-green-200 text-green-700";

                const $t = $(`
                    <div class="${base} ${color} flex items-center justify-between gap-3">
                        <div>${esc(msg)}</div>
                        <button type="button" class="text-gray-500 hover:text-gray-900">✕</button>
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
            let currentPerPage = 20;
            let req = null;
            let searchTimer = null;

            function loadingRow() {
                $("#customerTbody").html(`
                    <tr>
                        <td colspan="12" class="px-4 py-8 text-center text-gray-500">
                            Loading customers...
                        </td>
                    </tr>
                `);
            }

            function emptyRow() {
                $("#customerTbody").html(`
                    <tr>
                        <td colspan="12" class="px-4 py-8 text-center text-gray-500">
                            No customers found.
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

                req = $.get("<?php echo e(route('store-panel.customers.fetch')); ?>", {
                    page: currentPage,
                    q: currentQ,
                    per_page: currentPerPage,
                });

                req.done(res => {
                    if (!res?.ok) {
                        toast("Failed to load customers", "error");
                        emptyRow();
                        return;
                    }

                    if (!res.rows_html || parseInt(res.total || 0, 10) === 0) {
                        emptyRow();
                    } else {
                        $("#customerTbody").html(res.rows_html);
                    }

                    $("#paginationWrap").html(res.pagination_html || "");
                    $("#totalText").text(`${res.total || 0} total`);
                });

                req.fail((xhr, status) => {
                    if (status === "abort") return;

                    toast("Failed to load customers", "error");
                    emptyRow();
                    $("#paginationWrap").html("");
                    $("#totalText").text("0 total");
                });
            }

            loadList(1);

            $("#searchInput").on("input", function() {
                clearTimeout(searchTimer);

                searchTimer = setTimeout(() => {
                    currentQ = $(this).val().trim();
                    loadList(1);
                }, 300);
            });

            $("#perPageSelect").on("change", function() {
                currentPerPage = parseInt($(this).val(), 10) || 20;
                loadList(1);
            });

            $("#resetFilterBtn").on("click", function() {
                $("#searchInput").val("");
                $("#perPageSelect").val("20");

                currentQ = "";
                currentPerPage = 20;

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
                const name = $(this).data("name") || "this customer";

                confirmToast(`Delete customer "${name}"? This action cannot be undone.`, function() {
                    $.ajax({
                        url: `<?php echo e(url('/customers')); ?>/${id}`,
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

                        toast(res.message || "Customer deleted");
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

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/store_panel/customers/index.blade.php ENDPATH**/ ?>