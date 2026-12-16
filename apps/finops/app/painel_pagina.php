<?php
// =====================================================================
// painel_pagina.php = SO O HTML do painel (pagina inicial)
// Quem chama e o index.php (ja preparou $atual, $fatura, $linha_tempo...).
// O grafico e desenhado pelo painel.js (arquivo separado).
// =====================================================================
if (!isset($atual)) { exit; }
?>
<!DOCTYPE html>
<html lang="pt-BR" data-tema-usuario="<?= e($tema_usuario) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Painel - <?= e($mes_nome) ?></title>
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
<!-- tela-painel: sem fileira de cards, os quadros ocupam a tela toda -->
<div class="tela tela-painel">

  <!-- TOPO: logo, navegacao de mes, abas -->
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
      <a class="aba aba-ativa" href="index.php?mes=<?= e($mes) ?>">Painel</a>
      <a class="aba" href="contas.php?mes=<?= e($mes) ?>">Contas</a>
      <a class="aba" href="cartao.php?mes=<?= e($mes) ?>">Cartao</a>
      <a class="aba" href="importar.php">Importar</a>
    </nav>
    <!-- Sair: rasga a sessao e volta para o login (o tema.js poe ao lado das abas) -->
    <?php if ($eh_admin): ?><a class="admin-link" href="admin.php" title="Usuarios">Admin</a><?php endif; ?>
    <a class="sair" href="sair.php" title="Sair">Sair</a>
  </header>


  <main class="miolo-painel">

    <!-- ESQUERDA: linha do tempo larga (em cima) + projecao e top 5 (embaixo) -->
    <div class="coluna-esquerda">
    <section class="painel">
      <h2 class="painel-titulo">Linha do tempo <small id="tempo-prazo">ultimos 12 meses</small></h2>
      <!-- Legenda (o painel.js preenche conforme a visao: Geral ou Cartao).
           Na visao Cartao mostra tambem se a fatura subiu ou desceu. -->
      <div class="legenda"></div>
      <!-- O painel.js desenha o grafico (SVG) dentro desta div -->
      <div id="grafico" class="grafico"></div>
      <!-- Dados do grafico em JSON (vem do index.php) -->
      <script type="application/json" id="dados-linha"><?= json_encode($linha_tempo) ?></script>
      <script type="application/json" id="dados-cartao"><?= json_encode($linha_cartao) ?></script>
      <!-- Nomes das pessoas do cartao (a legenda da visao Cartao usa) -->
      <script type="application/json" id="nomes-pessoas"><?= json_encode($pessoas, JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    </section>

    <!-- EMBAIXO: projecao (esquerda) + top 5 (direita) lado a lado -->
    <div class="linha-baixo">
      <!-- PROJECAO AUTOMATICA: o index.php calcula a sobra media e sugere o aporte.
           O projecao.js faz a conta ao vivo. data-* = numeros que vem do PHP. -->
      <section class="painel painel-projecao"
               data-inicial="<?= e(round($investido_total, 2)) ?>"
               data-sugerido="<?= e($aporte_sugerido) ?>">
        <!-- Historico real de sobra por mes (o cenarios.js monta os cenarios) -->
        <script type="application/json" id="dados-historico"><?= json_encode($historico, JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
        <h2 class="painel-titulo">Projecao <small>estimativa, juros compostos</small></h2>
        <div class="projecao">
          <div class="projecao-campos">
            <!-- De onde veio a sugestao (media dos ultimos meses) -->
            <!-- So leitura: automatico pela media real (simular a vontade = Cenarios > Simulador) -->
            <ul class="conta-sobra" title="Media de <?= $meses_media ?> mes(es) com salario lancado">
              <li>Salário medio <b><?= e(reais($media['salario'])) ?></b></li>
              <li>- Contas <b><?= e(reais($media['contas'])) ?></b></li>
              <li>- Cartao <b><?= e(reais($media['cartao'])) ?></b></li>
              <li class="conta-total">= Sobra media <b><?= e(reais($media['sobra'])) ?></b></li>
              <li class="conta-investido">Ja juntado <b><?= e(reais($investido_total)) ?></b></li>
              <li>Aporte (80% da sobra) <b><?= e(reais($aporte_sugerido)) ?></b></li>
              <li>Rende <b>1% ao mes</b></li>
            </ul>
          </div>
          <!-- Resultados em 6, 12 e 24 meses (o JS preenche) -->
          <ul class="projecao-resultados" id="resultados"></ul>
          <!-- Grafico do patrimonio projetado (o JS desenha) -->
          <div class="projecao-grafico">
            <div class="legenda">
              <span><i class="leg leg-investido"></i>Com rendimento</span>
              <span><i class="leg leg-aportado"></i>So aportes</span>
            </div>
            <div id="grafico-projecao" class="grafico"></div>
          </div>
        </div>
        <!-- CENARIOS (botao "Cenarios" no titulo vira o quadro): voce diz quanto
             tem hoje e quanto quer guardar por mes; o JS simula as oscilacoes. -->
        <div class="cenarios" hidden>
          <!-- Campos do plano (o navegador lembra) -->
          <div class="projecao-campos cen-campos">
            <label>Tenho hoje <input type="number" id="cen-hoje" min="0" step="100" inputmode="decimal"></label>
            <label>Guardo por mes <input type="number" id="cen-mensal" min="0" step="50" inputmode="decimal"></label>
            <label>% ao mes <input type="number" id="cen-taxa" min="0" step="0.05" inputmode="decimal"></label>
          </div>
          <!-- Prazo: regua de 1 mes a 10 anos (o JS poe) -->
          <div class="cenarios-topo">
            <span class="cenarios-pergunta" id="cenarios-pergunta"></span>
          </div>
          <!-- Uma barra grossa por cenario (o JS preenche) -->
          <ul class="cenarios-barras" id="cenarios-barras"></ul>
          <p class="cenarios-base" id="cenarios-base"></p>
        </div>
      </section>

      <!-- TOP 5 gastos extras do cartao (para se policiar), ao lado da projecao -->
      <section class="painel painel-top">
        <h2 class="painel-titulo">Top 5 gastos extras
          <a class="ver-mais" href="cartao.php?mes=<?= e($mes) ?>">abrir &#8599;</a></h2>
        <!-- Total do grupo e quanto foi de cada um -->
        <div class="top-resumo">
          <span class="top-total"><?= e(reais($extras['total'])) ?></span>
          <span class="top-pessoas">
            <span><i class="bolinha pessoa-1"></i><?= e($pessoas[1]) ?> <?= e(reais($extras['juan'])) ?></span>
            <?php if (isset($pessoas[2])): ?>
            <span><i class="bolinha pessoa-2"></i><?= e($pessoas[2]) ?> <?= e(reais($extras['vivian'])) ?></span>
            <?php endif; ?>
          </span>
        </div>
        <ol class="top-lista">
          <?php foreach ($top_extras as $t): ?>
          <li>
            <span class="top-desc"><?= e($t['descricao']) ?><?= $t['parcela'] !== '' ? ' <small>' . e($t['parcela']) . '</small>' : '' ?></span>
            <span class="etiqueta <?= e(classe_pessoa($t['pessoa'])) ?>"><?= e(nome_pessoa($t['pessoa'], $pessoas)) ?></span>
            <b><?= e(reais($t['valor'])) ?></b>
          </li>
          <?php endforeach; ?>
          <?php if (!$top_extras): ?>
          <li class="vazio">Nenhum gasto extra na fatura. Boa!</li>
          <?php endif; ?>
        </ol>
        <span class="conferencia"><?= (int) $extras['itens'] ?> itens no grupo Gastos extras</span>
      </section>
    </div>
    </div>

    <!-- DIREITA: fatura do cartao (em cima) + gastos por categoria (embaixo).
         As alturas batem com os quadros da esquerda. -->
    <div class="coluna-direita">


      <section class="painel">
        <h2 class="painel-titulo">Fatura do cartao
          <a class="ver-mais" href="cartao.php?mes=<?= e($mes) ?>">abrir &#8599;</a></h2>
        <span class="fatura-total"><?= e(reais($fatura['total'])) ?></span>
        <ul class="divisao">
          <!-- Uma linha por pessoa do usuario (vaga 1, 2, 3) -->
          <?php $colunas = [1 => 'juan', 2 => 'vivian', 3 => 'tia']; ?>
          <?php foreach ($pessoas as $vaga => $nome): ?>
          <li><i class="bolinha pessoa-<?= e($vaga) ?>"></i><?= e($nome) ?> <b><?= e(reais($fatura[$colunas[$vaga]])) ?></b></li>
          <?php endforeach; ?>
        </ul>
      </section>

      <section class="painel painel-categorias">
        <h2 class="painel-titulo">Gastos por categoria</h2>
        <!-- Total gasto no mes (contas + parte do Juan no cartao) e quanto falta pagar -->
        <div class="top-resumo">
          <span class="top-total"><?= e(reais($atual['gasto'])) ?></span>
          <span class="top-pessoas">
            <span>salario <?= e(reais($atual['salario'])) ?></span>
            <span>falta pagar <?= e(reais($atual['falta_pagar'])) ?></span>
          </span>
        </div>
        <!-- Barras simples: largura = valor / maior valor -->
        <ul class="barras">
          <?php foreach ($por_categoria as $nome => $valor): ?>
          <li title="<?= e($nome . ': ' . reais($valor)) ?>" data-nome="<?= e($nome) ?>" data-valor="<?= e(round($valor, 2)) ?>">
            <span class="barra-nome"><?= icone_categoria($nome) ?><?= e($nome) ?></span>
            <span class="barra-trilho"><span class="barra" style="width: <?= round($valor / $maior_categoria * 100, 1) ?>%"></span></span>
            <span class="barra-valor"><?= e(reais($valor)) ?></span>
          </li>
          <?php endforeach; ?>
          <?php if (!$por_categoria): ?>
          <li class="vazio">Nenhum gasto neste mes</li>
          <?php endif; ?>
        </ul>
        <!-- Modo "Rosca": o categorias.js desenha aqui (os dados vem das barras acima) -->
        <div id="rosca" class="rosca" hidden></div>
      </section>

    </div>
  </main>
</div>
<!-- tipo-grafico.js primeiro: os outros usam o botaozinho dele -->
<script src="<?= versao('tipo-grafico.js') ?>"></script>
<script src="<?= versao('painel.js') ?>"></script>
<!-- cenarios.js antes do projecao.js: o botao Projecao|Cenarios fica primeiro no titulo -->
<script src="<?= versao('cenarios.js') ?>"></script>
<script src="<?= versao('projecao.js') ?>"></script>
<script src="<?= versao('categorias.js') ?>"></script>
<!-- efeitos.js: so enfeite (contagem dos valores). A pagina funciona sem ele -->
<!-- Seletor de mes: clicar no nome do mes abre a grade de meses -->
<script src="<?= versao('seletor-mes.js') ?>"></script>
<script src="<?= versao('efeitos.js') ?>"></script>
<!-- abas.js: abas Painel | Contas | Cartao tipo "porta de correr" -->
<script src="<?= versao('abas.js') ?>"></script>
<!-- pwa.js: registra o service worker (deixa instalar como app) -->
<script src="<?= versao('pwa.js') ?>"></script>
</body>
</html>
