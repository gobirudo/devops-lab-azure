<?php
// =====================================================================
// entra.php = LOGIN PELA CONTA ENTRA (botao "Entrar com conta Microsoft")
//
// Caminho: botao -> /entra -> Nginx (SRV-EDGE) pede o login da Microsoft
// (oauth2-proxy) -> volta aqui com o cabecalho X-Entra-Email, que o
// PROPRIO Nginx escreve com o e-mail que a Microsoft confirmou.
//
// Seguranca:
// - O Nginx apaga esse cabecalho em todas as outras rotas, entao quem
//   tentar mandar "X-Entra-Email: juan@..." de fora nao consegue.
// - Aqui tambem conferimos se o pedido veio do IP do SRV-EDGE (edge_ip):
//   ninguem fala direto com o Apache sem passar pelo Nginx.
// - So entra quem o admin ligou (coluna email_entra). Ninguem e criado
//   automaticamente.
// O HTML e o mesmo da tela de login (login_pagina.php).
// =====================================================================
require __DIR__ . '/sessao.php';
require __DIR__ . '/funcoes.php';   // e() e versao()
require __DIR__ . '/conexao.php';   // $pdo

$cfg_login   = require '/etc/gobirudo-finops/login.php';
$entra_ativo = !empty($cfg_login['entra']);

$erro    = '';
$entrou  = false;
$usuario = '';

// E-mail que o Nginx escreveu (minusculo para comparar)
$email = strtolower(trim((string) ($_SERVER['HTTP_X_ENTRA_EMAIL'] ?? '')));
$ip    = $_SERVER['REMOTE_ADDR'] ?? '';
$veio_do_edge = !empty($cfg_login['edge_ip']) && hash_equals((string) $cfg_login['edge_ip'], $ip);

if (!$entra_ativo || !$veio_do_edge || $email === '') {
    // Log no Apache (financas_error.log) para o troubleshooting
    error_log("finops entra: recusado (ativo=" . (int) $entra_ativo . " ip=$ip email=" . ($email === '' ? 'vazio' : 'ok') . ")");
    $erro = 'Login Entra indisponivel. Use usuario e senha.';
} else {
    $sql = $pdo->prepare('SELECT id, usuario, tipo, tema FROM usuarios WHERE email_entra = ?');
    $sql->execute([$email]);
    $pessoa = $sql->fetch();

    if ($pessoa) {
        // Mesma sessao do login normal (o resto do site nao muda nada)
        session_regenerate_id(true);
        $_SESSION['logado'] = $pessoa['usuario'];
        $_SESSION['uid']    = (int) $pessoa['id'];
        $_SESSION['tipo']   = $pessoa['tipo'];
        $_SESSION['tema']   = $pessoa['tema'];
        $tema_usuario       = $pessoa['tema'];
        $usuario            = $pessoa['usuario'];
        $entrou             = true;          // cadeado abre e o JS vai pro painel
    } else {
        error_log("finops entra: conta $email sem usuario ligado");
        $erro = 'A conta ' . $email . ' nao esta ligada a nenhum usuario. Peca ao admin.';
    }
}

require __DIR__ . '/login_pagina.php';
