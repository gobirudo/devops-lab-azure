# Gera parts/18D.html e parts-en/18D.html (aba Diagrama): python3 tools/diagramas.py pt > parts/18D.html ; python3 tools/diagramas.py en > parts-en/18D.html
import sys
EN = sys.argv[1]=='en'
def T(pt,en): return en if EN else pt
A='var(--or)'
def style(k):
    return ('<style>.b%s{fill:var(--pn2);stroke:var(--ink);stroke-width:1.5}.bo%s{fill:var(--pn2);stroke:%s;stroke-width:2.5}'
            '.z%s{fill:none;stroke:var(--mut);stroke-width:1.2;stroke-dasharray:6 5}.t%s{fill:var(--ink);font:600 14px Geist,sans-serif}'
            '.s%s{fill:var(--mut);font:12px "Geist Mono",monospace}.zl%s{fill:var(--mut);font:600 12px "Geist Mono",monospace}'
            '.a%s{stroke:%s;stroke-width:2.2;fill:none;marker-end:url(#m%s)}.d%s{stroke:var(--mut);stroke-width:1.6;fill:none;stroke-dasharray:5 4;marker-end:url(#n%s)}</style>'
            '<defs><marker id="m%s" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto"><path d="M0 0L10 5L0 10z" style="fill:%s"/></marker>'
            '<marker id="n%s" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto"><path d="M0 0L10 5L0 10z" fill="#888"/></marker></defs>'
           ) % (k,k,A,k,k,k,k,k,A,k,k,k,k,A,k)
def box(k,x,y,w,h,t,subs=(),hot=False):
    o='<rect class="%s%s" x="%d" y="%d" width="%d" height="%d" rx="8"/><text class="t%s" x="%d" y="%d">%s</text>'%('bo' if hot else 'b',k,x,y,w,h,k,x+12,y+22,t)
    for i,s in enumerate(subs): o+='<text class="s%s" x="%d" y="%d">%s</text>'%(k,x+12,y+42+i*17,s)
    return o
def zone(k,x,y,w,h,l): return '<rect class="z%s" x="%d" y="%d" width="%d" height="%d" rx="12"/><text class="zl%s" x="%d" y="%d">%s</text>'%(k,x,y,w,h,k,x+12,y+17,l)
def ar(k,d,lab=None,lx=0,ly=0,dash=False):
    o='<path class="%s%s" d="%s"/>'%('d' if dash else 'a',k,d)
    if lab: o+='<text class="s%s" x="%d" y="%d" text-anchor="middle">%s</text>'%(k,lx,ly,lab)
    return o
def svg(k,w,h,aria,body): return '<div class="diag"><svg viewBox="0 0 %d %d" width="%d" role="img" aria-label="%s">%s%s</svg></div>'%(w,h,w,aria,style(k),body)

