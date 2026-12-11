<?php
/* Espera: $titulo, $ativo (jogos|perfil|musicas|usuarios), $usuario */
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$menuAdmin = [
    'jogos'   => ['/admin/',             '🃏 Jogos'],
    'perfil'  => ['/admin/perfil.php',   '👤 Bio'],
    'musicas' => ['/admin/musicas.php',  '♪ Músicas'],
    'usuarios' => ['/admin/usuarios.php', '🔑 Usuários'],
];
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e($titulo) ?> · Admin · Gobirudo Games</title>
    <link rel="stylesheet" href="/css/admin.css">
</head>
<body class="admin">
<aside class="lateral">
    <a class="marca" href="/admin/">Gobirudo Games</a>
    <span class="sub">Painel admin</span>
    <nav>
        <?php foreach ($menuAdmin as $chave => [$href, $nome]): ?>
            <a href="<?= $href ?>"<?= $chave === $ativo ? ' aria-current="page"' : '' ?>><?= $nome ?></a>
        <?php endforeach; ?>
        <?php /* Painel de visitas (GoAccess no SRV-EDGE, pede login Microsoft) */ ?>
        <a href="https://stats.gobirudo.online/" target="_blank" rel="noopener">📊 Visitas</a>
        <a href="/" target="_blank">↗ Ver site</a>
    </nav>
    <form method="post" action="/admin/sair.php" class="sair">
        <?= campoCsrf() ?>
        <button type="submit">⎋ Sair (<?= e($usuario) ?>)</button>
    </form>
</aside>
<main class="conteudo">
<?php if ($flash): ?>
    <p class="flash flash-<?= e($flash[0]) ?>"><?= e($flash[1]) ?></p>
<?php endif; ?>
