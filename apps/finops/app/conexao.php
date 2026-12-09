<?php
// Liga o site ao banco. Os dados (host, usuario, senha) ficam FORA do codigo,
// em /etc/gobirudo-finops/db.php, criado pelo Ansible a partir do cofre.
$cfg = require '/etc/gobirudo-finops/db.php';

// PDO = o "cabo" do PHP para falar com o MariaDB
$pdo = new PDO(
    "mysql:host={$cfg['host']};dbname={$cfg['banco']};charset=utf8mb4",
    $cfg['usuario'],
    $cfg['senha'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION] // se der erro, mostra o erro
);
