<?php
// =====================================================================
// admin_pagina.php = SO O HTML do painel Admin
// Quem chama e o admin.php (ja preparou $usuarios, $aviso, $erro).
// =====================================================================
if (!isset($usuarios)) { exit; }
?>
<!DOCTYPE html>
<html lang="pt-BR" data-tema-usuario="<?= e($tema_usuario) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin - usuarios</title>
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
  <script src="<?= versao('tema.js') ?>"></script>
</head>
<body>
<div class="tela tela-admin">

  <!-- TOPO: logo e abas (sem seletor de mes: aqui nao tem mes) -->
  <header class="topo">
    <div class="logo">
      <span class="logo-icone">F</span>
      <span>Financas <b>pessoais</b></span>
    </div>
    <span></span>
    <nav class="abas">
      <a class="aba" href="index.php">Painel</a>
      <a class="aba" href="contas.php">Contas</a>
      <a class="aba" href="cartao.php">Cartao</a>
      <a class="aba" href="importar.php">Importar</a>
    </nav>
    <a class="admin-link ativo" href="admin.php" title="Usuarios">Admin</a>
    <a class="sair" href="sair.php" title="Sair">Sair</a>
  </header>

  <main class="miolo miolo-admin">

    <!-- LISTA DE USUARIOS -->
    <section class="painel painel-tabela">
      <h2 class="painel-titulo">Usuarios <small><?= count($usuarios) ?></small></h2>
      <?php if ($aviso): ?><p class="admin-aviso"><?= e($aviso) ?></p><?php endif; ?>
      <?php if ($erro): ?><p class="admin-erro"><?= e($erro) ?></p><?php endif; ?>
      <div class="rolagem">
        <table class="tabela tabela-admin">
          <thead>
            <tr><th>Usuario</th><th>Tipo</th><th>Tema</th><th class="dir">Contas</th><th class="dir">Cartao</th><th>Criado</th><th>Conta Entra</th><th>Nova senha</th><th></th></tr>
          </thead>
          <tbody>
          <?php foreach ($usuarios as $u): ?>
            <?php $protegido = ((int) $u['id'] === 1 || (int) $u['id'] === $uid); ?>
            <tr>
              <td><b><?= e($u['usuario']) ?></b><?= (int) $u['id'] === $uid ? ' <span class="etiqueta">voce</span>' : '' ?></td>
              <td>
                <!-- Clicar troca admin <-> usuario (juan e voce mesmo nao mudam) -->
                <form method="post">
                  <input type="hidden" name="acao" value="tipo">
                  <input type="hidden" name="id" value="<?= e($u['id']) ?>">
                  <button class="pg <?= $u['tipo'] === 'admin' ? 'pg-sim' : 'pg-nao' ?>" <?= $protegido ? 'disabled' : '' ?>><?= $u['tipo'] === 'admin' ? 'Admin' : 'Usuario' ?></button>
                </form>
              </td>
              <td><span class="tema-amostra tema-<?= e($u['tema']) ?>"></span> <?= e($u['tema']) ?></td>
              <td class="dir"><?= e($u['contas']) ?></td>
              <td class="dir"><?= e($u['cartao']) ?></td>
              <td><?= e(date('d/m/Y', strtotime($u['criado_em']))) ?></td>
              <td>
                <!-- Conta Microsoft que entra como este usuario (vazio = desliga) -->
                <form method="post" class="admin-senha admin-entra">
                  <input type="hidden" name="acao" value="entra">
                  <input type="hidden" name="id" value="<?= e($u['id']) ?>">
                  <input type="email" name="email_entra" value="<?= e($u['email_entra'] ?? '') ?>" placeholder="nome@empresa.com" autocomplete="off">
                  <button class="duplicar">Salvar</button>
                </form>
              </td>
              <td>
                <form method="post" class="admin-senha">
                  <input type="hidden" name="acao" value="senha">
                  <input type="hidden" name="id" value="<?= e($u['id']) ?>">
                  <input type="password" name="senha" minlength="6" placeholder="******" autocomplete="new-password" required>
                  <button class="duplicar">Trocar</button>
                </form>
              </td>
              <td>
                <?php if (!$protegido): ?>
                <!-- Apaga o usuario E todos os dados dele: pergunta antes -->
                <form method="post" onsubmit="return confirm('Apagar <?= e($u['usuario']) ?> e TODOS os dados dele?')">
                  <input type="hidden" name="acao" value="apagar">
                  <input type="hidden" name="id" value="<?= e($u['id']) ?>">
                  <button class="excluir" title="Apagar usuario">&#10005;</button>
                </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <!-- NOVO USUARIO: comeca com o sistema zerado -->
    <section class="painel painel-form">
      <h2 class="painel-titulo">Novo usuario</h2>
      <form class="formulario" method="post" autocomplete="off">
        <input type="hidden" name="acao" value="criar">
        <label>Usuario
          <input type="text" name="usuario" maxlength="40" pattern="[a-zA-Z0-9._\-]{3,40}" required>
        </label>
        <label>Senha <small>(vazia = entra so pela conta Entra)</small>
          <input type="password" name="senha" minlength="6" autocomplete="new-password">
        </label>
        <label>Conta Entra <small>(opcional, e-mail Microsoft)</small>
          <input type="email" name="email_entra" maxlength="255" placeholder="nome@empresa.com" autocomplete="off">
        </label>
        <label>Tipo
          <select name="tipo">
            <option value="usuario">Usuario</option>
            <option value="admin">Admin</option>
          </select>
        </label>
        <button class="salvar">Criar usuario</button>
      </form>
    </section>

  </main>
</div>
<script src="<?= versao('abas.js') ?>"></script>
<!-- pwa.js: registra o service worker (deixa instalar como app) -->
<script src="<?= versao('pwa.js') ?>"></script>
</body>
</html>
