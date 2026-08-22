<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title>Restaurant Kitchen</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?php echo e(asset('store-panel/assets/standalone-theme.css')); ?>">
    <style>
        :root{--p:#107980;--pd:#0d665d;--bg:#f4f7fb;--line:#d7dee8;--text:#0f172a;--muted:#64748b}
        *{box-sizing:border-box}html,body{margin:0;min-height:100%;background:var(--bg);font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;color:var(--text);font-size:13px}
        .r-wrap{min-height:100vh;padding:10px}.r-topnav{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:8px}.r-topnav a{text-decoration:none;color:#334155;border:1px solid var(--line);background:#fff;border-radius:8px;padding:6px 11px;font-weight:800;min-height:30px;display:inline-flex;align-items:center}.r-topnav a.active{background:var(--p);border-color:var(--p);color:#fff}
        .r-card{background:#fff;border:1px solid var(--line);border-radius:10px;box-shadow:0 4px 14px rgba(15,23,42,.04)}
        .r-toolbar{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;padding:9px 10px;margin-bottom:8px}.r-title{font-size:19px;font-weight:900;letter-spacing:-.02em}.r-sub{font-size:12px;color:var(--muted);font-weight:650}.r-btn{height:30px;border-radius:6px;border:1px solid var(--p);background:var(--p);color:#fff;padding:0 10px;font:800 12px/1 Inter,system-ui;display:inline-flex;align-items:center;justify-content:center;gap:5px}.r-btn:hover{background:var(--pd);border-color:var(--pd)}.r-btn-light{background:#fff;color:#334155;border-color:var(--line)}.r-btn-light:hover{background:#f8fafc;color:#0f172a;border-color:#cbd5e1}.r-btn-light.active{background:var(--p);color:#fff;border-color:var(--p)}
        .badge{display:inline-flex;border:1px solid var(--line);border-radius:999px;padding:3px 7px;font-size:12px;font-weight:800}.b-green{background:#ecfdf5;color:#047857;border-color:#bbf7d0}.b-blue{background:#eff6ff;color:#1d4ed8;border-color:#bfdbfe}.b-warn{background:#fffbeb;color:#b45309;border-color:#fde68a}
        #cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:8px}.loading,.empty,.error{grid-column:1/-1;padding:28px 12px;text-align:center;background:#fff;border:1px solid var(--line);border-radius:10px;color:var(--muted)}.error{color:#b91c1c;background:#fff7f7;border-color:#fecaca}
        .k-filter{display:flex;gap:5px;flex-wrap:wrap}.count-pill{border:1px solid var(--line);background:#f8fafc;border-radius:999px;padding:4px 8px;font-weight:800;color:#475569}
        table,th,td{border:1px solid var(--line);border-collapse:collapse}button,input,select{font-size:12px!important}
    </style>
</head>
<body>
<div class="r-wrap">
    <?php echo $__env->make('store-panel::restaurant_pos.nav', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <section class="r-card r-toolbar">
        <div>
            <div class="r-title">Kitchen Order System</div>
            <div class="r-sub"><?php echo e($restaurantStore->name ?? 'Restaurant'); ?> · only this store's active kitchen orders</div>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <span id="orderCount" class="count-pill">0 orders</span>
            <div class="k-filter" id="statusFilters">
                <button type="button" class="r-btn r-btn-light active" data-filter="">All</button>
                <button type="button" class="r-btn r-btn-light" data-filter="sent">Sent</button>
                <button type="button" class="r-btn r-btn-light" data-filter="preparing">Preparing</button>
                <button type="button" class="r-btn r-btn-light" data-filter="ready">Ready</button>
            </div>
            <button id="refresh" type="button" class="r-btn">Refresh</button>
        </div>
    </section>

    <div id="cards"><div class="loading">Loading kitchen orders…</div></div>
</div>

<script>
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
const ENDPOINT = <?php echo json_encode(route('store-panel.restaurant.pos.kitchen.orders'), 15, 512) ?>;
const STATUS_URL = <?php echo json_encode(url('/store-erp/restaurant-pos/orders'), 15, 512) ?>;
let selectedStatus = '';
let loading = false;

function errorText(data, fallback='Request failed') {
    if (data?.message) return data.message;
    if (data?.errors) {
        const first = Object.values(data.errors)[0];
        if (Array.isArray(first) && first[0]) return first[0];
    }
    return fallback;
}

async function loadKitchen() {
    if (loading) return;
    loading = true;
    refresh.disabled = true;
    try {
        const url = new URL(ENDPOINT, window.location.origin);
        if (selectedStatus) url.searchParams.set('status', selectedStatus);
        const response = await fetch(url, {headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin'});
        const data = await response.json().catch(() => ({}));
        if (!response.ok || !data.ok) throw new Error(errorText(data, 'Failed to load kitchen orders.'));
        cards.innerHTML = data.html || '<div class="empty">No kitchen orders.</div>';
        orderCount.textContent = `${Number(data.total || 0)} order${Number(data.total || 0) === 1 ? '' : 's'}`;
    } catch (error) {
        cards.innerHTML = `<div class="error">${String(error.message || 'Failed to load kitchen orders.')}</div>`;
        orderCount.textContent = 'Load failed';
    } finally {
        loading = false;
        refresh.disabled = false;
    }
}

document.getElementById('statusFilters').addEventListener('click', event => {
    const button = event.target.closest('[data-filter]');
    if (!button) return;
    selectedStatus = button.dataset.filter || '';
    document.querySelectorAll('[data-filter]').forEach(el => el.classList.toggle('active', el === button));
    loadKitchen();
});

document.addEventListener('click', async event => {
    const button = event.target.closest('[data-kitchen-status]');
    if (!button) return;
    const orderId = button.dataset.kitchenStatus;
    const status = button.dataset.status;
    button.disabled = true;
    try {
        const response = await fetch(`${STATUS_URL}/${orderId}/kitchen-status`, {
            method:'POST',
            headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},
            credentials:'same-origin',
            body:JSON.stringify({kitchen_status:status})
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok || !data.ok) throw new Error(errorText(data, 'Could not update kitchen status.'));
        await loadKitchen();
    } catch (error) {
        alert(error.message || 'Could not update kitchen status.');
        button.disabled = false;
    }
});

refresh.addEventListener('click', loadKitchen);
loadKitchen();
setInterval(loadKitchen, 30000);
</script>
<?php echo $__env->make('store-panel::layouts.partials.footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</body>
</html>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/restaurant_pos/kitchen.blade.php ENDPATH**/ ?>