import html, re, pathlib, sys, json, runpy
# Gera index.html (PT) e en/index.html (EN).
# EN: partes de parts-en/ (se faltar, usa a PT), dicionario com lx/dict_en.py, interface com lx/ui_en.py
B = pathlib.Path(sys.argv[1])
# 2o argumento opcional: pasta de saida (no repo = docs/blueprint)
OUT = pathlib.Path(sys.argv[2]) if len(sys.argv) > 2 else B
def inc(m):
    rel = m.group(1); p = B/'arquivos'/rel
    t = p.read_text()
    n = t.count('\n')
    return ('<details class="aula arq"><summary>Arquivo completo: '+html.escape(rel)+' ('+str(n)+' linhas)</summary><div>'
            '<pre><code>'+html.escape(t)+'</code></pre></div></details>')
def inc_en(m):
    return inc(m).replace('Arquivo completo: ','Full file: ').replace(' linhas)</summary>',' lines)</summary>')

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
    out += '<div class="faixa" id="guias">Guias de referência: Linux, Ansible e Docker</div>'
    out += (B/'lx'/'guias.html').read_text()
    tail = (B/'tail.html').read_text()
    mp = runpy.run_path(str(B/'lx'/'mapas.py'))
    M = {k: v[1 if en else 0] for k, v in mp['MAPA'].items()}
    js = ('<script>window.LXM='+json.dumps(M,ensure_ascii=False)+';window.LXTR='+json.dumps(mp['TRILHAS'])+';window.LXL="'+('en' if en else 'pt')+'";</script>\n'
          '<script>window.LXD='+json.dumps(D,ensure_ascii=False)+';window.LXT='+json.dumps(T,ensure_ascii=False)+
          ';</script>\n<script>'+(B/'lx'/'lx.js').read_text()+'</script>\n')
    tail = tail.replace('<script>\n{', js+'<script>\n{', 1)
    tail = tail.replace('</body>', LANG_JS+DOWN_JS.replace('FILE', 'blueprint-v13-en.html' if en else 'blueprint-v13.html')+'</body>', 1)
    out += tail
    out = re.sub(r'<!--FILE:([^>]+?)-->', inc_en if en else inc, out)
    if en:
        ui = runpy.run_path(str(B/'lx'/'ui_en.py'))['UI']
        miss = []
        for pt, e in ui:
            if pt not in out: miss.append(pt[:70])
            out = out.replace(pt, e)
        if miss: print('UI EN nao encontrado:', *miss, sep='\n  ')
        (OUT/'en').mkdir(exist_ok=True)
        (OUT/'en'/'index.html').write_text(out)
    else:
        (OUT/'index.html').write_text(out)
    return len(out)

print('pt', build('pt'))
print('en', build('en'))
