<?php
require_once __DIR__ . '/../lib/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    encerrarSessao();
}
// No App Service com Easy Auth, sai tambem da sessao do Entra (/.auth/logout);
// senao o botao Microsoft entraria de novo sem pedir nada
if (configEntra()['modo'] === 'easyauth') {
    header('Location: /.auth/logout?post_logout_redirect_uri=/admin/login.php');
    exit;
}
header('Location: /admin/login.php');
