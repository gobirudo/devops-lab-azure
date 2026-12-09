// login.js = depois do login certo, deixa o cadeado abrir (CSS) e vai pro painel.
// Quem pediu "menos movimento" no sistema vai direto.
(function () {
  var rapido = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  setTimeout(function () { location.replace('index.php'); }, rapido ? 0 : 750);
})();
