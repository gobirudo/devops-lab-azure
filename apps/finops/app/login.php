<?php
// =====================================================================
// login.php = SO A LOGICA do login
// Confere usuario e senha com o hash que o Ansible gravou em
// /etc/gobirudo-finops/login.php (a senha vem do cofre, nunca do codigo).
// O HTML fica em login_pagina.php.
// =====================================================================
require __DIR__ . '/sessao.php';
require __DIR__ . '/funcoes.php';   // e() e versao()

// Ja esta logado? Vai direto para o painel
if (!empty($_SESSION['logado']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

require __DIR__ . '/conexao.php';   // $pdo (usuarios ficam no banco)

// Senha do juan que veio do cofre (arquivo fora do site). Vale enquanto
// a senha dele no banco estiver vazia (antes de trocar no Admin).
$cfg_login = require '/etc/gobirudo-finops/login.php';
// Botao "Entrar com conta Microsoft" so aparece onde o Entra esta ligado
$entra_ativo = !empty($cfg_login['entra']);

$erro    = '';
$entrou  = false;          // true = mostra a animacao do cadeado abrindo
$usuario = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $senha   = $_POST['senha'] ?? '';

    // Procura a pessoa na tabela usuarios
    $sql = $pdo->prepare('SELECT id, usuario, senha_hash, tipo, tema FROM usuarios WHERE usuario = ?');
    $sql->execute([$usuario]);
    $pessoa = $sql->fetch();

    // Qual hash vale: o do banco; se vazio e for o juan, o do cofre.
    // password_verify confere a senha contra o hash (nunca guardamos a senha).
    $hash = '';
    if ($pessoa) {
        $hash = $pessoa['senha_hash'];
        if ($hash === '' && hash_equals($cfg_login['usuario'], $pessoa['usuario'])) {
            $hash = $cfg_login['hash'];
        }
    }

    if ($pessoa && $hash !== '' && password_verify($senha, $hash)) {
        session_regenerate_id(true);       // cracha novo a cada login (seguranca)
        $_SESSION['logado'] = $pessoa['usuario'];
        $_SESSION['uid']    = (int) $pessoa['id'];
        $_SESSION['tipo']   = $pessoa['tipo'];
        $_SESSION['tema']   = $pessoa['tema'];
        $tema_usuario       = $pessoa['tema'];   // o cadeado ja abre no tema da pessoa
        $entrou = true;                    // a pagina mostra o cadeado e o JS vai pro painel
    } else {
        sleep(1);                          // atrasa quem tenta adivinhar a senha
        $erro = 'Usuario ou senha incorretos';
    }
}

require __DIR__ . '/login_pagina.php';
