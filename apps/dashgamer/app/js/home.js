/* Home: faz o painel inteiro caber na primeira tela (sem rolar).
   Mede a altura livre (janela - cabecalho - rodape) e, se a home
   for mais alta, aplica zoom para encolher tudo por igual.
   Em tela estreita (tablet/celular) nao faz nada: la a pagina rola. */
(function () {
    var home = document.querySelector('.home');
    if (!home) return;

    function ajustar() {
        home.style.zoom = '';
        document.documentElement.style.removeProperty('--home-z');
        if (window.innerWidth <= 1024) return;

        var rodape = document.querySelector('.rodape-site');
        var topo   = home.getBoundingClientRect().top + window.scrollY;
        var livre  = window.innerHeight - topo - (rodape ? rodape.offsetHeight : 0) - 24;

        /* 3 passadas: com zoom a largura muda e a altura acompanha */
        var z = 1;
        for (var i = 0; i < 3; i++) {
            var alto = home.getBoundingClientRect().height;
            z = Math.max(0.6, Math.min(1, z * livre / alto));
            home.style.zoom = z < 1 ? z.toFixed(3) : '';
        }
        /* Cabecalho acompanha a largura encolhida da home */
        document.documentElement.style.setProperty('--home-z', z.toFixed(3));
    }

    window.addEventListener('resize', ajustar);
    window.addEventListener('load', ajustar);
    ajustar();
})();
