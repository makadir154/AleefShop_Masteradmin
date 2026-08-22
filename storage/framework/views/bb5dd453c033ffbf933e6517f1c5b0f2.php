<?php $__env->startSection('content'); ?>
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <?php echo $__env->make('store-panel::ecommerce.partials.toast', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div class="mx-auto space-y-6">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">Brands</h1>
                <p class="text-gray-500">Manage product brands.</p>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <div class="border-2 border-gray-200 bg-white">
                    <div class="p-5 border-b font-bold">Form</div>

                    <form id="mainForm" class="p-5 space-y-4" enctype="multipart/form-data">
                        <?php echo csrf_field(); ?>

                        <div>
                            <label class="text-sm font-medium">Name</label>
                            <input name="name" placeholder="e.g. Apple"
                                class="w-full h-10 border-2 px-3 focus:outline-none focus:border-gray-900">
                            <p data-err="name" class="hidden text-sm text-red-600"></p>
                        </div>

                        <div>
                            <label class="text-sm font-medium">Image</label>
                            <input name="image" type="file" accept="image/*"
                                class="w-full h-10 border-2 px-3 py-1 focus:outline-none focus:border-gray-900">
                            <p data-err="image" class="hidden text-sm text-red-600"></p>

                            <div id="imagePreviewWrap" class="hidden mt-2">
                                <img id="imagePreview" src="" class="h-16 w-16 object-cover border">
                            </div>
                        </div>

                        <label class="flex items-center gap-2">
                            <input type="checkbox" name="status" value="1" checked>
                            Active
                        </label>

                        <p class="text-xs text-gray-500">
                            Slug will be generated automatically from brand name.
                        </p>

                        <div class="grid grid-cols-2 gap-2">
                            <button id="btnSave" type="submit" class="h-10 bg-gray-900 text-white font-bold">
                                Save
                            </button>

                            <button type="button" id="btnReset" class="h-10 border-2">
                                Reset
                            </button>
                        </div>
                    </form>
                </div>

                <div class="lg:col-span-2 border-2 border-gray-200 bg-white">
                    <div class="p-5 border-b flex justify-between gap-3">
                        <div class="font-bold">List</div>

                        <input id="searchInput" placeholder="Search brand..."
                            class="h-10 border-2 px-3 focus:outline-none focus:border-gray-900">
                    </div>

                    <div class="p-5 overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="p-3 text-left">SL</th>
                                    <th class="p-3 text-left">Image</th>
                                    <th class="p-3 text-left">Brand</th>
                                    <th class="p-3 text-center">Products</th>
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
        const fetchUrl = '<?php echo e(route('store-panel.brands.fetch')); ?>';
        const storeUrl = '<?php echo e(route('store-panel.brands.store')); ?>';
        const baseUrl = '<?php echo e(url('/store-erp/brands')); ?>';
        const brandImageBase = '<?php echo e(asset('uploads/brands')); ?>';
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
            const imagePreviewWrap = document.getElementById('imagePreviewWrap');
            const imagePreview = document.getElementById('imagePreview');

            function errClear() {
                document.querySelectorAll('[data-err]').forEach(e => {
                    e.classList.add('hidden');
                    e.textContent = '';
                });
            }

            function errShow(errors) {
                errClear();

                Object.keys(errors || {}).forEach(k => {
                    let e = document.querySelector(`[data-err="${k}"]`);

                    if (e) {
                        e.classList.remove('hidden');
                        e.textContent = errors[k][0];
                    }
                });
            }

            function resetForm() {
                form.reset();
                editId = '';
                btnSave.textContent = 'Save';
                errClear();

                imagePreviewWrap.classList.add('hidden');
                imagePreview.src = '';

                const statusInput = form.querySelector('[name="status"]');
                if (statusInput) {
                    statusInput.checked = true;
                }
            }

            async function load(page = 1) {
                currentPage = page;

                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="p-6 text-center text-gray-500">Loading...</td>
                    </tr>
                `;

                try {
                    const response = await fetch(fetchUrl + '?page=' + page + '&q=' + encodeURIComponent(q), {
                        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin'
                    });
                    const r = await response.json().catch(() => ({}));
                    if (!response.ok || r.ok !== true || typeof r.rows_html !== 'string') {
                        throw new Error(r.message || 'Unable to load brands.');
                    }

                    tbody.innerHTML = r.rows_html || '<tr><td colspan="6" class="p-6 text-center text-gray-500">No brand found.</td></tr>';
                    pag.innerHTML = r.pagination_html || '';
                    total.textContent = Number(r.total || 0) + ' total';
                } catch (e) {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="6" class="p-6 text-center text-red-500">Failed to load brands.</td>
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
                let p = e.target.closest('[data-page]');

                if (p) {
                    e.preventDefault();
                    load(parseInt(p.dataset.page));
                }
            });

            document.getElementById('paginationWrap')?.addEventListener('click', e => {
                const link = e.target.closest('a[href]');
                if (!link) return;
                e.preventDefault();
                try {
                    const page = Number(new URL(link.href, window.location.href).searchParams.get('page') || 1);
                    load(page);
                } catch (_) { load(1); }
            });

            document.addEventListener('click', e => {
                let b = e.target.closest('[data-edit]');
                if (!b) return;

                editId = b.dataset.id;

                form.querySelector('[name="name"]').value = b.dataset.name || '';
                form.querySelector('[name="status"]').checked = b.dataset.status == '1';

                if (b.dataset.image) {
                    imagePreview.src = brandImageBase + '/' + b.dataset.image;
                    imagePreviewWrap.classList.remove('hidden');
                } else {
                    imagePreviewWrap.classList.add('hidden');
                    imagePreview.src = '';
                }

                btnSave.textContent = 'Update';
                ecomToast('Edit mode enabled');
            });

            document.addEventListener('click', async e => {
                let b = e.target.closest('[data-delete]');
                if (!b) return;

                if (!confirm('Delete this brand?')) return;

                try {
                    let r = await ecomPost(baseUrl + '/' + b.dataset.id, {}, 'DELETE');

                    ecomToast(r.message || 'Deleted');
                    load(currentPage);
                } catch (x) {
                    ecomToast(x.message || 'Delete failed', 'error');
                }
            });

            form?.addEventListener('submit', async e => {
                e.preventDefault();
                errClear();

                let fd = new FormData(form);

                fd.set('status', form.querySelector('[name="status"]').checked ? 1 : 0);

                if (editId) {
                    fd.append('_method', 'PUT');
                }

                btnSave.disabled = true;
                btnSave.classList.add('opacity-60');

                try {
                    let r = await fetch(editId ? baseUrl + '/' + editId : storeUrl, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
                                .content
                        },
                        body: fd
                    }).then(async response => {
                        let data = await response.json();

                        if (!response.ok) {
                            throw data;
                        }

                        return data;
                    });

                    ecomToast(r.message || 'Saved');
                    resetForm();
                    load(currentPage);
                } catch (x) {
                    errShow(x.errors || {});
                    ecomToast(x.message || 'Please fix errors', 'error');
                } finally {
                    btnSave.disabled = false;
                    btnSave.classList.remove('opacity-60');
                }
            });

            document.getElementById('btnReset')?.addEventListener('click', resetForm);

            load();
        })();
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/ecommerce/brands/index.blade.php ENDPATH**/ ?>