# 1 IaaS
k='g1';b=''
b+=box(k,10,15,150,62,T('Navegador','Browser'),[T('você / visitante','you / visitor')])
b+=box(k,190,15,200,62,'Cloudflare DNS',[T('A → IP do EDGE (cinza)','A → EDGE IP (grey)')])
b+=box(k,420,15,170,62,'GitHub',['devops-lab-azure'])
b+=box(k,620,15,330,62,'Entra ID',[T('login Microsoft (oauth2-proxy)','Microsoft sign-in (oauth2-proxy)')])
b+=zone(k,10,115,470,150,'RG-001 · VNET-001 · 10.10.0.0/16')
b+=box(k,25,150,210,100,'SRV-EDGE',['Nginx · HTTPS',T('oauth2-proxy','oauth2-proxy'),T('IP público 80/443','public IP 80/443')],hot=True)
b+=box(k,255,150,210,100,'SRV-MGMT',['Ansible · Jenkins · Git',T('SSH 22 → todas as VMs','SSH 22 → every VM'),T('22 só do seu IP','22 only from your IP')])
b+=zone(k,500,115,450,150,'RG-006 · Storage')
b+=box(k,515,150,420,100,T('Storage account (Blob)','Storage account (Blob)'),['gobirudobackupprd · container backups',T('dumps + capas, cron 23h','dumps + covers, cron 23:00'),T('Managed Identity, sem senha','Managed Identity, no password')])
b+=zone(k,10,300,470,150,'RG-002 · VNET-002 · 10.20.0.0/16 · PRD')
b+=box(k,25,335,210,100,'SRV-APP',['Apache + PHP 8.3','gamepage · financeiro',T('NAT p/ sair','NAT for egress')])
b+=box(k,255,335,210,100,'SRV-DB',['MariaDB · 3306','db_games · db_financas'])
b+=zone(k,500,300,450,150,'RG-004 · VNET-004 · 10.40.0.0/16 · DEV')
b+=box(k,515,335,200,100,'SRV-DEV-APP',['Apache + PHP','dev-gamepage','dev-financeiro'])
b+=box(k,735,335,200,100,'SRV-DEV-DB',['MariaDB · 3306',T('nada de PRD','no PRD data')])
b+=ar(k,'M85 77 L85 146','443',104,101)
b+=ar(k,'M160 46 L186 46',dash=True)
b+=ar(k,'M505 77 L430 146','git pull',500,101,dash=True)
b+=ar(k,'M130 250 L130 331','80',148,287)
b+=ar(k,'M235 230 C 380 285, 470 300, 511 360','80 (DEV)',370,284)
b+=ar(k,'M235 385 L251 385')
b+=ar(k,'M715 385 L731 385')
b+=ar(k,'M465 410 C 490 330, 560 300, 620 254',T('backup','backup'),612,290,dash=True)
b+='<text class="s%s" x="10" y="470">%s</text>'%(k,T('Peering VNET-001 ↔ 002 e 001 ↔ 004 · NSG por VM · DEV nunca alcança o banco de PRD','Peering VNET-001 ↔ 002 and 001 ↔ 004 · NSG per VM · DEV never reaches the PRD database'))
d1=svg(k,960,480,T('Arquitetura IaaS no Azure','IaaS architecture on Azure'),b)

# 2 PaaS
k='g2';b=''
b+=box(k,10,120,150,70,T('Navegador','Browser'),['dashgamer.','gobirudo.online'])
b+=zone(k,185,15,290,300,T('Cloudflare (grátis)','Cloudflare (free)'))
b+=box(k,200,45,260,62,'DNS gobirudo.online',[T('nameservers no Cloudflare','nameservers on Cloudflare')])
b+=box(k,200,125,260,70,'Worker dashgamer-proxy',[T('troca o Host → Web App','rewrites Host → Web App'),T('domínio próprio no F1','custom domain on F1')],hot=True)
b+=box(k,200,215,260,70,'Pages gobirudo-blueprint',['blueprint.gobirudo.online',T('publica a cada merge','publishes on every merge')])
b+=box(k,520,15,200,62,'Entra ID',[T('Easy Auth no /admin','Easy Auth on /admin')])
b+=box(k,520,120,200,90,'Web App F1',['PHP 8.3 · Linux',T('gobirudo-dashgamer','gobirudo-dashgamer'),'ENTRA_MODO=easyauth'],hot=True)
b+=box(k,750,120,200,90,'Azure SQL (Free)',['sqlsrvprodapp','free-sql-db-6206065',T('pausa sozinho','auto-pause')])
b+=box(k,520,240,200,70,'GitHub',[T('código + blueprint','code + blueprint'),T('zip → Deploy (X3.8)','zip → Deploy (X3.8)')])
b+=box(k,750,240,200,70,T('Capas (uploads)','Covers (uploads)'),['wwwroot/uploads',T('Kudu /api/zip (X3.15)','Kudu /api/zip (X3.15)')])
b+=ar(k,'M160 158 L196 158','443',172,148)
b+=ar(k,'M460 160 L516 160','443',488,152)
b+=ar(k,'M720 165 L746 165')
b+='<text class="s%s" x="735" y="157" text-anchor="middle">1433</text>'%k
b+=ar(k,'M620 120 L620 81',dash=True)
b+=ar(k,'M520 275 L464 255',dash=True)
b+=ar(k,'M620 240 L620 214',dash=True)
b+=ar(k,'M720 190 L800 236',dash=True)
d2=svg(k,960,320,T('Arquitetura PaaS gratuita','Free PaaS architecture'),b)

