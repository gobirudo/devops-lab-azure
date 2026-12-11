// =====================================================================
// categoria-icone.js = mostra o icone da categoria ao lado do menu
// (formulario "Novo lancamento" da aba Contas).
// Cada <option> traz o seu desenho em data-icone (feito no PHP pela
// funcao icone_categoria). Aqui so copiamos o da opcao escolhida.
// Sem este arquivo a pagina funciona igual, so sem o iconezinho.
// =====================================================================
(function () {
  var caixa = document.querySelector('.cat-escolha');
  if (!caixa) { return; }
  var menu = caixa.querySelector('select');
  var icone = caixa.querySelector('.cat-icone');

  function atualizar() {
    var opcao = menu.options[menu.selectedIndex];
    icone.innerHTML = opcao ? (opcao.getAttribute('data-icone') || '') : '';
  }

  menu.addEventListener('change', atualizar);
  atualizar();   // ja mostra o da categoria que veio escolhida
})();
