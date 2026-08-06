<?php $__env->startSection('content'); ?>
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">

        <div class="mx-auto space-y-6">

            
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-4xl font-bold tracking-tight text-gray-900">Accounts</h1>
                    <p class="text-gray-500 mt-1">
                        Manage accounts (Cash drawer, Bank, Card, bKash etc.)
                    </p>
                </div>
                <button id="btnAdd"
                    class="inline-flex items-center justify-center h-10 px-6 font-medium text-white bg-green-900 hover:bg-gray-800 transition">
                    + Add Account
                </button>
            </div>

            
            <div class="border-2 border-gray-200 p-4 bg-white">
                <div class="flex flex-col md:flex-row gap-3 md:items-center md:justify-between">
                    <input id="search" type="text" placeholder="Search name / account no / provider..."
                        class="w-full md:max-w-md h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">

                    <div class="flex gap-2">
                        <select id="methodFilter"
                            class="h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                            <option value="">All Methods</option>
                            <?php $__currentLoopData = $methods; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($m->id); ?>"><?php echo e($m->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>

                        <select id="statusFilter"
                            class="h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                            <option value="">All Status</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>

            
            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="text-lg font-bold">Account List</h3>
                    <div class="text-sm text-gray-500" id="totalTxt">0 items</div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm border border-2">
                        <thead class="bg-gray-100 border-2 border-gray-200">
                            <tr>
                                <th class="px-4 py-3">#</th>
                                <th class="px-4 py-3 text-left">Account</th>
                                <th class="px-4 py-3 text-left">Method</th>
                                <th class="px-4 py-3 text-left">Account No</th>
                                <th class="px-4 py-3 text-left">Provider</th>
                                <th class="px-4 py-3 text-right">Opening</th>
                                <th class="px-4 py-3 text-right">Balance</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody  id="tbody"></tbody>
                    </table>
                </div>

                <div class="p-4" id="pagination"></div>
            </div>
        </div>
    </div>

    
    <div id="modal" class="fixed inset-0 z-[9999] hidden">
        
        <div class="absolute inset-0 bg-black/40" id="overlay"></div>

        
        <div class="relative w-full h-full flex items-start justify-center p-4 overflow-y-auto">
            <div class="w-full max-w-lg bg-white border-2 border-gray-200 shadow-xl max-h-[92vh] flex flex-col">

                
                <div class="p-4 border-b-2 border-gray-200 flex items-center justify-between shrink-0">
                    <h3 id="modalTitle" class="font-bold text-lg">Add Account</h3>
                    <button id="btnClose" class="p-2 hover:bg-gray-100">✕</button>
                </div>

                
                <form id="form" class="p-4 space-y-4 overflow-y-auto">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" id="id">
                    <input type="hidden" id="method" value="POST">

                    <div>
                        <label class="block text-sm font-medium mb-1">Payment Method</label>
                        <select id="payment_method_id" class="w-full h-10 px-3 border-2 border-gray-200">
                            <option value="">Select method</option>
                            <?php $__currentLoopData = $methods; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($m->id); ?>"><?php echo e($m->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <p id="errPaymentMethod" class="text-sm text-red-600 hidden"></p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1">Account Name</label>
                        <input id="name" class="w-full h-10 px-3 border-2 border-gray-200"
                            placeholder="Main Cash / DBBL / bKash Personal">
                        <p id="errName" class="text-sm text-red-600 hidden"></p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium mb-1">Account No</label>
                            <input id="account_no" class="w-full h-10 px-3 border-2 border-gray-200" placeholder="Optional">
                            <p id="errAccountNo" class="text-sm text-red-600 hidden"></p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Provider</label>
                            <input id="provider" class="w-full h-10 px-3 border-2 border-gray-200"
                                placeholder="DBBL / VISA / bKash">
                            <p id="errProvider" class="text-sm text-red-600 hidden"></p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1">Opening Balance</label>
                        <input id="opening_balance" type="number" step="0.01"
                            class="w-full h-10 px-3 border-2 border-gray-200" value="0">
                        <p id="errOpening" class="text-sm text-red-600 hidden"></p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1">Note</label>
                        <input id="note" class="w-full h-10 px-3 border-2 border-gray-200" placeholder="Optional note">
                        <p id="errNote" class="text-sm text-red-600 hidden"></p>
                    </div>

                    
                    <div class="border-2 border-gray-200 p-3">
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input id="is_primary" type="checkbox" class="h-5 w-5">
                            <span class="text-sm font-medium">
                                Primary Account
                                <span class="text-xs text-gray-500">(Only one account can be primary)</span>
                            </span>
                        </label>

                        <div id="primaryHint" class="hidden text-xs text-amber-700 mt-2">
                            If you set this as primary, all other accounts will be unset automatically.
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1">Status</label>
                        <select id="status" class="w-full h-10 px-3 border-2 border-gray-200">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                        <p id="errStatus" class="text-sm text-red-600 hidden"></p>
                    </div>

                    <div class="flex justify-end gap-2 pt-4 border-t">
                        <button type="button" id="btnCancel" class="h-10 px-5 border-2 border-gray-900 bg-white">
                            Cancel
                        </button>
                        <button type="submit" class="h-10 px-5 bg-green-900 text-white">
                            Save
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    
    <div id="toastContainer" class="fixed bottom-4 right-4 z-[60] space-y-2"></div>