# 3 Local
k='g3';b=''
b+=box(k,270,10,300,62,'Cloudflare DNS',[T('A → 192.168.50.11 (IP privado)','A → 192.168.50.11 (private IP)')])
b+=box(k,600,10,200,62,"Let's Encrypt",[T('desafio DNS-01 (TXT)','DNS-01 challenge (TXT)')])
b+=ar(k,'M596 41 L574 41',dash=True)
b+=zone(k,10,95,940,300,T('Seu PC · Windows + Hyper-V','Your PC · Windows + Hyper-V'))
b+=box(k,25,125,230,75,'Windows 192.168.50.1',['WinNAT LAB-NAT',T('navegador e MobaXterm','browser and MobaXterm')],hot=True)
b+=box(k,285,125,230,75,'C:\\backup-lab',[T('Tarefa Agendada 23h30','Scheduled Task 23:30'),T('scp do SRV-DB e do SRV-APP','scp from SRV-DB and SRV-APP')])
b+=box(k,545,125,390,75,T('VM modelo TPL-UBUNTU','Template VM TPL-UBUNTU'),[T('Ubuntu 24.04 generalizado','generalized Ubuntu 24.04'),T('clonado 6 vezes (L.4)','cloned 6 times (L.4)')])
b+='<line x1="25" y1="235" x2="935" y2="235" style="stroke:var(--or)" stroke-width="4"/>'
b+='<text class="zl%s" x="935" y="226" text-anchor="end">%s</text>'%(k,T('switch LAB-INT (Internal) · 192.168.50.0/24','LAB-INT switch (Internal) · 192.168.50.0/24'))
b+='<line x1="140" y1="200" x2="140" y2="235" stroke="var(--ink)" stroke-width="1.5"/>'
vms=[('SRV-MGMT','.10','Ansible · Jenkins'),('SRV-EDGE','.11','Nginx · 443'),('SRV-APP','.20','Apache + PHP'),('SRV-DB','.21','MariaDB'),('SRV-DEV-APP','.40','Apache (DEV)'),('SRV-DEV-DB','.41','MariaDB (DEV)')]
for i,(n,ip,r) in enumerate(vms):
    x=25+i*153
    b+='<line x1="%d" y1="235" x2="%d" y2="265" stroke="var(--ink)" stroke-width="1.5"/>'%(x+70,x+70)
    b+=box(k,x,265,145,100,n,['192.168.50'+ip,r,'ufw'],hot=(n=='SRV-EDGE'))
b+=ar(k,'M140 125 L270 60',T('saída (NAT)','egress (NAT)'),180,84,dash=True)
b+=ar(k,'M535 265 L420 204','scp',470,226,dash=True)
d3=svg(k,960,400,T('Lab local no Hyper-V','Local lab on Hyper-V'),b)

