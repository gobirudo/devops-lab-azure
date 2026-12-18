<?php
require __DIR__ . '/lib/conexao.php';
header('Content-Type: application/json');

try {
    $pdo   = conectar();
    $total = $pdo->query('SELECT COUNT(*) FROM jogos')->fetchColumn();
    // banco = mysql (VMs) ou sqlsrv (Azure SQL)
    echo json_encode(['status' => 'ok', 'cartas' => (int) $total, 'php' => PHP_VERSION,
                      'banco' => $pdo->getAttribute(PDO::ATTR_DRIVER_NAME)]);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode(['status' => 'erro', 'detalhe' => 'banco indisponivel']);
}
