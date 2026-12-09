<?php
// sair.php = botao Sair: rasga o cracha (sessao) e volta para o login
require __DIR__ . '/sessao.php';
$_SESSION = [];
setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
session_destroy();
header('Location: login.php');
exit;
