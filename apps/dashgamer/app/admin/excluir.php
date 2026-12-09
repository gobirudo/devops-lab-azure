<?php
require __DIR__ . '/_inicio.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') voltar('/admin/');
validarCsrf();

$id   = (int) ($_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT nome FROM jogos WHERE id = ?');
$stmt->execute([$id]);
$nome = $stmt->fetchColumn();

if ($nome !== false) {
    $pdo->prepare('DELETE FROM jogos WHERE id = ?')->execute([$id]);
    aviso('ok', "“{$nome}” excluído.");
}
voltar('/admin/');
