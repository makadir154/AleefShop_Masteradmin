<?php $__env->startSection('content'); ?>
<div class="flex-1 overflow-auto p-4 lg:p-8">
    <div class="max-w-7xl mx-auto space-y-6">

        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-4xl font-bold tracking-tight text-gray-900">Payment Methods</h1>
                <p class="text-gray-500 mt-1">Manage payment method list (Cash, Bank, Card, bKash, etc.).</p>
            </div>
            <button id="btnAdd"
                class="inline-flex items-center justify-center h-10 px-6 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                + Add Payment Method
            </button>
        </div>

        <div class="border-2 border-gray-200 p-4 bg-white">
            <div class="flex flex-col md:flex-row gap-3 md:items-center md:justify-between">
                <div class="flex-1">
                    <input id="search" type="text" placeholder="Search by name/code..."
                        class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                </div>

                <div class="flex gap-2">
                    <select id="typeFilter" class="h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                        <option value="">All Types</option>
                        <option value="cash">Cash</option>
                        <option value="bank">Bank</option>
                        <option value="mobile">Mobile</option>
                        <option value="card">Card</option>
                        <option value="other">Other</option>
                    </select>

                    <select id="statusFilter" class="h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                        <option value="">All Status</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="border-2 border-gray-200 bg-white">
            <div class="p-6 border-b border-gray-200 flex items-center justify-between">
                <h3 class="text-lg font-bold">Payment Method List</h3>
                <div class="text-sm text-gray-500" id="totalTxt">0 items</div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b-2 border-gray-200">
                        <tr>
                            <th class="text-left py-3 px-4 font-bold text-sm">Name</th>
                            <th class="text-left py-3 px-4 font-bold text-sm">Code</th>
                            <th class="text-left py-3 px-4 font-bold text-sm">Type</th>
                            <th class="text-left py-3 px-4 font-bold text-sm">Status</th>
                            <th class="text-right py-3 px-4 font-bold text-sm">Action</th>
                        </tr>
                    </thead>
                    <tbody id="tbody"></tbody>
                </table>
            </div>

            <div class="p-4" id="pagination"></div>
        </div>

        
        <div id="modal" class="fixed inset-0 z-50 hidden">
            <div class="absolute inset-0 bg-black/40"></div>
            <div class="relative mx-auto mt-16 w-[95%] max-w-lg bg-white border-2 border-gray-200">
                <div class="p-4 border-b-2 border-gray-200 flex items-center justify-between">
                    <h3 id="modalTitle" class="font-bold text-lg">Add Payment Method</h3>
                    <button id="btnClose" class="p-2 hover:bg-gray-100">✕</button>
                </div>

                <form id="form" class="p-4 space-y-4">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" id="id" value="">
                    <input type="hidden" id="method" value="POST">

                    <div>
                        <label class="block text-sm font-medium mb-2">Name</label>
                        <input id="name" type="text"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none"
                            placeholder="Cash / Bank / Card / bKash">
                        <p class="text-sm text-red-600 mt-1 hidden" id="errName"></p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2">Code</label>
                        <input id="code" type="text"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none"
                            placeholder="cash / bank / bkash (auto from name if empty)">
                        <p class="text-sm text-red-600 mt-1 hidden" id="errCode"></p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2">Type</label>
                        <select id="type"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                            <option value="cash">Cash</option>
                            <option value="bank">Bank</option>
                            <option value="mobile">Mobile</option>
                            <option value="card">Card</option>
                            <option value="other">Other</option>
                        </select>
                        <p class="text-sm text-red-600 mt-1 hidden" id="errType"></p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2">Status</label>
                        <select id="status"
                            class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                        <p class="text-sm text-red-600 mt-1 hidden" id="errStatus"></p>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" id="btnCancel"
                            class="h-10 px-5 border-2 border-gray-900 bg-white hover:bg-gray-50 font-medium">
                            Cancel
                        </button>
                        <button type="submit" class="h-10 px-5 bg-green-900 hover:bg-gray-800 text-white font-medium">
                            Save
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div id="toastContainer" class="fixed bottom-4 right-4 space-y-2 z-[60]"></div>

    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('style'); ?>
