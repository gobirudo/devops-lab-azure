// =====================================================================
// tema.js = troca de TEMA (13 opcoes) com um botao "Tema" no topo
// Carrega no <head> para aplicar o tema ANTES de desenhar a pagina
// (assim nao "pisca" o tema padrao).
// Onde o tema fica guardado:
//   - no USUARIO (banco, via tema.php): vale em qualquer computador
//   - no navegador (localStorage): a tela de login usa o ultimo tema
// O CSS dos temas esta no estilo.css (secoes 20, 23 e 38).
// =====================================================================

(function () {
  var TEMAS = [
    { id: 'banco',    nome: 'Banco',           grupo: 'Classicos' },
    { id: 'grafite',  nome: 'Grafite',         grupo: 'Classicos', escuro: true },
    { id: 'verde',    nome: 'Verde',           grupo: 'Classicos' },
    { id: 'vinho',    nome: 'Vinho',           grupo: 'Classicos' },
    { id: 'claro',    nome: 'Claro',           grupo: 'Classicos' },
    { id: 'rose',     nome: 'Rose lavanda',    grupo: 'Classicos' },
    { id: 'flores',   nome: 'Jardim',          grupo: 'Com enfeites' },
    { id: 'gatinho',  nome: 'Gatinho',         grupo: 'Com enfeites' },
    { id: 'musica',   nome: 'Musica',          grupo: 'Com enfeites' },
    { id: 'coracoes', nome: 'Coracoes',        grupo: 'Com enfeites' },
    { id: 'tech',     nome: 'Tech',            grupo: 'Com enfeites', escuro: true },
    { id: 'techlight', nome: 'Tech Light',     grupo: 'Com enfeites' },
    { id: 'estrelas', nome: 'Noite estrelada', grupo: 'Com enfeites', escuro: true }
  ];
  var raiz = document.documentElement;              // a tag <html>

  function achar(id) {
    for (var i = 0; i < TEMAS.length; i++) { if (TEMAS[i].id === id) { return TEMAS[i]; } }
    return TEMAS[0];
  }

  // Liga o tema na pagina. data-escuro = os temas escuros dividem ajustes no CSS
  function aplicar(id) {
    var t = achar(id);
    raiz.setAttribute('data-tema', t.id);
    if (t.escuro) { raiz.setAttribute('data-escuro', ''); } else { raiz.removeAttribute('data-escuro'); }
    localStorage.setItem('tema', t.id);
    return t;
  }

  // 1) Tema do usuario (veio do servidor) > ultimo do navegador > "banco"
  aplicar(raiz.getAttribute('data-tema-usuario') || localStorage.getItem('tema') || 'banco');

  // 1b) Animacao de entrada SO na primeira pagina aberta na sessao.
  //     sessionStorage = memoria que dura ate fechar a aba do navegador.
  if (sessionStorage.getItem('ja-animou')) {
    raiz.classList.add('sem-animacao');
  } else {
    sessionStorage.setItem('ja-animou', '1');
  }

  // 2) Quando a pagina carregar, monta o botao "Tema" e a caixinha de temas
  document.addEventListener('DOMContentLoaded', function () {
    var abas = document.querySelector('.topo .abas');
    if (!abas) { return; }

    // Caixa a direita do topo: [Tema] [abas] [Admin] [Sair]
    var direita = document.createElement('div');
    direita.className = 'topo-direita';
    abas.parentNode.insertBefore(direita, abas);

    var caixa = document.createElement('div');
    caixa.className = 'temas';

    var botao = document.createElement('button');
    botao.type = 'button';
    botao.className = 'tema-botao';
    botao.setAttribute('aria-haspopup', 'true');
    botao.setAttribute('aria-expanded', 'false');
    botao.innerHTML = '<span class="tema-amostra"></span><span class="tema-nome"></span>';
    caixa.appendChild(botao);

    var menu = document.createElement('div');
    menu.className = 'tema-menu';
    menu.hidden = true;
    var grupoAtual = '';
    TEMAS.forEach(function (t) {
      if (t.grupo !== grupoAtual) {
        grupoAtual = t.grupo;
        var g = document.createElement('div');
        g.className = 'tema-grupo';
        g.textContent = t.grupo;
        menu.appendChild(g);
      }
      var item = document.createElement('button');
      item.type = 'button';
      item.className = 'tema-item';
      item.setAttribute('data-id', t.id);
      item.innerHTML = '<span class="tema-amostra tema-' + t.id + '"></span>' + t.nome;
      item.addEventListener('click', function () { escolher(t.id); });
      menu.appendChild(item);
    });
    caixa.appendChild(menu);

    // Mostra no botao o tema que esta ligado
    function marcar() {
      var t = achar(raiz.getAttribute('data-tema'));
      botao.querySelector('.tema-amostra').className = 'tema-amostra tema-' + t.id;
      botao.querySelector('.tema-nome').textContent = t.nome;
      botao.title = 'Tema: ' + t.nome;
      menu.querySelectorAll('.tema-item').forEach(function (x) {
        x.classList.toggle('ativa', x.getAttribute('data-id') === t.id);
      });
    }

    function abrir(sim) {
      menu.hidden = !sim;
      botao.setAttribute('aria-expanded', sim ? 'true' : 'false');
    }

    function escolher(id) {
      aplicar(id);
      marcar();
      abrir(false);
      // Grava no usuario (se der erro, fica so neste navegador)
      var dados = new FormData();
      dados.append('tema', id);
      fetch('tema.php', { method: 'POST', body: dados, credentials: 'same-origin' }).catch(function () {});
      // Os graficos usam cores do tema: redesenha (painel.js escuta o resize)
      window.dispatchEvent(new Event('resize'));
    }

    botao.addEventListener('click', function (ev) { ev.stopPropagation(); abrir(menu.hidden); });
    menu.addEventListener('click', function (ev) { ev.stopPropagation(); });
    document.addEventListener('click', function () { abrir(false); });
    document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') { abrir(false); } });

    marcar();
    direita.appendChild(caixa);
    direita.appendChild(abas);
    // Admin e Sair ficam por ultimo, depois das abas
    ['.topo .admin-link', '.topo .sair'].forEach(function (sel) {
      var el = document.querySelector(sel);
      if (el) { direita.appendChild(el); }
    });
  });
})();
