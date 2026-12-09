/* Comum a todas as páginas: temas, layout, partículas, contadores e capas quebradas. */
(function () {
    'use strict';

    var raiz  = document.documentElement;
    var calmo = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function salvar(chave, valor) {
        try { localStorage.setItem(chave, valor); } catch (e) {}
    }

    /* ---------- Temas e layouts (troca cinematográfica) ---------- */

    function sincronizar(seletor, atributo) {
        document.querySelectorAll(seletor).forEach(function (b) {
            b.setAttribute('aria-pressed', b.dataset[atributo] === raiz.dataset[atributo] ? 'true' : 'false');
        });
    }

    function trocar(ev, atributo, valor, chave, seletor) {
        if (raiz.dataset[atributo] === valor) return;
        raiz.style.setProperty('--cx', ev.clientX + 'px');
        raiz.style.setProperty('--cy', ev.clientY + 'px');

        var mudar = function () {
            raiz.dataset[atributo] = valor;
            sincronizar(seletor, atributo);
            atualizarSeletor();
            lerCorParticula();
        };

        if (document.startViewTransition && !calmo) document.startViewTransition(mudar);
        else mudar();
        salvar(chave, valor);
    }

    /* Lista suspensa de temas */
    var botaoSel = document.getElementById('seletor-botao');
    var listaSel = document.getElementById('seletor-lista');

    function abrirLista(abrir) {
        if (!botaoSel) return;
        listaSel.hidden = !abrir;
        botaoSel.setAttribute('aria-expanded', abrir ? 'true' : 'false');
    }

    function atualizarSeletor() {
        if (!botaoSel) return;
        var atual = document.querySelector('.tema-btn[data-tema="' + raiz.dataset.tema + '"]');
        document.getElementById('seletor-nome').textContent = atual ? atual.dataset.nome : 'Tema';
        document.getElementById('seletor-orbe').className = 'orbe orbe-' + raiz.dataset.tema;
    }

    if (botaoSel) {
        botaoSel.addEventListener('click', function (ev) {
            ev.stopPropagation();
            abrirLista(listaSel.hidden);
        });
        document.addEventListener('click', function (ev) {
            if (!listaSel.hidden && !listaSel.contains(ev.target)) abrirLista(false);
        });
        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && !listaSel.hidden) { abrirLista(false); botaoSel.focus(); }
        });
    }

    document.querySelectorAll('.tema-btn').forEach(function (b) {
        b.addEventListener('click', function (ev) {
            abrirLista(false);
            trocar(ev, 'tema', b.dataset.tema, 'gg-tema', '.tema-btn');
        });
    });
    atualizarSeletor();
    document.querySelectorAll('.layout-btn').forEach(function (b) {
        b.addEventListener('click', function (ev) { trocar(ev, 'layout', b.dataset.layout, 'gg-layout', '.layout-btn'); });
    });
    sincronizar('.tema-btn', 'tema');
    sincronizar('.layout-btn', 'layout');

    /* ---------- Contadores ---------- */

    document.querySelectorAll('[data-alvo]').forEach(function (el) {
        var alvo  = parseFloat(el.dataset.alvo) || 0;
        var casas = parseInt(el.dataset.casas || '0', 10);
        var fmt   = function (v) {
            return v.toLocaleString('pt-BR', { minimumFractionDigits: casas, maximumFractionDigits: casas });
        };
        if (calmo) { el.textContent = fmt(alvo); return; }

        var inicio = null, dur = 1600;
        function passo(t) {
            if (!inicio) inicio = t;
            var p = Math.min((t - inicio) / dur, 1);
            el.textContent = fmt(alvo * (1 - Math.pow(1 - p, 3)));
            if (p < 1) requestAnimationFrame(passo);
        }
        requestAnimationFrame(passo);
    });

    /* ---------- Partículas ---------- */

    var canvas = document.getElementById('particulas');
    var ctx    = canvas ? canvas.getContext('2d') : null;
    var cor     = '255, 255, 255';
    var emojis  = [];
    var sentido = 1;   /* 1 sobe, -1 cai */
    var pontos  = [];

    function lerCorParticula() {
        var css = getComputedStyle(raiz);
        var v = css.getPropertyValue('--particula').trim();
        if (v) cor = v.replace(/"/g, '');
        var e = css.getPropertyValue('--particula-emoji').trim().replace(/["']/g, '');
        var novos = e ? e.split(/\s+/) : [];
        var s = parseInt(css.getPropertyValue('--particula-sentido'), 10) || 1;
        if (novos.join() !== emojis.join() || s !== sentido) {
            emojis = novos; sentido = s;
            if (ctx && !calmo) criarPontos();
        }
    }

    function dimensionar() {
        var dpr = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width  = innerWidth * dpr;
        canvas.height = innerHeight * dpr;
        canvas.style.width  = innerWidth + 'px';
        canvas.style.height = innerHeight + 'px';
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    }

    function criarPontos() {
        var comEmoji = emojis.length > 0;
        var total = comEmoji ? Math.round(Math.min(26, innerWidth / 55)) : Math.round(Math.min(90, innerWidth / 18));
        pontos = [];
        for (var i = 0; i < total; i++) {
            pontos.push({
                x: Math.random() * innerWidth, y: Math.random() * innerHeight,
                r: Math.random() * 1.8 + .4,
                vy: -sentido * (Math.random() * .35 + .12), vx: (Math.random() - .5) * .2,
                fase: Math.random() * Math.PI * 2,
                emoji: comEmoji ? emojis[Math.floor(Math.random() * emojis.length)] : null,
                tam: 12 + Math.random() * 12,
                giro: (Math.random() - .5) * .01, ang: Math.random() * Math.PI * 2
            });
        }
    }

    function desenhar(t) {
        ctx.clearRect(0, 0, innerWidth, innerHeight);
        for (var i = 0; i < pontos.length; i++) {
            var p = pontos[i];
            p.x += p.vx + (p.emoji ? Math.sin(t / 1400 + p.fase) * .25 : 0);
            p.y += p.vy;
            if (p.y < -30) { p.y = innerHeight + 30; p.x = Math.random() * innerWidth; }
            if (p.y > innerHeight + 30) { p.y = -30; p.x = Math.random() * innerWidth; }
            var a = .25 + .45 * (Math.sin(t / 900 + p.fase) * .5 + .5);
            if (p.emoji) {
                p.ang += p.giro;
                ctx.save();
                ctx.globalAlpha = .35 + a * .5;
                ctx.shadowBlur = 0;
                ctx.translate(p.x, p.y);
                ctx.rotate(Math.sin(p.ang) * .5);
                ctx.font = p.tam + 'px system-ui, "Apple Color Emoji", "Segoe UI Emoji", "Noto Color Emoji", sans-serif';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText(p.emoji, 0, 0);
                ctx.restore();
                continue;
            }
            ctx.beginPath();
            ctx.fillStyle = 'rgba(' + cor + ',' + a.toFixed(3) + ')';
            ctx.shadowColor = 'rgba(' + cor + ',.8)';
            ctx.shadowBlur = p.r * 6;
            ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
            ctx.fill();
        }
        requestAnimationFrame(desenhar);
    }

    lerCorParticula();
    if (ctx && !calmo) {
        dimensionar();
        criarPontos();
        requestAnimationFrame(desenhar);
        window.addEventListener('resize', function () { dimensionar(); criarPontos(); });
    }

    /* ---------- Botão voltar ao topo ---------- */

    var subir = document.getElementById('subir');
    if (subir) {
        var ticking = false;
        var checar = function () {
            subir.classList.toggle('visivel', window.scrollY > 500);
            ticking = false;
        };
        window.addEventListener('scroll', function () {
            if (!ticking) { ticking = true; requestAnimationFrame(checar); }
        }, { passive: true });
        subir.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: calmo ? 'auto' : 'smooth' });
        });
        checar();
    }

    /* ---------- Capa quebrada vira arte gerada ---------- */

    document.querySelectorAll('.arte img, .mini-capa img').forEach(function (img) {
        function falhou() {
            var caixa = img.closest('.arte, .mini-capa');
            caixa.classList.add('sem-imagem');
            caixa.style.removeProperty('--capa');
            img.remove();
        }
        if (img.complete && img.naturalWidth === 0) falhou();
        else img.addEventListener('error', falhou);
    });
})();
