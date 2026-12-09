<?php
function conectar(): PDO
{
    $cfg = require '/etc/gobirudo-games/db.php';
    $dsn = "mysql:host={$cfg['host']};dbname={$cfg['banco']};charset=utf8mb4";

    return new PDO($dsn, $cfg['usuario'], $cfg['senha'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}
