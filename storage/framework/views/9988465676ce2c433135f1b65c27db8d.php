<?php $__env->startSection('content'); ?>
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="max-w-7xl mx-auto space-y-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Roles / Designations</h1>
                    <p class="text-gray-500">Manage staff roles and positions.</p>
                </div>
                <button id="btnOpenCreate"
                    class="inline-flex items-center justify-center h-10 px-4 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                    <span class="mr-2">+</span> Add Role
                </button>
            </div>

            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200 flex items-center justify-between gap-4">
                    <div class="relative flex-1 max-w-sm">
                        <span class="absolute left-2 top-2.5 h-4 w-4 text-gray-500">🔍</span>
                        <input id="searchInput" type="text" placeholder="Search roles..."
                            class="w-full h-10 pl-8 border-2 border-gray-200 focus:outline-none focus:border-gray-900">
                    </div>
                    <div class="text-sm text-gray-500" id="totalText">Loading...</div>
                </div>

                <div class="p-6">
                    <div class="border-2 border-gray-200 overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-100 text-gray-900">
                                <tr>
                                    <th class="px-4 py-3 font-bold">Role Name</th>
                                    <th class="px-4 py-3 font-bold">Status</th>
                                    <th class="px-4 py-3 font-bold text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="roleTbody" class="divide-y divide-gray-200"></tbody>
                        </table>
                    </div>

                    <div id="paginationWrap" class="mt-4"></div>
                </div>
            </div>
        </div>
    </div>

    
    <div id="roleModal" class="fixed inset-0 z-[9998] hidden">
        <div class="absolute inset-0 bg-black/40" data-close-modal></div>

        <div class="relative max-w-lg w-full mx-auto mt-24 bg-white border-2 border-gray-200">
            <div class="p-6 border-b border-gray-200 flex items-center justify-between">
                <h3 id="modalTitle" class="text-lg font-bold">Add Role</h3>
                <button class="h-10 w-10 border-2 border-gray-200 hover:bg-gray-50" data-close-modal>✕</button>
            </div>

            <form id="roleForm" class="p-6 space-y-4">
                <input type="hidden" id="role_id" value="">

                <div class="space-y-2">
                    <label class="text-sm font-medium">Role Name</label>
                    <input id="role_name" type="text" placeholder="e.g. Manager"
                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                    <p class="text-sm text-red-600 hidden" data-err="name"></p>
                </div>

                <div class="space-y-2">
                    <label class="text-sm font-medium">Status</label>
                    <select id="role_status"
                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                    <p class="text-sm text-red-600 hidden" data-err="status"></p>
                </div>

                <button id="btnSave"
                    class="w-full h-12 bg-green-900 text-white font-bold hover:bg-gray-800 transition-colors">
                    Save Role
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

            function clearErrors() {
                $("[data-err]").addClass("hidden").text("");
            }

            function showErrors(errors) {
                clearErrors();
                Object.keys(errors || {}).forEach(k => {
                    $(`[data-err="${k}"]`).removeClass("hidden").text(errors[k][0]);
                });
            }

            function openModal(mode = 'create', data = null) {
                clearErrors();
                if (mode === 'edit' && data) {
                    $("#modalTitle").text("Edit Role");
                    $("#role_id").val(data.id);
                    $("#role_name").val(data.name);
                    $("#role_status").val(data.status);
                    $("#btnSave").text("Update Role");
                } else {
                    $("#modalTitle").text("Add Role");
                    $("#role_id").val("");
                    $("#role_name").val("");
                    $("#role_status").val("active");
                    $("#btnSave").text("Save Role");
                }
                $("#roleModal").removeClass("hidden");
                setTimeout(() => $("#role_name").trigger("focus"), 50);
            }

            function closeModal() {
                $("#roleModal").addClass("hidden");
            }
            $(document).on("click", "[data-close-modal]", closeModal);

            // list
            let currentPage = 1,
                currentQ = "",
                req = null;

            function loadList(page = 1) {
                currentPage = page;
                if (req) req.abort();

                $("#roleTbody").html(
                    `<tr><td colspan="3" class="px-4 py-6 text-center text-gray-500">Loading...</td></tr>`);

                req = $.get("<?php echo e(route('store-panel.designations.fetch')); ?>", {
                        page: currentPage,
                        q: currentQ
                    })
                    .done(res => {
                        if (!res.ok) return toast("Failed to load roles", "error");
                        $("#roleTbody").html(res.rows_html);
                        $("#paginationWrap").html(res.pagination_html);
                        $("#totalText").text(`${res.total} total`);
                    })
                    .fail(() => toast("Failed to load roles", "error"));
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

            $("#btnOpenCreate").on("click", () => openModal('create'));

            $("#roleForm").on("submit", function(e) {
                e.preventDefault();
                clearErrors();

                const id = $("#role_id").val();
                const isEdit = !!id;

                const payload = {
                    name: $("#role_name").val().trim(),
                    status: $("#role_status").val()
                };
                const url = isEdit ? `<?php echo e(url('/store-erp/designations')); ?>/${id}` : `<?php echo e(route('store-panel.designations.store')); ?>`;
                const data = isEdit ? {
                    ...payload,
                    _method: "PUT"
                } : payload;

                $("#btnSave").prop("disabled", true).addClass("opacity-60");

                $.ajax({
                        url,
                        method: "POST",
                        data
                    })
                    .done(res => {
                        if (!res.ok) return toast("Something went wrong", "error");
                        toast(res.message || (isEdit ? "Updated" : "Created"));
                        closeModal();
                        loadList(currentPage);
                    })
                    .fail(xhr => {
                        if (xhr.status === 422) {
                            showErrors(xhr.responseJSON.errors);
                            toast("Fix the errors", "error");
                        } else toast("Request failed", "error");
                    })
                    .always(() => $("#btnSave").prop("disabled", false).removeClass("opacity-60"));
            });

            $(document).on("click", "[data-edit]", function() {
                openModal('edit', {
                    id: $(this).data("id"),
                    name: $(this).data("name"),
                    status: $(this).data("status"),
                });
            });

            $(document).on("click", "[data-delete]", function() {
                const id = $(this).data("id");
                const name = $(this).data("name");
                confirmToast(`Delete role "${name}"?`, function() {
                    $.ajax({
                            url: `<?php echo e(url('/store-erp/designations')); ?>/${id}`,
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

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/designations/index.blade.php ENDPATH**/ ?>