<style>
.toast{padding:10px 12px;border:2px solid #e5e7eb;background:#fff;font-size:14px}
.toast--success{border-color:#16a34a}
.toast--error{border-color:#ef4444}
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startPush('script'); ?>
<script>
(function(){
    $.ajaxSetup({ headers: { "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content") } });

    const $tbody=$("#tbody"), $pagination=$("#pagination"), $totalTxt=$("#totalTxt"), $modal=$("#modal");

    function showToast(msg,type="success"){
        const $c=$("#toastContainer");
        const $t=$('<div class="toast"></div>').addClass(type==="error"?"toast--error":"toast--success").text(msg);
        $c.append($t);
        setTimeout(()=> $t.fadeOut(200,()=> $t.remove()), 2500);
    }

    function clearErrors(){
        $("#errName,#errCode,#errType,#errStatus").addClass("hidden").text("");
    }

    function openModal(mode="create", row=null){
        clearErrors();
        if(mode==="create"){
            $("#modalTitle").text("Add Payment Method");
            $("#id").val(""); $("#method").val("POST");
            $("#name").val(""); $("#code").val("");
            $("#type").val("cash"); $("#status").val("active");
        }else{
            $("#modalTitle").text("Edit Payment Method");
            $("#id").val(row.id); $("#method").val("PUT");
            $("#name").val(row.name);
            $("#code").val(row.code || "");
            $("#type").val(row.type || "other");
            $("#status").val(row.status);
        }
        $modal.removeClass("hidden");
    }
    function closeModal(){ $modal.addClass("hidden"); }

    async function load(pageUrl=null){
        const q=$("#search").val().trim();
        const status=$("#statusFilter").val();
        const type=$("#typeFilter").val();
        const url = pageUrl ?? "<?php echo e(route('store-panel.payment_methods.fetch')); ?>";

        const res = await $.get(url,{ q, status, type });
        if(res.ok){
            $tbody.html(res.rows_html);
            $pagination.html(res.pagination_html);
            $totalTxt.text(res.total + " items");
        }
    }

    $("#btnAdd").on("click", ()=> openModal("create"));
    $("#btnClose,#btnCancel").on("click", closeModal);
    $modal.on("click", function(e){ if(e.target === this) closeModal(); });

    let t=null;
    $("#search").on("input", function(){ clearTimeout(t); t=setTimeout(()=> load(),250); });
    $("#statusFilter,#typeFilter").on("change", ()=> load());

    $(document).on("click","[data-page]", function(e){ e.preventDefault(); load($(this).attr("href")); });

    $(document).on("click","[data-edit]", function(){
        openModal("edit", $(this).data("row"));
    });

    $(document).on("click","[data-delete]", async function(){
        const id=$(this).data("id"), name=$(this).data("name");
        if(!confirm(`Delete "${name}"?`)) return;
        try{
            const res = await $.ajax({ url: "<?php echo e(url('payment-methods')); ?>/"+id, type:"DELETE" });
            if(res.ok){ showToast(res.message,"success"); load(); }
        }catch{ showToast("Delete failed.","error"); }
    });

    $("#form").on("submit", async function(e){
        e.preventDefault(); clearErrors();

        const id=$("#id").val();
        const method=$("#method").val();
        const payload={
            name: $("#name").val().trim(),
            code: $("#code").val().trim(),
            type: $("#type").val(),
            status: $("#status").val(),
        };

        try{
            let url="<?php echo e(route('store-panel.payment_methods.store')); ?>", type="POST";
            if(method==="PUT"){ url="<?php echo e(url('payment-methods')); ?>/"+id; type="PUT"; }

            const res = await $.ajax({ url, type, data: payload });
            if(res.ok){ showToast(res.message,"success"); closeModal(); load(); }
        }catch(xhr){
            if(xhr.status===422){
                const e=xhr.responseJSON?.errors || {};
                if(e.name) $("#errName").removeClass("hidden").text(e.name[0]);
                if(e.code) $("#errCode").removeClass("hidden").text(e.code[0]);
                if(e.type) $("#errType").removeClass("hidden").text(e.type[0]);
                if(e.status) $("#errStatus").removeClass("hidden").text(e.status[0]);
                return;
            }
            showToast("Save failed.","error");
        }
    });

    load();
})();
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/payment_methods/index.blade.php ENDPATH**/ ?>