<?php
require __DIR__ . '/lib/conexao.php';
header('Content-Type: application/json');

try {
    $total = conectar()->query('SELECT COUNT(*) FROM jogos')->fetchColumn();
    echo json_encode(['status' => 'ok', 'cartas' => (int) $total, 'php' => PHP_VERSION]);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode(['status' => 'erro', 'detalhe' => 'banco indisponivel']);
}
