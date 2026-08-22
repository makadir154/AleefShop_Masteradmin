<footer class="sp-global-footer" aria-label="Developer information" style="min-height:34px;border-top:1px solid #d7e1e3;background:#fff;display:flex;align-items:center;justify-content:center;gap:7px;flex-wrap:wrap;padding:7px 12px;color:#52606d;font-size:12px;font-family:Inter,Arial,sans-serif">
    <span>Design &amp; Develop By</span>
    <a href="https://vsoftit.com" target="_blank" rel="noopener">Vsoftit</a>
    <span>·</span><span>Mobile:</span><a href="tel:01708911990">01708911990</a>
    <span>·</span><span>Website:</span><a href="https://vsoftit.com" target="_blank" rel="noopener">https://vsoftit.com</a>
</footer>
<script>
(function(){
    if(window.__spUniversalSerialColumn) return;
    window.__spUniversalSerialColumn = true;
    function run(){
        document.querySelectorAll('table').forEach(function(table){
            if(table.dataset.noSl === '1') return;
            var hr = table.tHead && table.tHead.rows && table.tHead.rows[0];
            if(!hr || !hr.cells.length) return;
            var first = (hr.cells[0].textContent || '').trim().toLowerCase();
            if(['sl','s/l','serial','serial no','serial no.'].indexOf(first) >= 0) return;
            var th=document.createElement('th'); th.textContent='SL'; th.className='sp-auto-sl'; hr.insertBefore(th,hr.firstChild);
            Array.from(table.tBodies || []).forEach(function(tb){
                var n=0;
                Array.from(tb.rows).forEach(function(row){
                    if(row.cells.length===1 && Number(row.cells[0].colSpan)>1){ row.cells[0].colSpan=hr.cells.length; return; }
                    n++; var td=row.insertCell(0); td.className='sp-auto-sl'; td.textContent=n;
                });
            });
        });
    }
    if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',run); else run();
})();
</script>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/layouts/partials/footer.blade.php ENDPATH**/ ?>