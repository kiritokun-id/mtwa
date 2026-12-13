document.documentElement.dataset.theme=localStorage.getItem('th2')||'light';
function tg(){var d=document.documentElement,t=d.dataset.theme==='dark'?'light':'dark';d.dataset.theme=t;localStorage.setItem('th2',t)}
document.addEventListener('DOMContentLoaded',()=>{document.querySelectorAll('main table').forEach(t=>{t.classList.add('rt');const r0=t.querySelector('tr');if(!r0)return;const hs=[...r0.children].map(x=>x.textContent.trim());if(!r0.closest('thead'))r0.classList.add('hr0');
t.querySelectorAll('tbody tr:not(.hr0)').forEach(r=>[...r.children].forEach((c,i)=>{if(hs[i])c.dataset.label=hs[i]}))})});
