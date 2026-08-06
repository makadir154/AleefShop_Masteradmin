<?php $__env->startSection('content'); ?>
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Category</h1>
                    <p class="text-gray-500">Manage parent categories and sub-categories.</p>
                </div>

                <div class="flex gap-2">
                    <button id="btnOpenCreate"
                        class="inline-flex items-center justify-center h-10 px-4 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                        <span class="mr-2">+</span> Add Category
                    </button>
                </div>
            </div>

            <div class="bg-white">
                <div class="p-6 border-b border-gray-200 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                        <div class="relative">
                            <input id="searchInput" type="text" placeholder="Search category..."
                                class="w-full h-10 pl-8 border-2 border-gray-200 focus:outline-none focus:border-gray-900">
                        </div>

                        <select id="parentFilter"
                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                            <option value="">All Categories</option>
                            <option value="0">Parent Categories Only</option>
                            <?php $__currentLoopData = $parents; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($p->id); ?>"><?php echo e($p->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>

                        <select id="statusFilter"
                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                            <option value="">All Status</option>
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>

                        <div class="flex items-center justify-between gap-3">
                            <button id="resetFilterBtn" type="button"
                                class="h-10 px-4 border-2 border-gray-200 hover:bg-gray-50 transition-colors">
                                Reset
                            </button>

                            <div class="text-sm text-gray-500" id="totalText">Loading...</div>
                        </div>
                    </div>
                </div>

                <div class="p-6">
                    <div class="border-2 border-gray-200 overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-100 text-gray-900">
                                <tr>
                                    <th class="px-4 py-3">Sl</th>
                                    <th class="px-4 py-3 font-bold min-w-[260px]">Category</th>
                                    <th class="px-4 py-3 font-bold min-w-[180px]">Parent</th>
                                    <th class="px-4 py-3 font-bold min-w-[100px]">Position</th>
                                    <th class="px-4 py-3 font-bold min-w-[100px]">Priority</th>
                                    <th class="px-4 py-3 font-bold min-w-[110px]">Featured</th>
                                    <th class="px-4 py-3 font-bold min-w-[110px]">Status</th>
                                    <th class="px-4 py-3 font-bold min-w-[150px] text-right">Actions</th>
                                </tr>
                            </thead>

                            <tbody id="categoryTbody" class="divide-y divide-gray-200">
                                
                            </tbody>
                        </table>
                    </div>

                    <div id="paginationWrap" class="mt-4"></div>
                </div>
            </div>
        </div>
    </div>

    
    <div id="catModal" class="fixed inset-0 z-[9998] hidden">
        <div class="absolute inset-0 bg-black/40" data-close-modal></div>

        <div class="relative max-w-3xl w-full mx-auto mt-10 bg-white border-2 border-gray-200">
            <div class="p-6 border-b border-gray-200 flex items-center justify-between">
                <div>
                    <h3 id="modalTitle" class="text-lg font-bold">Add Category</h3>
                    <p class="text-sm text-gray-500">parent_id = 0 means parent category.</p>
                </div>

                <button class="h-10 w-10 border-2 border-gray-200 hover:bg-gray-50" data-close-modal>✕</button>
            </div>

            <form id="catForm" class="p-6 space-y-4" enctype="multipart/form-data">
                <input type="hidden" id="cat_id" value="">

                <div class="space-y-2">
                    <label class="text-sm font-medium">Category Name</label>
                    <input id="cat_name" name="name" type="text" placeholder="e.g. Fruit Juice"
                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                    <p class="text-sm text-red-600 hidden" data-err="name"></p>
                </div>

                <div class="space-y-2">
                    <label class="text-sm font-medium">Parent Category</label>
                    <select id="cat_parent_id" name="parent_id"
                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                        <option value="0">No Parent / Parent Category</option>
                        <?php $__currentLoopData = $parents; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($p->id); ?>"><?php echo e($p->name); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <p class="text-sm text-red-600 hidden" data-err="parent_id"></p>
                </div>

                <div class="grid gap-4 md:grid-cols-3">
                    <div class="space-y-2">
                        <label class="text-sm font-medium">Position</label>
                        <input id="cat_position" name="position" type="number" min="0" value="0"
                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                        <p class="text-sm text-red-600 hidden" data-err="position"></p>
                    </div>

                    <div class="space-y-2">
                        <label class="text-sm font-medium">Priority</label>
                        <input id="cat_priority" name="priority" type="number" min="0" value="0"
                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                        <p class="text-sm text-red-600 hidden" data-err="priority"></p>
                    </div>

                    <div class="space-y-2">
                        <label class="text-sm font-medium">Status</label>
                        <select id="cat_status" name="status"
                            class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900 bg-white">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                        <p class="text-sm text-red-600 hidden" data-err="status"></p>
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div class="space-y-2">
                        <label class="text-sm font-medium">Image</label>
                        <input id="cat_image" name="image" type="file" accept="image/*"
                            class="w-full border-2 border-gray-200 px-3 py-2 focus:outline-none focus:border-gray-900">
                        <p class="text-sm text-red-600 hidden" data-err="image"></p>

                        <div id="currentImageWrap" class="hidden mt-3 border border-gray-200 p-3">
                            <img id="currentImage" src="" class="h-20 w-20 object-cover border border-gray-200"
                                alt="">
                            <label class="mt-2 flex items-center gap-2 text-sm">
                                <input id="remove_image" name="remove_image" type="checkbox" value="1">
                                Remove current image
                            </label>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <label class="flex items-center gap-2 text-sm mt-8">
                            <input id="cat_featured" name="featured" type="checkbox" value="1">
                            Featured Category
                        </label>

                        <div class="text-xs text-gray-500">
                            Main parent category: parent_id = 0 and position = 0.<br>
                            Sub-category: parent_id = selected parent ID and position = 1.<br>
                            Slug will be auto generated from category name.
                        </div>
                    </div>
                </div>

                <button id="btnSave"
                    class="w-full h-12 bg-green-900 text-white font-bold hover:bg-gray-800 transition-colors">
                    Save Category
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
                    <div class="px-4 py-3 border-2 border-gray-200 text-sm bg-white shadow">
                        <div class="font-semibold text-gray-900 mb-1">Confirm</div>
                        <div class="text-gray-700 mb-3">${esc(message)}</div>
                        <div class="flex gap-2 justify-end">
                            <button class="px-3 h-9 border-2 border-gray-200 hover:bg-gray-50">Cancel</button>
                            <button class="px-3 h-9 bg-red-700 text-white hover:bg-red-800">Yes, Delete</button>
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

            function showFieldErrors(errors) {
                clearErrors();

                Object.keys(errors || {}).forEach(k => {
                    $(`[data-err="${k}"]`).removeClass("hidden").text(errors[k][0]);
                });
            }

            function resetForm() {
                $("#cat_id").val("");
                $("#cat_name").val("");
                $("#cat_parent_id").val("0");
                $("#cat_position").val("0");
                $("#cat_priority").val("0");
                $("#cat_status").val("1");
                $("#cat_featured").prop("checked", false);
                $("#cat_image").val("");
                $("#remove_image").prop("checked", false);
                $("#currentImageWrap").addClass("hidden");
                $("#currentImage").attr("src", "");
            }

            function openModal(mode = "create", data = null) {
                clearErrors();
                resetForm();

                if (mode === "edit" && data) {
                    $("#modalTitle").text("Edit Category");
                    $("#btnSave").text("Update Category");

                    $("#cat_id").val(data.id);
                    $("#cat_name").val(data.name);
                    $("#cat_parent_id").val(data.parent_id || "0");
                    $("#cat_position").val(data.position || "0");
                    $("#cat_priority").val(data.priority || "0");
                    $("#cat_status").val(data.status ? "1" : "0");
                    $("#cat_featured").prop("checked", !!data.featured);

                    if (data.image_url) {
                        $("#currentImage").attr("src", data.image_url);
                        $("#currentImageWrap").removeClass("hidden");
                    }
                } else {
                    $("#modalTitle").text("Add Category");
                    $("#btnSave").text("Save Category");
                }

                $("#catModal").removeClass("hidden");
                setTimeout(() => $("#cat_name").trigger("focus"), 50);
            }

            function closeModal() {
                $("#catModal").addClass("hidden");
            }

            $(document).on("click", "[data-close-modal]", closeModal);

            $("#cat_parent_id").on("change", function() {
                const parentId = parseInt($(this).val(), 10) || 0;

                if (parentId > 0 && ($("#cat_position").val() === "0" || $("#cat_position").val() === "")) {
                    $("#cat_position").val("1");
                }

                if (parentId === 0) {
                    $("#cat_position").val("0");
                }
            });

            let currentPage = 1;
            let currentQ = "";
            let currentParent = "";
            let currentStatus = "";
            let req = null;

            function loadList(page = 1) {
                currentPage = page;

                if (req) {
                    req.abort();
                }

                $("#categoryTbody").html(`
                    <tr>
                        <td colspan="8" class="px-4 py-6 text-center text-gray-500">Loading...</td>
                    </tr>
                `);

                req = $.get("<?php echo e(route('store-panel.categories.fetch')); ?>", {
                        page: currentPage,
                        q: currentQ,
                        parent_id: currentParent,
                        status: currentStatus,
                    })
                    .done(res => {
                        if (!res?.ok) {
                            toast("Failed to load categories", "error");
                            return;
                        }

                        $("#categoryTbody").html(res.rows_html);
                        $("#paginationWrap").html(res.pagination_html || "");
                        $("#totalText").text(`${res.total || 0} total`);
                    })
                    .fail((xhr, status) => {
                        if (status === "abort") return;
                        toast("Failed to load categories", "error");
                    });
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

            $("#parentFilter").on("change", function() {
                currentParent = $(this).val();
                loadList(1);
            });

            $("#statusFilter").on("change", function() {
                currentStatus = $(this).val();
                loadList(1);
            });

            $("#resetFilterBtn").on("click", function() {
                $("#searchInput").val("");
                $("#parentFilter").val("");
                $("#statusFilter").val("");

                currentQ = "";
                currentParent = "";
                currentStatus = "";

                loadList(1);
            });

            $(document).on("click", "[data-page]", function(e) {
                e.preventDefault();

                const p = parseInt($(this).attr("data-page"), 10);

                if (!isNaN(p) && p > 0) {
                    loadList(p);
                }
            });

            $("#btnOpenCreate").on("click", function() {
                openModal("create");
            });

            $("#catForm").on("submit", function(e) {
                e.preventDefault();
                clearErrors();

                const id = $("#cat_id").val();
                const isEdit = !!id;

                const fd = new FormData(this);

                if (isEdit) {
                    fd.append("_method", "PUT");
                }

                const url = isEdit ? `<?php echo e(url('/categories')); ?>/${id}` : `<?php echo e(route('store-panel.categories.store')); ?>`;

                $("#btnSave").prop("disabled", true).addClass("opacity-60");

                $.ajax({
                        url: url,
                        method: "POST",
                        data: fd,
                        processData: false,
                        contentType: false,
                    })
                    .done(res => {
                        if (!res?.ok) {
                            toast(res?.message || "Something went wrong", "error");
                            return;
                        }

                        toast(res.message || (isEdit ? "Updated" : "Created"));
                        closeModal();
                        loadList(currentPage);
                    })
                    .fail(xhr => {
                        if (xhr.status === 422) {
                            showFieldErrors(xhr.responseJSON.errors);
                            toast("Please fix the errors", "error");
                        } else {
                            toast(xhr.responseJSON?.message || "Request failed", "error");
                        }
                    })
                    .always(() => {
                        $("#btnSave").prop("disabled", false).removeClass("opacity-60");
                    });
            });

            $(document).on("click", "[data-edit]", function() {
                openModal("edit", {
                    id: $(this).data("id"),
                    name: $(this).data("name"),
                    parent_id: $(this).data("parent-id"),
                    position: $(this).data("position"),
                    priority: $(this).data("priority"),
                    status: parseInt($(this).data("status"), 10) === 1,
                    featured: parseInt($(this).data("featured"), 10) === 1,
                    image_url: $(this).data("image-url") || "",
                });
            });

            $(document).on("click", "[data-delete]", function() {
                const id = $(this).data("id");
                const name = $(this).data("name");

                confirmToast(`Delete category "${name}"?`, function() {
                    $.ajax({
                            url: `<?php echo e(url('/categories')); ?>/${id}`,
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
<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-upgrade\resources\views/store_panel/categories/index.blade.php ENDPATH**/ ?>