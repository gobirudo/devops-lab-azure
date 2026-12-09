// =====================================================================
// tipo-grafico.js = botaozinho em cima do grafico para escolher o TIPO
// (ex.: Linha | Area | Barras). A escolha fica salva no navegador
// (localStorage), entao na proxima vez o grafico ja abre do jeito escolhido.
// Usado pelo painel.js, projecao.js e categorias.js.
//
// Uso: var tipo = tipoGrafico(tituloDoQuadro, 'chave', [['linha','Linha'],...], 'linha', function (novo) {...});
// =====================================================================

window.tipoGrafico = function (titulo, chave, opcoes, padrao, aoMudar) {
  var salvo = localStorage.getItem('grafico-' + chave);
  var valido = opcoes.some(function (o) { return o[0] === salvo; });
  var atual = valido ? salvo : padrao;

  var grupo = document.createElement('div');
  grupo.className = 'tipo-grafico';
  grupo.setAttribute('role', 'group');
  grupo.setAttribute('aria-label', 'Tipo de grafico');

  opcoes.forEach(function (o) {
    var b = document.createElement('button');
    b.type = 'button';
    b.textContent = o[1];
    b.setAttribute('aria-pressed', o[0] === atual ? 'true' : 'false');
    b.addEventListener('click', function () {
      atual = o[0];
      localStorage.setItem('grafico-' + chave, atual);
      grupo.querySelectorAll('button').forEach(function (x) { x.setAttribute('aria-pressed', 'false'); });
      b.setAttribute('aria-pressed', 'true');
      aoMudar(atual);
    });
    grupo.appendChild(b);
  });
  titulo.appendChild(grupo);
  return atual;
};

// Degrade para o modo AREA: forte em cima (perto da linha) e some embaixo.
// Assim duas areas uma em cima da outra nao viram uma mancha marrom.
// A cor vem do CSS (.degrade-gasto stop { stop-color: ... }).
window.degradeArea = function (svg, id, classe) {
  var NS = 'http://www.w3.org/2000/svg';
  var defs = svg.querySelector('defs') || svg.insertBefore(document.createElementNS(NS, 'defs'), svg.firstChild);
  var g = document.createElementNS(NS, 'linearGradient');
  g.setAttribute('id', id);
  g.setAttribute('x1', '0'); g.setAttribute('y1', '0');
  g.setAttribute('x2', '0'); g.setAttribute('y2', '1');
  g.setAttribute('class', 'degrade-' + classe);
  [['0', '.22'], ['1', '0']].forEach(function (p) {
    var s = document.createElementNS(NS, 'stop');
    s.setAttribute('offset', p[0]);
    s.setAttribute('stop-opacity', p[1]);
    g.appendChild(s);
  });
  defs.appendChild(g);
  return 'url(#' + id + ')';
};
