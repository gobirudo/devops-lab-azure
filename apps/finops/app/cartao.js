// =====================================================================
// cartao.js = so o "recolher / expandir" das secoes da fatura
// Clicar na faixa do grupo (ex.: GASTOS FIXOS) esconde os itens dele,
// deixando so a faixa com o subtotal. Clicar de novo mostra de volta.
// O navegador lembra (localStorage) quais grupos estavam recolhidos,
// assim depois de salvar um item a tela continua do mesmo jeito.
// =====================================================================

// Cada secao e um <tbody class="secao" data-grupo="...">
document.querySelectorAll('tbody.secao').forEach(function (secao) {
  // Chave no localStorage, uma por grupo. Ex.: "recolhido:Gastos fixos"
  var chave = 'recolhido:' + secao.dataset.grupo;

  // Ao abrir a pagina: se estava recolhida antes, recolhe de novo
  if (localStorage.getItem(chave) === '1') {
    secao.classList.add('recolhida');
  }

  // Clique na faixa do grupo: alterna recolhida / aberta e guarda
  secao.querySelector('.linha-grupo').addEventListener('click', function (evento) {
    // Clique nas setinhas da secao (dentro de um form) nao recolhe
    if (evento.target.closest('form')) { return; }
    var recolheu = secao.classList.toggle('recolhida');   // true = acabou de recolher
    if (recolheu) {
      localStorage.setItem(chave, '1');
    } else {
      localStorage.removeItem(chave);
    }
  });
});
