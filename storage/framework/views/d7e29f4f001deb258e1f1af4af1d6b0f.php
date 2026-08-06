<?php $__env->startSection('content'); ?>
    <div class="flex-1 overflow-auto p-4 lg:p-8 bg-gray-50">
        <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="max-w-7xl mx-auto space-y-5">

         

            <div class="max-w-2xl mx-auto">
                <div class="bg-white rounded-2xl overflow-hidden">
                    <div class="px-5 py-4">
                        <h3 class="text-base font-bold">New Supplier</h3>
                        <p class="text-xs text-gray-300 mt-1">Fill supplier contact and opening balance.</p>
                    </div>

                    <form id="supplierForm" class="p-5 space-y-5">
                        <div class="space-y-1.5">
                            <label class="text-sm font-semibold text-gray-700">Supplier Name <span class="text-red-500">*</span></label>
                            <input name="name" type="text" placeholder="Company or individual name"
                                   class="w-full h-10 rounded-xl bg-gray-50 px-3 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900">
                            <p class="text-sm text-red-600 hidden" data-err="name"></p>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <label class="text-sm font-semibold text-gray-700">Mobile Number</label>
                                <input name="phone" type="text" placeholder="+880..."
                                       class="w-full h-10 rounded-xl bg-gray-50 px-3 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="phone"></p>
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-sm font-semibold text-gray-700">Email</label>
                                <input name="email" type="email" placeholder="contact@supplier.com"
                                       class="w-full h-10 rounded-xl bg-gray-50 px-3 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="email"></p>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-sm font-semibold text-gray-700">Address</label>
                            <textarea name="address" placeholder="Full physical address..."
                                      class="w-full min-h-[82px] rounded-xl bg-gray-50 p-3 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 resize-none"></textarea>
                            <p class="text-sm text-red-600 hidden" data-err="address"></p>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <label class="text-sm font-semibold text-gray-700">Opening Balance</label>
                                <input name="opening_balance" type="number" step="0.01" placeholder="0.00"
                                       class="w-full h-10 rounded-xl bg-gray-50 px-3 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900">
                                <p class="text-xs text-gray-500">Initial amount owed to this supplier.</p>
                                <p class="text-sm text-red-600 hidden" data-err="opening_balance"></p>
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-sm font-semibold text-gray-700">Status</label>
                                <input type="hidden" name="is_active" value="0">
                                <label class="flex h-10 items-center justify-between rounded-xl bg-gray-50 px-3 cursor-pointer">
                                    <span class="text-sm font-semibold text-gray-700">Active Supplier</span>
                                    <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 accent-green-700">
                                </label>
                                <p class="text-sm text-red-600 hidden" data-err="is_active"></p>
                            </div>
                        </div>

                        <div class="pt-2">
                            <button id="btnSave"
                                    class="w-full h-11 rounded-xl bg-green-700 text-white text-sm font-bold hover:bg-green-800 transition-colors disabled:cursor-not-allowed">
                                Save Supplier
                            </button>
                        </div>
                    </form>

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
                const base = "px-4 py-3 rounded-xl text-sm bg-white";
                const color = (type === "error") ? "text-red-700 ring-1 ring-red-100" : "text-green-700 ring-1 ring-green-100";
                const $t = $(
                    `<div class="${base} ${color} flex items-center justify-between gap-3"><div>${msg}</div><button type="button">✕</button></div>`
                );
                $t.find("button").on("click", () => $t.remove());
                $c.append($t);
                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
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

            $("#supplierForm").on("submit", function(e) {
                e.preventDefault();
                clearErrors();

                $("#btnSave").prop("disabled", true).addClass("opacity-60");

                $.post("<?php echo e(route('store-panel.suppliers.store')); ?>", $(this).serialize())
                    .done(res => {
                        if (!res.ok) return toast("Something went wrong", "error");
                        toast(res.message || "Saved");
                        window.location.href = res.redirect || "<?php echo e(route('store-panel.suppliers.index')); ?>";
                    })
                    .fail(xhr => {
                        if (xhr.status === 422) {
                            showErrors(xhr.responseJSON.errors);
                            toast("Please fix the errors", "error");
                        } else {
                            toast("Request failed", "error");
                        }
                    })
                    .always(() => {
                        $("#btnSave").prop("disabled", false).removeClass("opacity-60");
                    });
            });
        })();
    </script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/store_panel/suppliers/create.blade.php ENDPATH**/ ?>