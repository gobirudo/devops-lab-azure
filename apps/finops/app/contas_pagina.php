<?php
// =====================================================================
// contas_pagina.php = SO O HTML da pagina de contas
// Nao abrir direto no navegador: quem chama este arquivo e o contas.php,
// que ja preparou as variaveis ($mes, $lancamentos, $total...).
// Toda saida passa por e() (htmlspecialchars) para seguranca.
// As classes (class="...") sao os "ganchos" que o estilo.css usa.
// =====================================================================
if (!isset($lancamentos)) { exit; }
?>
<!DOCTYPE html>
<html lang="pt-BR" data-tema-usuario="<?= e($tema_usuario) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Financas - <?= e($mes_nome) ?></title>
  <!-- Todo o visual fica no estilo.css -->
  <!-- Fonte Inter fica no proprio site (fontes/inter.woff2): nada de Google -->
  <link rel="preload" href="fontes/inter.woff2" as="font" type="font/woff2" crossorigin>
  <!-- Icone da aba do navegador e da tela inicial do celular -->
  <link rel="icon" type="image/svg+xml" href="<?= versao('favicon.svg') ?>">
  <link rel="apple-touch-icon" href="<?= versao('icone-180.png') ?>">
  <!-- PWA: deixa "instalar" o site no celular (nome, icone, cores) -->
  <link rel="manifest" href="manifest.webmanifest">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-title" content="Financas">
  <meta name="theme-color" content="#0a2440">
  <link rel="stylesheet" href="<?= versao('estilo.css') ?>">
  <!-- tema.js no head: aplica o tema escolhido antes de desenhar a pagina -->
  <script src="<?= versao('tema.js') ?>"></script>
