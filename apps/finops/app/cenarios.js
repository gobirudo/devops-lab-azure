// =====================================================================
// cenarios.js = visao "Cenarios" do quadro Projecao
// Botao no titulo: Projecao | Cenarios. Clicou, o quadro "vira" (flip).
// Voce diz QUANTO TEM HOJE e QUANTO VAI GUARDAR POR MES. Na vida real
// tem mes que nao sobra nada, entao cada cenario simula essas falhas
// (padrao fixo, nao muda a cada recarga):
//   Bom        = guarda o plano todo mes, sem falhar
//   Medio      = falha 1 a cada 10 meses (90% do plano)
//   Meio termo = falha 1 a cada 4 meses (75%)
//   Ruim       = falha 1 a cada 2 meses (50%)
//   Se continuar assim = media REAL dos ultimos 3 meses (dados-historico)
// Cada cenario vira uma BARRA com o total no fim do prazo escolhido
// (regua de 1 mes a 10 anos). Todos rendem a % ao mes. E so ESTIMATIVA.
// =====================================================================

(function () {
  var quadro = document.querySelector('.painel-projecao');
  var dados = document.getElementById('dados-historico');
  if (!quadro || !dados) { return; }
  var historico = JSON.parse(dados.textContent);
  var inicial = parseFloat(quadro.dataset.inicial) || 0;
  var titulo = quadro.querySelector('.painel-titulo');
  var projecao = quadro.querySelector('.projecao');
  var cenarios = quadro.querySelector('.cenarios');
  var lista = document.getElementById('cenarios-barras');

  function reais(v) {
    return 'R$ ' + v.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  // Numero curto e grande: 41.407 -> "R$ 41,4 mil"
  function curto(v) {
    var a = Math.abs(v), txt;
    if (a >= 1e6) { txt = (v / 1e6).toLocaleString('pt-BR', { maximumFractionDigits: 1 }) + ' mi'; }
    else if (a >= 1e5) { txt = Math.round(v / 1e3).toLocaleString('pt-BR') + ' mil'; }
    else if (a >= 1e4) { txt = (v / 1e3).toLocaleString('pt-BR', { maximumFractionDigits: 1 }) + ' mil'; }
    else { txt = Math.round(v).toLocaleString('pt-BR'); }
    return 'R$ ' + txt;
  }
  function media(l) {
    return l.length ? l.reduce(function (s, v) { return s + v; }, 0) / l.length : 0;
  }

  // ---------- Campos: tenho hoje / guardo por mes / % ao mes ----------
  // Dois modos (botao no titulo):
  //   Simulador  = ISOLADO: campos comecam vazios, nada vem de Contas/Cartao
  //   Meus dados = comeca com o Ja juntado e a media real + "Se continuar assim"
  // Cada modo guarda os seus campos separados no navegador (sim-* e cen-*).
  var modo = 'sim';
  var campoHoje = document.getElementById('cen-hoje');
  var campoMensal = document.getElementById('cen-mensal');
  var campoTaxa = document.getElementById('cen-taxa');
  var valores = historico.map(function (h) { return h.valor; });
  var ritmo = valores.length ? media(valores.slice(-3)) : 0;
  var CAMPOS = [['hoje', campoHoje], ['mensal', campoMensal], ['taxa', campoTaxa]];
  function chave(nome) { return (modo === 'sim' ? 'sim-' : 'cen-') + nome; }
  function carregarCampos() {
    if (modo === 'sim') {
      CAMPOS.forEach(function (c) { c[1].value = localStorage.getItem(chave(c[0])) || ''; });
      return;
    }
    // Meus dados: o que o navegador lembra, senao Ja juntado / media real (arredondada) / taxa da Projecao
    campoHoje.value = localStorage.getItem('cen-hoje') || Math.round(inicial);
    campoMensal.value = localStorage.getItem('cen-mensal') ||
      (valores.length ? Math.max(0, Math.round(media(valores) / 50) * 50) : 1000);
    campoTaxa.value = localStorage.getItem('cen-taxa') || localStorage.getItem('proj-taxa') || '1.00';
  }
  function num(campo) { return Math.max(0, parseFloat(campo.value) || 0); }
  CAMPOS.forEach(function (c) {
    c[1].placeholder = '0';
    c[1].addEventListener('input', function () { localStorage.setItem(chave(c[0]), c[1].value); desenhar(); });
  });

  // ---------- Os cenarios ----------
  // padrao = quanto do plano entra em cada mes do ciclo (1 = tudo, 0 = nada)
  var CENARIOS = [
    { id: 'ruim',  nome: 'Ruim',       icone: '\u{1F62C}', padrao: [1, 0],                         nota: 'falha 1 a cada 2 meses' },
    { id: 'meio',  nome: 'Meio termo', icone: '\u{1F610}', padrao: [1, 1, 1, 0],                   nota: 'falha 1 a cada 4 meses' },
    { id: 'medio', nome: 'Medio',      icone: '\u{1F642}', padrao: [1, 1, 1, 1, 1, 1, 1, 1, 1, 0], nota: 'falha 1 a cada 10 meses' },
    { id: 'bom',   nome: 'Bom',        icone: '\u{1F911}', padrao: [1],                            nota: 'todo mes, sem falhar' }
  ];
  var RITMO = null;
  if (valores.length) {
    RITMO = ({ id: 'ritmo', nome: 'Se continuar assim', icone: '\u{1F4CD}', real: ritmo,
      nota: 'seu real: ' + curto(ritmo) + '/mes' });
  }
  // Cenarios que aparecem: "Se continuar assim" so no modo Meus dados
  function ativos() { return modo === 'meus' && RITMO ? CENARIOS.concat([RITMO]) : CENARIOS; }
  // Quanto entra no mes m (1..120)
  function aporte(c, m, plano) {
    if (c.real !== undefined) { return c.real; }
    return plano * c.padrao[(m - 1) % c.padrao.length];
  }
  // Saldo depois de N meses: todo mes rende e depois soma o que entrou
  function saldo(c, t, meses, hoje, plano) {
    var s = hoje;
    for (var m = 1; m <= meses; m++) { s = s * (1 + t) + aporte(c, m, plano); }
    return s;
  }

  // ---------- Seletor de prazo: 1 a 120 meses (10 anos) ----------
  // Regua (slider) + atalhos 1a | 2a | 5a | 10a. Lembra no navegador.
  var CHAVE = 'cenarios-meses';
  var prazo = parseInt(localStorage.getItem(CHAVE), 10) || 12;
  prazo = Math.min(120, Math.max(1, prazo));
  var topo = cenarios.querySelector('.cenarios-topo');
  var seletor = document.createElement('div');
  seletor.className = 'cen-prazo';
  seletor.innerHTML =
    '<input type="range" id="cen-regua" min="1" max="120" step="1" aria-label="Prazo em meses">' +
    '<div class="tipo-grafico cen-atalhos">' +
      [12, 24, 60, 120].map(function (m) { return '<button type="button" data-meses="' + m + '">' + (m / 12) + 'a</button>'; }).join('') +
    '</div>';
  topo.appendChild(seletor);
  var regua = seletor.querySelector('input');
  regua.value = prazo;

  // 30 -> "2 anos e 6 meses"
  function textoPrazo(m) {
    var a = Math.floor(m / 12), r = m % 12, partes = [];
    if (a) { partes.push(a + (a > 1 ? ' anos' : ' ano')); }
    if (r) { partes.push(r + (r > 1 ? ' meses' : ' mes')); }
    return partes.join(' e ');
  }
  function mudarPrazo(m) {
    prazo = m;
    regua.value = m;
    localStorage.setItem(CHAVE, m);
    desenhar();
  }
  regua.addEventListener('input', function () { mudarPrazo(parseInt(regua.value, 10)); });
  seletor.querySelectorAll('button').forEach(function (b) {
    b.addEventListener('click', function () { mudarPrazo(parseInt(b.dataset.meses, 10)); });
  });

  // ---------- Barras ----------
  // 1a vez monta as linhas; depois so atualiza textos e larguras
  // (assim, arrastando a regua, as barras andam ao vivo sem piscar)
  function montar() {
    lista.innerHTML = ativos().map(function (c) {
      return '<li class="cen-' + c.id + '">' +
        '<span class="cen-nome"><i class="cen-icone">' + c.icone + '</i>' +
          '<span>' + c.nome + '<small>' + c.nota + '</small></span></span>' +
        '<span class="cen-trilho"><small class="cen-nota">' + c.nota + '</small><span class="cen-barra"></span>' +
          (c.id === 'ritmo' ? '<em class="cen-selo">voce esta aqui</em>' : '') + '</span>' +
        '<b class="cen-valor"></b>' +
      '</li>';
    }).join('');
  }
  function desenhar() {
    if (cenarios.hidden) { return; }
    var base = document.getElementById('cenarios-base');
    var pergunta = document.getElementById('cenarios-pergunta');
    var novo = !lista.children.length;
    if (novo) { montar(); }
    var t = num(campoTaxa) / 100, hoje = num(campoHoje), plano = num(campoMensal);
    var cens = ativos();
    var totais = cens.map(function (c) { return saldo(c, t, prazo, hoje, plano); });
    var maior = Math.max.apply(null, totais.map(Math.abs)) || 1;

    pergunta.innerHTML = 'Quanto voce tera em <b>' + textoPrazo(prazo) + '</b>?';
    seletor.querySelectorAll('button').forEach(function (b) {
      b.setAttribute('aria-pressed', String(parseInt(b.dataset.meses, 10) === prazo));
    });
    function aplicar() {
      cens.forEach(function (c, k) {
        var li = lista.children[k];
        li.title = c.nome + ': ' + reais(totais[k]) + ' em ' + textoPrazo(prazo);
        li.querySelector('.cen-valor').textContent = curto(totais[k]);
        li.querySelector('.cen-barra').style.width = Math.max(2, Math.abs(totais[k]) / maior * 100).toFixed(1) + '%';
      });
    }
    // Na 1a vez espera 2 quadros para a barra "crescer" do zero (animacao do CSS)
    if (novo) { requestAnimationFrame(function () { requestAnimationFrame(aplicar); }); } else { aplicar(); }
    base.textContent = 'Comeca com ' + reais(hoje) + ', plano de ' + reais(plano) + '/mes, rende ' +
      (t * 100).toLocaleString('pt-BR', { maximumFractionDigits: 2 }) + '% ao mes';
    /* No computador a frase some (falta espaco) e vira dica ao passar o mouse na pergunta */
    pergunta.title = base.textContent;
  }

  // ---------- Botao Projecao | Cenarios (com o "flip") ----------
  function mostrar(visao, animar) {
    function trocar() {
      var ehCen = visao === 'cenarios';
      cenarios.hidden = !ehCen;
      projecao.hidden = ehCen;
      quadro.classList.toggle('modo-cenarios', ehCen);
      if (ehCen) { desenhar(); } else { window.dispatchEvent(new Event('resize')); }
    }
    if (!animar || matchMedia('(prefers-reduced-motion: reduce)').matches) { trocar(); return; }
    quadro.classList.add('virando');
    setTimeout(trocar, 180);                            // troca no meio do giro
    setTimeout(function () { quadro.classList.remove('virando'); }, 380);
  }
  var visao = tipoGrafico(titulo, 'projecao-visao',
    [['projecao', 'Projecao'], ['cenarios', 'Cenarios']], 'projecao',
    function (nova) { visao = nova; mostrar(nova, true); });

  // Botao Simulador | Meus dados (so aparece no modo Cenarios). Trocou: recarrega campos e barras
  modo = tipoGrafico(titulo, 'cenarios-modo', [['sim', 'Simulador'], ['meus', 'Meus dados']], 'sim',
    function (novo) { modo = novo; carregarCampos(); lista.innerHTML = ''; desenhar(); });
  titulo.lastElementChild.classList.add('cen-modo');
  carregarCampos();

  document.addEventListener('DOMContentLoaded', function () { mostrar(visao, false); });
})();
