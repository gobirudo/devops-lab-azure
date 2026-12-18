import html, re, pathlib, sys, json, runpy
# Gera index.html (PT) e en/index.html (EN).
# EN: partes de parts-en/ (se faltar, usa a PT), dicionario com lx/dict_en.py, interface com lx/ui_en.py
B = pathlib.Path(sys.argv[1])
# 2o argumento opcional: pasta de saida (no repo = docs/blueprint)
OUT = pathlib.Path(sys.argv[2]) if len(sys.argv) > 2 else B
ES = runpy.run_path(str(B/'lx'/'estudo.py'))
STAGE, EXTRA = ES['carregar'](B)
def inc(m, en=False):
    # caixa "Arquivo completo" + caixa irma "Modo estudo: criar este arquivo"
    rel = m.group(1); p = B/'arquivos'/rel
    t = p.read_text()
    n = t.count('\n')
    L = (['Arquivo completo: ', ' linhas)', '✍ Modo estudo: criar ', 'Cole o bloco inteiro no terminal: cria a pasta e o arquivo com o conteúdo abaixo (valores FALSOS: troque pelos seus quando a etapa pedir). O <code>wc -l</code> no fim confere o número de linhas.',
          'Nesta etapa o arquivo nasce menor: só o que já existe até aqui. As próximas Partes acrescentam o resto.'],
         ['Full file: ', ' lines)', '✍ Study mode: create ', 'Paste the whole block in the terminal: it creates the folder and the file with the content below (FAKE values: swap in yours when the step asks). The <code>wc -l</code> at the end checks the line count.',
          'At this step the file starts smaller: only what exists so far. Later Parts add the rest.'])[1 if en else 0]
    out = ('<details class="aula arq"><summary>'+L[0]+html.escape(rel)+' ('+str(n)+L[1]+'</summary><div>'
           '<pre><code>'+html.escape(t)+'</code></pre></div></details>')
    st = STAGE.get(rel)
    out += ('<details class="aula est"><summary>'+L[2]+html.escape(rel)+'</summary><div><p>'+L[3]+(' <b>'+L[4]+'</b>' if st else '')+'</p>'
            '<pre><code>'+html.escape(ES['bloco'](rel, st or t))+'</code></pre>')
    for tp, te, cmd in EXTRA.get(rel, []):
        out += '<p>'+(te if en else tp)+'</p><pre><code>'+html.escape(cmd)+'</code></pre>'
    return out + '</div></details>'
def inc_en(m):
    return inc(m, True)

# Botao Baixar: pega o HTML original (sem as trocas do Meu lab), tira o redirecionamento de idioma
# e aponta o botao PT/EN para o site publicado, para o arquivo funcionar sozinho no PC.
DOWN_JS = ("<script>{const d=document.getElementById('bDown');d&&d.addEventListener('click',async()=>{let t;"
           "try{const r=await fetch(location.href.split('#')[0],{cache:'no-store'});if(!r.ok)throw 0;t=await r.text()}"
           "catch(e){t='<!DOCTYPE html>\\n'+document.documentElement.outerHTML}"
           "t=t.replace(/<script id=\"lxRedir\">[\\s\\S]*?<\\/script>\\n?/,'')"
           ".replace('href=\"en/index.html\"','href=\"https://blueprint.gobirudo.online/en/index.html\"')"
           ".replace('href=\"../index.html\"','href=\"https://blueprint.gobirudo.online/index.html\"');"
           "const a=document.createElement('a');a.href=URL.createObjectURL(new Blob([t],{type:'text/html'}));"
           "a.download='FILE';document.body.appendChild(a);a.click();a.remove()})}</script>\n")
dic = runpy.run_path(str(B/'lx'/'dict.py'))
LANG_JS = ("<script>{const b=document.getElementById('bLang');b&&b.addEventListener('click',ev=>{ev.preventDefault();"
           "try{localStorage.setItem('bp13.lang',b.dataset.l)}catch(e){}location.href=b.getAttribute('href')+location.hash})}</script>\n")

