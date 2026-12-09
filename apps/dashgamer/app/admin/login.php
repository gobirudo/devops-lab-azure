<?php
require_once __DIR__ . '/../lib/conexao.php';
require_once __DIR__ . '/../lib/cartas.php';
require_once __DIR__ . '/../lib/auth.php';

header('X-Frame-Options: DENY');
header('Cache-Control: no-store');

if (usuarioLogado() !== null) {
    header('Location: /admin/');
    exit;
}

$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    $pdo = conectar();
    $ip  = ipCliente();

    if (loginBloqueado($pdo, $ip)) {
        $erro = 'Muitas tentativas. Aguarde ' . JANELA_MINUTOS . ' minutos.';
    } else {
        $nome  = trim((string) ($_POST['usuario'] ?? ''));
        $senha = (string) ($_POST['senha'] ?? '');

        $stmt = $pdo->prepare('SELECT id, usuario, senha_hash FROM usuarios WHERE usuario = ?');
        $stmt->execute([$nome]);
        $conta = $stmt->fetch();

        if ($conta && password_verify($senha, $conta['senha_hash'])) {
            limparFalhas($pdo, $ip);
            $pdo->prepare('UPDATE usuarios SET ultimo_login = NOW() WHERE id = ?')->execute([$conta['id']]);
            entrar($conta['usuario']);
            header('Location: /admin/');
            exit;
        }

        registrarFalha($pdo, $ip);
        usleep(400000);   // atrasa cada erro: força bruta fica lenta
        $erro = 'Usuário ou senha incorretos.';   // mensagem genérica: não revela qual dos dois errou
    }
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Entrar · Admin · Gobirudo Games</title>
    <link rel="stylesheet" href="/css/admin.css">
</head>
<body class="tela-login">
<form method="post" class="caixa-login" autocomplete="on">
    <span class="marca">Gobirudo Games</span>
    <span class="sub">Painel admin</span>

    <?php if ($erro): ?><p class="flash flash-erro"><?= e($erro) ?></p><?php endif; ?>

    <?= campoCsrf() ?>
    <label>Usuário <input name="usuario" required maxlength="40" autocomplete="username" autofocus></label>
    <label>Senha <input type="password" name="senha" required autocomplete="current-password"></label>
    <button type="submit" class="btn pri">Entrar</button>
    <a href="/" class="voltar">← voltar ao site</a>
</form>
</body>
</html>
