<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>POS Return • {{ restaurant('name', 'Store') }}</title>
    <style>
        *{box-sizing:border-box} body{margin:0;background:#f5f7f7;color:#0f172a;font-family:Roboto,Arial,sans-serif;font-size:13px}
        input,select,textarea,button{font:inherit}
        /* Local utility fallbacks: keep this POS screen fully usable without Tailwind/CDN. */
        .flex{display:flex}.flex-wrap{flex-wrap:wrap}.items-center{align-items:center}.justify-between{justify-content:space-between}.justify-end{justify-content:flex-end}.gap-2{gap:8px}.font-black{font-weight:900}.font-bold{font-weight:700}.text-base{font-size:16px}.text-center{text-align:center}.opacity-90{opacity:.9}.overflow-auto{overflow:auto}.w-full{width:100%}.p-3{padding:12px}.py-5{padding-top:20px;padding-bottom:20px}.py-6{padding-top:24px;padding-bottom:24px}.mt-3{margin-top:12px}.pt-3{padding-top:12px}.mb-1{margin-bottom:4px}.mb-2{margin-bottom:8px}.border-t{border-top:1px solid #e2e8f0}
        .shell{min-height:100vh;padding:8px}.top{background:#0f7f85;color:#fff;padding:9px 12px;display:flex;justify-content:space-between;gap:8px;align-items:center;flex-wrap:wrap}
        .grid-main{display:grid;grid-template-columns:minmax(0,1.65fr) minmax(330px,.75fr);gap:8px;margin-top:8px}.card{background:#fff;border:1px solid #dbe4e3}.head{padding:8px 10px;border-bottom:1px solid #e4eceb;font-weight:800}.body{padding:9px}
        .ctl{width:100%;height:34px;border:1px solid #cfdcda;padding:4px 8px;background:#fff;color:#0f172a;outline:none}.ctl:focus{border-color:#0f7f85;box-shadow:0 0 0 2px rgba(15,127,133,.12)}select.ctl,select.ctl option{color:#0f172a;background:#fff}.btn{height:34px;border:1px solid #cfdcda;padding:0 11px;font-weight:800;background:#fff;color:#0f172a;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;text-decoration:none;white-space:nowrap}.btnp{background:#0f7f85;color:#fff;border-color:#0f7f85}.btnd{background:#dc2626;color:#fff;border-color:#dc2626}.btn:disabled{opacity:.45;cursor:not-allowed}
        .top .ctl{background:#fff;color:#0f172a;border-color:#d7e3e2}.top .btn:not(.btnp):not(.btnd){background:#fff;color:#0f172a;border-color:#fff}.top .ctl option{color:#0f172a;background:#fff}
        table{width:100%;border-collapse:collapse}th,td{border:1px solid #dbe4e3;padding:5px;vertical-align:middle}th{background:#f5f8f8;text-align:left;font-size:11px}.num{text-align:right;font-variant-numeric:tabular-nums}.muted{color:#64748b}.tiny{font-size:11px}.results{border:1px solid #dbe4e3;max-height:260px;overflow:auto;background:#fff}.result{padding:7px;border-bottom:1px solid #edf2f2;display:flex;justify-content:space-between;gap:8px;align-items:center}.result:last-child{border-bottom:0}.suggest-row{display:grid;grid-template-columns:minmax(180px,1fr) 86px 105px 72px;gap:7px;align-items:center;padding:7px;border-bottom:1px solid #edf2f2}.suggest-row:last-child{border-bottom:0}.suggest-row .ctl{height:32px}.invoice-suggest{cursor:pointer}.invoice-suggest:hover{background:#f0fafa}.invoice-suggest.selected{background:#e6f7f7}.field-label{display:block;font-size:10px;color:#64748b;margin-bottom:2px;font-weight:700}.search-wrap{position:relative}.search-wrap .results{position:absolute;left:0;right:0;top:100%;z-index:25;box-shadow:0 8px 20px rgba(15,23,42,.12);max-height:280px}.exchange-help{display:flex;justify-content:space-between;gap:8px;align-items:center;margin-top:6px}
        .summary{display:grid;grid-template-columns:repeat(3,1fr);gap:6px}.sum{border:1px solid #dbe4e3;background:#fff;padding:7px}.sum b{display:block;font-size:17px;margin-top:2px}.danger{color:#b91c1c}.good{color:#047857}.warn{color:#b45309}.section{margin-top:8px}.badge{display:inline-flex;padding:2px 6px;border:1px solid #cfdcda;font-size:11px;font-weight:700}.modal-back{position:fixed;inset:0;background:rgba(15,23,42,.48);display:none;align-items:center;justify-content:center;padding:16px;z-index:50}.modal{width:min(620px,100%);background:#fff;border:1px solid #cbd5e1;max-height:90vh;overflow:auto}.modal-back.show{display:flex}.row{display:grid;grid-template-columns:1fr auto;gap:6px}.two{display:grid;grid-template-columns:1fr 1fr;gap:6px}.three{display:grid;grid-template-columns:repeat(3,1fr);gap:6px}.sticky-actions{position:sticky;bottom:0;background:#fff;border-top:1px solid #e2e8f0;padding:8px;margin:8px -9px -9px}.hidden{display:none!important}.notice{padding:7px;border:1px solid #fde68a;background:#fffbeb;color:#92400e}.err{padding:7px;border:1px solid #fecaca;background:#fef2f2;color:#991b1b}.ok{padding:7px;border:1px solid #a7f3d0;background:#ecfdf5;color:#065f46}
        @media(max-width:1050px){.grid-main{grid-template-columns:1fr}.summary{grid-template-columns:1fr 1fr}.shell{padding:4px}.top{align-items:flex-start}.top>div:last-child{width:100%}.top .ctl{flex:1 1 150px!important}.top .btn{flex:0 0 auto}}@media(max-width:640px){.summary{grid-template-columns:1fr}.top .ctl{width:100%!important;flex:1 1 100%!important}.top .btn{width:100%}.row,.two,.three{grid-template-columns:1fr}.suggest-row{grid-template-columns:1fr 1fr}.suggest-row>div:first-child{grid-column:1/-1}.search-wrap .results{position:static;box-shadow:none}.exchange-help{align-items:flex-start;flex-direction:column}}
    </style>
</head>
<body>
<div class="shell">
    <div class="top">
        <div><div class="font-black text-base">POS Sale Return / Exchange</div><div class="tiny opacity-90">Invoice return, direct return, exchange, refund and store credit in one screen.</div></div>
        <div class="flex gap-2 items-center flex-wrap">
            <select id="mode" class="ctl" style="width:145px"><option value="refund">Refund</option><option value="exchange">Exchange</option><option value="adjustment">Store Credit</option></select>
            <select id="warehouse" class="ctl" style="width:180px">
                @foreach($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}" @selected((int)$defaultWarehouseId === (int)$warehouse->id)>{{ $warehouse->name }}{{ $warehouse->is_default ? ' • Default' : '' }}</option>
                @endforeach
            </select>
            <span class="badge" style="border-color:rgba(255,255,255,.45);color:#fff">Register: {{ $openSession ? '#'.$openSession->id.' OPEN' : 'No open session' }}</span>
            <a class="btn" target="_blank" href="{{ route('store-panel.sale_returns.index') }}">Return History</a>
        </div>
    </div>

    <div id="flash" class="hidden section"></div>

    <div class="grid-main">
        <div>
            <div class="card">
                <div class="head flex justify-between items-center"><span>Return Cart</span><span id="returnCartCount" class="badge">0 item</span></div>
                <div class="body overflow-auto">
                    <table>
                        <thead><tr><th style="width:42px">SL</th><th>Product</th><th style="width:160px">Batch / Lot</th><th style="width:130px">Disposition</th><th style="width:95px" class="num">Net Price</th><th style="width:90px">Qty</th><th style="width:105px" class="num">Total</th><th style="width:48px"></th></tr></thead>
                        <tbody id="returnRows"><tr><td colspan="8" class="text-center muted py-6">Load an invoice or add a direct-return product.</td></tr></tbody>
                    </table>
                </div>
            </div>

            <div id="exchangeSection" class="card section hidden">
                <div class="head">Exchange Products</div>
                <div class="body">
                    <div class="search-wrap">
                        <div class="row">
                            <input id="exchangeSearch" class="ctl" autocomplete="off" placeholder="Type product name, SKU, barcode or product code...">
                            <button id="exchangeSearchBtn" class="btn btnp">Search</button>
                        </div>
                        <div id="exchangeResults" class="results hidden"></div>
                    </div>
                    <div class="exchange-help tiny muted"><span>Suggestions appear automatically while you type.</span><span>Set Qty and Price, then click <b>+ Add</b>.</span></div>
                    <div class="overflow-auto section">
                        <table>
                            <thead><tr><th style="width:42px">SL</th><th>Product</th><th style="width:160px">Batch / Lot</th><th style="width:85px" class="num">Stock</th><th style="width:95px" class="num">Price</th><th style="width:90px">Qty</th><th style="width:105px" class="num">Total</th><th style="width:48px"></th></tr></thead>
                            <tbody id="exchangeRows"><tr><td colspan="8" class="text-center muted py-5">Search and add products to exchange cart.</td></tr></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div>
            <div class="card">
                <div class="head">Return Source</div>
                <div class="body">
                    <div class="tiny font-bold mb-1">Return by Invoice</div>
                    <div class="search-wrap">
                        <div class="row"><input id="invoiceNo" class="ctl" autocomplete="off" placeholder="Type invoice number for suggestions..."><button id="loadInvoice" class="btn btnp">Load</button></div>
                        <div id="invoiceSuggestions" class="results hidden"></div>
                    </div>
                    <div class="tiny muted mt-3" style="margin-top:5px">Choose a suggestion to load the invoice immediately.</div>
                    <div id="invoiceInfo" class="hidden section"></div>
                    <div id="invoiceItems" class="results hidden section"></div>

                    <div class="border-t mt-3 pt-3">
                        <div class="tiny font-bold">Direct Return <span class="danger">• Manager approval required</span></div>
                        <div class="tiny muted mb-2">Use only when no sale invoice can be identified. Current selling price is locked by the server.</div>
                        <div class="row"><input id="customerSearch" class="ctl" placeholder="Search customer name / phone"><button id="customerSearchBtn" class="btn">Search</button></div>
                        <div id="customerResults" class="results hidden section"></div>
                        <div id="selectedCustomer" class="hidden section ok"></div>
                        <div class="row section"><input id="directSearch" class="ctl" placeholder="Search product / SKU / barcode"><button id="directSearchBtn" class="btn">Search</button></div>
                        <div id="directResults" class="results hidden section"></div>
                    </div>
                </div>
            </div>

            <div class="card section">
                <div class="head">Settlement Summary</div>
                <div class="body">
                    <div class="summary">
                        <div class="sum"><span class="tiny muted">Return Total</span><b id="sumReturn">0.00</b></div>
                        <div class="sum"><span class="tiny muted">Old Due Reduced</span><b id="sumDue" class="warn">0.00</b></div>
                        <div class="sum"><span class="tiny muted">Exchange Total</span><b id="sumExchange">0.00</b></div>
                        <div class="sum"><span class="tiny muted">Points Value Restored</span><b id="sumPointValue">0.00</b></div>
                        <div class="sum"><span class="tiny muted">Return Credit Available</span><b id="sumCredit" class="good">0.00</b></div>
                        <div class="sum"><span class="tiny muted">Settlement</span><b id="sumSettlement">0.00</b><span id="sumDirection" class="tiny muted">None</span></div>
                    </div>
                    <div class="section"><label class="tiny font-bold">Reason *</label><input id="reason" class="ctl" maxlength="255" placeholder="Reason for return"></div>
                    <div class="section"><label class="tiny font-bold">Note</label><textarea id="note" class="ctl" style="height:58px" maxlength="1000" placeholder="Optional note"></textarea></div>
                    <div id="cashWarning" class="notice section {{ $openSession ? 'hidden' : '' }}">There is no open register session. Cash settlements will be blocked; non-cash account settlement is still allowed.</div>
                    <div class="sticky-actions"><button id="openSettle" class="btn btnd w-full">Review & Complete Return</button></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="settleModal" class="modal-back">
    <div class="modal">
        <div class="head flex justify-between"><span>Confirm Settlement</span><button id="closeSettle" class="btn">×</button></div>
        <div class="body">
            <div id="settleSummary" class="notice"></div>
            <div id="managerWrap" class="section hidden"><label class="tiny font-bold">Manager Password *</label><input id="managerPassword" type="password" class="ctl" autocomplete="off" placeholder="Required for direct return"></div>
            <div id="paymentWrap" class="section hidden">
                <div class="flex justify-between items-center"><b>Cash / Bank Settlement</b><button id="addPayment" class="btn">+ Payment</button></div>
                <div class="tiny muted">Payment total must exactly match the settlement amount.</div>
                <div class="overflow-auto section"><table><thead><tr><th>Account</th><th style="width:115px">Amount</th><th>Reference</th><th style="width:42px"></th></tr></thead><tbody id="paymentRows"></tbody></table></div>
            </div>
            <div id="modalError" class="err section hidden"></div>
            <div class="flex justify-end gap-2 section"><button id="cancelSettle" class="btn">Cancel</button><button id="submitReturn" class="btn btnd">Confirm Return</button></div>
        </div>
    </div>
</div>

<script>
const CFG = {
    invoiceUrl: @json(route('store-panel.pos_return.invoice.find')),
    invoiceSearchUrl: @json(route('store-panel.pos_return.invoices.search')),
    productUrl: @json(route('store-panel.pos_return.products.search')),
    customerUrl: @json(route('store-panel.pos_return.customers.search')),
    storeUrl: @json(route('store-panel.pos_return.store')),
    csrf: @json(csrf_token()),
    currency: @json(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()),
    openSessionId: @json($openSession?->id),
    openRegisterId: @json($openSession?->pos_register_id),
    accounts: @json($accountsJs),
};
let sale = null, customer = null, returnCart = [], exchangeCart = [], invoiceItems = [];
const $ = (id)=>document.getElementById(id);
const money=(v)=>CFG.currency+' '+Number(v||0).toFixed(2);
const esc=(v)=>String(v??'').replace(/[&<>'"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]));
let invoiceSearchTimer=null, exchangeSearchTimer=null, invoiceSuggestIndex=-1;
function flash(msg,type='ok'){const e=$('flash');e.className='section '+(type==='err'?'err':'ok');e.textContent=msg;e.classList.remove('hidden');setTimeout(()=>e.classList.add('hidden'),5000)}
function errText(data){if(data?.errors){return Object.values(data.errors).flat().join(' ')}return data?.message||'Request failed.'}
async function api(url, opts={}){const r=await fetch(url,opts);let d={};try{d=await r.json()}catch(e){} if(!r.ok)throw new Error(errText(d));return d}
function batchOptions(batches, selected){const list=batches||[];let h=`<option value="">${list.length?'Select batch / lot':'No batch tracking'}</option>`;list.forEach(b=>{const label=[b.batch_no?'Batch '+b.batch_no:'',b.lot_no?'Lot '+b.lot_no:'',b.expiry_date?'EXP '+b.expiry_date:'',`Qty ${Number(b.qty).toFixed(3)}`].filter(Boolean).join(' • ');h+=`<option value="${b.id}" ${Number(selected)===Number(b.id)?'selected':''}>${esc(label)}</option>`});return h}
function keyOf(r){return [r.sale_item_id||'D',r.product_id,r.product_variant_id||0].join(':')}
function exKey(r){return [r.product_id,r.product_variant_id||0].join(':')}

function addReturn(row){
    const key=keyOf(row), found=returnCart.find(x=>keyOf(x)===key);
    if(found){found.qty=Math.min(Number(found.max_qty||999999),Number(found.qty)+1)}else returnCart.push({...row,qty:Math.min(1,Number(row.max_qty||1)),disposition:'restock',product_batch_id:null});
    renderReturn();
}
function renderReturn(){
    const tb=$('returnRows'); $('returnCartCount').textContent=`${returnCart.length} item${returnCart.length===1?'':'s'}`;
    if(!returnCart.length){tb.innerHTML='<tr><td colspan="8" class="text-center muted py-6">Load an invoice or add a direct-return product.</td></tr>';calc();return}
    tb.innerHTML=returnCart.map((r,i)=>`<tr>
        <td class="text-center">${i+1}</td><td><b>${esc(r.name)}</b>${r.variant_name?`<div class="tiny">${esc(r.variant_name)}</div>`:''}<div class="tiny muted">${esc(r.sku||r.barcode||r.product_code||'')}</div></td>
        <td><select class="ctl" data-rbatch="${i}">${batchOptions(r.batches,r.product_batch_id)}</select></td>
        <td><select class="ctl" data-disp="${i}"><option value="restock" ${r.disposition==='restock'?'selected':''}>Restock</option><option value="damaged" ${r.disposition==='damaged'?'selected':''}>Damaged</option><option value="expired" ${r.disposition==='expired'?'selected':''}>Expired</option><option value="scrap" ${r.disposition==='scrap'?'selected':''}>Scrap</option><option value="quarantine" ${r.disposition==='quarantine'?'selected':''}>Quarantine</option></select></td>
        <td class="num"><b>${Number(r.price).toFixed(2)}</b>${r.original_unit_price&&Math.abs(Number(r.original_unit_price)-Number(r.price))>.001?`<div class="tiny muted">Sold ${Number(r.original_unit_price).toFixed(2)}</div>`:''}</td>
        <td><input class="ctl" data-rqty="${i}" type="number" min="0.001" step="0.001" max="${r.max_qty||999999}" value="${Number(r.qty).toFixed(3)}"></td>
        <td class="num font-bold">${Number(r.price*r.qty).toFixed(2)}</td><td><button class="btn btnd" data-rdel="${i}">×</button></td></tr>`).join('');
    tb.querySelectorAll('[data-rqty]').forEach(e=>e.oninput=()=>{const i=+e.dataset.rqty;let q=Math.max(.001,Number(e.value||0));q=Math.min(q,Number(returnCart[i].max_qty||999999));returnCart[i].qty=q;renderReturn()});
    tb.querySelectorAll('[data-disp]').forEach(e=>e.onchange=()=>{returnCart[+e.dataset.disp].disposition=e.value;calc()});
    tb.querySelectorAll('[data-rbatch]').forEach(e=>e.onchange=()=>{returnCart[+e.dataset.rbatch].product_batch_id=e.value?+e.value:null;calc()});
    tb.querySelectorAll('[data-rdel]').forEach(e=>e.onclick=()=>{returnCart.splice(+e.dataset.rdel,1);renderReturn()}); calc();
}
function addExchange(r, qty=1, price=null){
    const stock=Math.max(0,Number(r.stock||0));
    const q=Math.min(stock,Math.max(.001,Number(qty||1)));
    const p=Math.max(.01,Number(price??r.price??0));
    const k=exKey(r),f=exchangeCart.find(x=>exKey(x)===k);
    if(f){f.qty=Math.min(Number(f.stock),Number(f.qty)+q);f.price=p}else exchangeCart.push({...r,qty:q,price:p,product_batch_id:(r.batches&&r.batches.length)?Number(r.batches[0].id):null});
    $('exchangeResults').classList.add('hidden');$('exchangeSearch').value='';renderExchange();
}
function renderExchange(){const tb=$('exchangeRows');if(!exchangeCart.length){tb.innerHTML='<tr><td colspan="8" class="text-center muted py-5">Search and add products to exchange cart.</td></tr>';calc();return}
    tb.innerHTML=exchangeCart.map((r,i)=>`<tr><td class="text-center">${i+1}</td><td><b>${esc(r.name)}</b>${r.variant_name?`<div class="tiny">${esc(r.variant_name)}</div>`:''}<div class="tiny muted">${esc(r.sku||r.barcode||'')}</div></td><td><select class="ctl" data-ebatch="${i}">${batchOptions(r.batches,r.product_batch_id)}</select></td><td class="num">${Number(r.stock).toFixed(3)}</td><td><input class="ctl num" data-eprice="${i}" type="number" min="0.01" step="0.01" value="${Number(r.price).toFixed(2)}"></td><td><input class="ctl" data-eqty="${i}" type="number" min="0.001" step="0.001" max="${r.stock}" value="${Number(r.qty).toFixed(3)}"></td><td class="num font-bold">${Number(r.price*r.qty).toFixed(2)}</td><td><button class="btn btnd" data-edel="${i}">×</button></td></tr>`).join('');
    tb.querySelectorAll('[data-eqty]').forEach(e=>e.onchange=()=>{const i=+e.dataset.eqty;exchangeCart[i].qty=Math.min(Number(exchangeCart[i].stock),Math.max(.001,Number(e.value||0)));renderExchange()});
    tb.querySelectorAll('[data-eprice]').forEach(e=>e.onchange=()=>{const i=+e.dataset.eprice;exchangeCart[i].price=Math.max(.01,Number(e.value||0));renderExchange()});
    tb.querySelectorAll('[data-ebatch]').forEach(e=>e.onchange=()=>exchangeCart[+e.dataset.ebatch].product_batch_id=e.value?+e.value:null);
    tb.querySelectorAll('[data-edel]').forEach(e=>e.onclick=()=>{exchangeCart.splice(+e.dataset.edel,1);renderExchange()});calc();
}
function calc(){
    const ret=returnCart.reduce((a,r)=>a+Number(r.price)*Number(r.qty),0), ex=exchangeCart.reduce((a,r)=>a+Number(r.price)*Number(r.qty),0);
    const due=Math.min(ret,Number(sale?.due_amount||0));
    const goodsBase=Math.max(.01,Number(sale?.subtotal||0)-Number(sale?.discount||0)+Number(sale?.vat||0));
    const ratio=sale?Math.min(1,ret/goodsBase):0;
    const pointValue=sale?Math.min(Number(sale.point_discount_amount||0),Number(sale.point_discount_amount||0)*ratio):0;
    const credit=Math.max(0,ret-due-pointValue); const mode=$('mode').value; let dir='none',settle=0;
    if(mode==='refund'&&credit>0){dir='out';settle=credit}else if(mode==='adjustment'&&credit>0){dir='credit';settle=credit}else if(mode==='exchange'){const d=ex-credit;if(d>.009){dir='in';settle=d}else if(d<-.009){dir='out';settle=Math.abs(d)}}
    $('sumReturn').textContent=money(ret);$('sumDue').textContent=money(due);$('sumExchange').textContent=money(ex);$('sumPointValue').textContent=money(pointValue);$('sumCredit').textContent=money(credit);$('sumSettlement').textContent=money(settle);$('sumDirection').textContent=dir==='in'?'Customer Pays':dir==='out'?'Refund Customer':dir==='credit'?'Store Credit':'No Cash Settlement';
    return {ret,ex,due,pointValue,credit,dir,settle};
}

async function loadInvoice(invoiceNo=null){try{const n=(invoiceNo??$('invoiceNo').value).trim();if(!n)return flash('Enter invoice number.','err');$('invoiceNo').value=n;$('invoiceSuggestions').classList.add('hidden');const u=new URL(CFG.invoiceUrl,location.origin);u.searchParams.set('invoice_no',n);u.searchParams.set('warehouse_id',$('warehouse').value);const d=await api(u);sale=d.sale;customer=d.sale.customer;invoiceItems=d.items||[];returnCart=[];exchangeCart=[];
    sale.point_discount_amount=Number(d.sale.point_discount_amount||0);
    $('invoiceInfo').classList.remove('hidden');$('invoiceInfo').innerHTML=`<div class="ok"><b>${esc(sale.invoice_no)}</b> • ${esc(sale.sale_date||'')}<br>Customer: ${esc(customer?.name||'Walk-in')} ${customer?.phone?'• '+esc(customer.phone):''}<br>Total ${money(sale.total)} • Current Due ${money(sale.due_amount)}</div>`;
    renderInvoiceItems(); renderReturn(); renderExchange(); showCustomer(); flash('Invoice loaded.');
}catch(e){flash(e.message,'err')}}
async function searchInvoices(){
    const q=$('invoiceNo').value.trim(), box=$('invoiceSuggestions');invoiceSuggestIndex=-1;
    if(!q){box.classList.add('hidden');box.innerHTML='';return}
    try{const u=new URL(CFG.invoiceSearchUrl,location.origin);u.searchParams.set('q',q);const d=await api(u);const rows=d.items||[];box.classList.remove('hidden');box.innerHTML=rows.length?rows.map((r,i)=>`<div class="result invoice-suggest" data-invoice-index="${i}"><div><b>${esc(r.invoice_no)}</b><div class="tiny muted">${esc(r.sale_date||'')} • ${esc(r.customer_name||'Walk-in')}${r.customer_phone?' • '+esc(r.customer_phone):''}</div></div><div class="num"><b>${money(r.total)}</b><div class="tiny muted">Due ${money(r.due_amount)}</div></div></div>`).join(''):'<div class="p-3 muted">No matching invoice found.</div>';
        box.querySelectorAll('[data-invoice-index]').forEach(el=>el.onclick=()=>loadInvoice(rows[+el.dataset.invoiceIndex].invoice_no));
    }catch(e){box.classList.add('hidden')}
}
function moveInvoiceSuggestion(dir){const rows=[...document.querySelectorAll('#invoiceSuggestions [data-invoice-index]')];if(!rows.length)return false;invoiceSuggestIndex=Math.max(0,Math.min(rows.length-1,invoiceSuggestIndex+dir));rows.forEach((r,i)=>r.classList.toggle('selected',i===invoiceSuggestIndex));rows[invoiceSuggestIndex].scrollIntoView({block:'nearest'});return true}
function renderInvoiceItems(){const e=$('invoiceItems');e.classList.remove('hidden');const rows=invoiceItems.filter(x=>Number(x.available_qty)>0);e.innerHTML=rows.length?rows.map((r,i)=>`<div class="result"><div><b>${esc(r.name)}</b>${r.variant_name?` <span class="badge">${esc(r.variant_name)}</span>`:''}<div class="tiny muted">Available ${Number(r.available_qty).toFixed(3)} • Refund ${money(r.net_refund_unit)}</div></div><button class="btn btnp" data-iadd="${i}">+ Add</button></div>`).join(''):'<div class="p-3 muted">No returnable quantity remains on this invoice.</div>';
    e.querySelectorAll('[data-iadd]').forEach(btn=>btn.onclick=()=>{const r=rows[+btn.dataset.iadd];addReturn({sale_item_id:r.sale_item_id,product_id:r.product_id,product_variant_id:r.product_variant_id,name:r.name,variant_name:r.variant_name,sku:r.sku,barcode:r.barcode,product_code:r.product_code,price:Number(r.net_refund_unit),original_unit_price:Number(r.original_unit_price),max_qty:Number(r.available_qty),batches:r.batches||[]})});
}
async function productSearch(inputId,resultId,purpose){try{const q=$(inputId).value.trim(),box=$(resultId);if(!q){box.classList.add('hidden');box.innerHTML='';return}const u=new URL(CFG.productUrl,location.origin);u.searchParams.set('q',q);u.searchParams.set('warehouse_id',$('warehouse').value);u.searchParams.set('purpose',purpose);const d=await api(u);const rows=d.items||[];box.classList.remove('hidden');
    if(purpose==='exchange'){
        box.innerHTML=rows.length?rows.map((r,i)=>`<div class="suggest-row"><div><b>${esc(r.name)}</b>${r.variant_name?` <span class="badge">${esc(r.variant_name)}</span>`:''}<div class="tiny muted">${esc(r.sku||r.barcode||r.product_code||'')} • Stock ${Number(r.stock).toFixed(3)}</div></div><div><span class="field-label">Qty</span><input class="ctl" data-sqty="${i}" type="number" min="0.001" step="0.001" max="${r.stock}" value="1.000"></div><div><span class="field-label">Price</span><input class="ctl num" data-sprice="${i}" type="number" min="0.01" step="0.01" value="${Number(r.price).toFixed(2)}"></div><button class="btn btnp" data-add="${i}">+ Add</button></div>`).join(''):'<div class="p-3 muted">No products found.</div>';
        box.querySelectorAll('[data-add]').forEach(b=>b.onclick=()=>{const i=+b.dataset.add,r=rows[i],qty=Number(box.querySelector(`[data-sqty="${i}"]`).value||1),price=Number(box.querySelector(`[data-sprice="${i}"]`).value||r.price);if(qty<=0)return flash('Exchange quantity must be greater than zero.','err');if(qty>Number(r.stock))return flash(`Only ${Number(r.stock).toFixed(3)} stock is available.`,'err');if(price<=0)return flash('Exchange price must be greater than zero.','err');addExchange(r,qty,price)});
    } else {
        box.innerHTML=rows.length?rows.map((r,i)=>`<div class="result"><div><b>${esc(r.name)}</b>${r.variant_name?` <span class="badge">${esc(r.variant_name)}</span>`:''}<div class="tiny muted">${esc(r.sku||r.barcode||r.product_code||'')} • Stock ${Number(r.stock).toFixed(3)} • ${money(r.price)}</div></div><button class="btn btnp" data-add="${i}">+ Add</button></div>`).join(''):'<div class="p-3 muted">No products found.</div>';
        box.querySelectorAll('[data-add]').forEach(b=>b.onclick=()=>addReturn({...rows[+b.dataset.add],max_qty:999999}));
    }
}catch(e){flash(e.message,'err')}}
async function customerSearch(){try{const q=$('customerSearch').value.trim();if(!q)return;const u=new URL(CFG.customerUrl,location.origin);u.searchParams.set('q',q);const d=await api(u);const b=$('customerResults');b.classList.remove('hidden');b.innerHTML=(d.items||[]).length?(d.items||[]).map((r,i)=>`<div class="result"><div><b>${esc(r.name)}</b><div class="tiny muted">${esc(r.phone||r.email||'')} • Credit ${money(r.wallet_balance)}</div></div><button class="btn" data-c="${i}">Select</button></div>`).join(''):'<div class="p-3 muted">No customers found.</div>';b.querySelectorAll('[data-c]').forEach(x=>x.onclick=()=>{customer=d.items[+x.dataset.c];sale=null;returnCart=[];invoiceItems=[];$('invoiceInfo').classList.add('hidden');$('invoiceItems').classList.add('hidden');b.classList.add('hidden');showCustomer();renderReturn()})}catch(e){flash(e.message,'err')}}
function showCustomer(){const e=$('selectedCustomer');if(customer){e.classList.remove('hidden');e.innerHTML=`Selected customer: <b>${esc(customer.name)}</b>${customer.phone?' • '+esc(customer.phone):''}`}else e.classList.add('hidden')}
function resetForWarehouse(){returnCart=[];exchangeCart=[];invoiceItems=[];sale=null;$('invoiceInfo').classList.add('hidden');$('invoiceItems').classList.add('hidden');$('invoiceSuggestions').classList.add('hidden');$('exchangeResults').classList.add('hidden');renderReturn();renderExchange();flash('Warehouse changed. Reload invoice/product stock for this warehouse.')}

function accountOptions(selected=''){return '<option value="">Select account</option>'+CFG.accounts.map(a=>`<option value="${a.id}" ${String(selected)===String(a.id)?'selected':''}>${esc(a.name)}${a.account_no?' • '+esc(a.account_no):''}${a.method_name?' • '+esc(a.method_name):''}</option>`).join('')}
function addPaymentRow(amount=''){const tr=document.createElement('tr');tr.innerHTML=`<td><select class="ctl pay-account">${accountOptions()}</select></td><td><input class="ctl pay-amount" type="number" min="0.01" step="0.01" value="${amount}"></td><td><input class="ctl pay-ref" maxlength="120"></td><td><button class="btn btnd pay-del">×</button></td>`;tr.querySelector('.pay-del').onclick=()=>tr.remove();$('paymentRows').appendChild(tr)}
function openSettle(){const s=calc();if(!returnCart.length)return flash('Return cart is empty.','err');if(returnCart.some(r=>(r.batches||[]).length&&!r.product_batch_id))return flash('Select Batch / Lot for every batch-managed return item.','err');if(!$('reason').value.trim())return flash('Return reason is required.','err');if($('mode').value==='exchange'&&!exchangeCart.length)return flash('Add exchange products first.','err');if($('mode').value==='exchange'&&exchangeCart.some(r=>(r.batches||[]).length&&!r.product_batch_id))return flash('Select Batch / Lot for every batch-managed exchange item.','err');if(!sale&&!customer)return flash('Select a customer for direct return.','err');
    $('managerWrap').classList.toggle('hidden',!!sale);$('paymentWrap').classList.toggle('hidden',!['in','out'].includes(s.dir));$('paymentRows').innerHTML='';if(['in','out'].includes(s.dir))addPaymentRow(s.settle.toFixed(2));$('settleSummary').innerHTML=`Return ${money(s.ret)} • Due reduction ${money(s.due)} • Points value restored ${money(s.pointValue)} • Exchange ${money(s.ex)}<br><b>${s.dir==='in'?'Customer pays':s.dir==='out'?'Refund customer':s.dir==='credit'?'Store credit':'No cash settlement'}: ${money(s.settle)}</b>`;$('modalError').classList.add('hidden');$('settleModal').classList.add('show')}
function closeSettle(){$('settleModal').classList.remove('show')}
async function submitReturn(){const s=calc();const payments=[...document.querySelectorAll('#paymentRows tr')].map(tr=>({account_id:Number(tr.querySelector('.pay-account').value||0),amount:Number(tr.querySelector('.pay-amount').value||0),reference:tr.querySelector('.pay-ref').value.trim()})).filter(x=>x.account_id&&x.amount>0);
    const payload={mode:$('mode').value,sale_id:sale?.id||null,customer_id:customer?.id||sale?.customer_id||null,warehouse_id:Number($('warehouse').value),pos_register_id:CFG.openRegisterId||null,pos_register_session_id:CFG.openSessionId||null,reason:$('reason').value.trim(),note:$('note').value.trim(),manager_password:$('managerPassword').value,return_items:returnCart.map(r=>({sale_item_id:r.sale_item_id||null,product_id:r.product_id,product_variant_id:r.product_variant_id||null,product_batch_id:r.product_batch_id||null,disposition:r.disposition,qty:Number(r.qty)})),exchange_items:$('mode').value==='exchange'?exchangeCart.map(r=>({product_id:r.product_id,product_variant_id:r.product_variant_id||null,product_batch_id:r.product_batch_id||null,qty:Number(r.qty),unit_price:Number(r.price)})):[],refund_payments:payments};
    $('submitReturn').disabled=true;const er=$('modalError');er.classList.add('hidden');try{const d=await api(CFG.storeUrl,{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':CFG.csrf},body:JSON.stringify(payload)});closeSettle();flash(d.message||'Return saved.');if(d.print_url)window.open(d.print_url,'_blank');sale=null;customer=null;returnCart=[];exchangeCart=[];invoiceItems=[];$('invoiceNo').value='';$('reason').value='';$('note').value='';$('managerPassword').value='';$('invoiceInfo').classList.add('hidden');$('invoiceItems').classList.add('hidden');showCustomer();renderReturn();renderExchange()}catch(e){er.textContent=e.message;er.classList.remove('hidden')}finally{$('submitReturn').disabled=false}}

$('loadInvoice').onclick=()=>loadInvoice();
$('invoiceNo').addEventListener('input',()=>{clearTimeout(invoiceSearchTimer);invoiceSearchTimer=setTimeout(searchInvoices,220)});
$('invoiceNo').addEventListener('keydown',e=>{if(e.key==='ArrowDown'){e.preventDefault();moveInvoiceSuggestion(1);return}if(e.key==='ArrowUp'){e.preventDefault();moveInvoiceSuggestion(-1);return}if(e.key==='Enter'){e.preventDefault();const rows=[...document.querySelectorAll('#invoiceSuggestions [data-invoice-index]')];if(invoiceSuggestIndex>=0&&rows[invoiceSuggestIndex])rows[invoiceSuggestIndex].click();else loadInvoice()}});
$('directSearchBtn').onclick=()=>productSearch('directSearch','directResults','return');$('directSearch').addEventListener('keydown',e=>{if(e.key==='Enter')productSearch('directSearch','directResults','return')});
$('exchangeSearchBtn').onclick=()=>productSearch('exchangeSearch','exchangeResults','exchange');
$('exchangeSearch').addEventListener('input',()=>{clearTimeout(exchangeSearchTimer);exchangeSearchTimer=setTimeout(()=>productSearch('exchangeSearch','exchangeResults','exchange'),220)});
$('exchangeSearch').addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();productSearch('exchangeSearch','exchangeResults','exchange')}});
$('customerSearchBtn').onclick=customerSearch;$('customerSearch').addEventListener('keydown',e=>{if(e.key==='Enter')customerSearch()});
$('mode').onchange=()=>{$('exchangeSection').classList.toggle('hidden',$('mode').value!=='exchange');if($('mode').value!=='exchange')exchangeCart=[];renderExchange();calc()};$('warehouse').onchange=resetForWarehouse;$('openSettle').onclick=openSettle;$('closeSettle').onclick=closeSettle;$('cancelSettle').onclick=closeSettle;$('addPayment').onclick=()=>addPaymentRow('');$('submitReturn').onclick=submitReturn;$('settleModal').onclick=e=>{if(e.target===$('settleModal'))closeSettle()};
document.addEventListener('click',e=>{if(!e.target.closest('#invoiceNo')&&!e.target.closest('#invoiceSuggestions'))$('invoiceSuggestions').classList.add('hidden');if(!e.target.closest('#exchangeSearch')&&!e.target.closest('#exchangeResults'))$('exchangeResults').classList.add('hidden')});
renderReturn();renderExchange();calc();
</script>
</body>
</html>
