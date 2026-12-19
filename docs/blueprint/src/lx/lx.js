/* ===== Entender: botao em cada bloco de comando + gaveta lateral + guias =====
   Roda ANTES do script principal (que monta Partes/Etapas e o botao Copiar). */
{
const D=window.LXD,T=window.LXT;
const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const GN={L:'Linux',A:'Ansible',D:'Docker',G:'Git'},GID={L:'g-linux',A:'g-ansible',D:'g-docker',G:'g-git'},GC={L:'',A:'ans',D:'dok',G:'gitc'};
/* id de cada cartao */
const ID={};const used=new Set();
for(const k in D){let s='lx-'+k.replace(/^op:/,'op-').replace(/[^a-zA-Z0-9]+/g,'-').replace(/-+$/,'').toLowerCase();if(s==='lx-op')s='lx-op-x';let x=s,i=2;while(used.has(x))x=s+(i++);used.add(x);ID[k]=x}
const nm=k=>D[k].n||k.replace(/^(y|m|c|d):/,'');
const SKIP=new Set(['sudo','do','then','done','else','fi','time','while','if','{','}','(',')','[',']']);

/* ---------- quebra uma linha de shell em segmentos (respeita aspas) ---------- */
function split(line){
  const segs=[],ops=new Set();let cur='',q=null;
  for(let i=0;i<line.length;i++){
    const c=line[i],n=line[i+1];
    if(q){cur+=c;if(c===q)q=null;continue}
    if(c==="'"||c==='"'){q=c;cur+=c;continue}
    if(c==='#'&&(i===0||/\s/.test(line[i-1])))break;
    if(c==='$'&&n==='('){let d=1,j=i+2;for(;j<line.length&&d;j++){if(line[j]==='(')d++;else if(line[j]===')')d--}
      ops.add('op:$(');segs.push(...split(line.slice(i+2,j-1)).segs);cur+=' ';i=j-1;continue}
    if(c==='&'&&n==='&'){ops.add('op:&&');segs.push(cur);cur='';i++;continue}
    if(c==='|'&&n==='|'){ops.add('op:||');segs.push(cur);cur='';i++;continue}
    if(c==='|'){ops.add('op:|');segs.push(cur);cur='';continue}
    if(c===';'){ops.add('op:;');segs.push(cur);cur='';continue}
    if(c==='2'&&n==='>'&&/\s/.test(line[i-1]||' ')){ops.add('op:2>');const m=line.slice(i).match(/^2>(&1|\S*)/);i+=m[0].length-1;continue}
    if(c==='<'&&n==='<'){ops.add('op:heredoc');const m=line.slice(i).match(/^<<-?\s*'?"?\w+'?"?/);i+=m?m[0].length-1:1;continue}
    if(c==='>'){if(n==='>'){ops.add('op:>>');i++}else ops.add('op:>');const m=line.slice(i+1).match(/^\s*\S+/);if(m)i+=m[0].length;continue}
    cur+=c;
  }
  segs.push(cur);
  return{segs:segs.map(s=>s.trim()).filter(Boolean),ops};
}
function toks(s){const r=[];let cur='',q=null;for(const c of s){if(q){cur+=c;if(c===q)q=null}else if(c==="'"||c==='"'){q=c;cur+=c}else if(/\s/.test(c)){if(cur)r.push(cur);cur=''}else cur+=c}if(cur)r.push(cur);return r}
const unq=t=>t.replace(/^(['"])(.*)\1$/,'$2');

/* ---------- explica um segmento: devolve itens {k, flags[], rem} ---------- */
function seg(s,ops,out,rem){
  let w=toks(s);
  while(w.length){
    const a=w[0].replace(/^\(/,'');
    if(a==='sudo'){ops.add('sudo');w.shift();while(w[0]&&w[0].startsWith('-')){if(w[0]==='-u')w.shift();w.shift()}continue}
    if(D[a]&&/=/.test(a)){out.push({k:a,fl:[],rem});w.shift();continue}
    if(/^[A-Za-z_][A-Za-z0-9_]*=/.test(a)){ops.add('op:var');w.shift();continue}
    if(SKIP.has(a)){w.shift();continue}
    w[0]=a;break;
  }
  if(!w.length)return;
  if(w[0]==='for'){out.push({k:'for',fl:[],rem});return}
  if(w[0]==='git'&&w[1]==='-C'){out.push({k:'git -C',fl:[],rem});w.splice(1,2)}
  let k=null,n=0;
  for(let i=3;i>=1;i--){const t=w.slice(0,i).join(' ');if(D[t]){k=t;n=i;break}}
  if(!k)return;
  const e=D[k],base=D[w[0]]||e,fl=[];let mi=null;
  const look=f=>(e.f&&e.f[f])||(base.f&&base.f[f]);
  for(let i=n;i<w.length;i++){
    const t=unq(w[i]);
    if(t.startsWith('-')&&t.length>1){
      const f=t.split('=')[0];let m=look(f)||look(t);
      if(!m&&/^-\w+$/.test(f)&&f.length>2&&!look(f)){const ls=[...f.slice(1)].map(c=>look('-'+c));if(ls.every(Boolean)){[...f.slice(1)].forEach(c=>fl.push(['-'+c,look('-'+c)]));continue}}
      if(!m&&/^-\w\d/.test(f))m=look(f.slice(0,2));
      if(!m&&/^-\d+$/.test(f))m=look('-5')?('as '+f.slice(1)+' linhas / itens'):null;
      if(m)fl.push([t.length>24?f:t,m]);
      if(f==='-m'&&k==='ansible'){const mod=(w[i+1]||'').split('.').pop();if(D['m:'+mod])mi={k:'m:'+mod,fl:[],rem}}
    }else if(look(t)&&i===n)fl.push([t,look(t)]);
    else if(look(t)&&!/^[\/~.]/.test(t)&&t.length<16&&!fl.some(x=>x[0]===t))fl.push([t,look(t)]);
    if(/[*]/.test(t))ops.add('op:*');
    if(/^~/.test(t))ops.add('op:~');
  }
  out.push({k,fl,rem});if(mi)out.push(mi);
  if(k==='ssh'){const q=w.slice(n).find(t=>/^["'].*\s.*["']$/.test(t));if(q){const r=split(unq(q));r.ops.forEach(o=>ops.add(o));r.segs.forEach(x=>seg(x,ops,out,true))}}
}

/* ---------- YAML / compose / Dockerfile ---------- */
function yamlKeys(lines,mode){
  const out=[],seen=new Set();
  lines.forEach(l=>{
    let k=null;
    if(mode==='d'){const m=l.match(/^([A-Z]+)\s/);if(m&&D['d:'+m[1]])k='d:'+m[1]}
    else{const m=l.match(/^\s*(?:-\s+)?([A-Za-z_][\w.]*):(\s|$)/);if(!m)return;const key=m[1];
      if(mode==='c'&&D['c:'+key])k='c:'+key;
      else if(mode==='y'){const s=key.split('.').pop();
        if(/\./.test(key)&&D['m:'+s])k='m:'+s;
        else if(D['y:'+key])k='y:'+key;
        else if(key==='group')k='y:owner';
        else if(D['m:'+s]&&/^\s*[a-z_]+:\s*$/.test(l)&&/^(apt|copy|file|service|systemd|shell|command|debug|cron|stat|user|hostname|unarchive|blockinfile)$/.test(s))k='m:'+s}}
    if(k&&!seen.has(k)){seen.add(k);out.push({k,fl:[],line:l.trim()})}
    if(mode==='y'&&/\{\{/.test(l)&&!seen.has('y:vars')){seen.add('y:vars');out.push({k:'y:vars',fl:[],line:l.trim()})}
  });
  return out;
}
function confKeys(lines,md){
  const out=[],seen=new Set();const push=(k,l)=>{if(D[k]&&!seen.has(k)){seen.add(k);out.push({k,fl:[],line:l.trim()})}};
  lines.forEach(l=>{if(/^\s*[#;]/.test(l)||!l.trim())return;
    if(md==='k'){const m=l.match(/^\s*([\w]+)\s*=/);if(/^\[defaults\]/.test(l))push('k:[defaults]',l);else if(m)push('k:'+m[1],l)}
    else if(md==='i'){if(/^\[/.test(l))push('i:[grupo]',l);(l.match(/\b(ansible_\w+)=/g)||[]).forEach(x=>push('i:'+x.slice(0,-1),l))}
    else{if(/^\s*vault_\w+:/.test(l))push('y:vault',l);else if(/^\w+:/.test(l))push('y:groupvars',l);if(/\{\{/.test(l))push('y:vars',l)}});
  return out;
}
function modeOf(txt){
  if(/^\[defaults\]/m.test(txt))return'k';
  if(/^\[[\w:]+\]\s*$/m.test(txt)&&/ansible_host=|:children\]/.test(txt))return'i';
  if(/^services:/m.test(txt))return'c';
  if(/^FROM\s/m.test(txt))return'd';
  if(/^\s*-?\s*(hosts|tasks|become|roles|notify|ansible\.builtin\.\w+|loop|when):/m.test(txt))return'y';
  const real=txt.split('\n').filter(l=>l.trim()&&!/^\s*#/.test(l));
  if(real.length&&real.every(l=>/^\s*(-\s|[\w]+:|[\w-]+\s*:)/.test(l))&&real.some(l=>/^\w+:\s*\S/.test(l)))return'v';
  return null;
}

/* ---------- analisa um bloco inteiro ---------- */
function analyze(txt){
  const L=txt.replace(/\n$/,'').split('\n');
  const md=modeOf(txt);
  if(md&&!/^\s*(cat|tee|sudo)\b.*<</m.test(txt))return{yaml:/[kiv]/.test(md)?confKeys(L,md):yamlKeys(L,md)};
  const lines=[];
  for(let i=0;i<L.length;i++){
    const l=L[i];if(!l.trim()||/^\s*#/.test(l))continue;
    let full=l;while(/\\$/.test(full)&&i+1<L.length)full=full.slice(0,-1)+' '+L[++i].trim();
    const r=split(full),items=[];
    r.segs.forEach(s=>seg(s,r.ops,items,false));
    let body=null;
    if(r.ops.has('op:heredoc')){const m=full.match(/<<-?\s*'?"?(\w+)/);const end=m?m[1]:'EOF';const b=[];while(i+1<L.length&&L[i+1].trim()!==end)b.push(L[++i]);i++;
      const bm=modeOf(b.join('\n'));body={n:b.length,keys:bm?(/[kiv]/.test(bm)?confKeys(b,bm):yamlKeys(b,bm)):[]}}
    const ops=[...r.ops].filter(o=>D[o]||o==='sudo');
    if(items.length||ops.length)lines.push({l:full,items,ops,body});
  }
  return{lines};
}
const has=a=>a.yaml?a.yaml.length>0:a.lines.some(x=>x.items.length);


/* ===== Meu lab: troca os nomes padrao pelos do SEU lab (salvo no navegador) ===== */
const MLK='bp13.meulab';
const B0='(?<![A-Za-z0-9_.])',B1='(?![A-Za-z0-9_])';
const ML=[
 ['GitHub e pasta',[['gh','Seu usuário do GitHub','gobirudo','(?<=github\\.com[:/])gobirudo|\\bgobirudo(?=/)|(?<=Hi )gobirudo'],['repo','Repositório (e pasta no MGMT)','devops-lab-azure']]],
 ['Acesso SSH',[['user','Usuário das VMs','labadmin',null,'Suas VMs já existem com outro usuário (ex.: adminjuan)? Digite ele aqui.'],['pckey','Arquivo da chave do PC','juan_azure'],['pccom','Comentário da chave do PC','juan-casa']]],
 ['Nomes das VMs',[['mgmt','MGMT','SRV-MGMT'],['edge','EDGE','SRV-EDGE'],['app','APP (PRD)','SRV-APP'],['db','DB (PRD)','SRV-DB'],['dapp','APP (DEV)','SRV-DEV-APP'],['ddb','DB (DEV)','SRV-DEV-DB']]],
 ['IPs privados',[['ip_mgmt','IP do MGMT','10.10.1.4'],['ip_edge','IP do EDGE','10.10.1.5'],['ip_app','IP do APP','10.20.1.4'],['ip_db','IP do DB','10.20.1.5'],['ip_dapp','IP do APP DEV','10.40.1.4'],['ip_ddb','IP do DB DEV','10.40.1.5']]],
 ['Azure',[['rg1','RG-001','RG-001'],['rg2','RG-002','RG-002'],['rg3','RG-003','RG-003'],['rg4','RG-004','RG-004'],['rg5','RG-005','RG-005'],['rg6','RG-006','RG-006'],
   ['vn1','VNET-001','VNET-001'],['vn2','VNET-002','VNET-002'],['vn3','VNET-003','VNET-003'],['vn4','VNET-004','VNET-004'],['vn5','VNET-005','VNET-005'],
   ['sn1','SUBNET-001','SUBNET-001'],['sn2','SUBNET-002','SUBNET-002'],['sn3','SUBNET-003','SUBNET-003'],['sn4','SUBNET-004','SUBNET-004'],['sn5','SUBNET-005','SUBNET-005'],
   ['stg','Storage account do backup','gobirudobackupprd']]],
 ['Domínio e sites',[['dom','Domínio','gobirudo.online','(?<![A-Za-z0-9_])gobirudo\\.online(?![A-Za-z0-9_])'],
   ['sub1','Site de games (subdomínio e nome)','gamepage'],['sub2','Site de finanças (subdomínio e nome)','financeiro'],
   ['devp','Prefixo do DEV nos sites','dev-','(?<![A-Za-z0-9_])dev-(?=(?:gamepage|financeiro)(?![A-Za-z0-9_]))'],
   ['stats','Subdomínio do painel de visitas (opcional)','stats','(?<![A-Za-z0-9_])stats(?=\\.gobirudo\\.online)']]],
 ['Banco de dados',[['dbg','Banco dos games','db_games','(?<![A-Za-z0-9])db_games(?![A-Za-z0-9])'],['dbf','Banco das finanças','db_financas','(?<![A-Za-z0-9])db_financas(?![A-Za-z0-9])'],['dbu','Usuário do banco dos games','app_games']]],
 ['Backup e login',[['mig','Pasta de migração no Blob','migracao'],['entra','Nome do app no Entra','gobirudo-login']]],
 ['PaaS (Extra 3)',[['rgp','RG do PaaS','RG-PROD'],['sqls','Servidor do Azure SQL','sqlsrvprodapp'],['sqldb','Banco do Azure SQL','free-sql-db-6206065'],['sqladm','Login admin do SQL (Server admin)','sqladmin',null,'Overview do servidor SQL, campo Server admin (X3.2).'],['webapp','Web App (App Service)','gobirudo-dashgamer'],['webdom','Endereço do Web App (Default domain)','gobirudo-dashgamer-xxxx.REGIAO-01.azurewebsites.net',null,'Copie do Overview do Web App (X3.6).'],['asp','Plano do App Service','ASP-PROD-F1'],['paassub','Subdomínio do PaaS (X3.13)','dashgamer','(?<![A-Za-z0-9_])dashgamer(?=\\.gobirudo\\.online)'],['regp','Região do PaaS','Central US',null,'A região onde o F1 aceitou criar (X3.6).'],['worker','Worker do Cloudflare (X3.13)','dashgamer-proxy'],['entrap','App do Entra do Web App (X3.14)','gobirudo-dashgamer-paas']]],
 ['Blueprint no Cloudflare Pages (13.2)',[['bpsub','Subdomínio do blueprint','blueprint','(?<![A-Za-z0-9_])blueprint(?=\\.gobirudo\\.online)']]],
 ['Trilha Local (Hyper-V)',[['lnet','Rede do lab (3 primeiros números)','192.168.50','(?<![0-9.])192\\.168\\.50(?=\\.)',null],['lsw','Switch do Hyper-V','LAB-INT'],['lnat','NAT do Windows','LAB-NAT'],['ltpl','VM modelo','TPL-UBUNTU'],['ldir','Pasta das VMs no PC','C:\\HyperV'],['lbk','Pasta do backup no PC','C:\\backup-lab']]],
];
let mv={};try{mv=JSON.parse(localStorage.getItem(MLK)||'{}')}catch(e){}
const reEsc=x=>x.replace(/[.*+?^${}()|[\]\\]/g,'\\$&');
const act=[];
ML.forEach(g=>g[1].forEach(([id,,def,rx])=>{const v=(mv[id]||'').trim();if(v&&v!==def)act.push({re:new RegExp(rx||B0+reEsc(def)+B1,'g'),v,def})}));
function renameIn(root){
  if(!act.length||!root)return;
  const w=document.createTreeWalker(root,NodeFilter.SHOW_TEXT,{acceptNode:n=>/^(SCRIPT|STYLE|TEXTAREA)$/.test(n.parentNode.nodeName)||n.parentNode.closest('#ml')?2:1});
  const ns=[];while(w.nextNode())ns.push(w.currentNode);
  ns.forEach(n=>{
    /* dentro de SVG nao existe <span>: troca so o texto */
    if(n.parentNode.closest('svg')){n.nodeValue=renameStr(n.nodeValue);return}
    const t=n.nodeValue;const hits=[];
    act.forEach(a=>{a.re.lastIndex=0;let m;while(m=a.re.exec(t))hits.push([m.index,m[0].length,a])});
    if(!hits.length)return;
    hits.sort((x,y)=>x[0]-y[0]||y[1]-x[1]);
    const f=document.createDocumentFragment();let i=0;
    hits.forEach(([s,l,a])=>{if(s<i)return;f.append(t.slice(i,s));const sp=document.createElement('span');sp.className='ml';sp.title='Padrão do guia: '+a.def;sp.textContent=a.v;f.append(sp);i=s+l});
    f.append(t.slice(i));n.replaceWith(f);
  });
}
const renameStr=x=>{if(!x)return x;const hits=[];act.forEach(a=>{a.re.lastIndex=0;let m;while(m=a.re.exec(x))hits.push([m.index,m[0].length,a.v])});hits.sort((a,b)=>a[0]-b[0]||b[1]-a[1]);let o='',i=0;hits.forEach(([s,l,v])=>{if(s<i)return;o+=x.slice(i,s)+v;i=s+l});return o+x.slice(i)};
renameIn(document.querySelector('main'));renameIn(document.querySelector('header.top'));
document.querySelectorAll('.etapa[data-m]').forEach(e=>e.dataset.m=renameStr(e.dataset.m));
/* painel */
{
const n=Object.keys(mv).filter(k=>(mv[k]||'').trim()).length;
document.getElementById('bIdx').insertAdjacentHTML('beforebegin','<button class="bt" id="bML" title="Troque os nomes do guia pelos do seu lab">⚙ Meu lab'+(act.length?' <span class="mlc">'+act.length+'</span>':'')+'</button>');
let h='<aside id="ml" role="dialog" aria-label="Meu lab" aria-hidden="true"><div class="lh"><b>⚙ Meu lab<small>Os nomes que você usar aqui trocam os do guia em todos os comandos, textos e no Copiar.</small></b><button class="bt" id="mlX">Fechar</button></div><form class="lbd" id="mlF">';
h+='<p class="cm">Deixe em branco o que for igual ao guia. Fica salvo só neste navegador. Os trocados aparecem <span class="ml">sublinhados</span> na página.</p>';
ML.forEach(([g,fs])=>{h+='<h4>'+esc(g)+'</h4>';fs.forEach(([id,lab,def,,dica])=>{h+='<label><span>'+esc(lab)+'</span><input name="'+id+'" placeholder="'+esc(def)+'" value="'+esc(mv[id]||'')+'" autocomplete="off" spellcheck="false"></label>'+(dica?'<p class="dica">'+esc(dica)+'</p>':'')})});
h+='</form><div class="lf"><button class="bt or" id="mlOk">Aplicar</button><button class="bt" id="mlR">Voltar ao padrão</button></div></aside>';
document.body.insertAdjacentHTML('beforeend',h);
const P=document.getElementById('ml');
const show=o=>{P.classList.toggle('show',o);P.setAttribute('aria-hidden',!o)};
document.getElementById('bML').addEventListener('click',()=>show(true));
document.getElementById('mlX').addEventListener('click',()=>show(false));
document.addEventListener('keydown',ev=>{if(ev.key==='Escape')show(false)});
const go=o=>{try{o?localStorage.setItem(MLK,JSON.stringify(o)):localStorage.removeItem(MLK)}catch(e){}location.reload()};
document.getElementById('mlOk').addEventListener('click',()=>{const o={};new FormData(document.getElementById('mlF')).forEach((v,k)=>{v=v.trim();if(v)o[k]=v});go(o)});
document.getElementById('mlF').addEventListener('submit',ev=>{ev.preventDefault();document.getElementById('mlOk').click()});
document.getElementById('mlR').addEventListener('click',()=>go(null));
/* botoes que preenchem o Meu lab (ex.: IPs da Trilha Local) */
document.querySelectorAll('[data-mlset]').forEach(b=>b.addEventListener('click',()=>{const o=Object.assign({},mv),z=JSON.parse(b.dataset.mlset),ln=(mv.lnet||'').trim();for(const k in z){let v=z[k];if(v&&ln)v=v.replace(/^192\.168\.50(?=\.)/,ln);if(v)o[k]=v;else delete o[k]}go(Object.keys(o).length?o:null)}));
}

/* ---------- "Por que assim" vira caixa recolhida ---------- */
document.querySelectorAll('main div.porque').forEach(d=>{
  const b=d.querySelector(':scope>b:first-child');
  const t=b?b.textContent.replace(/:\s*$/,''):'Por que assim';
  if(b)b.remove();
  const x=document.createElement('details');x.className='porque';
  x.innerHTML='<summary>'+esc(t)+'</summary><div></div>';
  while(d.firstChild)x.lastChild.appendChild(d.firstChild);
  d.replaceWith(x);
});

/* ---------- gaveta ---------- */
document.body.insertAdjacentHTML('beforeend','<aside id="lx" role="dialog" aria-label="Entender os comandos" aria-hidden="true"><div class="lh"><b>🐧 Entender os comandos<small id="lxW"></small></b><button class="bt" id="lxX">Fechar</button></div><div class="lbd" id="lxB"></div><div class="lf"><a class="bt" href="#g-linux">Guia Linux</a><a class="bt" href="#g-ansible">Guia Ansible</a><a class="bt" href="#g-docker">Guia Docker</a><a class="bt" href="#g-git">Guia Git</a></div></aside>');
const dr=document.getElementById('lx'),B=document.getElementById('lxB');
let sel=null;
function item(o,seen){
  const e=D[o.k];if(!e)return'';
  /* pedido dele: explicar SEMPRE, mesmo repetido (nada de "explicado acima") */
  seen.add(o.k);
  const cls=o.k.startsWith('op:')?'op':GC[e.g];
  let h='<div class="it '+cls+'"><a href="#'+ID[o.k]+'" title="Abrir no guia '+GN[e.g]+'">'+esc(nm(o.k))+'</a>';
  h+=esc(e.d)+(e.a?'<span class="an">'+esc(e.a)+'</span>':'');
  const fl=o.fl;
  if(fl.length)h+='<dl>'+fl.map(f=>'<dt>'+esc(f[0])+'</dt><dd>'+esc(f[1])+'</dd>').join('')+'</dl>';
  return h+'</div>';
}
function render(a){
  const seen=new Set();let h='<p class="cm">Clique no nome colorido para abrir o cartão completo no guia (exemplo e erro comum).</p>';
  if(a.yaml){
    h+='<p class="cm">Este bloco é o conteúdo de um arquivo (não se digita linha a linha). Abaixo, cada palavra-chave dele, na ordem em que aparece.</p>';
    a.yaml.forEach(o=>{h+='<div class="ll"><pre>'+esc(o.line)+'</pre>'+item(o,seen)+'</div>'});
    return h;
  }
  a.lines.forEach(x=>{
    let rs=false;
    h+='<div class="ll"><pre>'+esc(x.l)+'</pre>';
    x.items.forEach(o=>{if(o.rem&&!rs){rs=true;h+='<p class="rm">↳ entre aspas: roda LÁ na outra máquina</p>'}h+=item(o,seen)});
    x.ops.forEach(o=>{h+=item({k:o,fl:[]},seen)});
    if(x.body){h+='<p class="cm">As próximas '+x.body.n+' linhas são o conteúdo que vai para o arquivo, até a linha EOF.</p>';x.body.keys.forEach(o=>{h+=item(o,seen)})}
    h+='</div>';
  });
  return h;
}
function openLx(pre,a){
  if(sel)sel.classList.remove('lxsel');
  sel=pre.closest('.cmd');sel.classList.add('lxsel');
  const et=pre.closest('.etapa'),lab=sel.querySelector('.lab');
  document.getElementById('lxW').textContent=[et&&et.querySelector('h3').textContent.split('·')[0].trim(),lab&&lab.textContent].filter(Boolean).join(' · ');
  B.innerHTML=render(a);B.scrollTop=0;
  dr.classList.add('show');dr.setAttribute('aria-hidden','false');document.body.classList.add('lxon');
}
function closeLx(){dr.classList.remove('show');dr.setAttribute('aria-hidden','true');document.body.classList.remove('lxon');if(sel)sel.classList.remove('lxsel')}
document.getElementById('lxX').addEventListener('click',closeLx);
document.addEventListener('keydown',ev=>{if(ev.key==='Escape')closeLx()});
dr.addEventListener('click',ev=>{if(ev.target.closest('a[href^="#"]')&&innerWidth<1180)closeLx()});

/* ---------- botao em cada bloco + mapa "aparece em" ---------- */
const where={};
document.querySelectorAll('main pre').forEach(pr=>{
  if(pr.closest('.lxcard'))return;
  const a=analyze(pr.textContent);
  if(!has(a))return;
  const et=pr.closest('.etapa');
  const ks=a.yaml?a.yaml.map(o=>o.k):a.lines.flatMap(x=>x.items.map(o=>o.k).concat(x.ops));
  if(et)ks.forEach(k=>{(where[k]=where[k]||new Set()).add(et)});
  let w=pr.parentElement;
  if(!w.classList.contains('cmd')){w=document.createElement('div');w.className='cmd';pr.before(w);w.append(pr)}
  const b=document.createElement('button');b.className='bt lxb';b.textContent='🐧 Entender';b.title='Explica cada comando deste bloco';
  b.addEventListener('click',()=>openLx(pr,a));
  w.insertBefore(b,w.firstChild);
});

/* ---------- guias ---------- */
document.querySelectorAll('.guia[data-g]').forEach(sec=>{
  const g=sec.dataset.g,box=sec.querySelector('.lxg');
  const keys=Object.keys(D).filter(k=>D[k].g===g);
  let h='<nav class="lxtemas">'+T[g].map(t=>keys.some(k=>D[k].t===t[0])?'<a href="#lxt-'+g+t[0]+'">'+esc(t[1])+'</a>':'').join('')+'</nav>';
  T[g].forEach(t=>{
    const ks=keys.filter(k=>D[k].t===t[0]);if(!ks.length)return;
    h+='<h3 class="tm" id="lxt-'+g+t[0]+'">'+esc(t[1])+'</h3>';
    ks.forEach(k=>{
      const e=D[k];
      h+='<div class="lxcard" id="'+ID[k]+'"><h4>'+esc(nm(k))+'</h4><p>'+esc(e.d)+'</p>';
      if(e.a)h+='<p class="an">'+esc(e.a)+'</p>';
      if(e.f)h+='<dl>'+Object.entries(e.f).map(([f,m])=>'<dt>'+esc(f)+'</dt><dd>'+esc(m)+'</dd>').join('')+'</dl>';
      if(e.ex)h+='<pre><code>'+esc(e.ex)+'</code></pre>';
      if(e.e)h+='<p class="er">'+esc(e.e)+'</p>';
      const ws=where[k]?[...where[k]]:[];
      if(ws.length)h+='<p class="ap">Aparece em: '+ws.slice(0,12).map(et=>'<a href="#'+et.id+'">'+esc(et.querySelector('h3').textContent.split('·')[0].replace('Etapa','').trim())+'</a>').join(' ')+(ws.length>12?' …':'')+'</p>';
      h+='</div>';
    });
  });
  box.innerHTML=h;renameIn(box);
  sec.dataset.ct=keys.length+' itens';
});
/* ?lx=e2-4.2 abre a gaveta do 2o bloco da etapa 2.4 (link direto / previa) */
const qs=new URLSearchParams(location.search).get('lx');
if(qs)setTimeout(()=>{const[id,n]=qs.split('.');const e=document.getElementById(id);const bs=e?e.querySelectorAll('.lxb'):[];const b=bs[(+n||1)-1];if(b){b.click();b.closest('.cmd').scrollIntoView({block:'center'})}},300);
}
