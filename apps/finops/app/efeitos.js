// =====================================================================
// efeitos.js = so ENFEITE visual (o site funciona igual sem ele)
// Contagem animada: os valores grandes (R$ ...) sobem do zero ate o
// numero certo em ~0,8 segundo quando a pagina abre.
// Quem pediu "menos movimento" no sistema (prefers-reduced-motion)
// nao ve animacao nenhuma.
// =====================================================================

(function () {
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
  // So anima na primeira pagina da sessao (o tema.js marca as outras)
  if (document.documentElement.classList.contains('sem-animacao')) { return; }

  // Le "R$ 1.234,56" (ou "- R$ 10,00") e devolve o numero 1234.56
  function lerReais(texto) {
    var limpo = texto.replace(/[^\d,-]/g, '').replace(',', '.');
    return parseFloat(limpo);
  }
  function escreverReais(v) {
    return 'R$ ' + v.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  var alvos = document.querySelectorAll('.card-valor, .fatura-total, .top-total');
  alvos.forEach(function (el) {
    var texto = el.textContent.trim();
    if (texto.indexOf('R$') === -1) { return; }   // so valores em reais
    var final = lerReais(texto);
    if (isNaN(final) || final === 0) { return; }
    var inicio = null, duracao = 500;

    function passo(agora) {
      if (!inicio) { inicio = agora; }
      var t = Math.min(1, (agora - inicio) / duracao);
      var suave = 1 - Math.pow(1 - t, 3);            // comeca rapido, termina devagar
      el.textContent = escreverReais(final * suave);
      if (t < 1) {
        requestAnimationFrame(passo);
      } else {
        el.textContent = texto;                       // garante o texto original exato
      }
    }
    requestAnimationFrame(passo);
  });
})();
