// =====================================================================
// projecao.js = quadro "Projecao" do painel (calculo ao vivo)
// Pergunta: "se eu investir X por mes, rendendo Y% ao mes, quanto vou ter?"
// Conta de juros compostos, mes a mes:
//   saldo do mes = saldo anterior * (1 + taxa) + aporte
// Comeca do que ja esta investido (data-inicial, vem do PHP).
// O aporte comeca no SUGERIDO (80% da sobra media, calculado no index.php).
// Se voce digitar outro valor ("e se?"), ele fica salvo no navegador
// (localStorage) ate clicar em "voltar para a sugestao".
// E so ESTIMATIVA: o rendimento real muda todo mes.
// =====================================================================

(function () {
  var quadro = document.querySelector('.painel-projecao');
  if (!quadro) { return; }
  var inicial = parseFloat(quadro.dataset.inicial) || 0;   // ja investido
  var sugerido = parseFloat(quadro.dataset.sugerido) || 0; // aporte sugerido
  var campoAporte = document.getElementById('aporte');
  var campoTaxa   = document.getElementById('taxa');
  var caixa = document.getElementById('grafico-projecao');
  var NS = 'http://www.w3.org/2000/svg';
  // Botaozinho no titulo: Linha | Area (tipo-grafico.js). Trocar = recalcular.
  var tipo = tipoGrafico(caixa.closest('.painel').querySelector('.painel-titulo'), 'projecao',
    [['linha', 'Linha'], ['area', 'Area']], 'linha',
    function (novo) { tipo = novo; atualizar(); });
  var MESES = 24;

  // Painel e SO LEITURA: aporte = sugerido, rende 1% ao mes.
  // (Se um dia os campos voltarem para o HTML, eles passam a valer.)

  function reais(v) {
    return 'R$ ' + v.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  function criar(tag, attrs) {
    var el = document.createElementNS(NS, tag);
    for (var k in attrs) { el.setAttribute(k, attrs[k]); }
    return el;
  }

  // Calcula mes a mes: [{mes: 0..24, saldo: com juros, aportado: so o colocado}]
  function calcular(aporte, taxa) {
    var linhas = [{ mes: 0, saldo: inicial, aportado: inicial }];
    var saldo = inicial, aportado = inicial;
    for (var n = 1; n <= MESES; n++) {
      saldo = saldo * (1 + taxa) + aporte;   // rende e depois soma o aporte
      aportado = aportado + aporte;
      linhas.push({ mes: n, saldo: saldo, aportado: aportado });
    }
    return linhas;
  }

  // Desenha as duas linhas (com rendimento x so aportado)
  function desenhar(linhas) {
    caixa.innerHTML = '';
    var L = caixa.clientWidth, A = caixa.clientHeight;
    var m = { cima: 8, dir: 12, baixo: 22, esq: 64 };
    var w = L - m.esq - m.dir, h = A - m.cima - m.baixo;
    var max = linhas[linhas.length - 1].saldo || 1000;   // conta nova zerada: grade de 0 a 1.000
    // Teto "redondo" para a grade
    var base = Math.pow(10, Math.floor(Math.log10(max)));
    max = Math.ceil(max / base) * base;
    function x(i) { return m.esq + i * w / MESES; }
    function y(v) { return m.cima + h - v / max * h; }

    var svg = criar('svg', { width: L, height: A, class: 'svg-grafico' });
    for (var g = 0; g <= 2; g++) {                       // 3 linhas de grade
      var v = max * g / 2;
      svg.appendChild(criar('line', { x1: m.esq, x2: m.esq + w, y1: y(v), y2: y(v), class: 'grade' }));
      var t = criar('text', { x: m.esq - 8, y: y(v) + 4, class: 'eixo', 'text-anchor': 'end' });
      t.textContent = 'R$ ' + Math.round(v).toLocaleString('pt-BR');
      svg.appendChild(t);
    }
    [0, 6, 12, 18, 24].forEach(function (n) {           // meses embaixo
      var t = criar('text', { x: x(n), y: A - 6, class: 'eixo', 'text-anchor': 'middle' });
      t.textContent = n === 0 ? 'hoje' : n + 'm';
      svg.appendChild(t);
    });
    function linha(campo, classe) {
      var pts = linhas.map(function (l) { return x(l.mes) + ',' + y(l[campo]); }).join(' ');
      // Modo area: pinta embaixo da linha ate o zero
      if (tipo === 'area') {
        svg.appendChild(criar('polygon', { points: x(0) + ',' + y(0) + ' ' + pts + ' ' + x(MESES) + ',' + y(0),
                                           class: 'area', fill: degradeArea(svg, 'deg-proj-' + classe, classe) }));
      }
      svg.appendChild(criar('polyline', { points: pts, class: 'linha ' + classe }));
    }
    linha('aportado', 'aportado');
    linha('saldo', 'investido');
    // Bolinhas nos marcos de 6, 12 e 24 meses
    [6, 12, 24].forEach(function (n) {
      svg.appendChild(criar('circle', { cx: x(n), cy: y(linhas[n].saldo), r: 4, class: 'ponto investido' }));
    });
    caixa.appendChild(svg);
  }

  // Recalcula tudo quando muda um campo
  function atualizar() {
    var aporte = campoAporte ? Math.max(0, parseFloat(campoAporte.value) || 0) : sugerido;
    var taxa   = campoTaxa ? Math.max(0, parseFloat(campoTaxa.value) || 0) / 100 : 0.01;   // 1 -> 0.01

    var linhas = calcular(aporte, taxa);
    var html = '';
    [6, 12, 24].forEach(function (n) {
      var l = linhas[n];
      html += '<li><span>Em ' + n + ' meses</span><b>' + reais(l.saldo) + '</b>' +
              '<small>rendimento ' + reais(l.saldo - l.aportado) + '</small></li>';
    });
    document.getElementById('resultados').innerHTML = html;
    desenhar(linhas);
  }

  window.addEventListener('resize', atualizar);
  atualizar();
})();