if EN:
    head='<section class="parte opt" id="pdg" data-n="Diagram" data-ab="◇" data-s="Architecture" data-ct="3 drawings">\n<h2>Diagrams: the 3 ways to run this lab</h2>\n<p class="lead">The same app in three places. Open this when you lose track of where each piece lives. The names follow your ⚙ My lab.</p>\n'
    t1='<h3 class="dgt">1 · IaaS on Azure (the core: Parts 1 to 13)</h3>\n<p>Everything is a VM you manage: Linux, Nginx, PHP, MariaDB, Jenkins. More work, more control, and it costs while it is on.</p>\n'
    t2='<h3 class="dgt">2 · Free PaaS (Extra 3)</h3>\n<p>No VM: Azure runs PHP and the database for you. Cloudflare gives the custom domain (Worker) and hosts the blueprint (Pages).</p>\n'
    t3='<h3 class="dgt">3 · Local on Hyper-V (Track L)</h3>\n<p>The same 6 VMs on your PC, on a private network with Windows NAT. ufw replaces the NSG and DNS-01 gives a real certificate without a public IP.</p>\n'
    tbl='<table class="stack"><thead><tr><th></th><th>IaaS (VMs)</th><th>PaaS</th><th>Local</th></tr></thead><tbody><tr><td>Who patches the OS</td><td>You (Ansible)</td><td>Azure</td><td>You (Ansible)</td></tr><tr><td>Cost</td><td>Trial credit</td><td>US$ 0 (F1 + SQL Free)</td><td>Electricity</td></tr><tr><td>Firewall</td><td>NSG</td><td>Platform + Cloudflare</td><td>ufw</td></tr><tr><td>Certificate</td><td>Let\'s Encrypt HTTP-01</td><td>Cloudflare / Azure</td><td>Let\'s Encrypt DNS-01</td></tr><tr><td>Backup</td><td>Blob (cron 23:00)</td><td>bacpac + covers zip</td><td>C:\\backup-lab</td></tr></tbody></table>\n'
else:
    head='<section class="parte opt" id="pdg" data-n="Diagrama" data-ab="◇" data-s="Arquitetura" data-ct="3 desenhos">\n<h2>Diagramas: os 3 jeitos de rodar este lab</h2>\n<p class="lead">O mesmo app em três lugares. Abra quando se perder sobre onde mora cada peça. Os nomes seguem o seu ⚙ Meu lab.</p>\n'
    t1='<h3 class="dgt">1 · IaaS no Azure (o núcleo: Partes 1 a 13)</h3>\n<p>Tudo é VM que você cuida: Linux, Nginx, PHP, MariaDB, Jenkins. Mais trabalho, mais controle, e custa enquanto está ligado.</p>\n'
    t2='<h3 class="dgt">2 · PaaS gratuito (Extra 3)</h3>\n<p>Sem VM: o Azure roda o PHP e o banco por você. O Cloudflare dá o domínio próprio (Worker) e hospeda o blueprint (Pages).</p>\n'
    t3='<h3 class="dgt">3 · Local no Hyper-V (Trilha L)</h3>\n<p>As mesmas 6 VMs no seu PC, numa rede privada com NAT do Windows. O ufw faz o papel do NSG e o DNS-01 dá certificado de verdade sem IP público.</p>\n'
    tbl='<table class="stack"><thead><tr><th></th><th>IaaS (VMs)</th><th>PaaS</th><th>Local</th></tr></thead><tbody><tr><td>Quem atualiza o sistema</td><td>Você (Ansible)</td><td>O Azure</td><td>Você (Ansible)</td></tr><tr><td>Custo</td><td>Crédito da trial</td><td>US$ 0 (F1 + SQL Free)</td><td>Luz do PC</td></tr><tr><td>Firewall</td><td>NSG</td><td>Plataforma + Cloudflare</td><td>ufw</td></tr><tr><td>Certificado</td><td>Let\'s Encrypt HTTP-01</td><td>Cloudflare / Azure</td><td>Let\'s Encrypt DNS-01</td></tr><tr><td>Backup</td><td>Blob (cron 23h)</td><td>bacpac + zip das capas</td><td>C:\\backup-lab</td></tr></tbody></table>\n'
print(head+t1+d1+'\n'+t2+d2+'\n'+t3+d3+'\n'+tbl+'</section>')
