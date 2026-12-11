<?php
// =====================================================================
// sessao.php = PORTEIRO de todas as paginas
// Cada pagina (painel, contas, cartao) chama este arquivo na 1a linha.
// Se a pessoa nao fez login, vai para login.php.
//
// Sessao = o "crachá" que o PHP entrega depois do login certo. Fica num
// cookie no navegador; o servidor guarda quem e o dono do cracha.
// =====================================================================

// Onde o servidor guarda as sessoes (pasta criada pelo Ansible). Pasta
// propria = o limpador automatico do Ubuntu nao apaga o login a cada 24 min.
$pasta_sessoes = '/var/lib/gobirudo-finops/sessoes';
if (is_dir($pasta_sessoes)) {
    session_save_path($pasta_sessoes);
}

// Login dura 30 dias (depois pede a senha de novo)
$dias = 30;
ini_set('session.gc_maxlifetime', (string) ($dias * 86400));
session_set_cookie_params([
    'lifetime' => $dias * 86400,
    'path'     => '/',
    'secure'   => true,      // cookie so viaja por HTTPS
    'httponly' => true,      // JavaScript nao consegue ler o cookie
    'samesite' => 'Lax',     // outro site nao consegue usar o cookie
]);
session_name('finops');
session_start();

// Pagina de login, login Entra e sair nao precisam estar logado
$pagina = basename($_SERVER['SCRIPT_NAME']);
if (empty($_SESSION['logado']) && !in_array($pagina, ['login.php', 'entra.php', 'sair.php'], true)) {
    header('Location: login.php');
    exit;
}

// Cracha antigo (de antes dos varios usuarios) nao tem o numero do dono:
// pede login de novo para saber de quem sao os dados.
if (!empty($_SESSION['logado']) && empty($_SESSION['uid']) && !in_array($pagina, ['login.php', 'entra.php', 'sair.php'], true)) {
    $_SESSION = [];
    header('Location: login.php');
    exit;
}

// Quem esta usando: TODAS as consultas filtram por $uid (cada um ve so o seu)
$uid          = (int) ($_SESSION['uid'] ?? 0);
$tipo_usuario = $_SESSION['tipo'] ?? 'usuario';     // 'admin' ve o botao Admin
$tema_usuario = $_SESSION['tema'] ?? '';            // tema salvo da pessoa
$eh_admin     = $tipo_usuario === 'admin';
