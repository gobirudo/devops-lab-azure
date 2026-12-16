<?php
// =====================================================================
// login_pagina.php = SO O HTML da tela de login
// Variaveis que vem do login.php (ou entra.php): $erro, $entrou, $usuario,
// $entra_ativo (mostra o botao da conta Microsoft)
// =====================================================================
?>
<!DOCTYPE html>
<html lang="pt-BR"<?= $entrou ? ' data-tema-usuario="' . e($tema_usuario) . '"' : '' ?>>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Financas - Entrar</title>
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
  <!-- tema.js: a tela de login usa o mesmo tema escolhido no site -->
  <script src="<?= versao('tema.js') ?>"></script>
</head>
<body class="tela-login <?= $entrou ? 'entrou' : '' ?>">

  <main class="login-caixa">
    <!-- Cadeado em SVG: a "alca" (arco) sobe e gira quando o login da certo -->
    <div class="login-cadeado" aria-hidden="true">
      <svg viewBox="0 0 64 64" width="64" height="64">
        <path class="alca" d="M20 28 V20 a12 12 0 0 1 24 0 V28" fill="none" stroke-width="5" stroke-linecap="round"/>
        <rect class="corpo" x="12" y="28" width="40" height="28" rx="7"/>
        <circle class="furo" cx="32" cy="40" r="4"/>
        <rect class="furo" x="30.5" y="41" width="3" height="8" rx="1.5"/>
      </svg>
    </div>

    <h1 class="login-titulo">Financas <b>pessoais</b></h1>
    <p class="login-sub"><?= $entrou ? 'Bem-vindo, ' . e(ucfirst($usuario)) : 'Entre para ver suas contas' ?></p>

    <?php if (!$entrou): ?>
    <form class="login-form" method="post" action="login.php">
      <label>Usuario
        <input type="text" name="usuario" value="<?= e($usuario) ?>" autocomplete="username" autofocus required>
      </label>
      <label>Senha
        <input type="password" name="senha" autocomplete="current-password" required>
      </label>
      <?php if ($erro): ?>
      <p class="login-erro"><?= e($erro) ?></p>
      <?php endif; ?>
      <button class="salvar login-botao">Entrar</button>
    </form>
    <?php if (!empty($entra_ativo)): ?>
    <!-- 2a opcao: conta Entra (Microsoft). O login acima continua como plano B. -->
    <div class="login-ou"><span>ou</span></div>
    <a class="login-entra" href="entra">
      <svg viewBox="0 0 21 21" width="18" height="18" aria-hidden="true">
        <rect x="1" y="1" width="9" height="9" fill="#f25022"/><rect x="11" y="1" width="9" height="9" fill="#7fba00"/>
        <rect x="1" y="11" width="9" height="9" fill="#00a4ef"/><rect x="11" y="11" width="9" height="9" fill="#ffb900"/>
      </svg>
      Entrar com conta Microsoft
    </a>
    <?php endif; ?>
    <?php endif; ?>
  </main>

<?php if ($entrou): ?>
<!-- Login certo: espera a animacao do cadeado (0,7 s) e abre o painel -->
<script src="<?= versao('login.js') ?>"></script>
<?php endif; ?>
<!-- pwa.js: registra o service worker (deixa instalar como app) -->
<script src="<?= versao('pwa.js') ?>"></script>
</body>
</html>
