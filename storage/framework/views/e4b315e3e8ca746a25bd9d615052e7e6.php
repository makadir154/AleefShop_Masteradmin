<?php $__env->startPush('style'); ?>
<style>
    .restaurant-menu-page .menu-filter-bar {
        display: grid;
        grid-template-columns: minmax(280px, 1fr) 220px;
        gap: 8px;
        align-items: center;
    }
    .restaurant-menu-page #menuSearch,
    .restaurant-menu-page #menuCategory {
        width: 100% !important;
        min-width: 0 !important;
        height: 32px !important;
        min-height: 32px !important;
        max-height: 32px !important;
        font-size: 14px !important;
        line-height: 1.2 !important;
        color: #111827 !important;
        padding: 4px 9px !important;
    }
    .restaurant-menu-page #menuSearch::placeholder {
        color: #6b7280 !important;
        opacity: 1 !important;
        font-size: 14px !important;
    }
    .restaurant-menu-page .menu-page-title {
        font-size: 18px !important;
        line-height: 1.25 !important;
    }
    .restaurant-menu-page .menu-page-subtitle {
        font-size: 13px !important;
    }
    .restaurant-menu-page table,
    .restaurant-menu-page table th,
    .restaurant-menu-page table td {
        font-size: 12px !important;
    }
    @media (max-width: 760px) {
        .restaurant-menu-page .menu-filter-bar { grid-template-columns: 1fr; }
    }
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<div class="restaurant-menu-page p-4 space-y-4">
    <div class="flex flex-wrap justify-between items-center gap-2">
        <div>
            <h1 class="menu-page-title font-bold">Restaurant Menus</h1>
            <p class="menu-page-subtitle text-gray-500">Sell prepared menus and direct products in Restaurant POS.</p>
        </div>
        <a class="btn-primary" href="<?php echo e(route('store-panel.restaurant.menus.create')); ?>">+ New Menu</a>
    </div>

    <div class="menu-filter-bar bg-white border rounded-lg p-3">
        <input
            id="menuSearch"
            type="search"
            class="sp-input"
            autocomplete="off"
            placeholder="Search menu or code"
            aria-label="Search restaurant menus"
        >
        <select id="menuCategory" class="sp-input" aria-label="Filter by category">
            <option value="">All categories</option>
            <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($c->id); ?>"><?php echo e($c->name); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
    </div>

    <div class="bg-white border rounded-lg overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr>
                    <th>SL</th>
                    <th>Menu</th>
                    <th>Category</th>
                    <th>Source</th>
                    <th>Variations</th>
                    <th>Price</th>
                    <th>Kitchen</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="menuRows">
                <tr><td colspan="9" class="text-center p-5">Loading...</td></tr>
            </tbody>
        </table>
    </div>

    <div id="menuPagination"></div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('script'); ?>
<script>
(function () {
    const searchInput = document.getElementById('menuSearch');
    const categorySelect = document.getElementById('menuCategory');
    const rows = document.getElementById('menuRows');
    const pagination = document.getElementById('menuPagination');
    let timer = null;
    let loading = false;

    async function loadMenus(page) {
        if (loading) return;
        loading = true;
        page = page || 1;
        rows.innerHTML = '<tr><td colspan="9" class="text-center p-5">Loading...</td></tr>';

        try {
            const url = new URL("<?php echo e(route('store-panel.restaurant.menus.fetch')); ?>", window.location.origin);
            url.searchParams.set('page', page);
            url.searchParams.set('q', searchInput ? searchInput.value.trim() : '');
            url.searchParams.set('category_id', categorySelect ? categorySelect.value : '');

            const response = await fetch(url.toString(), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const json = await response.json().catch(function () { return {}; });
            if (!response.ok || !json.ok) {
                throw new Error(json.message || 'Failed to load restaurant menus.');
            }

            rows.innerHTML = json.rows_html || '<tr><td colspan="9" class="text-center p-5">No menus found.</td></tr>';
            pagination.innerHTML = json.pagination_html || '';
        } catch (error) {
            rows.innerHTML = '<tr><td colspan="9" class="text-center p-5 text-red-600">' + escapeHtml(error.message || 'Failed to load menus.') + '</td></tr>';
            pagination.innerHTML = '';
        } finally {
            loading = false;
        }
    }

    function escapeHtml(value) {
        return String(value || '').replace(/[&<>"']/g, function (char) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char];
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(function () { loadMenus(1); }, 250);
        });
    }

    if (categorySelect) {
        categorySelect.addEventListener('change', function () { loadMenus(1); });
    }

    document.addEventListener('click', async function (event) {
        const pageButton = event.target.closest('[data-page]');
        if (pageButton) {
            event.preventDefault();
            loadMenus(Number(pageButton.dataset.page || 1));
            return;
        }

        const deleteButton = event.target.closest('[data-delete-menu]');
        if (!deleteButton) return;
        event.preventDefault();
        if (!window.confirm('Delete this menu?')) return;

        try {
            const token = document.querySelector('meta[name="csrf-token"]');
            const response = await fetch(deleteButton.dataset.deleteMenu, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': token ? token.content : '',
                    'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'
                },
                body: '_method=DELETE'
            });
            const json = await response.json().catch(function () { return {}; });
            if (!response.ok || !json.ok) throw new Error(json.message || 'Unable to delete menu.');
            alert(json.message || 'Menu deleted.');
            loadMenus(1);
        } catch (error) {
            alert(error.message || 'Unable to delete menu.');
        }
    });

    loadMenus(1);
})();
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/restaurant_menus/index.blade.php ENDPATH**/ ?>