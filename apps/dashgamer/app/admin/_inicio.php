<?php
/* Carregado no topo de toda página do admin (exceto login). */
require_once __DIR__ . '/../lib/conexao.php';
require_once __DIR__ . '/../lib/cartas.php';
require_once __DIR__ . '/../lib/auth.php';

header('X-Frame-Options: DENY');
header('Cache-Control: no-store');

$usuario = exigirLogin();
$pdo     = conectar();

function aviso(string $tipo, string $texto): void
{
    $_SESSION['flash'] = [$tipo, $texto];
}

function voltar(string $para): never
{
    header('Location: ' . $para);
    exit;
}
