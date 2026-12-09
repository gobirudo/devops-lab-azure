// =====================================================================
// selecao.js = caixinhas para marcar varias linhas e apagar de uma vez
// (Contas e Cartao). Marcou pelo menos uma: aparece o botao
// "Apagar selecionados (N)". A caixinha do cabecalho marca/desmarca todas.
// O clique na caixinha NAO abre a edicao da linha (a linha ignora .col-sel).
// =====================================================================

(function () {
  var form = document.getElementById('form-selecionados');
  if (!form) { return; }
  var todos = document.querySelector('.sel-todos');
  var qtd = form.querySelector('.sel-qtd');

  function caixas() { return Array.prototype.slice.call(document.querySelectorAll('input.sel')); }

  function atualizar() {
    var lista = caixas();
    var marcadas = lista.filter(function (c) { return c.checked; });
    qtd.textContent = marcadas.length;
    form.hidden = marcadas.length === 0;
    // Linha marcada fica destacada
    lista.forEach(function (c) { c.closest('tr').classList.toggle('linha-selecionada', c.checked); });
    if (todos) {
      todos.checked = marcadas.length > 0 && marcadas.length === lista.length;
      todos.indeterminate = marcadas.length > 0 && marcadas.length < lista.length;
    }
  }

  document.addEventListener('change', function (ev) {
    if (ev.target.classList.contains('sel')) { atualizar(); }
    if (ev.target === todos) {
      caixas().forEach(function (c) { c.checked = todos.checked; });
      atualizar();
    }
  });
  atualizar();
})();