<?php $__env->stopSection(); ?>


<?php $__env->startPush('style'); ?>
    <style>
        .toast {
            padding: 10px 12px;
            border: 2px solid #e5e7eb;
            background: #fff;
            font-size: 14px
        }

        .toast--success {
            border-color: #16a34a
        }

        .toast--error {
            border-color: #ef4444
        }
    </style>
<?php $__env->stopPush(); ?>

<?php $__env->startPush('script'); ?>
    <script>
        (function() {
            $.ajaxSetup({
                headers: {
                    "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content")
                }
            });

            const $tbody = $("#tbody");
            const $pagination = $("#pagination");
            const $totalTxt = $("#totalTxt");
            const $modal = $("#modal");

            function showToast(msg, type = "success") {
                const $c = $("#toastContainer");
                const $t = $('<div class="toast"></div>')
                    .addClass(type === "error" ? "toast--error" : "toast--success")
                    .text(msg);
                $c.append($t);
                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2500);
            }

            function clearErrors() {
                $("#errPaymentMethod,#errName,#errAccountNo,#errProvider,#errOpening,#errNote,#errStatus")
                    .addClass("hidden").text("");
            }

            function openModal(mode = "create", row = null) {
                clearErrors();

                if (mode === "create") {
                    $("#modalTitle").text("Add Account");
                    $("#id").val("");
                    $("#method").val("POST");
                    $("#payment_method_id").val("");
                    $("#name").val("");
                    $("#account_no").val("");
                    $("#provider").val("");
                    $("#opening_balance").val("0");
                    $("#note").val("");
                    $("#is_primary").prop("checked", false);
                    $("#primaryHint").addClass("hidden");
                    $("#status").val("active");
                } else {
                    $("#modalTitle").text("Edit Account");
                    $("#id").val(row.id);
                    $("#method").val("PUT");
                    $("#payment_method_id").val(row.payment_method_id);
                    $("#name").val(row.name);
                    $("#account_no").val(row.account_no || "");
                    $("#provider").val(row.provider || "");
                    $("#opening_balance").val(row.opening_balance ?? 0);
                    $("#note").val(row.note || "");

                    // ✅ primary
                    $("#is_primary").prop("checked", !!row.is_primary);
                    $("#primaryHint").toggleClass("hidden", !row.is_primary);

                    // ✅ status must be "active" / "inactive" from data-row
                    $("#status").val(row.status || "active");
                }

                $modal.removeClass("hidden");
            }

            function closeModal() {
                $modal.addClass("hidden");
            }

            async function load(pageUrl = null) {
                const q = $("#search").val().trim();
                const payment_method_id = $("#methodFilter").val();
                const status = $("#statusFilter").val();
                const url = pageUrl ?? "<?php echo e(route('store-panel.accounts.fetch')); ?>";

                const res = await $.get(url, {
                    q,
                    payment_method_id,
                    status
                });
                if (res.ok) {
                    $tbody.html(res.rows_html);
                    $pagination.html(res.pagination_html);
                    $totalTxt.text(res.total + " items");
                }
            }

            // events
            $("#btnAdd").on("click", () => openModal("create"));
            $("#btnClose,#btnCancel,#overlay").on("click", closeModal);

            // show hint when user checks primary
            $("#is_primary").on("change", function() {
                $("#primaryHint").toggleClass("hidden", !$(this).is(":checked"));
            });

            let t = null;
            $("#search").on("input", function() {
                clearTimeout(t);
                t = setTimeout(() => load(), 250);
            });

            $("#methodFilter,#statusFilter").on("change", () => load());

            // pagination
            $(document).on("click", "[data-page]", function(e) {
                e.preventDefault();
                load($(this).attr("href"));
            });

            // edit
            $(document).on("click", "[data-edit]", function() {
                const row = $(this).data("row");
                openModal("edit", row);
            });

            // delete
            $(document).on("click", "[data-delete]", async function() {
                const id = $(this).data("id");
                const name = $(this).data("name");
                if (!confirm(`Delete "${name}"?`)) return;

                try {
                    const url = "<?php echo e(route('store-panel.accounts.index')); ?>/" + id;
                    const res = await $.ajax({
                        url,
                        type: "DELETE"
                    });
                    if (res.ok) {
                        showToast(res.message, "success");
                        load();
                    }
                } catch (err) {
                    showToast(err.responseJSON?.message || err.responseJSON?.errors?.account?.[0] || "Delete failed.", "error");
                }
            });

            // submit
            $("#form").on("submit", async function(e) {
                e.preventDefault();
                clearErrors();

                const id = $("#id").val();
                const method = $("#method").val();

                const payload = {
                    payment_method_id: $("#payment_method_id").val(),
                    name: $("#name").val().trim(),
                    account_no: $("#account_no").val().trim(),
                    provider: $("#provider").val().trim(),
                    opening_balance: $("#opening_balance").val(),
                    note: $("#note").val().trim(),
                    status: $("#status").val(),
                    is_primary: $("#is_primary").is(":checked") ? 1 : 0,
                };

                try {
                    let url = "<?php echo e(route('store-panel.accounts.store')); ?>";
                    let type = "POST";
                    if (method === "PUT") {
                        url = "<?php echo e(route('store-panel.accounts.index')); ?>/" + id;
                        type = "PUT";
                    }

                    const res = await $.ajax({
                        url,
                        type,
                        data: payload
                    });
                    if (res.ok) {
                        showToast(res.message, "success");
                        closeModal();
                        load();
                    }
                } catch (xhr) {
                    if (xhr.status === 422) {
                        const e = xhr.responseJSON?.errors || {};
                        if (e.payment_method_id) $("#errPaymentMethod").removeClass("hidden").text(e
                            .payment_method_id[0]);
                        if (e.name) $("#errName").removeClass("hidden").text(e.name[0]);
                        if (e.account_no) $("#errAccountNo").removeClass("hidden").text(e.account_no[0]);
                        if (e.provider) $("#errProvider").removeClass("hidden").text(e.provider[0]);
                        if (e.opening_balance) $("#errOpening").removeClass("hidden").text(e
                            .opening_balance[0]);
                        if (e.note) $("#errNote").removeClass("hidden").text(e.note[0]);
                        if (e.status) $("#errStatus").removeClass("hidden").text(e.status[0]);
                        return;
                    }
                    showToast("Save failed.", "error");
                }
            });

            load();
        })();
    </script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/store_panel/accounts/index.blade.php ENDPATH**/ ?>