// =====================================================================
// sw.js = SERVICE WORKER do Financas (o ajudante do PWA)
// Regras simples e seguras:
//   - PAGINAS (php) e formularios: SEMPRE vao ao servidor (dados frescos,
//     login funcionando). Se a rede cair, mostra um aviso "sem conexao".
//   - ARQUIVOS FIXOS (css, js, fonte, icones): guarda uma copia e usa a
//     copia (abre mais rapido). O ?v=data no endereco ja troca a copia
//     quando o arquivo muda no deploy.
// Mudou este arquivo? Troque o numero da VERSAO: o cache antigo e apagado.
// =====================================================================
var VERSAO = 'financas-v1';

// Instalou: ja ativa (nao espera fechar as abas antigas)
self.addEventListener('install', function () { self.skipWaiting(); });

// Ativou: apaga caches de versoes antigas
self.addEventListener('activate', function (ev) {
  ev.waitUntil(caches.keys().then(function (nomes) {
    return Promise.all(nomes.filter(function (n) { return n !== VERSAO; })
                            .map(function (n) { return caches.delete(n); }));
  }).then(function () { return self.clients.claim(); }));
});

self.addEventListener('fetch', function (ev) {
  var req = ev.request;
  if (req.method !== 'GET') { return; }                       // POST: deixa o navegador cuidar
  var url = new URL(req.url);
  if (url.origin !== location.origin) { return; }             // outro site: nao mexe

  // Arquivo fixo? cache primeiro, rede se nao tiver
  if (/\.(css|js|woff2|png|svg|webmanifest)$/.test(url.pathname)) {
    ev.respondWith(caches.open(VERSAO).then(function (cache) {
      return cache.match(req).then(function (copia) {
        return copia || fetch(req).then(function (resp) {
          if (resp.ok) { cache.put(req, resp.clone()); }
          return resp;
        });
      });
    }));
    return;
  }

  // Pagina: sempre da rede. Sem rede = aviso simples
  if (req.mode === 'navigate') {
    ev.respondWith(fetch(req).catch(function () {
      return new Response(
        '<!DOCTYPE html><meta charset="utf-8"><meta name="viewport" content="width=device-width">' +
        '<body style="font-family:sans-serif;background:#0a2440;color:#fff;display:grid;place-items:center;height:100vh;margin:0;text-align:center">' +
        '<div><h2>Sem conexao</h2><p>O Financas precisa da rede de casa.<br>Confira o Wi-Fi e tente de novo.</p>' +
        '<button onclick="location.reload()" style="padding:10px 18px;border:0;border-radius:8px">Tentar de novo</button></div>',
        { headers: { 'Content-Type': 'text/html; charset=utf-8' } });
    }));
  }
});
