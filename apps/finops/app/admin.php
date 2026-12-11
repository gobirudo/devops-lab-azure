<?php
// =====================================================================
// admin.php = SO A LOGICA do painel de administracao (so para admin)
// - Criar usuario (usuario, senha, tipo, conta Entra)
// - Trocar senha / tipo
// - Ligar/desligar a conta Entra (e-mail Microsoft) de um usuario
// - Apagar usuario E os dados dele (o juan, id 1, nao pode ser apagado)
// Cada usuario novo comeca ZERADO: os dados sao separados por usuario_id.
// O HTML fica em admin_pagina.php.
// =====================================================================
require __DIR__ . '/sessao.php';
require __DIR__ . '/conexao.php';
require __DIR__ . '/funcoes.php';

// Porteiro extra: quem nao e admin volta para o painel
if (!$eh_admin) {
    header('Location: index.php');
    exit;
}

$aviso = $_GET['ok'] ?? '';      // mensagem verde depois de salvar

// Conta Entra digitada no Admin: vazio = null (sem Entra), invalido = false
function email_entra_limpo($texto) {
    $email = strtolower(trim((string) $texto));
    if ($email === '') {
        return null;
    }
    return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : false;
}

// Outra pessoa (id diferente) ja usa essa conta Entra?
function email_entra_em_uso($pdo, $email, $id) {
    $sql = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE email_entra = ? AND id <> ?');
    $sql->execute([$email, $id]);
    return $sql->fetchColumn() > 0;
}
$erro  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    // ---------- CRIAR USUARIO ----------
    if ($acao === 'criar') {
        $nome  = strtolower(trim($_POST['usuario'] ?? ''));
        $senha = $_POST['senha'] ?? '';
        $tipo  = ($_POST['tipo'] ?? '') === 'admin' ? 'admin' : 'usuario';
        $email = email_entra_limpo($_POST['email_entra'] ?? '');

        // Nome: so letras minusculas, numeros, ponto, traco (3 a 40)
        // Senha pode ficar VAZIA se tiver conta Entra (entra so pela Microsoft)
        if (!preg_match('/^[a-z0-9._-]{3,40}$/', $nome)) {
            $erro = 'Usuario: 3 a 40 letras/numeros, sem espaco';
        } elseif ($email === false) {
            $erro = 'Conta Entra: e-mail invalido';
        } elseif ($senha === '' && $email === null) {
            $erro = 'Informe uma senha ou uma conta Entra';
        } elseif ($senha !== '' && strlen($senha) < 6) {
            $erro = 'Senha: minimo 6 caracteres';
        } elseif ($email !== null && email_entra_em_uso($pdo, $email, 0)) {
            $erro = 'Essa conta Entra ja esta ligada a outro usuario';
        } else {
            $sql = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE usuario = ?');
            $sql->execute([$nome]);
            if ($sql->fetchColumn() > 0) {
                $erro = 'Ja existe um usuario com esse nome';
            } else {
                // password_hash = guarda so o "embaralhado" da senha, nunca a senha
                // Sem senha = hash vazio = login por senha fica fechado para ele
                $hash = $senha === '' ? '' : password_hash($senha, PASSWORD_DEFAULT);
                $sql = $pdo->prepare('INSERT INTO usuarios (usuario, senha_hash, tipo, email_entra) VALUES (?, ?, ?, ?)');
                $sql->execute([$nome, $hash, $tipo, $email]);
                header('Location: admin.php?ok=' . urlencode("Usuario $nome criado"));
                exit;
            }
        }
    }

    // ---------- CONTA ENTRA (ligar, trocar ou desligar) ----------
    // Campo vazio = desliga (o usuario volta a entrar so com senha)
    if ($acao === 'entra') {
        $id    = (int) ($_POST['id'] ?? 0);
        $email = email_entra_limpo($_POST['email_entra'] ?? '');
        if ($email === false) {
            $erro = 'Conta Entra: e-mail invalido';
        } elseif ($email !== null && email_entra_em_uso($pdo, $email, $id)) {
            $erro = 'Essa conta Entra ja esta ligada a outro usuario';
        } else {
            $sql = $pdo->prepare('UPDATE usuarios SET email_entra = ? WHERE id = ?');
            $sql->execute([$email, $id]);
            header('Location: admin.php?ok=' . urlencode($email === null ? 'Conta Entra desligada' : 'Conta Entra ligada'));
            exit;
        }
    }

    // ---------- TROCAR SENHA ----------
    if ($acao === 'senha') {
        $id    = (int) ($_POST['id'] ?? 0);
        $senha = $_POST['senha'] ?? '';
        if (strlen($senha) < 6) {
            $erro = 'Senha: minimo 6 caracteres';
        } else {
            $sql = $pdo->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?');
            $sql->execute([password_hash($senha, PASSWORD_DEFAULT), $id]);
            header('Location: admin.php?ok=' . urlencode('Senha trocada'));
            exit;
        }
    }

    // ---------- TROCAR TIPO (admin <-> usuario) ----------
    // O juan (id 1) e voce mesmo continuam admin: ninguem fica trancado fora
    if ($acao === 'tipo') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id !== 1 && $id !== $uid) {
            $sql = $pdo->prepare("UPDATE usuarios SET tipo = IF(tipo = 'admin', 'usuario', 'admin') WHERE id = ?");
            $sql->execute([$id]);
        }
        header('Location: admin.php');
        exit;
    }

    // ---------- APAGAR USUARIO + DADOS DELE ----------
    if ($acao === 'apagar') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id !== 1 && $id !== $uid) {
            // Transacao = apaga tudo junto ou nada (se der erro no meio, desfaz)
            $pdo->beginTransaction();
            foreach (['lancamentos', 'itens_cartao', 'cartao_pago', 'pessoas_cartao'] as $tabela) {
                $pdo->prepare("DELETE FROM $tabela WHERE usuario_id = ?")->execute([$id]);
            }
            $pdo->prepare('DELETE FROM usuarios WHERE id = ?')->execute([$id]);
            $pdo->commit();
            header('Location: admin.php?ok=' . urlencode('Usuario apagado'));
            exit;
        }
        header('Location: admin.php');
        exit;
    }
}

// ---------- LISTA DE USUARIOS (com quantos lancamentos cada um tem) ----------
$usuarios = $pdo->query(
    'SELECT u.id, u.usuario, u.tipo, u.tema, u.criado_em, u.email_entra,
            (SELECT COUNT(*) FROM lancamentos  l WHERE l.usuario_id = u.id) AS contas,
            (SELECT COUNT(*) FROM itens_cartao i WHERE i.usuario_id = u.id) AS cartao
       FROM usuarios u
      ORDER BY u.id'
)->fetchAll();

require __DIR__ . '/admin_pagina.php';
