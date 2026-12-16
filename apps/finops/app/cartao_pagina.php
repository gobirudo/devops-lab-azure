<?php
// =====================================================================
// cartao_pagina.php = SO O HTML da conferencia do cartao
// Quem chama este arquivo e o cartao.php (ja preparou $itens, $grupos...).
// Toda saida passa por e() (htmlspecialchars) para seguranca.
// =====================================================================
if (!isset($itens)) { exit; }
?>
<!DOCTYPE html>
<html lang="pt-BR" data-tema-usuario="<?= e($tema_usuario) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Cartao - <?= e($mes_nome) ?></title>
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

  <!-- TOPO: logo, navegacao de mes, abas -->
  <header class="topo">
    <div class="logo">
      <span class="logo-icone">F</span>
      <span>Financas <b>pessoais</b></span>
    </div>
    <nav class="meses" data-mes="<?= e($mes) ?>">
      <a class="seta" href="?mes=<?= e($mes_anterior) ?>" title="Mes anterior">&#9664;</a>
      <span class="mes-atual">Fatura <?= e($mes_nome) ?></span>
      <a class="seta" href="?mes=<?= e($mes_seguinte) ?>" title="Mes seguinte">&#9654;</a>
    </nav>
    <!-- Abas: Painel (resumo) | Contas (lancamentos) | Cartao (fatura) -->
    <nav class="abas">
      <a class="aba" href="index.php?mes=<?= e($mes) ?>">Painel</a>
      <a class="aba" href="contas.php?mes=<?= e($mes) ?>">Contas</a>
      <a class="aba aba-ativa" href="cartao.php?mes=<?= e($mes) ?>">Cartao</a>
      <a class="aba" href="importar.php">Importar</a>
    </nav>
    <!-- Sair: rasga a sessao e volta para o login (o tema.js poe ao lado das abas) -->
    <?php if ($eh_admin): ?><a class="admin-link" href="admin.php" title="Usuarios">Admin</a><?php endif; ?>
    <a class="sair" href="sair.php" title="Sair">Sair</a>
  </header>

  <!-- CARDS: quanto deu de cada pessoa + total da fatura -->
  <!-- cards-N = quantos cards (pessoas + total + conferidos), para o grid -->
  <section class="cards cards-<?= count($pessoas) + 2 ?>">
    <?php foreach ($pessoas as $vaga => $nome): ?>
    <div class="card card-pessoa-<?= e($vaga) ?>">
      <span class="card-rotulo"><?= e($nome) ?></span>
      <span class="card-valor"><?= e(reais($por_pessoa[$vaga])) ?></span>
    </div>
    <?php endforeach; ?>
    <div class="card card-fatura">
      <span class="card-rotulo">Total da fatura</span>
      <span class="card-valor"><?= e(reais($total_fatura)) ?></span>
    </div>
    <!-- Contador da conferencia: fica verde quando conferiu tudo -->
    <div class="card <?= $itens && $conferidos === count($itens) ? 'card-sobra' : 'card-falta' ?>">
      <span class="card-rotulo">Conferidos</span>
      <span class="card-valor"><?= $conferidos ?> de <?= count($itens) ?></span>
    </div>
  </section>

  <main class="miolo">

    <!-- LISTA dos itens, separada por grupo -->
    <section class="painel painel-tabela">
      <h2 class="painel-titulo">Itens da fatura <small><?= count($itens) ?></small>
        <!-- Cria nas proximas faturas as parcelas que ainda nao existem (nao duplica) -->
        <form method="post" action="?mes=<?= e($mes) ?>" class="form-duplicar">
          <button class="duplicar" name="gerar_parcelas" value="1" title="Cria nos meses seguintes as parcelas que faltam (nao duplica)">&#8635; Gerar parcelas</button>
        </form>
        <!-- Copia esta fatura para o mes anterior (parcela volta uma; 1/N nao vai) -->
        <form method="post" action="?mes=<?= e($mes) ?>" class="form-duplicar">
          <button class="duplicar" name="duplicar_anterior" value="1" title="Copia para o mes anterior: 2/3 vira 1/3, 1/N nao vai. Nao mexe nos meses seguintes">&#8592; Duplicar p/ anterior</button>
        </form>
        <!-- Marca Ok em todos os itens deste mes (some quando ja esta tudo conferido) -->
        <?php if ($itens && $conferidos < count($itens)): ?>
        <form method="post" action="?mes=<?= e($mes) ?>" class="form-duplicar">
          <button class="duplicar" name="conferir_todos" value="1">&#10003; Conferir todos</button>
        </form>
        <?php endif; ?>
        <!-- APAGAR SELECIONADOS: aparece quando marca caixinhas (selecao.js).
             As caixinhas das linhas pertencem a este form pelo atributo form="" -->
        <form method="post" action="?mes=<?= e($mes) ?>" id="form-selecionados" class="form-duplicar form-selecionados" hidden>
          <button class="duplicar apagar-todos" name="apagar_selecionados" value="1">&#10005; Apagar (<span class="sel-qtd">0</span>)</button>
        </form>
        <!-- APAGAR TODOS: limpa a fatura deste mes. Unico botao que pergunta antes -->
        <?php if ($itens): ?>
        <form method="post" action="?mes=<?= e($mes) ?>" class="form-duplicar"
              onsubmit="return confirm('Apagar os <?= count($itens) ?> item(ns) da fatura de <?= e($mes_nome) ?>? (os outros meses nao mudam)')">
          <button class="duplicar apagar-todos" name="apagar_mes" value="1">&#10005; Apagar todos</button>
        </form>
        <?php endif; ?>
      </h2>
      <div class="rolagem">
        <!-- Colunas igual a planilha: um valor para cada pessoa -->
        <table class="tabela tabela-cartao">
          <thead>
            <tr>
              <th class="col-sel"><input type="checkbox" class="sel-todos" title="Marcar todos"></th><th>Descricao</th><th>Pessoa</th><th class="meio">Parcela</th>
              <?php for ($v = 1; $v <= 3; $v++): ?><th class="dir <?= isset($pessoas[$v]) ? '' : 'col-oculta' ?>"><?= e($pessoas[$v] ?? '') ?></th><?php endfor; ?>
              <th class="meio">Conferido</th><th></th>
            </tr>
          </thead>
          <?php foreach ($grupos as $grupo => $lista): ?>
          <!-- Uma SECAO por grupo (tbody separado), com titulo e subtotal -->
          <!-- data-grupo = nome do grupo, usado pelo cartao.js para recolher -->
          <tbody class="secao" data-grupo="<?= e($grupo) ?>">
            <tr class="linha-grupo" title="Clique para recolher / expandir">
              <td colspan="9"><?= e($grupo) ?>
                <span class="subtotal">Subtotal <?= e(reais($total_grupo[$grupo])) ?></span>
                <?php if (isset($id_grupo[$grupo])): ?>
                <!-- Setinhas da SECAO: muda a ordem dos grupos (vale para todos os meses).
                     O cartao.js ignora clique aqui, entao nao recolhe a secao. -->
                <?php $pos = array_search($grupo, $grupos_fixos); ?>
                <form method="post" action="?mes=<?= e($mes) ?>" class="setas setas-grupo">
                  <input type="hidden" name="mover_grupo" value="<?= e($id_grupo[$grupo]) ?>">
                  <button class="mover" name="direcao" value="subir" title="Subir secao" <?= $pos === 0 ? 'disabled' : '' ?>>&#9650;</button>
                  <button class="mover" name="direcao" value="descer" title="Descer secao" <?= $pos === count($id_grupo) - 1 ? 'disabled' : '' ?>>&#9660;</button>
                </form>
                <?php endif; ?>
              </td>
            </tr>
            <?php foreach ($lista as $i): ?>
            <!-- Clicar na linha = editar (abre no formulario ao lado).
                 Clique nos botoes Conferir e X nao conta (closest('form') ignora). -->
            <tr class="clicavel <?= $i['conferido'] ? 'linha-ok' : '' ?> <?= $editando && $editando['id'] == $i['id'] ? 'linha-editando' : '' ?>"
                onclick="if (!event.target.closest('form, .col-sel')) location = '?mes=<?= e($mes) ?>&editar=<?= e($i['id']) ?>#novo'"
                title="Clique para editar">
              <td class="col-sel"><input type="checkbox" class="sel" name="selecionados[]" value="<?= e($i['id']) ?>" form="form-selecionados"></td>
              <td><?= e($i['descricao']) ?></td>
              <td><span class="etiqueta <?= e(classe_pessoa($i['pessoa'])) ?>"><?= e(nome_pessoa($i['pessoa'], $pessoas)) ?></span></td>
              <td class="meio apagado"><?= e($i['parcela']) ?></td>
              <!-- Uma coluna por vaga (1, 2, 3); vaga sem pessoa fica escondida -->
              <td class="dir <?= isset($pessoas[1]) ? '' : 'col-oculta' ?>"><?= e(celula($i['valor_juan'])) ?></td>
              <td class="dir <?= isset($pessoas[2]) ? '' : 'col-oculta' ?>"><?= e(celula($i['valor_vivian'])) ?></td>
              <td class="dir <?= isset($pessoas[3]) ? '' : 'col-oculta' ?>"><?= e(celula($i['valor_tia'])) ?></td>
              <td class="meio">
                <form method="post" action="?mes=<?= e($mes) ?>">
                  <button class="pg <?= $i['conferido'] ? 'pg-sim' : 'pg-nao' ?>" name="alternar_conferido" value="<?= e($i['id']) ?>"><?= $i['conferido'] ? '&#10003; Ok' : 'Conferir' ?></button>
                </form>
              </td>
              <td class="meio">
                <!-- X apaga direto, sem perguntar -->
                <form method="post" action="?mes=<?= e($mes) ?>">
                  <button class="excluir" name="excluir" value="<?= e($i['id']) ?>" title="Excluir">&times;</button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$lista): ?>
            <tr><td colspan="9" class="secao-vazia">Nenhum item</td></tr>
            <?php endif; ?>
          </tbody>
          <?php endforeach; ?>
        </table>
      </div>
    </section>

    <!-- FORMULARIO RAPIDO: o cursor ja comeca na Descricao.
         Grupo e pessoa ficam escolhidos depois de salvar. Enter = salvar. -->
    <section class="painel painel-form <?= $editando ? 'modo-editar' : '' ?>" id="novo">
      <h2 class="painel-titulo"><?= $editando ? 'Editar item' : 'Anotar item' ?></h2>
      <form class="formulario" method="post" action="?mes=<?= e($mes) ?>">
        <?php if ($editando): ?>
        <!-- Modo editar: vai o id escondido. Muda SO este mes (nao mexe nas outras parcelas) -->
        <input type="hidden" name="editar_id" value="<?= e($editando['id']) ?>">
        <?php endif; ?>
        <label>Grupo
          <!-- Lista fixa de grupos: o item cai na secao do grupo escolhido -->
          <select name="grupo">
            <?php foreach ($grupos_fixos as $g): ?>
            <option value="<?= e($g) ?>" <?= $g === $grupo_atual ? 'selected' : '' ?>><?= e($g) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Descricao
          <input type="text" name="descricao" value="<?= e($editando['descricao'] ?? '') ?>" placeholder="Ex.: Shopee" maxlength="100" required autofocus>
        </label>
        <div class="dupla">
          <label>Valor
            <input type="text" name="valor" value="<?= $editando ? e(number_format((float) $editando['valor'], 2, ',', '.')) : '' ?>" placeholder="0,00" inputmode="decimal" required>
          </label>
          <label>Parcela
            <input type="text" name="parcela" value="<?= e($editando['parcela'] ?? '') ?>" placeholder="1/10" maxlength="10">
          </label>
        </div>
        <!-- Pessoa: botoes grandes (radio). Clicou, ficou marcado.
             "Ambos" divide o valor ao meio entre a pessoa 1 e a pessoa 2 -->
        <div class="pessoas">
          <?php foreach ($opcoes_pessoa as $codigo => $nome): ?>
          <label class="pessoa-opcao <?= e(classe_pessoa((string) $codigo)) ?>">
            <input type="radio" name="pessoa" value="<?= e($codigo) ?>" <?= (string) $codigo === (string) $pessoa_atual ? 'checked' : '' ?>>
            <span><?= e($nome) ?></span>
          </label>
          <?php endforeach; ?>
        </div>
        <!-- Pessoas: adicionar, renomear, remover (pessoas.php) -->
        <a class="ver-mais editar-pessoas" href="pessoas.php?mes=<?= e($mes) ?>">Editar pessoas</a>
        <!-- Ja conferido: grava o item com o "Ok" marcado (so este mes) -->
        <?php $marcado = $editando ? $editando['conferido'] : !empty($_GET['c']); ?>
        <label class="check"><input type="checkbox" name="conferido" <?= $marcado ? 'checked' : '' ?>> Ja conferido</label>
        <button class="salvar"><?= $editando ? 'Salvar alteracoes' : 'Salvar item' ?></button>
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
<!-- JS separado: so recolhe/expande as secoes (nada de conta aqui) -->
<script src="<?= versao('cartao.js') ?>"></script>
<!-- efeitos.js: so enfeite (contagem dos valores). A pagina funciona sem ele -->
<!-- Seletor de mes: clicar no nome do mes abre a grade de meses -->
<script src="<?= versao('seletor-mes.js') ?>"></script>
<script src="<?= versao('selecao.js') ?>"></script>
<script src="<?= versao('efeitos.js') ?>"></script>
<!-- abas.js: abas Painel | Contas | Cartao tipo "porta de correr" -->
<script src="<?= versao('abas.js') ?>"></script>
<!-- pwa.js: registra o service worker (deixa instalar como app) -->
<script src="<?= versao('pwa.js') ?>"></script>
</body>
</html>
