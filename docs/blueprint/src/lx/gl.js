/* ===== gl.js: glossario com balao + caixas "explica como se eu tivesse 10 anos" =====
   Dados: window.LXG (glossario.py) e window.LXK (crianca.py), ja na lingua da pagina.
   Roda antes do script principal, entao tudo que entra aqui vai junto para dentro da etapa. */
(function(){
const EN=window.LXL==='en',G=window.LXG||[],K=window.LXK||{};
const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

/* 1) caixa da crianca no topo da etapa (recolhida) */
Object.keys(K).forEach(id=>{
  const e=document.getElementById(id);if(!e)return;
  const h=e.querySelector(':scope>h3');if(!h)return;
  h.insertAdjacentHTML('afterend','<details class="kid"><summary>🧒 '+(EN?'Explain it like I am 10':'Explica como se eu tivesse 10 anos')+'</summary><p>'+esc(K[id])+'</p></details>');
});

/* 2) glossario: 1a vez de cada termo em cada etapa ganha sublinhado e balao */
if(!G.length)return;
const L='A-Za-zÀ-ÿ0-9';
const map=new Map();const pat=[];
G.forEach((t,i)=>t.w.forEach(w=>{const k=t.cs?w:w.toLowerCase();if(!map.has(k)){map.set(k,i);pat.push({w,cs:t.cs})}}));
pat.sort((a,b)=>b.w.length-a.w.length);
const rx=s=>s.replace(/[.*+?^${}()|[\]\\]/g,'\\$&').replace(/ /g,'\\s+');
/* (?!\s+assignment): "role assignment" do Azure nao e role do Ansible */
const reCS=new RegExp('(?<!['+L+'_-])('+pat.filter(p=>p.cs).map(p=>rx(p.w)).join('|')+')(?!['+L+'_-])','g');
const reCI=new RegExp('(?<!['+L+'_-])('+pat.filter(p=>!p.cs).map(p=>rx(p.w)).join('|')+')(?!['+L+'_-])(?!\\s+assignment)','gi');
const SKIP='svg,pre,code,a,h2,h3,h4,button,summary,.pmap,.qz,.kid,.gl,.lab,.mq,table.stack th';
function wrapIn(root){
  const used=new Set(),pr=root.closest('.parte'),pid=pr&&pr.id;
  G.forEach((t,i)=>{if(t.so&&!t.so.includes(pid))used.add(i)});
  const tw=document.createTreeWalker(root,NodeFilter.SHOW_TEXT,{acceptNode:n=>!n.nodeValue.trim()||n.parentElement.closest(SKIP)?NodeFilter.FILTER_REJECT:NodeFilter.FILTER_ACCEPT});
  const nodes=[];while(tw.nextNode())nodes.push(tw.currentNode);
  nodes.forEach(n=>{
    const s=n.nodeValue;const hits=[];
    for(const re of [reCS,reCI]){re.lastIndex=0;let m;while((m=re.exec(s))){
      const w=m[1],k=re===reCS?w:w.toLowerCase().replace(/\s+/g,' ');const i=map.get(k);
      if(i==null||used.has(i))continue;
      if(hits.some(h=>m.index<h.e&&m.index+w.length>h.s))continue;
      used.add(i);hits.push({s:m.index,e:m.index+w.length,i})}}
    if(!hits.length)return;
    hits.sort((a,b)=>a.s-b.s);
    const f=document.createDocumentFragment();let p=0;
    hits.forEach(h=>{f.append(s.slice(p,h.s));const a=document.createElement('span');a.className='gl';a.tabIndex=0;a.dataset.gi=h.i;a.textContent=s.slice(h.s,h.e);f.append(a);p=h.e});
    f.append(s.slice(p));n.replaceWith(f);
  });
}
document.querySelectorAll('.etapa').forEach(wrapIn);
document.querySelectorAll('.parte:not(.guia)>.lead').forEach(wrapIn);

/* 3) o balao: um so, flutuante; mouse, foco do teclado ou toque */
const bl=document.createElement('div');bl.id='glb';bl.setAttribute('role','tooltip');document.body.append(bl);
let cur=null;
function show(el){
  const t=G[+el.dataset.gi];if(!t)return;cur=el;
  bl.innerHTML='<b>'+esc(t.w[0])+'</b>'+esc(t.d)+'<a href="#'+t.id+'">'+(EN?'Glossary →':'Glossário →')+'</a>';
  bl.classList.add('on');
  const r=el.getBoundingClientRect(),w=Math.min(320,innerWidth-16);bl.style.width=w+'px';
  let x=Math.max(8,Math.min(r.left,innerWidth-w-8));let y=r.bottom+8;
  bl.style.left=x+'px';bl.style.top=y+'px';
  const bh=bl.offsetHeight;if(y+bh>innerHeight-8)bl.style.top=Math.max(8,r.top-bh-8)+'px';
}
function hide(){bl.classList.remove('on');cur=null}
let tm=null;
document.addEventListener('mouseover',ev=>{const g=ev.target.closest('.gl');if(g){clearTimeout(tm);show(g)}else if(cur&&!ev.target.closest('#glb')){clearTimeout(tm);tm=setTimeout(hide,250)}});
document.addEventListener('focusin',ev=>{const g=ev.target.closest('.gl');g?show(g):(!ev.target.closest('#glb')&&hide())});
document.addEventListener('click',ev=>{const g=ev.target.closest('.gl');if(g){ev.preventDefault();cur===g&&bl.classList.contains('on')?hide():show(g)}else if(!ev.target.closest('#glb'))hide()});
document.addEventListener('keydown',ev=>{if(ev.key==='Escape')hide()});
addEventListener('scroll',()=>{if(cur)hide()},{passive:true});
})();