def desafios(en):
    # Parte opcional "Quebre e conserte", gerada de lx/desafios.py nas duas linguas
    import html as H
    D = runpy.run_path(str(B/'lx'/'desafios.py'))['D']
    i = 1 if en else 0
    e = lambda x: H.escape(x, quote=False)
    L = (['Desafios', 'Quebrar', 'Quebre e conserte: 8 desafios no DEV',
          'Aqui você quebra de propósito e conserta sozinho, como num plantao. Leia o sintoma, tente com as dicas e só depois abra a solução.',
          '<b>Só no DEV.</b> Todos os desafios mexem no SRV-DEV-APP, no SRV-DEV-DB ou no repo local. Nunca rode em produção. Ligue as VMs do DEV antes (Portal → Start).',
          'Desafio', '🔨 Quebre', 'Veja o sintoma:', 'Sintoma:', '💡 Dica', '✅ Solução', 'Lição:', 'Etapa ligada:'],
         ['Challenges', 'Break and fix', 'Break and fix: 8 challenges in DEV',
          'Here you break things on purpose and fix them yourself, like an on-call shift. Read the symptom, try with the hints, and only then open the solution.',
          '<b>DEV only.</b> Every challenge touches SRV-DEV-APP, SRV-DEV-DB or the local repo. Never run them in production. Start the DEV VMs first (Portal → Start).',
          'Challenge', '🔨 Break it', 'See the symptom:', 'Symptom:', '💡 Hint', '✅ Solution', 'Lesson:', 'Related step:'])[i]
    o = ['<section class="parte opt" id="pd" data-ab="🔨" data-n="%s" data-s="%s">\n<h2>%s</h2>\n<p class="lead">%s</p>\n<div class="aviso">%s</div>\n' % (L[0], L[1], L[2], L[3], L[4])]
    for k, d in enumerate(D, 1):
        a = ['<article class="etapa" id="%s" data-m="%s">' % (d['id'], e(d['onde'][i])),
             '<h3>%s %d · %s</h3>' % (L[5], k, e(d['t'][i])),
             '<div class="dsq"><p class="dsk">%s</p>' % L[6]]
        if d.get('quebra'): a.append('<pre><code>%s</code></pre>' % e(d['quebra']))
        else: a.append('<p>%s</p>' % e(d['qtxt'][i]))
        a.append('</div><p><b>%s</b></p><pre><code>%s</code></pre>' % (L[7], e(d['teste'])))
        a.append('<div class="ler"><b>%s</b> %s</div>' % (L[8], e(d['s'][i])))
        for j, h in enumerate(d['dicas'], 1):
            a.append('<details class="dsd"><summary>%s %d</summary><p>%s</p></details>' % (L[9], j, e(h[i])))
        a.append('<details class="dsd dso"><summary>%s</summary><p>%s</p><pre><code>%s</code></pre><p class="dsl"><b>%s</b> %s</p></details>' % (L[10], e(d['sol'][i]), e(d['cmd']), L[11], e(d['li'][i])))
        a.append('<p class="dsr">%s <a href="#%s">%s %s</a></p>\n</article>\n' % (L[12], d['rel'], 'Step' if en else 'Etapa', d['rel'][1:].replace('-', '.')))
        o.append('\n'.join(a))
    return '\n'.join(o) + '</section>\n'

def quiz(en):
    # embaralha as opcoes com semente fixa (mesma ordem em todo build) e escolhe a lingua
    import random
    Z = runpy.run_path(str(B/'lx'/'quiz.py'))['QUIZ']
    i = 1 if en else 0; R = {}
    for pid, qs in Z.items():
        R[pid] = []
        for q in qs:
            perm = random.Random(q['q'][0]).sample(range(4), 4)
            R[pid].append({'q': q['q'][i], 'o': [q['o'][i][k] for k in perm], 'c': perm.index(q['c']), 'w': q['w'][i]})
    return R

def glos(en):
    # termos do glossario na lingua certa, com id estavel para o cartao
    i = 1 if en else 0
    G = runpy.run_path(str(B/'lx'/'glossario.py'))['G']
    R = []
    for t in G:
        ws = t['en' if en else 'pt']
        gid = 'gl-' + re.sub(r'[^a-z0-9]+', '-', t['pt'][0].lower()).strip('-')
        R.append({'w': ws, 'd': t['d'][i], 'id': gid, 'cs': t['cs'], 'so': t.get('so')})
    return R

def guias(en):
    # guias.html + o "Como pensar" de cada guia + secoes Git e Glossario
    import html as H
    i = 1 if en else 0
    gi = runpy.run_path(str(B/'lx'/'guias_intro.py'))
    t = (B/'lx'/'guias.html').read_text()
    for gid, par in gi['INTRO'].items():
        a = t.index('id="%s"' % gid); b = t.index('<div class="lxg"></div>', a)
        t = t[:b] + par[i] + '\n' + t[b:]
    n, h2, lead, intro = gi['SEC']['g-git'][i]
    t += '<section class="parte guia" id="g-git" data-g="G" data-n="%s" data-s="%s">\n<h2>%s</h2>\n<p class="lead">%s</p>\n%s\n<div class="lxg"></div>\n</section>\n' % (n, 'guide' if en else 'guia', h2, lead, intro)
    n, h2, lead, _ = gi['SEC']['g-glos'][i]
    cards = sorted(glos(en), key=lambda x: x['w'][0].lower())
    body = ''.join('<div class="lxcard glc" id="%s"><h4>%s</h4><p>%s</p></div>' % (c['id'], H.escape(' · '.join(c['w'][:3])), H.escape(c['d'])) for c in cards)
    t += '<section class="parte guia" id="g-glos" data-n="%s" data-s="%s" data-ct="%d %s">\n<h2>%s</h2>\n<p class="lead">%s</p>\n<div class="glg">%s</div>\n</section>\n' % (n, 'guide' if en else 'guia', len(cards), 'terms' if en else 'termos', h2, lead, body)
    return t

