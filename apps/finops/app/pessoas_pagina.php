<?php
// =====================================================================
// pessoas_pagina.php = SO O HTML das pessoas do cartao
// Quem chama e o pessoas.php (ja preparou $pessoas, $papel, $vaga_livre).
// =====================================================================
if (!isset($pessoas)) { exit; }
?>
<!DOCTYPE html>
<html lang="pt-BR" data-tema-usuario="<?= e($tema_usuario) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pessoas do cartao</title>
  <link rel="preload" href="fontes/inter.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="icon" type="image/svg+xml" href="<?= versao('favicon.svg') ?>">
  <link rel="apple-touch-icon" href="<?= versao('icone-180.png') ?>">
  <!-- PWA: deixa "instalar" o site no celular (nome, icone, cores) -->
  <link rel="manifest" href="manifest.webmanifest">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-title" content="Financas">
  <meta name="theme-color" content="#0a2440">
  <link rel="stylesheet" href="<?= versao('estilo.css') ?>">
  <script src="<?= versao('tema.js') ?>"></script>
</head>
<body>
<div class="tela tela-admin">

  <header class="topo">
    <div class="logo">
      <span class="logo-icone">F</span>
      <span>Financas <b>pessoais</b></span>
    </div>
    <span></span>
    <nav class="abas">
      <a class="aba" href="index.php">Painel</a>
      <a class="aba" href="contas.php">Contas</a>
      <a class="aba aba-ativa" href="cartao.php">Cartao</a>
      <a class="aba" href="importar.php">Importar</a>
    </nav>
    <?php if ($eh_admin): ?><a class="admin-link" href="admin.php" title="Usuarios">Admin</a><?php endif; ?>
    <a class="sair" href="sair.php" title="Sair">Sair</a>
  </header>

  <main class="miolo miolo-admin">

    <!-- LISTA: uma linha por pessoa, o nome ja e um campo editavel -->
    <section class="painel painel-pessoas">
      <h2 class="painel-titulo">Pessoas do cartao <small><?= count($pessoas) ?> de 3</small>
        <a class="ver-mais" href="cartao.php">&#8592; voltar ao cartao</a></h2>
      <?php if ($aviso): ?><p class="admin-aviso"><?= e($aviso) ?></p><?php endif; ?>
      <?php if ($erro): ?><p class="admin-erro"><?= e($erro) ?></p><?php endif; ?>
      <ul class="lista-pessoas">
        <?php foreach ($pessoas as $vaga => $nome): ?>
        <li>
          <i class="bolinha pessoa-<?= e($vaga) ?>"></i>
          <!-- Renomear: troca o nome em todos os meses -->
          <form method="post" class="pessoa-form">
            <input type="hidden" name="vaga" value="<?= e($vaga) ?>">
            <label><span class="pessoa-papel"><?= e($papel[$vaga]) ?></span>
              <input type="text" name="nome" value="<?= e($nome) ?>" maxlength="30" required>
            </label>
            <button class="duplicar" name="salvar" value="1">Salvar</button>
          </form>
          <?php if ($vaga > 1): ?>
          <!-- Remover: so se nao tiver valor dela em nenhum item -->
          <form method="post" onsubmit="return confirm('Remover <?= e($nome) ?>?')">
            <input type="hidden" name="vaga" value="<?= e($vaga) ?>">
            <button class="excluir" name="remover" value="1" title="Remover">&times;</button>
          </form>
          <?php endif; ?>
        </li>
        <?php endforeach; ?>
      </ul>
    </section>

    <!-- ADICIONAR: ocupa a proxima vaga livre (ate 3 pessoas) -->
    <section class="painel painel-form">
      <h2 class="painel-titulo">Adicionar pessoa</h2>
      <?php if ($vaga_livre): ?>
      <form class="formulario" method="post">
        <input type="hidden" name="vaga" value="<?= e($vaga_livre) ?>">
        <label>Nome
          <input type="text" name="nome" maxlength="30" required>
        </label>
        <p class="pessoa-papel"><?= e($papel[$vaga_livre]) ?></p>
        <button class="salvar" name="salvar" value="1">Adicionar</button>
      </form>
      <?php else: ?>
      <p class="pessoa-papel">Ja tem 3 pessoas (o maximo).</p>
      <?php endif; ?>
    </section>

  </main>
</div>
<script src="<?= versao('abas.js') ?>"></script>
<!-- pwa.js: registra o service worker (deixa instalar como app) -->
<script src="<?= versao('pwa.js') ?>"></script>
</body>
</html>
