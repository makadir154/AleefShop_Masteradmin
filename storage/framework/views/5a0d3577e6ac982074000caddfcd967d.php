<?php $__env->startSection('content'); ?>
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <?php echo $__env->make('store-panel::ecommerce.partials.toast', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        <div class="mx-auto space-y-6">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">Add-ons</h1>
                <p class="text-gray-500">Manage product add-ons.</p>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <div class="border-1 border-gray-200 bg-white">
                    <div class="p-5 border-b font-bold">Form</div>

                    <form id="mainForm" class="p-5 space-y-4">
                        <?php echo csrf_field(); ?>

                        <div>
                            <label class="text-sm font-medium">Name</label>
                            <input name="name" placeholder="e.g. Pepsi 1 ltr" class="w-full h-10 border-1 px-3">
                            <p data-err="name" class="hidden text-sm text-red-600"></p>
                        </div>

                        <div>
                            <label class="text-sm font-medium">Price</label>
                            <input name="price" type="number" step="0.01" min="0" value="0.00"
                                class="w-full h-10 border-1 px-3">
                            <p data-err="price" class="hidden text-sm text-red-600"></p>
                        </div>

                        <label class="flex items-center gap-2">
                            <input type="checkbox" name="status" value="1" checked>
                            Active
                        </label>
                        <p data-err="status" class="hidden text-sm text-red-600"></p>

                        <div class="grid grid-cols-2 gap-2">
                            <button id="btnSave" type="submit" class="h-10 bg-gray-900 text-white font-bold">
                                Save
                            </button>

                            <button type="button" id="btnReset" class="h-10 border-1">
                                Reset
                            </button>
                        </div>
                    </form>
                </div>

                <div class="lg:col-span-2 border-1 border-gray-200 bg-white">
                    <div class="p-5 border-b flex justify-between gap-3">
                        <div class="font-bold">List</div>

                        <input id="searchInput" placeholder="Search add-ons..." class="h-10 border-1 px-3">
                    </div>

                    <div class="p-5 overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="p-3 text-left">SL</th>
                                    <th class="p-3 text-left">Name</th>
                                    <th class="p-3 text-right">Price</th>
                                    <th class="p-3 text-center">Status</th>
                                    <th class="p-3 text-right">Actions</th>
                                </tr>
                            </thead>

                            <tbody id="tbody"></tbody>
                        </table>

                        <div class="mt-4 flex justify-between">
                            <div id="totalText" class="text-sm text-gray-500"></div>
                            <div id="paginationWrap"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    
    <script>
        const fetchUrl = '<?php echo e(route('store-panel.addons.fetch')); ?>';
        const storeUrl = '<?php echo e(route('store-panel.addons.store')); ?>';
        const baseUrl = '<?php echo e(url('/store-erp/addons')); ?>';
    </script>

    <script>
        (function() {
            let currentPage = 1;
            let q = '';
            let editId = '';

            const tbody = document.getElementById('tbody');
            const pag = document.getElementById('paginationWrap');
            const total = document.getElementById('totalText');
            const form = document.getElementById('mainForm');
            const btnSave = document.getElementById('btnSave');

            function errClear() {
                document.querySelectorAll('[data-err]').forEach(e => {
                    e.classList.add('hidden');
                    e.textContent = '';
                });
            }

            function errShow(errors) {
                errClear();

                Object.keys(errors || {}).forEach(k => {
                    const e = document.querySelector(`[data-err="${k}"]`);

                    if (e) {
                        e.classList.remove('hidden');
                        e.textContent = errors[k][0];
                    }
                });
            }

            function resetForm() {
                form.reset();

                form.querySelector('[name="price"]').value = '0.00';
                form.querySelector('[name="status"]').checked = true;

                editId = '';
                btnSave.textContent = 'Save';
                errClear();
            }

            async function load(page = 1) {
                currentPage = page;

                tbody.innerHTML = `
                    <tr>
                        <td colspan="5" class="p-6 text-center text-gray-500">Loading...</td>
                    </tr>
                `;

                try {
                    const r = await fetch(fetchUrl + '?page=' + page + '&q=' + encodeURIComponent(q), {
                        headers: {
                            Accept: 'application/json'
                        }
                    }).then(r => r.json());

                    tbody.innerHTML = r.rows_html;
                    pag.innerHTML = r.pagination_html;
                    total.textContent = r.total + ' total';
                } catch (e) {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="5" class="p-6 text-center text-red-500">
                                Failed to load add-ons.
                            </td>
                        </tr>
                    `;
                }
            }

            document.getElementById('searchInput')?.addEventListener('input', e => {
                clearTimeout(window.tt);

                window.tt = setTimeout(() => {
                    q = e.target.value.trim();
                    load(1);
                }, 300);
            });

            document.addEventListener('click', e => {
                const p = e.target.closest('[data-page]');

                if (p) {
                    e.preventDefault();
                    load(parseInt(p.dataset.page));
                }
            });

            document.addEventListener('click', e => {
                const b = e.target.closest('[data-edit]');
                if (!b) return;

                editId = b.dataset.id;

                form.querySelector('[name="name"]').value = b.dataset.name || '';
                form.querySelector('[name="price"]').value = b.dataset.price || '0.00';
                form.querySelector('[name="status"]').checked = b.dataset.status == '1';

                btnSave.textContent = 'Update';
                ecomToast('Edit mode enabled');
            });

            document.addEventListener('click', async e => {
                const b = e.target.closest('[data-delete]');
                if (!b) return;

                if (!confirm('Delete this add-on?')) return;

                try {
                    const r = await ecomPost(baseUrl + '/' + b.dataset.id, {}, 'DELETE');

                    ecomToast(r.message || 'Deleted');
                    load(currentPage);
                } catch (x) {
                    ecomToast(x.message || 'Delete failed', 'error');
                }
            });

            form?.addEventListener('submit', async e => {
                e.preventDefault();
                errClear();

                const data = {
                    name: form.querySelector('[name="name"]').value,
                    price: form.querySelector('[name="price"]').value,
                    status: form.querySelector('[name="status"]').checked ? 1 : 0,
                };

                try {
                    const r = await ecomPost(
                        editId ? baseUrl + '/' + editId : storeUrl,
                        data,
                        editId ? 'PUT' : 'POST'
                    );

                    ecomToast(r.message || 'Saved');
                    resetForm();
                    load(currentPage);
                } catch (x) {
                    errShow(x.errors || {});
                    ecomToast(x.message || 'Please fix errors', 'error');
                }
            });

            document.getElementById('btnReset')?.addEventListener('click', resetForm);

            load();
        })();
    </script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/addons/index.blade.php ENDPATH**/ ?>