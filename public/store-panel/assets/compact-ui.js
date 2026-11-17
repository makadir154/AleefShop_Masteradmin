(function(){
  'use strict';
  class SearchableSelect{
    constructor(select){
      if(!select || select.dataset.enhanced || select.multiple || select.dataset.noSearch!==undefined) return;
      if(select.dataset.searchable===undefined && !select.classList.contains('searchable') && select.options.length < 7) return;
      select.dataset.enhanced='1'; this.select=select; this.active=0;
      this.wrap=document.createElement('div'); this.wrap.className='search-select';
      this.input=document.createElement('input'); this.input.type='text'; this.input.className='search-select-input'; this.input.autocomplete='off';
      this.input.placeholder=select.dataset.placeholder || select.options[0]?.text || 'Search';
      this.toggle=document.createElement('button'); this.toggle.type='button'; this.toggle.className='search-select-toggle'; this.toggle.setAttribute('aria-label','Open options'); this.toggle.textContent='▾';
      this.menu=document.createElement('div'); this.menu.className='search-select-menu';
      select.parentNode.insertBefore(this.wrap,select); this.wrap.append(select,this.input,this.toggle); document.body.appendChild(this.menu);
      this.sync(); this.bind();
    }
    sync(){const o=this.select.selectedOptions[0]; this.input.value=o&&o.value?o.text:'';}
    render(query=''){
      const term=String(query).trim().toLowerCase(); this.menu.innerHTML=''; this.active=0;
      const opts=[...this.select.options].filter(o=>o.value&&!o.disabled&&!o.hidden&&o.text.toLowerCase().includes(term));
      opts.forEach((o,i)=>{const row=document.createElement('div'); row.className='search-select-option'+(i===0?' active':''); row.textContent=o.text; row.dataset.value=o.value; row.addEventListener('mousedown',e=>{e.preventDefault();this.choose(o.value)}); this.menu.appendChild(row)});
      if(!opts.length)this.menu.innerHTML='<div class="search-select-empty">No matching option</div>';
      if(this.menu.classList.contains('is-open'))this.position();
    }
    open(q=''){this.menu.classList.add('is-open');this.render(q);this.position();}
    close(){this.menu.classList.remove('is-open')}
    position(){const r=this.input.getBoundingClientRect(),edge=5,vh=window.innerHeight||600,vw=window.innerWidth||1000,w=Math.min(Math.max(r.width,220),vw-edge*2),below=vh-r.bottom-8,above=r.top-8,up=below<160&&above>below,h=Math.max(90,Math.min(250,up?above:below));this.menu.style.left=Math.min(Math.max(edge,r.left),vw-w-edge)+'px';this.menu.style.width=w+'px';this.menu.style.maxHeight=h+'px';this.menu.style.top=(up?Math.max(edge,r.top-Math.min(h,this.menu.scrollHeight)-2):r.bottom+2)+'px';}
    choose(v){this.select.value=v;this.sync();this.close();this.select.dispatchEvent(new Event('change',{bubbles:true}))}
    move(step){const rows=[...this.menu.querySelectorAll('.search-select-option')];if(!rows.length)return;this.active=(this.active+step+rows.length)%rows.length;rows.forEach((r,i)=>r.classList.toggle('active',i===this.active));rows[this.active].scrollIntoView({block:'nearest'})}
    bind(){this.input.addEventListener('focus',()=>{this.input.select();this.open('')});this.input.addEventListener('input',()=>this.open(this.input.value));this.input.addEventListener('keydown',e=>{if(e.key==='ArrowDown'){e.preventDefault();this.move(1)}else if(e.key==='ArrowUp'){e.preventDefault();this.move(-1)}else if(e.key==='Enter'){e.preventDefault();const rows=[...this.menu.querySelectorAll('.search-select-option')];if(rows[this.active])this.choose(rows[this.active].dataset.value)}else if(e.key==='Escape')this.close()});this.toggle.addEventListener('click',e=>{e.preventDefault();e.stopPropagation();if(this.menu.classList.contains('is-open'))this.close();else{this.input.focus();this.input.select();this.open('')}});document.addEventListener('mousedown',e=>{if(!this.wrap.contains(e.target)&&!this.menu.contains(e.target))this.close()});window.addEventListener('resize',()=>this.position());window.addEventListener('scroll',()=>this.position(),true);this.select.addEventListener('sync',()=>{this.sync();this.render('')});this.select.addEventListener('change',()=>{this.sync();this.render('')})}
  }
  function enhance(root=document){root.querySelectorAll('select:not([data-enhanced])').forEach(s=>new SearchableSelect(s))}
  window.enhanceSelects=enhance;
  function removeSearchDecorations(root=document){
    root.querySelectorAll('input[type="search"],input[placeholder*="Search" i]').forEach(input=>{
      input.style.backgroundImage='none'; input.style.paddingLeft='7px'; input.style.textIndent='0';
      const box=input.closest('.relative,.search-wrap,.input-group')||input.parentElement;
      if(!box)return;
      box.querySelectorAll('[data-lucide="search"],.search-icon,.fa-search,.bi-search').forEach(icon=>{
        if(icon!==input && !icon.closest('button')) icon.remove();
      });
    });
  }
  function bindNestedReports(root=document){root.querySelectorAll('[data-report-subtoggle]').forEach(btn=>{if(btn.dataset.bound)return;btn.dataset.bound='1';btn.addEventListener('click',()=>btn.closest('.sidebar-report-subgroup')?.classList.toggle('open'))})}
  function start(){enhance();bindNestedReports();removeSearchDecorations();const mo=new MutationObserver(ms=>ms.forEach(m=>m.addedNodes.forEach(n=>{if(n.nodeType===1){if(n.matches?.('select'))new SearchableSelect(n);if(n.matches?.('option')&&n.parentElement?.matches('select'))new SearchableSelect(n.parentElement);enhance(n);bindNestedReports(n);removeSearchDecorations(n)}})));mo.observe(document.body,{childList:true,subtree:true});}
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();


/* Store Panel V5: add SL as first column to operational tables that do not already provide it. */
(function(){
  function normalize(t){return (t||'').replace(/\s+/g,' ').trim().toLowerCase();}
  function applySerial(table){
    if(!table || table.dataset.noSl==='1' || table.closest('[data-no-auto-sl="1"]')) return;
    const headRow=table.tHead?.rows?.[0]; if(!headRow) return;
    const serialLabels=['sl','s/l','serial','serial no','serial no.'];
    const already=Array.from(headRow.cells||[]).some(cell =>
      serialLabels.includes(normalize(cell.textContent)) || cell.classList.contains('sp-auto-sl')
    );
    if(already) return;
    const th=document.createElement('th'); th.textContent='SL'; th.className='sp-auto-sl'; headRow.insertBefore(th,headRow.firstChild);
    Array.from(table.tBodies||[]).forEach(tb=>{
      let n=0; Array.from(tb.rows).forEach(row=>{
        if(row.hidden) return;
        const isEmpty=row.cells.length===1 && Number(row.cells[0].colSpan)>1;
        if(isEmpty){ row.cells[0].colSpan=Math.max(Number(row.cells[0].colSpan)||1, headRow.cells.length); return; }
        n++;
        let cell=row.cells[0];
        if(!cell || !cell.classList.contains('sp-auto-sl')){ cell=row.insertCell(0); cell.className='sp-auto-sl'; }
        cell.textContent=String(n);
      });
    });
  }
  function scan(root=document){ root.querySelectorAll?.('table').forEach(applySerial); }
  document.addEventListener('DOMContentLoaded',()=>{ scan(); const mo=new MutationObserver(ms=>{ms.forEach(m=>m.addedNodes.forEach(n=>{if(n.nodeType===1){if(n.matches?.('table'))applySerial(n);scan(n); const t=n.closest?.('table');if(t)applySerial(t);}}));}); mo.observe(document.body,{subtree:true,childList:true}); });
})();
