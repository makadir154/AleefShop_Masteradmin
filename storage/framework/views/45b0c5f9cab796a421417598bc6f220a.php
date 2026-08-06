<?php $__env->startSection('content'); ?>
    <div class="flex-1 overflow-auto p-4 lg:p-6">
        <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">

        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] grid gap-2"></div>

        <div class="mx-auto space-y-4">

            
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-black tracking-tight text-gray-900">POS Registers</h1>
                    <p class="text-sm text-gray-500 mt-1">
                        Manage store POS counters, terminals and register locations.
                    </p>
                </div>

                <button id="btnOpenCreate"
                    class="h-10 px-4 bg-green-900 hover:bg-gray-800 text-white font-black text-sm inline-flex items-center justify-center gap-2">
                    + Add Register
                </button>
            </div>

            
            <div class="bg-white border border-gray-200">
                <div class="p-3 grid grid-cols-1 md:grid-cols-12 gap-2 items-center">
                    <div class="md:col-span-5">
                        <input id="searchInput" type="text"
                            class="h-10 w-full border border-gray-200 px-3 text-sm focus:outline-none focus:border-gray-900"
                            placeholder="Search by register name or location...">
                    </div>

                    <div class="md:col-span-3">
                        <select id="statusFilter"
                            class="h-10 w-full border border-gray-200 px-3 text-sm bg-white focus:outline-none focus:border-gray-900">
                            <option value="">All Status</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <select id="perPage"
                            class="h-10 w-full border border-gray-200 px-3 text-sm bg-white focus:outline-none focus:border-gray-900">
                            <option value="10">10 rows</option>
                            <option value="20">20 rows</option>
                            <option value="30">30 rows</option>
                            <option value="50">50 rows</option>
                            <option value="100">100 rows</option>
                        </select>
                    </div>

                    <div class="md:col-span-2 flex gap-2">
                        <button id="btnFilter"
                            class="h-10 flex-1 bg-gray-900 text-white font-black text-sm hover:bg-gray-800">
                            Filter
                        </button>

                        <button id="btnReset"
                            class="h-10 px-3 border border-gray-200 bg-white font-bold text-sm hover:bg-gray-50">
                            Reset
                        </button>
                    </div>
                </div>
            </div>

            
            <div class="bg-white border border-gray-200">
                <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between gap-3">
                    <div>
                        <div class="font-black text-gray-900">Register List</div>
                        <div class="text-xs text-gray-500">
                            Total: <span id="totalText" class="font-bold">0</span>
                        </div>
                    </div>

                    <button id="btnReload"
                        class="h-9 px-3 border border-gray-200 bg-white text-sm font-bold hover:bg-gray-50">
                        Reload
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-4 py-3 text-left font-black text-gray-700 w-[70px]">SL</th>
                                <th class="px-4 py-3 text-left font-black text-gray-700">Register Name</th>
                                <th class="px-4 py-3 text-left font-black text-gray-700">Location</th>
                                <th class="px-4 py-3 text-left font-black text-gray-700 w-[130px]">Status</th>
                                <th class="px-4 py-3 text-left font-black text-gray-700 w-[170px]">Created</th>
                                <th class="px-4 py-3 text-right font-black text-gray-700 w-[220px]">Action</th>
                            </tr>
                        </thead>

                        <tbody id="rowsWrap" class="divide-y divide-gray-100">
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500">Loading...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div id="paginationWrap" class="p-4 border-t border-gray-200"></div>
            </div>
        </div>
    </div>

    
    <div id="registerModal" class="fixed inset-0 z-[9999] hidden">
        <div class="absolute inset-0 bg-black/40"></div>

        <div class="relative mx-auto mt-12 w-[96vw] max-w-[520px] bg-white border border-gray-200">
            <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between">
                <div>
                    <h3 id="modalTitle" class="text-lg font-black text-gray-900">Add Register</h3>
                    <p class="text-xs text-gray-500 mt-1">Create or update POS register information.</p>
                </div>

                <button type="button" data-close-modal
                    class="h-9 w-9 border border-gray-200 bg-white hover:bg-gray-50 font-black">
                    ×
                </button>
            </div>

            <form id="registerForm" class="p-5 space-y-4">
                <input type="hidden" id="registerId">

                <div>
                    <label class="text-sm font-bold text-gray-700">Register Name <span class="text-red-600">*</span></label>
                    <input id="name" name="name" type="text"
                        class="mt-1 h-10 w-full border border-gray-200 px-3 text-sm focus:outline-none focus:border-gray-900"
                        placeholder="e.g. Main Counter / POS-01">
                    <p class="text-xs text-red-600 mt-1 hidden" data-err="name"></p>
                </div>

                <div>
                    <label class="text-sm font-bold text-gray-700">Location</label>
                    <input id="location" name="location" type="text"
                        class="mt-1 h-10 w-full border border-gray-200 px-3 text-sm focus:outline-none focus:border-gray-900"
                        placeholder="e.g. Front desk / Ground floor">
                    <p class="text-xs text-red-600 mt-1 hidden" data-err="location"></p>
                </div>

                <div>
                    <label class="text-sm font-bold text-gray-700">Status</label>
                    <select id="status" name="status"
                        class="mt-1 h-10 w-full border border-gray-200 px-3 text-sm bg-white focus:outline-none focus:border-gray-900">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                    <p class="text-xs text-red-600 mt-1 hidden" data-err="status"></p>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" data-close-modal
                        class="h-10 px-4 border border-gray-200 bg-white text-sm font-bold hover:bg-gray-50">
                        Cancel
                    </button>

                    <button id="btnSave" type="submit"
                        class="h-10 px-5 bg-green-900 text-white text-sm font-black hover:bg-gray-800">
                        Save Register
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('script'); ?>
    <script>
        (function () {
            $.ajaxSetup({
                headers: {
                    "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content")
                }
            });

            let currentPage = 1;
            let isSaving = false;

            function esc(s) {
                return (s || '').toString()
                    .replaceAll('&', '&amp;')
                    .replaceAll('<', '&lt;')
                    .replaceAll('>', '&gt;')
                    .replaceAll('"', '&quot;')
                    .replaceAll("'", '&#039;');
            }

            function toast(message, type = 'success') {
                const color = type === 'error'
                    ? 'border-red-200 text-red-700'
                    : 'border-green-200 text-green-700';

                const $t = $(`
                    <div class="bg-white border ${color} px-4 py-3 text-sm shadow flex items-center justify-between gap-3 min-w-[260px]">
                        <div>${esc(message)}</div>
                        <button class="text-gray-500 hover:text-gray-900 font-black">×</button>
                    </div>
                `);

                $t.find('button').on('click', () => $t.remove());
                $('#toastContainer').append($t);
                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
            }

            function clearErrors() {
                $('[data-err]').addClass('hidden').text('');
            }

            function showErrors(errors) {
                clearErrors();

                Object.keys(errors || {}).forEach(key => {
                    $(`[data-err="${key}"]`).removeClass('hidden').text(errors[key][0]);
                });
            }

            function filters() {
                return {
                    q: $('#searchInput').val(),
                    status: $('#statusFilter').val(),
                    per_page: $('#perPage').val(),
                    page: currentPage
                };
            }

            function fetchRows(page = 1) {
                currentPage = page;

                $('#rowsWrap').html(`
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-500">Loading...</td>
                    </tr>
                `);

                $.get("<?php echo e(route('store-panel.pos-registers.fetch')); ?>", filters())
                    .done(res => {
                        if (!res.ok) {
                            toast(res.message || 'Failed to load data', 'error');
                            return;
                        }

                        $('#rowsWrap').html(res.rows_html);
                        $('#paginationWrap').html(res.pagination_html);
                        $('#totalText').text(res.total || 0);
                    })
                    .fail(xhr => {
                        toast(xhr.responseJSON?.message || 'Request failed', 'error');
                    });
            }

            function openModal(mode = 'create', row = null) {
                clearErrors();

                $('#registerForm')[0].reset();

                if (mode === 'edit' && row) {
                    $('#modalTitle').text('Edit Register');
                    $('#registerId').val(row.id);
                    $('#name').val(row.name);
                    $('#location').val(row.location || '');
                    $('#status').val(row.status || 'active');
                } else {
                    $('#modalTitle').text('Add Register');
                    $('#registerId').val('');
                    $('#status').val('active');
                }

                $('#registerModal').removeClass('hidden');
                setTimeout(() => $('#name').trigger('focus'), 100);
            }

            function closeModal() {
                $('#registerModal').addClass('hidden');
            }

            $('#btnOpenCreate').on('click', () => openModal('create'));
            $('[data-close-modal]').on('click', closeModal);

            $('#registerModal').on('click', function (e) {
                if (e.target === this) closeModal();
            });

            $('#btnFilter, #btnReload').on('click', () => fetchRows(1));

            $('#btnReset').on('click', function () {
                $('#searchInput').val('');
                $('#statusFilter').val('');
                $('#perPage').val('10');
                fetchRows(1);
            });

            let timer = null;
            $('#searchInput').on('input', function () {
                clearTimeout(timer);
                timer = setTimeout(() => fetchRows(1), 350);
            });

            $('#statusFilter, #perPage').on('change', () => fetchRows(1));

            $(document).on('click', '#paginationWrap [data-page]', function (e) {
                e.preventDefault();
                fetchRows(Number($(this).data('page')) || 1);
            });

            $(document).on('click', '[data-edit]', function () {
                const row = JSON.parse($(this).attr('data-edit'));
                openModal('edit', row);
            });

            $(document).on('click', '[data-toggle]', function () {
                const id = $(this).data('toggle');

                $.post("<?php echo e(url('/pos-registers')); ?>/" + id + "/toggle-status")
                    .done(res => {
                        toast(res.message || 'Status updated');
                        fetchRows(currentPage);
                    })
                    .fail(xhr => {
                        toast(xhr.responseJSON?.message || 'Request failed', 'error');
                    });
            });

            $(document).on('click', '[data-delete]', function () {
                const id = $(this).data('delete');

                if (!confirm('Delete this register?')) return;

                $.ajax({
                    url: "<?php echo e(url('/pos-registers')); ?>/" + id,
                    type: "DELETE"
                })
                    .done(res => {
                        toast(res.message || 'Deleted');
                        fetchRows(currentPage);
                    })
                    .fail(xhr => {
                        toast(xhr.responseJSON?.message || 'Delete failed', 'error');
                    });
            });

            $('#registerForm').on('submit', function (e) {
                e.preventDefault();

                if (isSaving) return;

                clearErrors();

                const id = $('#registerId').val();
                const isEdit = !!id;

                isSaving = true;
                $('#btnSave').prop('disabled', true).addClass('opacity-60').text('Saving...');

                $.ajax({
                    url: isEdit
                        ? "<?php echo e(url('/pos-registers')); ?>/" + id
                        : "<?php echo e(route('store-panel.pos-registers.store')); ?>",
                    type: isEdit ? "PUT" : "POST",
                    data: {
                        name: $('#name').val(),
                        location: $('#location').val(),
                        status: $('#status').val(),
                    }
                })
                    .done(res => {
                        toast(res.message || 'Saved');
                        closeModal();
                        fetchRows(currentPage);
                    })
                    .fail(xhr => {
                        if (xhr.status === 422) {
                            showErrors(xhr.responseJSON.errors);
                            toast('Please fix the errors', 'error');
                        } else {
                            toast(xhr.responseJSON?.message || 'Save failed', 'error');
                        }
                    })
                    .always(() => {
                        isSaving = false;
                        $('#btnSave').prop('disabled', false).removeClass('opacity-60').text('Save Register');
                    });
            });

            fetchRows();
        })();
    </script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/store_panel/pos_registers/index.blade.php ENDPATH**/ ?>