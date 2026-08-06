<?php $__env->startSection('content'); ?>
<div class="flex-1 overflow-auto p-4 lg:p-8">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <?php echo $__env->make('store-panel::ecommerce.partials.toast', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="mx-auto space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">E-commerce Customers</h1>
                <p class="text-gray-500">Customers are stored in the canonical users table.</p>
            </div>
            <a href="<?php echo e(route('store-panel.customers.create')); ?>" class="h-10 px-4 inline-flex items-center bg-gray-900 text-white font-bold">Add Customer</a>
        </div>

        <div class="border-2 border-gray-200 bg-white">
            <div class="p-5 border-b flex flex-wrap gap-3 justify-between">
                <div class="font-bold">Customer List</div>
                <input id="searchInput" placeholder="Search name, phone, email or code..." class="h-10 min-w-72 border-2 px-3">
            </div>
            <div class="p-5 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="p-3 text-left">Customer</th>
                            <th class="p-3 text-left">Contact</th>
                            <th class="p-3 text-left">Address</th>
                            <th class="p-3 text-right">Points</th>
                            <th class="p-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody id="tbody"></tbody>
                </table>
                <div class="mt-4 flex justify-between gap-4">
                    <div id="totalText" class="text-sm text-gray-500"></div>
                    <div id="paginationWrap"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const fetchUrl = <?php echo json_encode(route('store-panel.ecommerce.customers.fetch'), 15, 512) ?>;
    const tbody = document.getElementById('tbody');
    const pagination = document.getElementById('paginationWrap');
    const totalText = document.getElementById('totalText');

    async function load(page = 1) {
        const q = document.getElementById('searchInput').value.trim();
        tbody.innerHTML = '<tr><td colspan="5" class="p-6 text-center text-gray-500">Loading...</td></tr>';
        const response = await fetch(`${fetchUrl}?page=${page}&q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' } });
        const json = await response.json();
        tbody.innerHTML = json.rows_html;
        pagination.innerHTML = json.pagination_html;
        totalText.textContent = `${json.total} total`;
    }

    document.getElementById('searchInput').addEventListener('input', () => {
        clearTimeout(window.ecommerceCustomerSearchTimer);
        window.ecommerceCustomerSearchTimer = setTimeout(() => load(1), 300);
    });

    document.addEventListener('click', event => {
        const button = event.target.closest('[data-page]');
        if (!button) return;
        event.preventDefault();
        load(Number(button.dataset.page));
    });

    load();
})();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('store-panel::layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/store_panel/ecommerce/customers/index.blade.php ENDPATH**/ ?>