</head>
<body>
<div class="tela">

  <!-- TOPO: logo a esquerda, navegacao de mes no meio -->
  <header class="topo">
    <div class="logo">
      <span class="logo-icone">F</span>
      <span>Financas <b>pessoais</b></span>
    </div>
    <nav class="meses" data-mes="<?= e($mes) ?>">
      <a class="seta" href="?mes=<?= e($mes_anterior) ?>" title="Mes anterior">&#9664;</a>
      <span class="mes-atual"><?= e($mes_nome) ?></span>
      <a class="seta" href="?mes=<?= e($mes_seguinte) ?>" title="Mes seguinte">&#9654;</a>
    </nav>
    <!-- Abas: Painel (resumo) | Contas (lancamentos) | Cartao (fatura) -->
    <nav class="abas">
      <a class="aba" href="index.php?mes=<?= e($mes) ?>">Painel</a>
      <a class="aba aba-ativa" href="contas.php?mes=<?= e($mes) ?>">Contas</a>
      <a class="aba" href="cartao.php?mes=<?= e($mes) ?>">Cartao</a>
      <a class="aba" href="importar.php">Importar</a>
    </nav>
    <!-- Sair: rasga a sessao e volta para o login (o tema.js poe ao lado das abas) -->
    <?php if ($eh_admin): ?><a class="admin-link" href="admin.php" title="Usuarios">Admin</a><?php endif; ?>
    <a class="sair" href="sair.php" title="Sair">Sair</a>
  </header>

  <!-- CARDS DO RESUMO (o rodape da planilha, agora grande la em cima) -->
  <section class="cards">
    <div class="card card-total">
      <span class="card-rotulo">Total gastos</span>
      <span class="card-valor"><?= e(reais($total)) ?></span>
    </div>
    <div class="card card-salario">
      <span class="card-rotulo">Salário</span>
      <span class="card-valor"><?= e(reais($salario)) ?></span>
    </div>
    <!-- Sobra muda de cor: verde se positiva, vermelha se negativa -->
    <div class="card <?= $sobra >= 0 ? 'card-sobra' : 'card-negativo' ?>">
      <span class="card-rotulo">Sobra</span>
      <span class="card-valor"><?= e(reais($sobra)) ?></span>
      <?php if ($guardado > 0): ?>
      <!-- Guardado/investido nao e gasto (fora do Total), mas ja saiu da Sobra -->
      <span class="card-nota">ja tirou guardado/investido <?= e(reais($guardado)) ?></span>
      <?php endif; ?>
    </div>
    <div class="card card-falta">
      <span class="card-rotulo">Falta pagar</span>
      <span class="card-valor"><?= e(reais($falta_pagar)) ?></span>
    </div>
  </section>

  <!-- MIOLO: tabela (esquerda) + formulario (direita) -->
  <main class="miolo">

    <!-- TABELA dos lancamentos do mes (igual as linhas do Excel) -->
    <section class="painel painel-tabela">
      <h2 class="painel-titulo">Lancamentos <small><?= count($lancamentos) ?></small>
        <!-- DUPLICAR: copia este mes para o seguinte (o contas.php faz a copia).
             Se o mes seguinte ja tiver lancamentos, pergunta antes. -->
        <?php if ($lancamentos): ?>
        <!-- DUPLICAR PARA TRAS: para preencher meses passados -->
        <form method="post" action="?mes=<?= e($mes) ?>" class="form-duplicar"
              onsubmit="return <?= $qtd_anterior > 0 ? "confirm('O mes anterior ja tem " . $qtd_anterior . " lancamento(s). Copiar so o que falta?')" : 'true' ?>">
          <button class="duplicar" name="duplicar" value="anterior" title="Copia este mes para o mes anterior">&#8592; Duplicar p/ mes anterior</button>
        </form>
        <form method="post" action="?mes=<?= e($mes) ?>" class="form-duplicar"
              onsubmit="return <?= $qtd_seguinte > 0 ? "confirm('O mes seguinte ja tem " . $qtd_seguinte . " lancamento(s). Copiar so o que falta?')" : 'true' ?>">
          <button class="duplicar" name="duplicar" value="seguinte">Duplicar p/ proximo mes &#8594;</button>
        </form>
        <!-- APAGAR SELECIONADOS: aparece quando marca caixinhas (selecao.js).
             As caixinhas das linhas pertencem a este form pelo atributo form="" -->
        <form method="post" action="?mes=<?= e($mes) ?>" id="form-selecionados" class="form-duplicar form-selecionados" hidden>
          <button class="duplicar apagar-todos" name="apagar_selecionados" value="1">&#10005; Apagar selecionados (<span class="sel-qtd">0</span>)</button>
        </form>
        <!-- APAGAR TODOS: limpa o mes inteiro. Unico botao que pergunta antes -->
        <form method="post" action="?mes=<?= e($mes) ?>" class="form-duplicar"
              onsubmit="return confirm('Apagar os <?= count($lancamentos) ?> lancamento(s) de <?= e($mes_nome) ?>?')">
          <button class="duplicar apagar-todos" name="apagar_mes" value="1">&#10005; Apagar todos</button>
        </form>
        <?php endif; ?>
      </h2>
      <div class="rolagem">
        <table class="tabela">
          <thead>
            <tr>
              <th class="col-sel"><input type="checkbox" class="sel-todos" title="Marcar todos"></th><th>Data</th><th>Descricao</th><th>Categoria</th><th class="dir">Valor</th><th class="meio">Status</th><th></th>
            </tr>
          </thead>
          <tbody>
          <!-- Linha AUTOMATICA: parte do Juan na fatura do cartao deste mes.
               Vem da aba Cartao (coluna Juan). Aparece SEMPRE, mesmo zerada,
               para mostrar que esta ligada. Nao precisa lancar "Cartao" a mao. -->
          <tr class="linha-auto">
            <td class="col-sel"></td>
            <td>Fatura</td>
            <td><a class="link-cartao" href="cartao.php?mes=<?= e($mes) ?>">Cartao (parte de <?= e($pessoas[1]) ?>) &#8599;</a></td>
            <td><span class="etiqueta"><?= icone_categoria('Cartao') ?>Cartao</span></td>
            <td class="dir valor-saida"><?= e('- ' . reais($cartao_juan)) ?></td>
            <td class="meio">
              <!-- Pago/Pendente do cartao: vale para este mes (tabela cartao_pago) -->
              <form method="post" action="?mes=<?= e($mes) ?>">
                <button class="pg <?= $cartao_pago ? 'pg-sim' : 'pg-nao' ?>" name="alternar_cartao" value="1"><?= $cartao_pago ? 'Pago' : 'Pendente' ?></button>
              </form>
            </td>
            <td></td>
          </tr>
          <?php foreach ($lancamentos as $n => $l): ?>
            <!-- Clicar na linha = editar (abre no formulario ao lado).
                 Clique nos botoes PG e X nao conta (closest('form') ignora). -->
            <!-- linha-investimento = cor propria para o que foi investido -->
            <tr class="clicavel <?= $l['categoria'] === 'Investimento' ? 'linha-investimento' : '' ?> <?= $editando && $editando['id'] == $l['id'] ? 'linha-editando' : '' ?>"
                onclick="if (!event.target.closest('form, .col-sel')) location = '?mes=<?= e($mes) ?>&editar=<?= e($l['id']) ?>#novo'"
                title="Clique para editar">
              <td class="col-sel"><input type="checkbox" class="sel" name="selecionados[]" value="<?= e($l['id']) ?>" form="form-selecionados"></td>
              <td class="apagado"><?= e(date('d/m', strtotime($l['data']))) ?></td>
              <td><?= e($l['descricao']) ?></td>
              <!-- Icone ao lado do nome (icone_categoria em funcoes.php; ja vem pronto, sem e()) -->
              <td><span class="etiqueta"><?= icone_categoria($l['categoria']) ?><?= e($l['categoria']) ?></span></td>
              <!-- Entrada = verde, saida = vermelho -->
              <td class="dir valor-<?= e($l['tipo']) ?>"><?= e(($l['tipo'] === 'entrada' ? '+ ' : '- ') . reais($l['valor'])) ?></td>
              <td class="meio">
                <!-- Botao PG: envia o id do lancamento para alternar pago/nao pago -->
                <form method="post" action="?mes=<?= e($mes) ?>">
                  <button class="pg <?= $l['pago'] ? 'pg-sim' : 'pg-nao' ?>" name="alternar_pg" value="<?= e($l['id']) ?>"><?= $l['pago'] ? ($l['tipo'] === 'entrada' ? 'Recebido' : 'Pago') : 'Pendente' ?></button>
                </form>
              </td>
              <td class="meio acoes">
                <!-- Setinhas: sobe / desce a linha (some na primeira / ultima) -->
                <form method="post" action="?mes=<?= e($mes) ?>" class="setas">
                  <input type="hidden" name="mover" value="<?= e($l['id']) ?>">
                  <button class="mover" name="direcao" value="subir" title="Subir" <?= $n === 0 ? 'disabled' : '' ?>>&#9650;</button>
                  <button class="mover" name="direcao" value="descer" title="Descer" <?= $n === count($lancamentos) - 1 ? 'disabled' : '' ?>>&#9660;</button>
                </form>
                <!-- Botao X: apaga o lancamento direto, sem perguntar -->
                <form method="post" action="?mes=<?= e($mes) ?>">
                  <button class="excluir" name="excluir" value="<?= e($l['id']) ?>" title="Excluir">&times;</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$lancamentos): ?>
            <tr><td colspan="7" class="vazio">Nenhum lancamento neste mes. Cadastre ao lado &#8594;</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- ACERTO COM A PESSOA 2 (uma linha fina): cartao (parte da pessoa 1) - aluguel = PIX -->
      <?php if (isset($pessoas[2])): ?>
      <div class="acerto-pix <?= $pix_vivian < 0 ? 'acerto-inverso' : '' ?>">
        <span class="acerto-icone">PIX</span>
        <span class="acerto-conta">Cartao (parte de <?= e($pessoas[1]) ?>) <b><?= e(reais($cartao_juan)) ?></b>
          <i>&minus;</i> Aluguel <b><?= e(reais($aluguel)) ?></b> <i>=</i></span>
        <span class="acerto-resultado"><?= $pix_vivian < 0 ? e($pessoas[2] . ' manda para ' . $pessoas[1]) : e('PIX para ' . $pessoas[2]) ?>
          <b><?= e(reais(abs($pix_vivian))) ?></b></span>
      </div>
      <?php endif; ?>
    </section>

    <!-- FORMULARIO: cadastra um lancamento novo OU edita o que foi clicado.
         No modo editar, os campos ja vem preenchidos e vai o id escondido. -->
    <section class="painel painel-form <?= $editando ? 'modo-editar' : '' ?>" id="novo">
      <h2 class="painel-titulo"><?= $editando ? 'Editar lancamento' : 'Novo lancamento' ?></h2>
      <form class="formulario" method="post" action="?mes=<?= e($mes) ?>">
        <?php if ($editando): ?>
        <input type="hidden" name="editar_id" value="<?= e($editando['id']) ?>">
        <?php endif; ?>
        <label>Data
          <input type="date" name="data" value="<?= e(campo('data', $mes . '-01')) ?>" required>
        </label>
        <label>Descricao
          <!-- Nao e obrigatoria: se ficar vazia, vira o nome da categoria -->
          <input type="text" name="descricao" value="<?= e(campo('descricao')) ?>" placeholder="Vazio = nome da categoria" maxlength="100">
        </label>
        <label>Valor
          <input type="text" name="valor" value="<?= $editando ? e(number_format((float) $editando['valor'], 2, ',', '.')) : '' ?>" placeholder="0,00" required>
        </label>
        <div class="dupla">
          <label>Tipo
            <select name="tipo">
              <option value="saida">Saida</option>
              <option value="entrada" <?= campo('tipo') === 'entrada' ? 'selected' : '' ?>>Entrada</option>
            </select>
          </label>
          <label>Categoria
            <!-- Icone da categoria escolhida ao lado do menu. Cada <option> leva
                 o seu desenho em data-icone; o categoria-icone.js troca ao mudar. -->
            <span class="cat-escolha">
              <span class="cat-icone"></span>
              <select name="categoria_id">
                <?php foreach ($categorias as $c): ?>
                <option value="<?= e($c['id']) ?>" data-icone="<?= e(icone_categoria($c['nome'])) ?>" <?= campo('categoria_id') == $c['id'] ? 'selected' : '' ?>><?= e($c['nome']) ?></option>
                <?php endforeach; ?>
              </select>
            </span>
          </label>
        </div>
        <label class="check"><input type="checkbox" name="pago" <?= campo('pago') ? 'checked' : '' ?>> Ja esta pago (PG)</label>
        <button class="salvar"><?= $editando ? 'Salvar alteracoes' : 'Salvar' ?></button>
        <?php if ($editando): ?>
        <!-- Cancelar = volta para a pagina sem o ?editar -->
        <a class="cancelar" href="?mes=<?= e($mes) ?>">Cancelar</a>
        <?php endif; ?>
      </form>
    </section>

  <!-- Celular: botao redondo "+" leva direto ao formulario (no PC fica escondido) -->
  <a class="botao-novo" href="#novo" title="Novo">+</a>
  </main>
</div>
<!-- efeitos.js: so enfeite (contagem dos valores). A pagina funciona sem ele -->
<!-- Seletor de mes: clicar no nome do mes abre a grade de meses -->
<script src="<?= versao('seletor-mes.js') ?>"></script>
<script src="<?= versao('selecao.js') ?>"></script>
<!-- Icone ao lado do menu de categoria do formulario -->
<script src="<?= versao('categoria-icone.js') ?>"></script>
<script src="<?= versao('efeitos.js') ?>"></script>
<!-- abas.js: abas Painel | Contas | Cartao tipo "porta de correr" -->
<script src="<?= versao('abas.js') ?>"></script>
<!-- pwa.js: registra o service worker (deixa instalar como app) -->
<script src="<?= versao('pwa.js') ?>"></script>
</body>
</html>
