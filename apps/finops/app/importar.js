// =====================================================================
// importar.js = ajudinhas da pagina Importar (a pagina funciona sem ele)
//   1) Mostra o nome do arquivo escolhido
//   2) FOTO GRANDE: diminui no navegador (maximo 2000px, JPEG) antes de
//      enviar. Foto de celular tem 4-8 MB e o PHP aceita ~2 MB; menor
//      tambem fica mais barato para a IA ler.
//   3) "Lendo..." e trava o botao enquanto a IA trabalha
//   4) Previa: soma dos itens marcados + "marcar todos"
// =====================================================================

(function () {
  var form = document.querySelector('.form-envio');
  if (form) {
    var nome = form.querySelector('.arquivo-nome');
    var entradas = form.querySelectorAll('input[type=file]');

    entradas.forEach(function (entrada) {
      entrada.addEventListener('change', function () {
        var arq = entrada.files[0];
        if (!arq) { return; }
        // So um dos dois campos fica com arquivo (o outro e limpo)
        entradas.forEach(function (outra) { if (outra !== entrada) { outra.value = ''; } });
        nome.hidden = false;
        nome.textContent = arq.name + ' (' + Math.round(arq.size / 1024) + ' KB)';
        if (arq.type.indexOf('image/') === 0) { diminuir(entrada, arq); }
      });
    });

    form.addEventListener('submit', function (ev) {
      var tem = Array.prototype.some.call(entradas, function (e) { return e.files.length > 0; });
      if (!tem) { ev.preventDefault(); alert('Escolha um arquivo ou tire uma foto.'); return; }
      form.querySelector('.botao-ler').disabled = true;
      form.querySelector('.lendo').hidden = false;
    });
  }

  // Redesenha a foto num canvas menor e troca o arquivo do campo pelo novo
  function diminuir(entrada, arq) {
    var LADO = 2000;
    var img = new Image();
    img.onload = function () {
      var escala = Math.min(1, LADO / Math.max(img.width, img.height));
      if (escala === 1 && arq.size < 1500000) { return; }   // ja e pequena
      var c = document.createElement('canvas');
      c.width = Math.round(img.width * escala);
      c.height = Math.round(img.height * escala);
      c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
      c.toBlob(function (blob) {
        if (!blob || typeof DataTransfer === 'undefined') { return; }
        var novo = new File([blob], arq.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
        var dt = new DataTransfer();
        dt.items.add(novo);
        entrada.files = dt.files;
        var nome = document.querySelector('.arquivo-nome');
        nome.textContent = novo.name + ' (' + Math.round(novo.size / 1024) + ' KB, reduzida)';
      }, 'image/jpeg', 0.85);
      URL.revokeObjectURL(img.src);
    };
    img.src = URL.createObjectURL(arq);
  }

  // ---- PREVIA DA FATURA: total dos marcados ----
  var previa = document.querySelector('.form-previa');
  if (!previa) { return; }
  var caixas = previa.querySelectorAll('.incluir');
  var todos = previa.querySelector('.marcar-todos');

  // "1.234,56" -> 1234.56 (mesma regra do ler_valor do PHP)
  function numero(txt) {
    txt = (txt || '').trim();
    if (txt.indexOf(',') >= 0) { txt = txt.replace(/\./g, '').replace(',', '.'); }
    return parseFloat(txt) || 0;
  }

  function somar() {
    var total = 0, qtd = 0;
    caixas.forEach(function (cx) {
      var linha = cx.closest('tr');
      linha.classList.toggle('desmarcada', !cx.checked);
      if (cx.checked) { qtd++; total += numero(linha.querySelector('.campo-valor').value); }
    });
    previa.querySelector('.total-marcado').textContent =
      total.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
    previa.querySelector('.qtd-marcada').textContent = qtd;
    if (todos) { todos.checked = qtd === caixas.length && qtd > 0; }
  }

  previa.addEventListener('input', somar);
  previa.addEventListener('change', somar);
  if (todos) {
    todos.addEventListener('change', function () {
      caixas.forEach(function (cx) { cx.checked = todos.checked; });
      somar();
    });
  }
  somar();
})();
