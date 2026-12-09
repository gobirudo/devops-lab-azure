/* Player da home: YouTube IFrame API com controles próprios. */
(function () {
    'use strict';

    var caixa  = document.getElementById('player');
    var faixas = Array.prototype.slice.call(document.querySelectorAll('[data-faixa]'));
    if (!caixa || !faixas.length) return;

    var titulo = document.getElementById('player-titulo');
    var jogo   = document.getElementById('player-jogo');
    var botao  = caixa.querySelector('[data-acao="tocar"]');
    var atual  = 0;
    var player = null;

    function marcar(i) {
        atual = (i + faixas.length) % faixas.length;
        var f = faixas[atual];
        titulo.textContent = f.dataset.titulo;
        jogo.textContent   = f.dataset.jogo;
        faixas.forEach(function (b, n) { b.setAttribute('aria-current', n === atual ? 'true' : 'false'); });
        return f.dataset.yt;
    }

    function tocarFaixa(i) {
        var id = marcar(i);
        if (player && player.loadVideoById) player.loadVideoById(id);
    }

    window.onYouTubeIframeAPIReady = function () {
        player = new YT.Player('yt', {
            videoId: marcar(0),
            playerVars: { rel: 0, playsinline: 1, modestbranding: 1 },
            events: {
                /* vídeo bloqueado/removido: pula para a próxima */
                onError: function () { if (faixas.length > 1) tocarFaixa(atual + 1); },
                onStateChange: function (ev) {
                    var tocando = ev.data === YT.PlayerState.PLAYING;
                    caixa.classList.toggle('tocando', tocando);
                    botao.textContent = tocando ? '❚❚' : '▶';
                    if (ev.data === YT.PlayerState.ENDED) tocarFaixa(atual + 1);
                }
            }
        });
    };

    caixa.addEventListener('click', function (ev) {
        var faixa = ev.target.closest('[data-faixa]');
        if (faixa) {
            tocarFaixa(parseInt(faixa.dataset.faixa, 10));
            caixa.classList.remove('lista-aberta');
            return;
        }

        var acao = ev.target.closest('[data-acao]');
        if (acao && acao.dataset.acao === 'lista') {
            var aberta = caixa.classList.toggle('lista-aberta');
            document.getElementById('player-lista').setAttribute('aria-hidden', aberta ? 'false' : 'true');
            if (aberta) {
                var cur = caixa.querySelector('[aria-current="true"]');
                if (cur) cur.scrollIntoView({ block: 'nearest' });
            }
            return;
        }
        if (!acao || !player || !player.getPlayerState) return;
        if (acao.dataset.acao === 'anterior') tocarFaixa(atual - 1);
        if (acao.dataset.acao === 'proxima')  tocarFaixa(atual + 1);
        if (acao.dataset.acao === 'tocar') {
            if (player.getPlayerState() === YT.PlayerState.PLAYING) player.pauseVideo();
            else player.playVideo();
        }
    });

    var s = document.createElement('script');
    s.src = 'https://www.youtube.com/iframe_api';
    document.head.appendChild(s);
})();
