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

// Volta do login Entra que nao deu certo (admin/entra.php manda o motivo)
$errosEntra = [
    'indisponivel' => 'Login Microsoft indisponível. Use usuário e senha.',
    'sem-conta'    => 'Essa conta Microsoft não está ligada a nenhum usuário.',
];
if (isset($errosEntra[$_GET['entra'] ?? ''])) {
    $erro = $errosEntra[$_GET['entra']];
}
$entraAtivo = !empty(configEntra()['entra']);
$entraBotao = configEntra()['botao'];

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
            $pdo->prepare('UPDATE usuarios SET ultimo_login = CURRENT_TIMESTAMP WHERE id = ?')->execute([$conta['id']]);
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
    <?php if ($entraAtivo): ?>
    <!-- 2a opcao: conta Entra (Microsoft). O login acima continua como plano B. -->
    <div class="login-ou"><span>ou</span></div>
    <a class="btn login-entra" href="<?= e($entraBotao) ?>">
        <svg viewBox="0 0 21 21" width="16" height="16" aria-hidden="true">
            <rect x="1" y="1" width="9" height="9" fill="#f25022"/><rect x="11" y="1" width="9" height="9" fill="#7fba00"/>
            <rect x="1" y="11" width="9" height="9" fill="#00a4ef"/><rect x="11" y="11" width="9" height="9" fill="#ffb900"/>
        </svg>
        Entrar com conta Microsoft
    </a>
    <?php endif; ?>
    <a href="/" class="voltar">← voltar ao site</a>
</form>
</body>
</html>
