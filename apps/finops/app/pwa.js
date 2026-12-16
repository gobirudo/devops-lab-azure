// =====================================================================
// pwa.js = registra o "service worker" (sw.js)
// Service worker = um ajudante que o navegador guarda e que deixa o site
// ser INSTALADO como app (icone na tela do celular, abre sem barra).
// So funciona em HTTPS (ou localhost). Sem ele o site continua normal.
// =====================================================================
if ('serviceWorker' in navigator && window.isSecureContext) {
  window.addEventListener('load', function () {
    navigator.serviceWorker.register('sw.js').catch(function () { /* sem PWA, segue normal */ });
  });
}
