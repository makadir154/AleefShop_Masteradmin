<?php $__env->startSection('content'); ?>
    <div class="flex-1 overflow-auto p-4 lg:p-8">

        
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>
        <div class="mx-auto space-y-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Units</h1>
                    <p class="text-gray-500">Manage product units such as PC, KG, gm.</p>
                </div>

                <div class="flex gap-2">
                    <button id="btnOpenCreate"
                        class="inline-flex items-center justify-center h-10 px-4 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                        <span class="mr-2">+</span> Add Unit
                    </button>
                </div>
            </div>

            <div class="bg-white">
                <div class="p-6 border-b border-gray-200 flex items-center justify-between gap-4">
                    <div class="relative flex-1 max-w-sm">
                        <span class="absolute left-2 top-2.5 h-4 w-4 text-gray-500">🔍</span>
                        <input id="searchInput" type="text" placeholder="Search unit..."
                            class="w-full h-10 pl-8 border-2 border-gray-200 focus:outline-none focus:border-gray-900">
                    </div>

                    <div class="text-sm text-gray-500" id="totalText">Loading...</div>
                </div>

                <div class="p-6">
                    <div class="border-2 border-gray-200 overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-100 text-gray-900">
                                <tr>
                                    <th class="px-4">Sl</th>
                                    <th class="px-4 py-3 font-bold">Unit</th>
                                    <th class="px-4 py-3 font-bold text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="unitTbody" class="divide-y divide-gray-200">
                                
                            </tbody>
                        </table>
                    </div>

                    <div id="paginationWrap" class="mt-4">
                        
                    </div>
                </div>
            </div>
        </div>
    </div>

    
    <div id="unitModal" class="fixed inset-0 z-[9998] hidden">
        <div class="absolute inset-0 bg-black/40" data-close-modal></div>

        <div class="relative max-w-lg w-full mx-auto mt-24 bg-white border-2 border-gray-200">
            <div class="p-6 border-b border-gray-200 flex items-center justify-between">
                <h3 id="modalTitle" class="text-lg font-bold">Add Unit</h3>
                <button type="button" class="h-10 w-10 border-2 border-gray-200 hover:bg-gray-50" data-close-modal>
                    ✕
                </button>
            </div>

            <form id="unitForm" class="p-6 space-y-4">
                <input type="hidden" id="unit_id" value="">

                <div class="space-y-2">
                    <label class="text-sm font-medium">Unit</label>
                    <input id="unit" type="text" placeholder="e.g. PC, KG, gm"
                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                    <p class="text-sm text-red-600 hidden" id="err_unit"></p>
                </div>

                <button id="btnSave" type="submit"
                    class="w-full h-12 bg-green-900 text-white font-bold hover:bg-gray-800 transition-colors">
                    Save Unit
                </button>
            </form>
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

            // ---------- Toast ----------
            function toast(msg, type = "success") {
                const $c = $("#toastContainer");
                const base = "px-4 py-3 border-2 text-sm bg-white shadow";
                const color = type === "error" ? "border-red-200 text-red-700" : "border-green-200 text-green-700";

                const $t = $(`
                    <div class="${base} ${color} flex items-center justify-between gap-3">
                        <div>${msg}</div>
                        <button type="button" class="text-gray-500 hover:text-gray-900">✕</button>
                    </div>
                `);

                $t.find("button").on("click", () => $t.remove());
                $c.append($t);

                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
            }

            // ---------- Confirm Toast ----------
            function confirmToast(message, onYes) {
                const $c = $("#toastContainer");

                const $t = $(`
                    <div class="px-4 py-3 border-2 border-gray-200 text-sm bg-white shadow">
                        <div class="font-semibold text-gray-900 mb-1">Confirm</div>
                        <div class="text-gray-700 mb-3">${message}</div>
                        <div class="flex gap-2 justify-end">
                            <button type="button" class="px-3 h-9 border-2 border-gray-200 hover:bg-gray-50">Cancel</button>
                            <button type="button" class="px-3 h-9 bg-green-900 text-white hover:bg-gray-800">Yes, Delete</button>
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

            // ---------- Modal helpers ----------
            function clearErrors() {
                $("#err_unit").addClass("hidden").text("");
            }

            function showFieldErrors(errors) {
                clearErrors();

                if (errors?.unit) {
                    $("#err_unit").removeClass("hidden").text(errors.unit[0]);
                }
            }

            function openModal(mode = "create", data = null) {
                clearErrors();

                if (mode === "edit" && data) {
                    $("#modalTitle").text("Edit Unit");
                    $("#unit_id").val(data.id);
                    $("#unit").val(data.unit || "");
                    $("#btnSave").text("Update Unit");
                } else {
                    $("#modalTitle").text("Add Unit");
                    $("#unit_id").val("");
                    $("#unit").val("");
                    $("#btnSave").text("Save Unit");
                }

                $("#unitModal").removeClass("hidden");
                setTimeout(() => $("#unit").trigger("focus"), 50);
            }

            function closeModal() {
                $("#unitModal").addClass("hidden");
            }

            $(document).on("click", "[data-close-modal]", closeModal);

            // ---------- AJAX list ----------
            let currentPage = 1;
            let currentQ = "";
            let req = null;

            function loadList(page = 1) {
                currentPage = page;

                if (req) req.abort();

                $("#unitTbody").html(`
                    <tr>
                        <td colspan="2" class="px-4 py-6 text-center text-gray-500">
                            Loading...
                        </td>
                    </tr>
                `);

                req = $.get("<?php echo e(route('store-panel.product_units.fetch')); ?>", {
                        page: currentPage,
                        q: currentQ
                    })
                    .done(res => {
                        if (!res.ok) {
                            toast("Failed to load units", "error");
                            return;
                        }

                        $("#unitTbody").html(res.rows_html);
                        $("#paginationWrap").html(res.pagination_html);
                        $("#totalText").text(`${res.total} total`);
                    })
                    .fail(xhr => {
                        if (xhr.statusText !== "abort") {
                            toast("Failed to load units", "error");
                        }
                    });
            }

            loadList(1);

            let searchTimer = null;

            $("#searchInput").on("input", function() {
                clearTimeout(searchTimer);

                searchTimer = setTimeout(() => {
                    currentQ = $(this).val().trim();
                    loadList(1);
                }, 300);
            });

            $(document).on("click", "[data-page]", function(e) {
                e.preventDefault();

                const page = parseInt($(this).attr("data-page"), 10);

                if (!isNaN(page)) {
                    loadList(page);
                }
            });

            $("#btnOpenCreate").on("click", function() {
                openModal("create");
            });

            // ---------- Create / Update ----------
            $("#unitForm").on("submit", function(e) {
                e.preventDefault();
                clearErrors();

                const id = $("#unit_id").val();

                const payload = {
                    unit: $("#unit").val().trim(),
                };

                const isEdit = !!id;
                const url = isEdit ? `<?php echo e(url('/store-erp/product-units')); ?>/${id}` : `<?php echo e(route('store-panel.product_units.store')); ?>`;

                $("#btnSave").prop("disabled", true).addClass("opacity-60");

                $.ajax({
                        url: url,
                        method: "POST",
                        data: isEdit ? {
                            ...payload,
                            _method: "PUT"
                        } : payload,
                    })
                    .done(res => {
                        if (!res.ok) {
                            toast("Something went wrong", "error");
                            return;
                        }

                        toast(res.message || (isEdit ? "Updated successfully" : "Created successfully"));
                        closeModal();
                        loadList(currentPage);
                    })
                    .fail(xhr => {
                        if (xhr.status === 422) {
                            showFieldErrors(xhr.responseJSON.errors);
                            toast("Please fix the errors", "error");
                        } else {
                            toast("Request failed", "error");
                        }
                    })
                    .always(() => {
                        $("#btnSave").prop("disabled", false).removeClass("opacity-60");
                    });
            });

            // ---------- Edit ----------
            $(document).on("click", "[data-edit]", function() {
                openModal("edit", {
                    id: $(this).data("id"),
                    unit: $(this).data("unit"),
                });
            });

            // ---------- Delete ----------
            $(document).on("click", "[data-delete]", function() {
                const id = $(this).data("id");
                const unit = $(this).data("unit");

                confirmToast(`Delete unit "${unit}"?`, function() {
                    $.ajax({
                            url: `<?php echo e(url('/store-erp/product-units')); ?>/${id}`,
                            method: "POST",
                            data: {
                                _method: "DELETE"
                            }
                        })
                        .done(res => {
                            if (!res.ok) {
                                toast("Delete failed", "error");
                                return;
                            }

                            toast(res.message || "Deleted successfully");
                            loadList(currentPage);
                        })
                        .fail(() => toast("Delete failed", "error"));
                });
            });
        })();
    </script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/product_units/index.blade.php ENDPATH**/ ?>