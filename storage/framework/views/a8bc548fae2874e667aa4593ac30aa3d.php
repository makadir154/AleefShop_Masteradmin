<?php $__env->startSection('content'); ?>
<div class="max-w-7xl mx-auto px-4 py-6 space-y-4">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">E-commerce Categories</h1>
            <p class="text-sm text-gray-500">Categories currently available to the store catalogue.</p>
        </div>
        <a href="<?php echo e(route('store-panel.categories.index')); ?>" class="px-4 py-2 border-2 border-gray-200 bg-white hover:bg-gray-50">Manage Categories</a>
    </div>

    <div class="bg-white border-2 border-gray-200 p-4">
        <form id="categoryFilter" class="flex gap-2">
            <input name="q" class="flex-1 border-2 border-gray-200 px-3 py-2" placeholder="Search name, slug or status">
            <button class="px-4 py-2 bg-gray-900 text-white">Search</button>
        </form>
    </div>

    <div class="bg-white border-2 border-gray-200 overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50 text-left"><tr><th class="p-3">Name</th><th class="p-3">Slug</th><th class="p-3">Status</th></tr></thead>
            <tbody id="categoryRows"><tr><td colspan="3" class="p-6 text-center text-gray-500">Loading…</td></tr></tbody>
        </table>
        <div id="categoryPagination" class="p-4 border-t border-gray-200"></div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('script'); ?>
<script>
(() => {
    const form = document.getElementById('categoryFilter');
    const rows = document.getElementById('categoryRows');
    const pagination = document.getElementById('categoryPagination');

    async function load(url = <?php echo json_encode(route('store-panel.ecommerce.categories.fetch'), 15, 512) ?>) {
        const query = new URLSearchParams(new FormData(form));
        const target = url.includes('?') ? `${url}&${query}` : `${url}?${query}`;
        const response = await fetch(target, { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error('Unable to load categories.');
        const data = await response.json();
        rows.innerHTML = data.rows_html;
        pagination.innerHTML = data.pagination_html;
    }

    form.addEventListener('submit', event => { event.preventDefault(); load().catch(error => alert(error.message)); });
    pagination.addEventListener('click', event => {
        const link = event.target.closest('a');
        if (!link) return;
        event.preventDefault();
        load(link.href).catch(error => alert(error.message));
    });
    load().catch(error => { rows.innerHTML = `<tr><td colspan="3" class="p-6 text-center text-red-600">${error.message}</td></tr>`; });
})();
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/ecommerce/categories/index.blade.php ENDPATH**/ ?>