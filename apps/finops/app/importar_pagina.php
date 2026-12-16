<?php
// =====================================================================
// importar_pagina.php = SO O HTML da importacao por IA
// Quem chama e o importar.php (ja preparou $imp, $linhas, $luz, $consumo...).
// Duas caras:
//   - SEM previa: formulario de envio (esquerda) + consumo de luz (direita)
//   - COM previa: tabela para conferir antes de gravar (largura toda)
// =====================================================================
if (!isset($consumo)) { exit; }
?>
<!DOCTYPE html>
<html lang="pt-BR" data-tema-usuario="<?= e($tema_usuario) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Importar - Financas</title>
  <link rel="preload" href="fontes/inter.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="icon" type="image/svg+xml" href="<?= versao('favicon.svg') ?>">
  <link rel="apple-touch-icon" href="<?= versao('icone-180.png') ?>">
  <!-- PWA: "instalar" o site no celular (manifest = nome, icone, cores) -->
  <link rel="manifest" href="manifest.webmanifest">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-title" content="Financas">
  <meta name="theme-color" content="#0a2440">
  <link rel="stylesheet" href="<?= versao('estilo.css') ?>">
  <script src="<?= versao('tema.js') ?>"></script>
</head>
<body>
<div class="tela tela-importar">

  <!-- TOPO: logo e abas (sem seletor de mes: a fatura diz o mes) -->
  <header class="topo">
    <div class="logo">
      <span class="logo-icone">F</span>
      <span>Financas <b>pessoais</b></span>
    </div>
    <span></span>
    <nav class="abas">
      <a class="aba" href="index.php?mes=<?= e($mes) ?>">Painel</a>
      <a class="aba" href="contas.php?mes=<?= e($mes) ?>">Contas</a>
      <a class="aba" href="cartao.php?mes=<?= e($mes) ?>">Cartao</a>
      <a class="aba aba-ativa" href="importar.php">Importar</a>
    </nav>
    <?php if ($eh_admin): ?><a class="admin-link" href="admin.php" title="Usuarios">Admin</a><?php endif; ?>
    <a class="sair" href="sair.php" title="Sair">Sair</a>
  </header>

  <main class="miolo <?= $imp ? 'miolo-previa' : 'miolo-importar' ?>">

  <?php if (!$imp): ?>
    <!-- ============ PASSO 1: ENVIAR O DOCUMENTO ============ -->
    <section class="painel painel-envio">
      <h2 class="painel-titulo">Importar documento</h2>
      <?php if ($aviso): ?><p class="admin-aviso"><?= e($aviso) ?></p><?php endif; ?>
      <?php if ($erro): ?><p class="admin-erro"><?= e($erro) ?></p><?php endif; ?>

      <!-- enctype multipart = o formulario consegue levar arquivo -->
      <form class="formulario form-envio" method="post" enctype="multipart/form-data">
        <input type="hidden" name="acao" value="ler">

        <!-- Que documento e (dois cartoes grandes, clicou = marcado) -->
        <div class="tipos-doc">
          <label class="tipo-doc">
            <input type="radio" name="tipo" value="fatura" checked>
            <span><b>Fatura do cartao</b><small>Pao de Acucar, PDF ou foto</small></span>
          </label>
          <label class="tipo-doc">
            <input type="radio" name="tipo" value="luz">
            <span><b>Conta de luz</b><small>PDF ou foto</small></span>
          </label>
        </div>

        <!-- Dois jeitos de mandar: arquivo do computador/celular ou camera -->
        <div class="escolher-arquivo">
          <label class="botao-arquivo">
            <input type="file" name="arquivo" accept="application/pdf,image/*">
            <span>Escolher arquivo</span>
          </label>
          <label class="botao-arquivo botao-camera">
            <!-- capture = abre a camera traseira direto (so no celular) -->
            <input type="file" name="foto" accept="image/*" capture="environment">
            <span>Tirar foto</span>
          </label>
        </div>
        <p class="arquivo-nome" hidden></p>

        <button class="salvar botao-ler">Ler com IA</button>
        <p class="lendo" hidden>Lendo o documento... pode levar ate 1 minuto. Nao feche a pagina.</p>
      </form>
      <p class="nota-ia">Nada e gravado agora: depois de ler, voce confere tudo e so entao confirma.</p>
    </section>

    <!-- ============ CONSUMO DE LUZ (grafico mensal) ============ -->
    <section class="painel painel-luz">
      <h2 class="painel-titulo">Consumo de luz <small>kWh por mes</small></h2>
      <?php if ($alerta_luz): ?><p class="admin-erro alerta-luz">&#9888; <?= e($alerta_luz) ?></p><?php endif; ?>
      <?php if (!$consumo): ?>
        <p class="secao-vazia">Importe uma conta de luz para comecar o grafico.</p>
      <?php else: ?>
        <!-- Barras feitas no PHP (sem JS): altura = kwh / maior kwh.
             Linha tracejada = media dos meses anteriores ao ultimo -->
        <?php $alt = 160; ?>
        <div class="grafico-luz" style="--colunas: <?= count($consumo) ?>">
          <?php if ($media_kwh > 0): ?>
          <span class="linha-media" style="bottom: <?= round($media_kwh / $maior_kwh * $alt) + 34 ?>px" title="Media dos meses anteriores"><span>media <?= round($media_kwh) ?></span></span>
          <?php endif; ?>
          <?php foreach ($consumo as $i => $c): ?>
          <?php $ultimo_mes = $i === count($consumo) - 1; ?>
          <div class="coluna-luz <?= $ultimo_mes && $alerta_luz ? 'acima' : '' ?>" title="<?= e(reais($c['valor'])) ?>">
            <span class="kwh"><?= (int) $c['kwh'] ?></span>
            <span class="barra-luz" style="height: <?= $maior_kwh ? max(2, round($c['kwh'] / $maior_kwh * $alt)) : 2 ?>px"></span>
            <span class="mes-luz"><?= e(nome_mes_curto($c['mes'])) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

  <?php elseif ($imp['tipo'] === 'fatura'): ?>
    <!-- ============ PASSO 2: CONFERIR A FATURA ============ -->
    <section class="painel painel-previa">
      <form method="post" class="form-previa">
        <h2 class="painel-titulo">Conferir fatura <small><?= count($linhas) ?> itens</small></h2>
        <?php if ($imp['teste']): ?>
          <p class="admin-erro">MODO TESTE: sem chave da API, estes itens sao EXEMPLOS (nao vieram do seu arquivo).</p>
        <?php endif; ?>
        <?php if ($imp['ja']): ?>
          <p class="admin-erro">Este mesmo arquivo ja foi importado em <?= e($imp['ja']) ?>. Os itens que ja existem vem desmarcados.</p>
        <?php endif; ?>

        <div class="previa-topo">
          <label>Mes da fatura
            <input type="month" name="mes_fatura" value="<?= e($mes_fatura) ?>" required>
          </label>
          <span class="previa-total">Marcados: <b class="total-marcado">R$ 0,00</b> (<span class="qtd-marcada">0</span>)</span>
          <span class="legenda"><i class="sit sit-nova"></i>nova <i class="sit sit-parecida"></i>parecida <i class="sit sit-existe"></i>ja existe</span>
        </div>

        <div class="rolagem">
          <table class="tabela tabela-previa">
            <thead>
              <tr>
                <th class="col-sel"><input type="checkbox" class="marcar-todos" title="Marcar todos"></th>
                <th>Data</th><th>Descricao</th><th>Parcela</th><th class="dir">Valor</th><th>Grupo</th><th>Pessoa</th><th>Situacao</th>
              </tr>
            </thead>
            <tbody>
            <?php foreach ($linhas as $n => $l): ?>
              <!-- Cada linha vira linhas[n][campo] no POST -->
              <tr class="sit-linha-<?= e($l['situacao']) ?>">
                <td class="col-sel"><input type="checkbox" class="incluir" name="linhas[<?= $n ?>][incluir]" value="1" <?= $l['incluir'] ? 'checked' : '' ?>></td>
                <td class="apagado" data-rotulo="Data"><?= e($l['data'] ? date('d/m', strtotime($l['data'])) : '') ?></td>
                <td data-rotulo="Descricao"><input type="text" name="linhas[<?= $n ?>][descricao]" value="<?= e($l['descricao']) ?>" maxlength="100"></td>
                <td data-rotulo="Parcela"><input type="text" class="campo-curto" name="linhas[<?= $n ?>][parcela]" value="<?= e($l['parcela']) ?>" maxlength="10" placeholder="-"></td>
                <td class="dir" data-rotulo="Valor"><input type="text" class="campo-valor" name="linhas[<?= $n ?>][valor]" value="<?= e(number_format($l['valor'], 2, ',', '.')) ?>" inputmode="decimal"></td>
                <td data-rotulo="Grupo">
                  <select name="linhas[<?= $n ?>][grupo]" title="Sugestao: <?= $l['de_onde'] === 'historico' ? 'igual da ultima vez' : 'da IA' ?>">
                    <?php foreach ($grupos_fixos as $g): ?>
                    <option value="<?= e($g) ?>" <?= $g === $l['grupo'] ? 'selected' : '' ?>><?= e($g) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td data-rotulo="Pessoa">
                  <select name="linhas[<?= $n ?>][pessoa]">
                    <?php foreach ($opcoes_pessoa as $cod => $nome): ?>
                    <option value="<?= e($cod) ?>" <?= (string) $cod === (string) $l['pessoa'] ? 'selected' : '' ?>><?= e($nome) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td data-rotulo="Situacao">
                  <?php if ($l['situacao'] === 'existe'): ?><span class="sit-txt sit-existe">Ja existe</span>
                  <?php elseif ($l['situacao'] === 'parecida'): ?><span class="sit-txt sit-parecida" title="Mesmo valor e parcela">Parecida: <?= e($l['obs']) ?></span>
                  <?php else: ?><span class="sit-txt sit-nova">Nova</span><?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$linhas): ?>
              <tr><td colspan="8" class="secao-vazia">A IA nao achou itens neste documento.</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="previa-botoes">
          <button class="salvar" name="acao" value="gravar">Gravar marcados na aba Cartao</button>
          <button class="cancelar-importacao" name="acao" value="cancelar" formnovalidate>Cancelar</button>
        </div>
      </form>
    </section>

  <?php else: ?>
    <!-- ============ PASSO 2: CONFERIR A CONTA DE LUZ ============ -->
    <section class="painel painel-previa painel-previa-luz">
      <h2 class="painel-titulo">Conferir conta de luz</h2>
      <?php if ($imp['teste']): ?>
        <p class="admin-erro">MODO TESTE: sem chave da API, estes valores sao EXEMPLOS (nao vieram do seu arquivo).</p>
      <?php endif; ?>
      <?php if ($imp['ja']): ?>
        <p class="admin-erro">Este mesmo arquivo ja foi importado em <?= e($imp['ja']) ?>.</p>
      <?php endif; ?>
      <form class="formulario" method="post">
        <div class="dupla">
          <label>Mes de referencia <input type="month" name="mes_ref" value="<?= e($luz['mes_ref']) ?>" required></label>
          <label>Vencimento <input type="date" name="vencimento" value="<?= e($luz['vencimento']) ?>" required></label>
        </div>
        <div class="dupla">
          <label>Valor <input type="text" name="valor" value="<?= e(number_format($luz['valor'], 2, ',', '.')) ?>" inputmode="decimal" required></label>
          <label>Consumo (kWh) <input type="text" name="kwh" value="<?= e($luz['kwh']) ?>" inputmode="numeric" required></label>
        </div>
        <!-- O que fazer na aba Contas (lancamento "Luz" do mes do vencimento) -->
        <fieldset class="opcoes-contas">
          <legend>Aba Contas
            <?php if ($luz['existente']): ?>
              <small>(ja tem Luz neste mes: <?= e(reais($luz['existente']['valor'])) ?>)</small>
            <?php endif; ?>
          </legend>
          <?php
          $opcoes = $luz['existente']
              ? ['atualizar' => 'Atualizar o valor do lancamento que ja existe', 'nada' => 'Nao mexer em Contas', 'criar' => 'Criar outro lancamento']
              : ['criar' => 'Criar o lancamento "Luz" (pendente)', 'nada' => 'Nao mexer em Contas'];
          ?>
          <?php foreach ($opcoes as $val => $txt): ?>
          <label class="check"><input type="radio" name="contas" value="<?= e($val) ?>" <?= $val === $luz['contas'] ? 'checked' : '' ?>> <?= e($txt) ?></label>
          <?php endforeach; ?>
        </fieldset>
        <button class="salvar" name="acao" value="gravar">Gravar</button>
        <button class="cancelar-importacao" name="acao" value="cancelar" formnovalidate>Cancelar</button>
      </form>
    </section>
  <?php endif; ?>

  </main>
</div>
<!-- importar.js: total dos marcados, "lendo...", diminui foto grande antes de enviar -->
<script src="<?= versao('importar.js') ?>"></script>
<script src="<?= versao('abas.js') ?>"></script>
<!-- pwa.js: registra o "service worker" (deixa instalar como app) -->
<script src="<?= versao('pwa.js') ?>"></script>
</body>
</html>
