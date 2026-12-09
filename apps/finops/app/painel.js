// =====================================================================
// painel.js = desenha o grafico "Linha do tempo"
// SVG puro, sem biblioteca. Duas VISOES (botao Geral | Cartao no titulo):
//   Geral  = gasto x economia x investido (dados-linha)
//   Cartao = fatura do cartao mes a mes: total, Juan, Vivian (dados-cartao)
//            + linha da media e se a fatura subiu ou desceu
// Outro botao troca o tipo: Linha | Area | Barras (tipo-grafico.js)
// Passar o mouse mostra os valores do mes (tooltip).
// =====================================================================

(function () {
  var caixa = document.getElementById('grafico');
  var NS = 'http://www.w3.org/2000/svg';
  var quadro = caixa.closest('.painel');
  var legenda = quadro.querySelector('.legenda');

  // As duas visoes: de onde vem os dados e quais linhas desenhar
  // (campo do JSON, classe CSS da cor, nome na legenda)
  // Nomes das pessoas do cartao deste usuario: {1: 'Juan', 2: 'Vivian', 3: '...'}
  var NOMES = JSON.parse((document.getElementById('nomes-pessoas') || {}).textContent || '{}');
  if (!NOMES[1]) { NOMES[1] = 'Eu'; }
  var VISOES = {
    geral: {
      dados: JSON.parse(document.getElementById('dados-linha').textContent),
      series: [['gasto', 'gasto', 'Gasto'], ['economia', 'economia', 'Economia'], ['investido', 'investido', 'Investido']]
    },
    cartao: {
      dados: JSON.parse(document.getElementById('dados-cartao').textContent),
      series: [['fatura', 'fatura', 'Fatura'], ['juan', 'juan', NOMES[1]]]
                .concat(NOMES[2] ? [['vivian', 'vivian', NOMES[2]]] : [])
    }
  };
  var titulo = quadro.querySelector('.painel-titulo');

  // Visao e tipo escolhidos (salvos no navegador). Trocar = redesenhar.
  var visao = tipoGrafico(titulo, 'linha-visao',
    [['geral', 'Geral'], ['cartao', 'Cartao']], 'geral',
    function (nova) { visao = nova; desenhar(); });
  var tipo = tipoGrafico(titulo, 'linha-tempo',
    [['linha', 'Linha'], ['area', 'Area'], ['barras', 'Barras']], 'linha',
    function (novo) { tipo = novo; desenhar(); });
  // Prazo do grafico: 6m | 12m (sempre termina no mes de hoje; o PHP manda 12)
  var prazo = parseInt(tipoGrafico(titulo, 'linha-prazo',
    [['6', '6m'], ['12', '12m']], '12',
    function (novo) { prazo = parseInt(novo, 10); desenhar(); }), 10);
  // Os botoes seguintes ficam colados no 1o, nao empurrados para a direita
  titulo.querySelectorAll('.tipo-grafico')[1].classList.add('tipo-colado');
  titulo.querySelectorAll('.tipo-grafico')[2].classList.add('tipo-colado');

  // Formata dinheiro: 1234.5 -> "R$ 1.234,50"
  function reais(v) {
    return 'R$ ' + v.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  // Atalho para criar um elemento SVG com atributos
  function criar(tag, attrs) {
    var el = document.createElementNS(NS, tag);
    for (var k in attrs) { el.setAttribute(k, attrs[k]); }
    return el;
  }

  // Legenda + (na visao Cartao) a tendencia: ultimo mes x mes anterior
  function montarLegenda(dados, series, media) {
    var html = series.map(function (s) {
      return '<span><i class="leg leg-' + s[1] + '"></i>' + s[2] + '</span>';
    }).join('');
    if (visao === 'cartao') {
      html += '<span><i class="leg leg-media"></i>Media ' + reais(media) + '</span>';
      var ult = dados[dados.length - 1], ant = dados[dados.length - 2];
      if (ant && ant.fatura > 0) {
        var dif = ult.fatura - ant.fatura;
        var pct = Math.round(dif / ant.fatura * 100);
        var subiu = dif > 0;
        html += '<span class="tendencia ' + (subiu ? 'tend-sobe' : 'tend-desce') + '">' +
                (subiu ? '&#9650; ' : '&#9660; ') + reais(Math.abs(dif)) +
                ' (' + (subiu ? '+' : '') + pct + '%) vs ' + ant.mes + '</span>';
      }
    }
    legenda.innerHTML = html;
  }

  function desenhar() {
    var dados = VISOES[visao].dados.slice(-prazo);
    document.getElementById('tempo-prazo').textContent = 'ultimos ' + prazo + ' meses';
    var series = VISOES[visao].series;
    // Media da fatura (so meses que tem fatura) - linha tracejada cinza
    var comFatura = dados.filter(function (d) { return d.fatura > 0; });
    var media = comFatura.length ? comFatura.reduce(function (s, d) { return s + d.fatura; }, 0) / comFatura.length : 0;
    montarLegenda(dados, series, media);
    caixa.innerHTML = '';
    // Classe no quadro: a legenda vira quadradinho no modo barras (CSS)
    quadro.classList.toggle('modo-barras', tipo === 'barras');
    var L = caixa.clientWidth, A = caixa.clientHeight;
    // Celular (grafico estreito): sem rotulos na direita, mes sim mes nao
    var pequeno = L < 560;
    var m = pequeno ? { cima: 12, dir: 22, baixo: 26, esq: 62 }
                    : { cima: 16, dir: 170, baixo: 28, esq: 72 };   // margens (dir = espaco p/ rotulos)
    var w = L - m.esq - m.dir, h = A - m.cima - m.baixo;

    // Escala vertical: do menor (ou 0) ao maior valor, arredondada para
    // numeros "redondos" (ex.: de 1.000 em 1.000) para a grade ficar facil de ler
    var valores = [];
    dados.forEach(function (d) { series.forEach(function (s) { valores.push(d[s[0]]); }); });
    var menor = Math.min(0, Math.min.apply(null, valores));
    var maior = Math.max.apply(null, valores) || 1000;   // tudo zerado (conta nova): grade de 0 a 1.000
    var bruto = (maior - menor) / 4;
    var base = Math.pow(10, Math.floor(Math.log10(bruto)));
    var passo = [1, 2, 2.5, 5, 10].map(function (f) { return f * base; })
                .filter(function (p) { return p >= bruto; })[0];
    var min = Math.floor(menor / passo) * passo;
    var max = Math.ceil(maior / passo) * passo;
    // Posicao do mes: nas barras cada mes e uma "faixa" e o grupo fica no meio dela
    var faixa = w / dados.length;
    function x(i) {
      if (tipo === 'barras') { return m.esq + (i + 0.5) * faixa; }
      return m.esq + (dados.length === 1 ? w / 2 : i * w / (dados.length - 1));
    }
    function y(v) { return m.cima + h - (v - min) / (max - min) * h; }

    var svg = criar('svg', { width: L, height: A, class: 'svg-grafico' });

    // Linhas de grade (uma por passo) + valores no eixo da esquerda
    for (var v = min; v <= max + 0.001; v += passo) {
      var yy = y(v);
      svg.appendChild(criar('line', { x1: m.esq, x2: m.esq + w, y1: yy, y2: yy, class: 'grade' }));
      var t = criar('text', { x: m.esq - 10, y: yy + 4, class: 'eixo', 'text-anchor': 'end' });
      t.textContent = 'R$ ' + Math.round(v).toLocaleString('pt-BR');
      svg.appendChild(t);
    }
    // Linha do zero mais forte (quando tem economia negativa)
    if (min < 0) {
      svg.appendChild(criar('line', { x1: m.esq, x2: m.esq + w, y1: y(0), y2: y(0), class: 'zero' }));
    }
    // Nome dos meses embaixo
    dados.forEach(function (d, i) {
      if (pequeno && (dados.length - 1 - i) % 2) { return; }   // celular: so meses alternados
      var t = criar('text', { x: x(i), y: A - 8, class: 'eixo', 'text-anchor': 'middle' });
      t.textContent = d.mes;
      svg.appendChild(t);
    });

    // Base das areas e das barras: o zero (ou o fundo do grafico)
    var yBase = y(Math.max(min, 0));

    // BARRAS: 3 barrinhas lado a lado por mes, 2px de espaco entre elas
    var larg = Math.min(26, faixa * 0.7 / 3);
    function barras(campo, classe, n) {
      dados.forEach(function (d, i) {
        var bx = x(i) - larg * 1.5 + n * larg;
        var topo = Math.min(y(d[campo]), yBase);
        var alt = Math.max(1, Math.abs(y(d[campo]) - yBase));
        svg.appendChild(criar('rect', { x: bx + 1, y: topo, width: Math.max(2, larg - 2), height: alt,
                                        rx: 3, class: 'barra-g ' + classe }));
      });
    }

    // Desenha uma serie (linha + bolinhas). No modo area pinta embaixo da linha.
    function serie(campo, classe, n) {
      if (tipo === 'barras') { barras(campo, classe, n); return; }
      if (tipo === 'area') {
        var area = dados.map(function (d, i) { return x(i) + ',' + y(d[campo]); });
        area.unshift(x(0) + ',' + yBase);
        area.push(x(dados.length - 1) + ',' + yBase);
        svg.appendChild(criar('polygon', { points: area.join(' '), class: 'area',
                                           fill: degradeArea(svg, 'deg-tempo-' + classe, classe) }));
      }
      var pontos = dados.map(function (d, i) { return x(i) + ',' + y(d[campo]); }).join(' ');
      svg.appendChild(criar('polyline', { points: pontos, class: 'linha ' + classe }));
      dados.forEach(function (d, i) {
        svg.appendChild(criar('circle', { cx: x(i), cy: y(d[campo]), r: 4, class: 'ponto ' + classe }));
      });
    }
    // Visao Cartao: linha horizontal da media (fica atras das series)
    if (visao === 'cartao' && media > 0) {
      svg.appendChild(criar('line', { x1: m.esq, x2: m.esq + w, y1: y(media), y2: y(media), class: 'media' }));
    }
    series.forEach(function (s, n) { serie(s[0], s[1], n); });

    // Rotulos no ultimo ponto de cada linha. Ordena de cima para baixo e,
    // se dois ficarem colados (menos de 16px), empurra o de baixo para baixo.
    var ult = dados[dados.length - 1];
    var rotulos = series.map(function (s) {
      return { texto: s[2] + ' ' + reais(ult[s[0]]), y: y(ult[s[0]]) + 4 };
    }).sort(function (a, b) { return a.y - b.y; });
    for (var r = 1; r < rotulos.length; r++) {
      if (rotulos[r].y - rotulos[r - 1].y < 16) { rotulos[r].y = rotulos[r - 1].y + 16; }
    }
    // Nas barras o rotulo fica depois do ultimo grupo (e na altura da barra)
    var xRotulo = x(dados.length - 1) + (tipo === 'barras' ? larg * 1.5 + 8 : 10);
    if (pequeno) { rotulos = []; }   // celular: valores aparecem na legenda/dica ao tocar
    rotulos.forEach(function (rt) {
      var t = criar('text', { x: xRotulo, y: rt.y, class: 'rotulo' });
      t.textContent = rt.texto;
      svg.appendChild(t);
    });

    // Tooltip: linha vertical + caixinha com os valores do mes mais perto do mouse
    var guia = criar('line', { y1: m.cima, y2: m.cima + h, class: 'guia', visibility: 'hidden' });
    svg.appendChild(guia);
    var dica = document.createElement('div');
    dica.className = 'dica-grafico';
    caixa.appendChild(svg);
    caixa.appendChild(dica);

    // pointer = mouse E dedo (no celular: tocar/arrastar no grafico mostra o mes)
    function mostrarDica(ev) {
      var r = svg.getBoundingClientRect();
      var px = ev.clientX - r.left;
      // Mes mais perto do mouse (serve para linha e para barras)
      var i = 0;
      dados.forEach(function (d, k) { if (Math.abs(px - x(k)) < Math.abs(px - x(i))) { i = k; } });
      var d = dados[i];
      guia.setAttribute('x1', x(i)); guia.setAttribute('x2', x(i));
      guia.setAttribute('visibility', 'visible');
      dica.innerHTML = '<b>' + d.mes + '</b>' + series.map(function (s) {
        return '<span><i class="leg leg-' + s[1] + '"></i>' + s[2] + ' ' + reais(d[s[0]]) + '</span>';
      }).join('') + (visao === 'cartao' && d.tia > 0 && NOMES[3] ? '<span>' + NOMES[3] + ' ' + reais(d.tia) + '</span>' : '');
      dica.style.display = 'block';
      // Caixinha do lado direito do ponto (ou do esquerdo, se nao couber)
      var esq = x(i) + 12;
      if (esq + dica.offsetWidth > L) { esq = x(i) - dica.offsetWidth - 12; }
      dica.style.left = esq + 'px';
      dica.style.top = m.cima + 'px';
    }
    svg.addEventListener('pointermove', mostrarDica);
    svg.addEventListener('pointerdown', mostrarDica);
    svg.addEventListener('pointerleave', function () {
      guia.setAttribute('visibility', 'hidden');
      dica.style.display = 'none';
    });
  }

  desenhar();
  // Redesenha se a janela mudar de tamanho
  window.addEventListener('resize', desenhar);
})();
