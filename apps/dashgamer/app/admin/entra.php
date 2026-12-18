<?php
/*
 * Login do admin pela CONTA ENTRA (botao "Entrar com conta Microsoft").
 *
 * Caminho nas VMs: botao -> /admin/entra -> Nginx (SRV-EDGE) pede o login
 * da Microsoft (oauth2-proxy) -> volta aqui com o cabecalho X-Entra-Email,
 * que o PROPRIO Nginx escreve com o e-mail que a Microsoft confirmou.
 * Caminho no App Service (ENTRA_MODO=easyauth): botao -> /.auth/login/aad
 * (Easy Auth) -> volta em /admin/entra.php com X-MS-CLIENT-PRINCIPAL-NAME.
 * A regra de quem confia em qual cabecalho fica em emailEntraConfirmado().
 *
 * Seguranca:
 * - O Nginx apaga esse cabecalho em todas as outras rotas (nao da para
 *   mandar um "X-Entra-Email" falso de fora).
 * - Aqui conferimos tambem se o pedido veio do IP do SRV-EDGE.
 * - So entra quem foi ligado em Admin > Usuarios (coluna email_entra).
 *   Ninguem e criado automaticamente.
 */
require_once __DIR__ . '/../lib/conexao.php';
require_once __DIR__ . '/../lib/cartas.php';
require_once __DIR__ . '/../lib/auth.php';

header('Cache-Control: no-store');

$cfg   = configEntra();
$email = emailEntraConfirmado($cfg);

if ($email === '') {
    // Log (Apache nas VMs, Log stream no App Service) para o troubleshooting
    error_log('dashgamer entra: recusado (ativo=' . (int) !empty($cfg['entra']) . ' modo=' . $cfg['modo'] . ' ip=' . ($_SERVER['REMOTE_ADDR'] ?? '') . ')');
    header('Location: /admin/login.php?entra=indisponivel');
    exit;
}

$pdo  = conectar();
$stmt = $pdo->prepare('SELECT id, usuario FROM usuarios WHERE email_entra = ?');
$stmt->execute([$email]);
$conta = $stmt->fetch();

if (!$conta) {
    error_log("dashgamer entra: conta $email sem usuario ligado");
    header('Location: /admin/login.php?entra=sem-conta');
    exit;
}

// Mesma sessao do login normal: o resto do admin nao muda nada
$pdo->prepare('UPDATE usuarios SET ultimo_login = CURRENT_TIMESTAMP WHERE id = ?')->execute([$conta['id']]);
entrar($conta['usuario']);

// Nao usa "Location" aqui de proposito: chegamos vindo da Microsoft (outro
// site) e o cookie do admin e SameSite=Strict, entao o navegador nao mandaria
// o cookie num redirect direto. Uma pagina nossa que abre /admin/ conta como
// navegacao do proprio site e o cookie vai junto.
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="robots" content="noindex">
    <meta http-equiv="refresh" content="0;url=/admin/">
    <title>Entrando…</title>
</head>
<body><p><a href="/admin/">Entrando no painel…</a></p></body>
</html>
