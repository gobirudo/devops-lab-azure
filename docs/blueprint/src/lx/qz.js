/* ===== qz.js: mapa grande no topo de cada Parte, quiz no fim, status de quiz e desafios na Home =====
   Dados: window.LXM (mapas.py), window.LXQ (quiz.py, ja embaralhado no build), window.LXL ('pt'/'en')
   Progresso do quiz: localStorage bp13.quiz = {parte:{pergunta:opcao escolhida}} */
(function(){
const EN=window.LXL==='en',M=window.LXM||{},Q=window.LXQ||{},LQ='bp13.quiz';
const T=EN?{map:'Map of this Part',qz:'Quiz',of:' of ',redo:'Redo',ok:'✓ Right. ',no:'✗ Not quite. ',all:'all right!',
  hq:'Quiz',hqs:' right answers',hqp:'weakest: ',hd:'Challenges',hds:' solved',hdp:'next: ',none:'not started',part:'Part '}
 :{map:'O mapa desta Parte',qz:'Quiz',of:' de ',redo:'Refazer',ok:'✓ Certo. ',no:'✗ Não. ',all:'tudo certo!',
  hq:'Quiz',hqs:' certas',hqp:'pior: ',hd:'Desafios',hds:' resolvidos',hdp:'próximo: ',none:'não começou',part:'Parte '};
const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
let st={};try{st=JSON.parse(localStorage.getItem(LQ)||'{}')}catch(e){}
const save=()=>{try{localStorage.setItem(LQ,JSON.stringify(st))}catch(e){}};
const L='ABCD';

/* 1) mapa grande depois do paragrafo de abertura */
document.querySelectorAll('.parte').forEach(p=>{
  const m=M[p.id];if(!m)return;
  const d=document.createElement('div');d.className='pmap';
  d.innerHTML='<span class="pml">'+T.map+'</span><div class="pmn">'+m.map((x,i)=>(i?'<b aria-hidden="true">→</b>':'')+'<i'+(x.endsWith('*')?' class="on"':'')+'>'+esc(x.replace(/\*$/,''))+'</i>').join('')+'</div>';
  const lead=p.querySelector(':scope>.lead');
  lead?lead.after(d):p.querySelector(':scope>h2').after(d);
});

/* 2) quiz no fim de cada Parte */
function conta(pid){const qs=Q[pid]||[],a=st[pid]||{};let r=0,n=0;qs.forEach((q,i)=>{if(a[i]!=null){n++;if(+a[i]===q.c)r++}});return {r,n,t:qs.length}}
function pinta(box){
  const pid=box.dataset.p,qs=Q[pid],a=st[pid]||{};
  box.querySelectorAll('.qzq').forEach((el,i)=>{
    const q=qs[i],e=a[i];
    el.querySelectorAll('button').forEach((b,k)=>{b.classList.toggle('ok',e!=null&&k===q.c);b.classList.toggle('no',e!=null&&k===+e&&k!==q.c);b.disabled=e!=null});
    el.querySelector('.qzw').innerHTML=e==null?'':'<b>'+(+e===q.c?T.ok:T.no)+'</b>'+esc(q.w);
  });
  const c=conta(pid);
  box.querySelector('.qzs').textContent=c.n?(c.r+T.of+c.t+(c.n===c.t&&c.r===c.t?' · '+T.all:'')):('0'+T.of+c.t);
}
Object.keys(Q).forEach(pid=>{
  const p=document.getElementById(pid);if(!p)return;
  const alvo=p.querySelector('.etapa[id$="-r"]')||[...p.querySelectorAll('.etapa')].pop();if(!alvo)return;
  const box=document.createElement('div');box.className='qz';box.dataset.p=pid;
  box.innerHTML='<div class="qzh"><span>🎯 '+T.qz+' · '+esc(p.dataset.n)+'</span><span class="qzs"></span><button class="bt qzr">'+T.redo+'</button></div>'+
    Q[pid].map((q,i)=>'<div class="qzq"><p class="qzt">'+(i+1)+'. '+esc(q.q)+'</p><div class="qzo">'+q.o.map((o,k)=>'<button data-k="'+k+'"><span>'+L[k]+'</span>'+esc(o)+'</button>').join('')+'</div><p class="qzw" aria-live="polite"></p></div>').join('');
  const pau=alvo.querySelector(':scope>.pau');pau?pau.before(box):alvo.append(box);
  box.addEventListener('click',ev=>{
    const b=ev.target.closest('button');if(!b)return;
    if(b.classList.contains('qzr')){delete st[pid];save();pinta(box);window.LXPH&&window.LXPH();return}
    const qq=b.closest('.qzq'),i=[...box.querySelectorAll('.qzq')].indexOf(qq);
    (st[pid]=st[pid]||{})[i]=+b.dataset.k;save();pinta(box);window.LXPH&&window.LXPH();
  });
  pinta(box);
});

/* 3) para a Home: chip por Parte e os dois cartoes de status */
window.LXQS=pid=>{const c=conta(pid);return c.n?(T.hq.toLowerCase()+' '+c.r+'/'+c.t):''};
window.LXHS=()=>{
  let r=0,t=0,n=0,pior=null;
  Object.keys(Q).forEach(pid=>{const c=conta(pid);r+=c.r;t+=c.t;n+=c.n;if(c.n&&(!pior||c.r/c.t<pior.v))pior={pid,v:c.r/c.t}});
  let done=[];try{done=JSON.parse(localStorage.getItem('bp13.done')||'[]')}catch(e){}
  const ds=[...document.querySelectorAll('#pd .etapa')],dk=ds.filter(e=>done.includes(e.id)).length,prox=ds.find(e=>!done.includes(e.id));
  const pp=pior&&document.getElementById(pior.pid);
  return '<div><div class="v">'+r+'<small> / '+t+'</small></div><p>'+T.hq+T.hqs+(pp&&pior.v<1?' · '+T.hqp+esc(pp.dataset.n):n?'':' · '+T.none)+'</p></div>'+
    (ds.length?'<div><div class="v">'+dk+'<small> / '+ds.length+'</small></div><p>'+T.hd+T.hds+(prox?' · '+T.hdp+'<a href="#'+prox.id+'">'+esc(prox.querySelector('h3').textContent.split('·')[0].trim())+'</a>':'')+'</p></div>':'');
};
})();
