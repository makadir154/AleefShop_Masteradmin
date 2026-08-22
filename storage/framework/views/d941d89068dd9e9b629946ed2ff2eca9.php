<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title>Restaurant Ongoing Orders</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?php echo e(asset('store-panel/assets/standalone-theme.css')); ?>">
    <style>
        :root{--p:#107980;--pd:#0d665d;--bg:#f4f7fb;--line:#d7dee8;--text:#0f172a;--muted:#64748b}
        *{box-sizing:border-box}html,body{margin:0;min-height:100%;background:var(--bg);font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;color:var(--text);font-size:13px}.r-wrap{min-height:100vh;padding:10px}.r-topnav{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:8px}.r-topnav a{text-decoration:none;color:#334155;border:1px solid var(--line);background:#fff;border-radius:8px;padding:6px 11px;font-weight:800;min-height:30px;display:inline-flex;align-items:center}.r-topnav a.active{background:var(--p);border-color:var(--p);color:#fff}.r-card{background:#fff;border:1px solid var(--line);border-radius:10px;box-shadow:0 4px 14px rgba(15,23,42,.04)}.r-toolbar{display:grid;grid-template-columns:minmax(220px,1fr) 150px 150px auto;gap:7px;align-items:end;padding:9px 10px;margin-bottom:8px}.r-title{font-size:19px;font-weight:900;letter-spacing:-.02em}.r-sub{font-size:12px;color:var(--muted);font-weight:650}.r-label{display:block;margin-bottom:3px;font-size:12px;font-weight:800;color:#475569}.r-in{height:30px;border:1px solid var(--line);border-radius:6px;padding:0 8px;width:100%;background:#fff;font:700 12px Inter,system-ui;outline:0}.r-in:focus{border-color:var(--p);box-shadow:0 0 0 2px rgba(16,121,128,.12)}.r-btn{height:30px;border-radius:6px;border:1px solid var(--p);background:var(--p);color:#fff;padding:0 10px;font:800 12px/1 Inter,system-ui;display:inline-flex;align-items:center;justify-content:center;gap:5px}.r-btn:hover{background:var(--pd);border-color:var(--pd)}.r-btn-light{background:#fff;color:#334155;border-color:var(--line)}.r-btn-light:hover{background:#f8fafc;color:#0f172a;border-color:#cbd5e1}.r-btn-d{background:#fff1f2;color:#b91c1c;border-color:#fecaca}.r-btn-d:hover{background:#ffe4e6;color:#991b1b;border-color:#fca5a5}.badge{display:inline-flex;border:1px solid var(--line);border-radius:999px;padding:3px 7px;font-size:12px;font-weight:800}.b-green{background:#ecfdf5;color:#047857;border-color:#bbf7d0}.b-blue{background:#eff6ff;color:#1d4ed8;border-color:#bfdbfe}.b-warn{background:#fffbeb;color:#b45309;border-color:#fde68a}.grand{background:#0f172a;color:#fff;border-radius:8px;padding:8px 10px;display:flex;justify-content:space-between;font-weight:900;font-size:14px}.order-row{border:1px solid var(--line);border-radius:8px;padding:8px;background:#fff}.loading,.empty,.error{grid-column:1/-1;padding:28px 12px;text-align:center;background:#fff;border:1px solid var(--line);border-radius:10px;color:var(--muted)}.error{color:#b91c1c;background:#fff7f7;border-color:#fecaca}#cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(330px,1fr));gap:8px}.count-pill{border:1px solid var(--line);background:#f8fafc;border-radius:999px;padding:4px 8px;font-weight:800;color:#475569;white-space:nowrap}.modal{position:fixed;inset:0;background:rgba(15,23,42,.48);display:none;z-index:9999;padding:24px}.modal.show{display:flex;align-items:flex-start;justify-content:center}.modal-box{width:min(520px,96vw);background:#fff;border:1px solid var(--line);border-radius:10px;padding:12px;box-shadow:0 24px 80px rgba(15,23,42,.25)}.point-box{border:1px solid rgba(16,121,128,.24);background:rgba(16,121,128,.06);border-radius:8px;padding:8px}.toast{position:fixed;right:12px;top:12px;z-index:10000;background:var(--p);color:#fff;padding:8px 10px;border-radius:7px;font-weight:800;box-shadow:0 12px 30px rgba(15,23,42,.2)}
        @media(max-width:900px){.r-toolbar{grid-template-columns:1fr 1fr}.r-toolbar .search-block{grid-column:1/-1}}@media(max-width:560px){.r-toolbar{grid-template-columns:1fr}#cards{grid-template-columns:1fr}}
    </style>
</head>
<body>
<div class="r-wrap">
    <?php echo $__env->make('store-panel::restaurant_pos.nav', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <section class="r-card r-toolbar">
        <div class="search-block">
            <div class="r-title">Ongoing Orders</div>
            <div class="r-sub"><?php echo e($restaurantStore->name ?? 'Restaurant'); ?> · live running, kitchen and served orders</div>
            <input id="search" class="r-in mt-1" placeholder="Search order / customer / phone">
        </div>
        <div><label class="r-label">Status</label><select id="statusFilter" class="r-in"><option value="">All Open</option><option value="running">Running</option><option value="sent_to_kitchen">Sent to Kitchen</option><option value="preparing">Preparing</option><option value="ready">Ready</option><option value="served">Served</option></select></div>
        <div><label class="r-label">Order Type</label><select id="typeFilter" class="r-in"><option value="">All Types</option><option value="dine_in">Dine In</option><option value="takeaway">Takeaway</option><option value="delivery">Delivery</option></select></div>
        <div class="flex items-center gap-2"><span id="orderCount" class="count-pill">0 orders</span><button id="refresh" type="button" class="r-btn">Refresh</button></div>
    </section>

    <div id="cards"><div class="loading">Loading ongoing orders…</div></div>
</div>

<div id="payModal" class="modal">
    <div class="modal-box">
        <div class="flex justify-between items-center gap-2 mb-2">
            <div><div class="r-title">Order Payment</div><div class="r-sub">Complete or partially settle this restaurant order</div></div>
            <button type="button" class="r-btn r-btn-light" id="closePay">Close</button>
        </div>
        <input type="hidden" id="payOrderId">
        <div id="payCustomerBox" class="point-box mb-2">
            <div class="font-black" id="payCustomerName">Walk-in Customer</div>
            <div class="r-sub" id="payCustomerMeta">No user selected</div>
        </div>
        <div class="grid grid-cols-2 gap-2 mb-2">
            <div><label class="r-label">Due Amount</label><input id="payDue" class="r-in" readonly></div>
            <div><label class="r-label">Available Points</label><input id="payPointBalance" class="r-in" readonly></div>
        </div>
        <div class="point-box mb-2">
            <label class="inline-flex items-center gap-2 font-black text-[var(--p)]"><input type="checkbox" id="usePoints"> Use point wallet</label>
            <div class="grid grid-cols-12 gap-2 mt-2"><div class="col-span-8"><input id="redeemPoints" class="r-in" type="number" min="0" step="1" value="0" disabled></div><div class="col-span-4"><button id="maxPoints" type="button" class="r-btn r-btn-light w-full" disabled>Max</button></div></div>
            <div class="r-sub mt-1">Point discount: <b id="pointDiscountTxt"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?>0.00</b> · Payable: <b id="payableTxt"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?>0.00</b></div>
        </div>
        <div class="grid grid-cols-2 gap-2 mb-2"><div><label class="r-label">Paid Amount</label><input id="paid_amount" class="r-in" type="number" min="0" step="0.01"></div><div><label class="r-label">Payment Method</label><select id="payment_method" class="r-in"><?php $__currentLoopData = $methods; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($m->name); ?>"><?php echo e($m->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div></div>
        <label class="r-label">Account</label><select id="account_id" class="r-in mb-2"><option value="">Select account</option><?php $__currentLoopData = $accounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($a->id); ?>"><?php echo e($a->name); ?><?php echo e($a->account_no ? ' — '.$a->account_no : ''); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
        <label class="r-label">Reference</label><input id="payment_reference" class="r-in mb-3" placeholder="Txn/Card reference optional">
        <button id="confirmPay" type="button" class="r-btn w-full">Confirm Payment & Print</button>
    </div>
</div>

<script>
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
const ENDPOINT = <?php echo json_encode(route('store-panel.restaurant.pos.ongoing.orders'), 15, 512) ?>;
const ORDER_URL = <?php echo json_encode(url('/store-erp/restaurant-pos/orders'), 15, 512) ?>;
const EDIT_URL = <?php echo json_encode(route('store-panel.restaurant.pos.order'), 15, 512) ?>;
const POINT_RATE = <?php echo e($pointRate ?? 100); ?>;
let payOrder = null;
let timer = null;
let loading = false;

function money(n){return Number(n||0).toFixed(2)}
function taka(n){return '<?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?>'+money(n)}
function toast(message){const d=document.createElement('div');d.className='toast';d.textContent=message;document.body.appendChild(d);setTimeout(()=>d.remove(),2500)}
function errorText(data,fallback='Request failed'){if(data?.message)return data.message;if(data?.errors){const first=Object.values(data.errors)[0];if(Array.isArray(first)&&first[0])return first[0]}return fallback}

async function loadOrders(){
    if(loading)return;loading=true;refresh.disabled=true;
    try{
        const url=new URL(ENDPOINT,window.location.origin);
        if(search.value.trim())url.searchParams.set('q',search.value.trim());
        if(statusFilter.value)url.searchParams.set('status',statusFilter.value);
        if(typeFilter.value)url.searchParams.set('order_type',typeFilter.value);
        const response=await fetch(url,{headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},credentials:'same-origin'});
        const data=await response.json().catch(()=>({}));
        if(!response.ok||!data.ok)throw new Error(errorText(data,'Failed to load ongoing orders.'));
        cards.innerHTML=data.html||'<div class="empty">No ongoing orders.</div>';
        orderCount.textContent=`${Number(data.total||0)} order${Number(data.total||0)===1?'':'s'}`;
    }catch(error){cards.innerHTML=`<div class="error">${String(error.message||'Failed to load ongoing orders.')}</div>`;orderCount.textContent='Load failed'}
    finally{loading=false;refresh.disabled=false}
}

search.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(loadOrders,220)});
statusFilter.addEventListener('change',loadOrders);typeFilter.addEventListener('change',loadOrders);refresh.addEventListener('click',loadOrders);

document.addEventListener('click',async event=>{
    const edit=event.target.closest('[data-edit-order]');
    if(edit){window.location.href=EDIT_URL+'?edit='+encodeURIComponent(edit.dataset.editOrder);return}

    const cancel=event.target.closest('[data-delete-order]');
    if(cancel){
        if(!confirm('Cancel this restaurant order?'))return;
        const response=await fetch(`${ORDER_URL}/${cancel.dataset.deleteOrder}`,{method:'DELETE',headers:{'X-CSRF-TOKEN':CSRF,'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},credentials:'same-origin'});
        const data=await response.json().catch(()=>({}));
        if(!response.ok||!data.ok){toast(errorText(data,'Could not cancel order.'));return}
        toast(data.message||'Order cancelled');loadOrders();return;
    }

    const pay=event.target.closest('[data-pay-order]');
    if(pay){
        const response=await fetch(`${ORDER_URL}/${pay.dataset.payOrder}`,{headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},credentials:'same-origin'});
        const data=await response.json().catch(()=>({}));
        if(!response.ok||!data.ok){toast(errorText(data,'Could not load order.'));return}
        openPayment(data.order);
    }
});

function pointCalc(){const due=Number(payDue.value||0);const bal=payOrder?.customer?.point_balance||0;const use=usePoints.checked?Math.min(Number(redeemPoints.value||0),bal,Math.floor(due*POINT_RATE)):0;const discount=use/POINT_RATE;const payable=Math.max(0,due-discount);pointDiscountTxt.textContent=taka(discount);payableTxt.textContent=taka(payable);if(document.activeElement!==paid_amount)paid_amount.value=payable.toFixed(2);return{points:use,discount,payable}}
function openPayment(order){payOrder=order;payOrderId.value=order.id;payDue.value=money(order.due_amount);payCustomerName.textContent=order.customer?order.customer.display_name:(order.customer_name||'Walk-in Customer');payCustomerMeta.textContent=order.customer?([order.customer.phone,order.customer.email].filter(Boolean).join(' • ')||'No contact'):(order.customer_phone||'No user selected');payPointBalance.value=order.customer?Number(order.customer.point_balance||0).toFixed(3):'0';usePoints.checked=false;redeemPoints.value=0;redeemPoints.disabled=true;maxPoints.disabled=true;paid_amount.value=money(order.due_amount);payment_reference.value='';pointCalc();payModal.classList.add('show')}
closePay.addEventListener('click',()=>payModal.classList.remove('show'));usePoints.addEventListener('change',()=>{redeemPoints.disabled=!usePoints.checked;maxPoints.disabled=!usePoints.checked;pointCalc()});redeemPoints.addEventListener('input',pointCalc);maxPoints.addEventListener('click',()=>{const due=Number(payDue.value||0),bal=payOrder?.customer?.point_balance||0;redeemPoints.value=Math.min(bal,Math.floor(due*POINT_RATE));pointCalc()});
confirmPay.addEventListener('click',async()=>{const p=pointCalc();confirmPay.disabled=true;try{const response=await fetch(`${ORDER_URL}/${payOrderId.value}/pay`,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},credentials:'same-origin',body:JSON.stringify({paid_amount:paid_amount.value,account_id:account_id.value||null,payment_method:payment_method.value,payment_reference:payment_reference.value,point_redeemed:p.points,point_discount_amount:p.discount})});const data=await response.json().catch(()=>({}));if(!response.ok||!data.ok)throw new Error(errorText(data,'Payment failed'));if(data.print_url)window.open(data.print_url,'_blank');payModal.classList.remove('show');toast(data.message||'Payment saved');loadOrders()}catch(error){toast(error.message||'Payment failed')}finally{confirmPay.disabled=false}});

loadOrders();setInterval(loadOrders,30000);
</script>
<?php echo $__env->make('store-panel::layouts.partials.footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</body>
</html>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/restaurant_pos/ongoing.blade.php ENDPATH**/ ?>