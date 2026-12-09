/* Tela de cartas: filtros, busca, ordenação, tilt 3D e virar carta. */
(function () {
    'use strict';

    var colecao = document.getElementById('colecao');
    if (!colecao) return;

    var cartas    = Array.prototype.slice.call(colecao.querySelectorAll('.carta'));
    var busca     = document.getElementById('busca');
    var ordem     = document.getElementById('ordem');
    var resultado = document.getElementById('resultado');
    var vazio     = document.getElementById('vazio');
    var calmo     = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    var estado = { filtro: 'todos', busca: '', ordem: 'ranking' };

    function normalizar(txt) {
        return (txt || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
    }

    function passaFiltro(carta) {
        if (estado.filtro === 'todos')    return true;
        if (estado.filtro === 'lendario') return carta.dataset.raridade === 'lendario';
        return carta.dataset.categoria === estado.filtro;
    }

    function comparar(a, b) {
        var da = a.dataset, db = b.dataset;
        switch (estado.ordem) {
            case 'nome':       return da.nome.localeCompare(db.nome, 'pt-BR');
            case 'plataforma': return da.plataforma.localeCompare(db.plataforma, 'pt-BR') || da.pos - db.pos;
            case 'zerado':     return db.zerado - da.zerado || da.pos - db.pos;
            default:           return da.pos - db.pos;
        }
    }

    function aplicar() {
        var termo = normalizar(estado.busca);
        var visiveis = 0;

        cartas.sort(comparar).forEach(function (carta) {
            colecao.appendChild(carta);
            var ok = passaFiltro(carta) && (!termo || normalizar(carta.dataset.busca).indexOf(termo) !== -1);
            carta.hidden = !ok;
            carta.classList.remove('surgir');
            if (ok) { carta.style.setProperty('--i', Math.min(visiveis, 20)); visiveis++; }
        });

        void colecao.offsetWidth;
        cartas.forEach(function (c) { if (!c.hidden) c.classList.add('surgir'); });

        resultado.textContent = 'Mostrando ' + visiveis + ' de ' + cartas.length + ' cartas';
        vazio.hidden = visiveis !== 0;
    }

    document.querySelectorAll('.insignia').forEach(function (btn) {
        btn.addEventListener('click', function () {
            estado.filtro = btn.dataset.filtro;
            document.querySelectorAll('.insignia').forEach(function (b) {
                b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
            });
            aplicar();
        });
    });

    var timer;
    busca.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () { estado.busca = busca.value; aplicar(); }, 120);
    });

    ordem.addEventListener('change', function () { estado.ordem = ordem.value; aplicar(); });

    document.addEventListener('keydown', function (ev) {
        var digitando = /INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName);
        if (ev.key === '/' && !digitando) { ev.preventDefault(); busca.focus(); }
        if (ev.key === 'Escape' && document.activeElement === busca) {
            busca.value = ''; estado.busca = ''; aplicar(); busca.blur();
        }
    });

    /* ---------- Tilt 3D e brilho que segue o mouse ---------- */

    cartas.forEach(function (carta) {
        carta.addEventListener('pointermove', function (ev) {
            if (ev.pointerType !== 'mouse' || calmo || carta.classList.contains('virada')) return;
            var r = carta.getBoundingClientRect();
            var x = (ev.clientX - r.left) / r.width;
            var y = (ev.clientY - r.top) / r.height;
            carta.style.setProperty('--rx', ((.5 - y) * 14).toFixed(2) + 'deg');
            carta.style.setProperty('--ry', ((x - .5) * 18).toFixed(2) + 'deg');
            carta.style.setProperty('--mx', (x * 100).toFixed(1) + '%');
            carta.style.setProperty('--my', (y * 100).toFixed(1) + '%');
        });
        carta.addEventListener('pointerleave', function () {
            carta.style.setProperty('--rx', '0deg');
            carta.style.setProperty('--ry', '0deg');
            carta.style.setProperty('--mx', '50%');
            carta.style.setProperty('--my', '50%');
        });
    });

    /* ---------- Virar carta: clique OU 5s com o mouse em cima ---------- */

    var ESPERA = 5000;

    function virar(carta, estado, auto) {
        carta.classList.toggle('virada', estado);
        carta.classList.remove('contando');
        carta.dataset.auto = auto ? '1' : '';
        carta.style.setProperty('--rx', '0deg');
        carta.style.setProperty('--ry', '0deg');
    }

    colecao.addEventListener('click', function (ev) {
        var btn = ev.target.closest('[data-virar]');
        if (!btn) return;
        var carta = btn.closest('.carta');
        clearTimeout(carta._t);
        virar(carta, !carta.classList.contains('virada'), false);
    });

    if (!calmo) {
        cartas.forEach(function (carta) {
            carta.addEventListener('pointerenter', function (ev) {
                if (ev.pointerType !== 'mouse' || carta.classList.contains('virada')) return;
                carta.classList.add('contando');
                clearTimeout(carta._t);
                carta._t = setTimeout(function () { virar(carta, true, true); }, ESPERA);
            });
            carta.addEventListener('pointerleave', function (ev) {
                if (ev.pointerType !== 'mouse') return;
                clearTimeout(carta._t);
                carta.classList.remove('contando');
                if (carta.dataset.auto === '1') virar(carta, false, false);
            });
        });
    }

    aplicar();
})();