def build(lang):
    en = lang == 'en'
    pdir = B/('parts-en' if en else 'parts')
    names = sorted(p.name for p in (B/'parts').glob('*.html'))
    def part(n):
        p = pdir/n
        if p.exists() or not en:
            return (p if p.exists() else B/'parts'/n).read_text()
        t = (B/'parts'/n).read_text()
        aviso = '<div class="aviso"><b>This Part is still in Portuguese.</b> The English version is coming in the next update. Commands and step numbers are the same.</div>'
        return re.sub(r'(<p class="lead">.*?</p>)', lambda m: m.group(1)+'\n'+aviso, t, count=1, flags=re.S)
    D = dict(dic['D']); T = dic['TEMAS']
    if en and (B/'lx'/'dict_en.py').exists():
        de = runpy.run_path(str(B/'lx'/'dict_en.py'))
        for k, v in de['D'].items():
            if k in D:
                D[k] = dict(D[k], **v)
        T = de['TEMAS']
    head = (B/'head.html').read_text().replace('</style>', (B/'lx'/'lx.css').read_text()+'</style>', 1)
    if en:
        btn = '<a class="bt" id="bLang" data-l="pt" href="../index.html" title="Versão em português">PT</a>'
        early = ''
    else:
        btn = '<a class="bt" id="bLang" data-l="en" href="en/index.html" title="English version">EN</a>'
        early = ("<script>try{if(localStorage.getItem('bp13.lang')==='en'&&!/[?&]pt\\b/.test(location.search))"
                 "location.replace('en/index.html'+location.hash)}catch(e){}</script>\n").replace('<script>','<script id="lxRedir">',1)
    down = ('<button class="bt" id="bDown" title="'+('Download this page as one HTML file that works offline' if en else 'Baixar esta pagina num arquivo HTML unico que funciona offline')+'">'+('⬇ Download' if en else '⬇ Baixar')+'</button>')
    head = head.replace('<button class="bt" id="bIdx"', btn+'\n'+down+'\n<button class="bt" id="bIdx"', 1)
    head = head.replace('</head>', early+'</head>', 1)
    out = head
    core = [n for n in names if n < '14']; opt = [n for n in names if n >= '14']
    for n in core: out += part(n)
    out += '<div class="faixa">Opcionais interessantes: faça depois do núcleo, se quiser</div>'
    for n in opt: out += part(n)
    out += desafios(en)
    out += '<div class="faixa" id="guias">Guias de referência: Linux, Ansible, Docker, Git e Glossário</div>'
    out += guias(en)
    tail = (B/'tail.html').read_text()
    mp = runpy.run_path(str(B/'lx'/'mapas.py'))
    M = {k: v[1 if en else 0] for k, v in mp['MAPA'].items()}
    js = ('<script>window.LXM='+json.dumps(M,ensure_ascii=False)+';window.LXTR='+json.dumps(mp['TRILHAS'])+';window.LXL="'+('en' if en else 'pt')+'";window.LXQ='+json.dumps(quiz(en),ensure_ascii=False)+';window.LXG='+json.dumps(glos(en),ensure_ascii=False)+';window.LXK='+json.dumps({k: v[1 if en else 0] for k, v in runpy.run_path(str(B/'lx'/'crianca.py'))['K'].items()},ensure_ascii=False)+';</script>\n'
          '<script>window.LXD='+json.dumps(D,ensure_ascii=False)+';window.LXT='+json.dumps(T,ensure_ascii=False)+
          ';</script>\n<script>'+(B/'lx'/'lx.js').read_text()+'</script>\n<script>'+(B/'lx'/'qz.js').read_text()+'</script>\n<script>'+(B/'lx'/'gl.js').read_text()+'</script>\n')
    tail = tail.replace('<script>\n{', js+'<script>\n{', 1)
    tail = tail.replace('</body>', LANG_JS+DOWN_JS.replace('FILE', 'blueprint-v{{VERSAO}}-en.html' if en else 'blueprint-v{{VERSAO}}.html')+'</body>', 1)
    out += tail
    out = re.sub(r'<!--FILE:([^>]+?)-->', inc_en if en else inc, out)
    if en:
        ui = runpy.run_path(str(B/'lx'/'ui_en.py'))['UI']
        miss = []
        for pt, e in ui:
            if pt not in out: miss.append(pt[:70])
            out = out.replace(pt, e)
        if miss: print('UI EN nao encontrado:', *miss, sep='\n  ')
    out = out.replace('{{VERSAO}}', (B/'VERSION').read_text().strip())
    if en:
        (OUT/'en').mkdir(exist_ok=True)
        (OUT/'en'/'index.html').write_text(out)
    else:
        (OUT/'index.html').write_text(out)
    return len(out)

print('pt', build('pt'))
print('en', build('en'))
