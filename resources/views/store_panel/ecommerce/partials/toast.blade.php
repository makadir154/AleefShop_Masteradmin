<div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>
<script>
function ecomToast(msg,type='success'){const c=document.getElementById('toastContainer');const t=document.createElement('div');t.className='px-4 py-3 border-2 text-sm bg-white shadow '+(type==='error'?'border-red-200 text-red-700':'border-green-200 text-green-700');t.innerHTML=`<div class="flex items-center justify-between gap-3"><div>${msg}</div><button type="button">✕</button></div>`;t.querySelector('button').onclick=()=>t.remove();c.appendChild(t);setTimeout(()=>t.remove(),2600);}
function csrf(){return document.querySelector('meta[name="csrf-token"]').content;}
async function ecomPost(url,data={},method='POST'){const body=new URLSearchParams();Object.keys(data).forEach(k=>body.append(k,data[k]??''));if(method!=='POST')body.append('_method',method);const res=await fetch(url,{method:'POST',headers:{'X-CSRF-TOKEN':csrf(),'Accept':'application/json','Content-Type':'application/x-www-form-urlencoded'},body});const json=await res.json().catch(()=>({message:'Request failed'}));if(!res.ok)throw json;return json;}
</script>
