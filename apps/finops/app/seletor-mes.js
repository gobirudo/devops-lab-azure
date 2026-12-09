// =====================================================================
// seletor-mes.js = clicar no nome do mes (topo) abre uma grade com os
// 12 meses do ano. Setinhas trocam o ano, "Hoje" volta para o mes atual.
// Escolher um mes so troca o ?mes= da URL (mesma pagina).
// O mes atual vem do PHP em <nav class="meses" data-mes="2026-12">.
// =====================================================================

(function () {
  var nav = document.querySelector('.meses[data-mes]');
  if (!nav) { return; }

  var NOMES = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun',
               'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];
  var partes = nav.getAttribute('data-mes').split('-');   // ["2026", "12"]
  var anoAberto = parseInt(partes[0], 10);                  // ano mostrado na grade
  var mesEscolhido = nav.getAttribute('data-mes');
  var hoje = new Date();
  var mesHoje = hoje.getFullYear() + '-' + String(hoje.getMonth() + 1).padStart(2, '0');

  // Endereco da mesma pagina trocando so o ?mes= (mantem o resto, ex.: nada de ?editar)
  function endereco(mes) {
    return location.pathname + '?mes=' + mes;
  }

  // O nome do mes vira um botao
  var nome = nav.querySelector('.mes-atual');
  nome.setAttribute('role', 'button');
  nome.setAttribute('tabindex', '0');
  nome.setAttribute('title', 'Escolher o mes');
  nome.classList.add('mes-clicavel');

  // Caixinha que abre embaixo
  var caixa = document.createElement('div');
  caixa.className = 'seletor-mes';
  caixa.hidden = true;
  nav.appendChild(caixa);

  function desenhar() {
    var html = '<div class="seletor-ano">' +
      '<button type="button" class="seletor-seta" data-ano="-1" title="Ano anterior">&#9664;</button>' +
      '<b>' + anoAberto + '</b>' +
      '<button type="button" class="seletor-seta" data-ano="1" title="Ano seguinte">&#9654;</button>' +
      '</div><div class="seletor-grade">';
    for (var i = 0; i < 12; i++) {
      var mes = anoAberto + '-' + String(i + 1).padStart(2, '0');
      var classes = 'seletor-item';
      if (mes === mesEscolhido) { classes += ' escolhido'; }
      if (mes === mesHoje) { classes += ' hoje'; }
      html += '<a class="' + classes + '" href="' + endereco(mes) + '">' + NOMES[i] + '</a>';
    }
    html += '</div><a class="seletor-hoje" href="' + endereco(mesHoje) + '">Hoje</a>';
    caixa.innerHTML = html;
  }

  function abrir() { anoAberto = parseInt(mesEscolhido.slice(0, 4), 10); desenhar(); caixa.hidden = false; }
  function fechar() { caixa.hidden = true; }

  nome.addEventListener('click', function () { caixa.hidden ? abrir() : fechar(); });
  nome.addEventListener('keydown', function (ev) {
    if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); caixa.hidden ? abrir() : fechar(); }
  });

  // Setinhas do ano (nao fecham a caixa)
  caixa.addEventListener('click', function (ev) {
    var seta = ev.target.closest('.seletor-seta');
    // stopPropagation: a grade e redesenhada, entao o "clicar fora" la embaixo
    // acharia que o clique foi fora e fecharia a caixa
    if (seta) { ev.stopPropagation(); anoAberto += parseInt(seta.getAttribute('data-ano'), 10); desenhar(); }
  });

  // Clicar fora ou apertar Esc fecha
  document.addEventListener('click', function (ev) {
    if (!caixa.hidden && !nav.contains(ev.target)) { fechar(); }
  });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') { fechar(); } });
})();
