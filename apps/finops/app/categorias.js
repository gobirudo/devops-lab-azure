// =====================================================================
// categorias.js = quadro "Gastos por categoria": Barras ou Rosca
// Os dados vem das proprias barras (data-nome / data-valor em cada <li>).
// Rosca: as 6 maiores categorias com cor + "Outros" (o resto, em cinza).
// Cores em ordem fixa (nunca sorteadas): a maior e sempre azul, etc.
// =====================================================================

(function () {
  var barras = document.querySelector('.painel-categorias .barras');
  var rosca = document.getElementById('rosca');
  if (!barras || !rosca) { return; }
  var NS = 'http://www.w3.org/2000/svg';

  // Paleta testada para daltonismo (claro / escuro), na ordem
  var CORES_CLARO  = ['#257de0', '#f47230', '#00b894', '#f2a600', '#ee7fac', '#6a4ce2'];
  var CORES_ESCURO = ['#338ced', '#e76624', '#00a888', '#d28e05', '#e24d8b', '#9887ef'];
  var CINZA = '#9aa4b1';

  function reais(v) {
    return 'R$ ' + v.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  function criar(tag, attrs) {
    var el = document.createElementNS(NS, tag);
    for (var k in attrs) { el.setAttribute(k, attrs[k]); }
    return el;
  }

  // Le os dados das barras (ja vem do maior para o menor? garante ordenando)
  var dados = [];
  barras.querySelectorAll('li[data-valor]').forEach(function (li) {
    dados.push({ nome: li.getAttribute('data-nome'), valor: parseFloat(li.getAttribute('data-valor')) || 0 });
  });
  dados.sort(function (a, b) { return b.valor - a.valor; });
  if (dados.length > 7) {                       // 6 maiores + "Outros"
    var resto = dados.slice(6).reduce(function (s, d) { return s + d.valor; }, 0);
    dados = dados.slice(0, 6).concat([{ nome: 'Outros', valor: resto, outros: true }]);
  }
  var total = dados.reduce(function (s, d) { return s + d.valor; }, 0);

  function desenhar() {
    rosca.innerHTML = '';
    if (!total) { rosca.innerHTML = '<p class="vazio">Nenhum gasto neste mes</p>'; return; }
    var cores = document.documentElement.hasAttribute('data-escuro') ? CORES_ESCURO : CORES_CLARO;

    // Rosca = circulos com "stroke" grosso; cada fatia e um pedaco do contorno
    // Desenho feito em 170x170 (viewBox) e mostrado no tamanho que couber:
    // altura livre do quadro (entre 80 e 130)
    var T = 170, R = 62, ESP = 22;              // tamanho, raio, espessura
    var volta = 2 * Math.PI * R;
    // Rosca a ESQUERDA e legenda a DIREITA (lado a lado): cabe em quadro baixo
    var tela = Math.max(80, Math.min(130, rosca.clientHeight - 8));
    var svg = criar('svg', { width: tela, height: tela, viewBox: '0 0 ' + T + ' ' + T, class: 'rosca-svg' });
    var andou = 0;
    dados.forEach(function (d, i) {
      var cor = d.outros ? CINZA : cores[i];
      var pedaco = d.valor / total * volta;
      var c = criar('circle', {
        cx: T / 2, cy: T / 2, r: R, fill: 'none', stroke: cor, 'stroke-width': ESP,
        'stroke-dasharray': Math.max(0, pedaco - 2) + ' ' + (volta - Math.max(0, pedaco - 2)),   // 2px de folga entre fatias
        'stroke-dashoffset': -andou,
        transform: 'rotate(-90 ' + T / 2 + ' ' + T / 2 + ')',
        class: 'fatia'
      });
      var dica = criar('title', {});
      dica.textContent = d.nome + ': ' + reais(d.valor) + ' (' + Math.round(d.valor / total * 100) + '%)';
      c.appendChild(dica);
      svg.appendChild(c);
      andou += pedaco;
      d.cor = cor;
    });
    // Total no meio
    var t1 = criar('text', { x: T / 2, y: T / 2 - 2, 'text-anchor': 'middle', class: 'rosca-rotulo' });
    t1.textContent = 'total';
    var t2 = criar('text', { x: T / 2, y: T / 2 + 16, 'text-anchor': 'middle', class: 'rosca-total' });
    t2.textContent = reais(total).replace(',00', '');
    svg.appendChild(t1); svg.appendChild(t2);
    rosca.appendChild(svg);

    // Legenda: cor + nome + valor + %
    var lista = document.createElement('ul');
    lista.className = 'rosca-legenda';
    dados.forEach(function (d) {
      var li = document.createElement('li');
      li.innerHTML = '<i style="background:' + d.cor + '"></i><span></span><b>' + reais(d.valor) + '</b>';
      li.title = d.nome + ': ' + Math.round(d.valor / total * 100) + '%';
      li.querySelector('span').textContent = d.nome;
      lista.appendChild(li);
    });
    rosca.appendChild(lista);
  }

  function mostrar(tipo) {
    barras.hidden = tipo === 'rosca';
    // No modo rosca o total aparece no meio dela: esconde o resumo de cima
    barras.closest('.painel').classList.toggle('modo-rosca', tipo === 'rosca');
    rosca.hidden = tipo !== 'rosca';
    if (tipo === 'rosca') { desenhar(); }
  }

  var tipo = tipoGrafico(document.querySelector('.painel-categorias .painel-titulo'), 'categorias',
    [['barras', 'Barras'], ['rosca', 'Rosca']], 'barras', mostrar);
  mostrar(tipo);
  // Trocar de tema redesenha (tema.js dispara "resize")
  window.addEventListener('resize', function () { if (!rosca.hidden) { desenhar(); } });
})();
