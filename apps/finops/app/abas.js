// =====================================================================
// abas.js = abas Painel | Contas | Cartao tipo "porta de correr"
// A pilula branca fica atras da aba ativa. Voce pode:
//   - CLICAR numa aba: a pilula desliza ate ela e depois abre a pagina
//   - SEGURAR a pilula e ARRASTAR: ao soltar, ela encaixa na aba mais
//     perto e abre aquela pagina
// Funciona com mouse e com o dedo (pointer events).
// =====================================================================

(function () {
  var abas = document.querySelector('.topo .abas');
  if (!abas) { return; }
  var links = Array.prototype.slice.call(abas.querySelectorAll('.aba'));
  var ativa = abas.querySelector('.aba-ativa');
  if (!ativa) { return; }

  // Links nao podem ser "arrastados" pelo navegador (senao aparece a imagem fantasma)
  links.forEach(function (l) { l.draggable = false; });

  // Cria a pilula e marca a caixa (o CSS tira o fundo branco da aba ativa)
  var pilula = document.createElement('span');
  pilula.className = 'pilula';
  abas.insertBefore(pilula, abas.firstChild);
  abas.classList.add('com-pilula');

  // Coloca a pilula em cima de uma aba (posicao e largura)
  function encaixar(aba) {
    pilula.style.width = aba.offsetWidth + 'px';
    pilula.style.transform = 'translateX(' + aba.offsetLeft + 'px)';
    links.forEach(function (l) { l.classList.toggle('sobre', l === aba); });
  }
  // Aba mais perto de uma posicao x (centro da pilula)
  function maisPerto(x) {
    var melhor = links[0], dist = Infinity;
    links.forEach(function (l) {
      var d = Math.abs(l.offsetLeft + l.offsetWidth / 2 - x);
      if (d < dist) { dist = d; melhor = l; }
    });
    return melhor;
  }
  // Desliza ate a aba e so depois troca de pagina (para ver a animacao)
  function irPara(aba) {
    encaixar(aba);
    if (aba !== ativa) {
      setTimeout(function () { window.location = aba.href; }, 120);
    }
  }

  // Comeca na aba ativa, sem animacao
  pilula.style.transition = 'none';
  encaixar(ativa);
  pilula.offsetWidth;                 // forca o navegador a aplicar
  pilula.style.transition = '';
  // Quando a fonte terminar de carregar a largura muda: reencaixa
  if (document.fonts) { document.fonts.ready.then(function () { encaixar(ativa); }); }
  window.addEventListener('resize', function () { encaixar(ativa); });

  // CLIQUE numa aba
  links.forEach(function (l) {
    l.addEventListener('click', function (ev) {
      ev.preventDefault();
      irPara(l);
    });
  });

  // ARRASTAR a pilula (ou a aba ativa, que esta em cima dela)
  var segurando = false, inicioX = 0, inicioPos = 0, moveu = false;
  function comecar(ev) {
    segurando = true; moveu = false;
    inicioX = ev.clientX;
    inicioPos = ativa.offsetLeft;
    pilula.classList.add('segurando');
    abas.setPointerCapture(ev.pointerId);
  }
  pilula.addEventListener('pointerdown', comecar);
  ativa.addEventListener('pointerdown', comecar);

  abas.addEventListener('pointermove', function (ev) {
    if (!segurando) { return; }
    var dx = ev.clientX - inicioX;
    if (Math.abs(dx) > 3) { moveu = true; }
    // Limita para a pilula nao sair da caixa
    var min = links[0].offsetLeft;
    var ultima = links[links.length - 1];
    var max = ultima.offsetLeft + ultima.offsetWidth - pilula.offsetWidth;
    var pos = Math.max(min, Math.min(max, inicioPos + dx));
    pilula.style.transform = 'translateX(' + pos + 'px)';
    var perto = maisPerto(pos + pilula.offsetWidth / 2);
    links.forEach(function (l) { l.classList.toggle('sobre', l === perto); });
  });

  abas.addEventListener('pointerup', function (ev) {
    if (!segurando) { return; }
    segurando = false;
    pilula.classList.remove('segurando');
    if (!moveu) { return; }           // foi so um clique: o "click" cuida
    var atual = new DOMMatrix(getComputedStyle(pilula).transform).m41;
    irPara(maisPerto(atual + pilula.offsetWidth / 2));
  });
})();
