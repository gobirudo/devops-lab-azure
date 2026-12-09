<?php
// =====================================================================
// pessoas.php = SO A LOGICA das pessoas do cartao (cada usuario as suas)
// Ate 3 pessoas, cada uma numa "vaga" que usa uma coluna da fatura:
//   vaga 1 = voce (a sua parte entra na pagina Contas). Nao pode remover.
//   vaga 2 = quem divide com voce (libera o "Ambos" e o quadro do PIX)
//   vaga 3 = alguem para cobrar depois
// Renomear muda o nome em TODOS os meses (os itens guardam so o numero).
// O HTML fica em pessoas_pagina.php.
// =====================================================================
require __DIR__ . '/sessao.php';
require __DIR__ . '/conexao.php';
require __DIR__ . '/funcoes.php';

$pessoas = pessoas_do_usuario($pdo, $uid);
$colunas = [1 => 'valor_juan', 2 => 'valor_vivian', 3 => 'valor_tia'];   // vaga -> coluna
$aviso = $_GET['ok'] ?? '';
$erro  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vaga = (int) ($_POST['vaga'] ?? 0);
    $nome = trim($_POST['nome'] ?? '');

    // ---------- SALVAR (renomear uma vaga ou ocupar uma vaga livre) ----------
    if (isset($_POST['salvar']) && $vaga >= 1 && $vaga <= 3) {
        if ($nome === '' || mb_strlen($nome) > 30) {
            $erro = 'Nome: de 1 a 30 letras';
        } else {
            // REPLACE = cria a vaga se nao existe, ou troca o nome se ja existe
            $sql = $pdo->prepare('REPLACE INTO pessoas_cartao (usuario_id, vaga, nome) VALUES (?, ?, ?)');
            $sql->execute([$uid, $vaga, $nome]);
            header('Location: pessoas.php?ok=' . urlencode('Salvo'));
            exit;
        }
    }

    // ---------- REMOVER (so vaga 2 ou 3, e so se nao tiver valor em nenhum mes) ----------
    if (isset($_POST['remover']) && ($vaga === 2 || $vaga === 3)) {
        $coluna = $colunas[$vaga];
        $sql = $pdo->prepare("SELECT COUNT(*) FROM itens_cartao WHERE usuario_id = ? AND $coluna > 0");
        $sql->execute([$uid]);
        $usados = (int) $sql->fetchColumn();
        if ($usados > 0) {
            $erro = ($pessoas[$vaga] ?? 'Essa pessoa') . " tem $usados item(ns) no cartao. Apague ou troque esses itens antes.";
        } else {
            $pdo->prepare('DELETE FROM pessoas_cartao WHERE usuario_id = ? AND vaga = ?')->execute([$uid, $vaga]);
            header('Location: pessoas.php?ok=' . urlencode('Removido'));
            exit;
        }
    }
}

// Primeira vaga livre (para o formulario "Adicionar pessoa")
$vaga_livre = null;
foreach ([2, 3] as $v) {
    if (!isset($pessoas[$v])) { $vaga_livre = $v; break; }
}

// O que cada vaga faz (aparece embaixo do nome)
$papel = [1 => 'Voce: sua parte entra em Contas',
          2 => 'Divide com voce: botao Ambos e PIX',
          3 => 'Para cobrar depois'];

require __DIR__ . '/pessoas_pagina.php';
