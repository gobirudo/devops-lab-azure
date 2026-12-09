<?php
// =====================================================================
// tema.php = GRAVA o tema escolhido no usuario (tabela usuarios)
// O tema.js chama este arquivo (fetch POST) quando a pessoa troca o tema.
// Assim o tema vai junto para qualquer computador/celular que ela entrar.
// =====================================================================
require __DIR__ . '/sessao.php';
require __DIR__ . '/conexao.php';

// Lista de temas que existem (igual a do tema.js). Outro nome = ignora.
$temas_validos = ['banco', 'grafite', 'verde', 'vinho', 'claro', 'rose',
                  'flores', 'gatinho', 'musica', 'tech', 'techlight', 'estrelas', 'coracoes'];

$tema = $_POST['tema'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $uid && in_array($tema, $temas_validos, true)) {
    $sql = $pdo->prepare('UPDATE usuarios SET tema = ? WHERE id = ?');
    $sql->execute([$tema, $uid]);
    $_SESSION['tema'] = $tema;      // proximas paginas ja abrem com ele
    http_response_code(204);        // 204 = deu certo, sem resposta
} else {
    http_response_code(400);        // 400 = pedido invalido
}
