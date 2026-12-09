<?php
// =====================================================================
// funcoes.php = coisas usadas por TODAS as paginas (painel, contas e cartao)
// Assim nao repete o mesmo codigo em index.php (painel), contas.php e cartao.php.
// =====================================================================

// ---------------------------------------------------------------------
// QUAL MES MOSTRAR
// O mes vem na URL assim: ?mes=2026-12
// Se nao vier nada (ou vier errado), usa o mes atual.
// ---------------------------------------------------------------------
$mes = $_GET['mes'] ?? date('Y-m');
// Confere o formato AAAA-MM (4 numeros, traco, mes de 01 a 12)
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes)) {
    $mes = date('Y-m');
}
// Primeiro dia do mes e primeiro dia do mes seguinte (para o filtro no banco)
$inicio  = $mes . '-01';
$proximo = date('Y-m-d', strtotime($inicio . ' +1 month'));
// Mes anterior e mes seguinte (para os links "<" e ">")
$mes_anterior = date('Y-m', strtotime($inicio . ' -1 month'));
$mes_seguinte = date('Y-m', strtotime($inicio . ' +1 month'));

// Nome do mes por extenso para o titulo: 2026-12 -> Dezembro 2026
$nomes_meses = ['Janeiro', 'Fevereiro', 'Marco', 'Abril', 'Maio', 'Junho',
                'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
$mes_nome = $nomes_meses[(int) substr($mes, 5, 2) - 1] . ' ' . substr($mes, 0, 4);

// Formata dinheiro no padrao brasileiro: 1234.5 -> R$ 1.234,50
function reais($numero) {
    return 'R$ ' . number_format((float) $numero, 2, ',', '.');
}

// Atalho para escrever texto no HTML com seguranca (evita XSS)
function e($texto) {
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

// Le um valor digitado: aceita "1.234,56" ou "1234.56" ou "45,9"
function ler_valor($texto) {
    $texto = trim((string) $texto);
    if (strpos($texto, ',') !== false) {
        // Formato brasileiro: tira o ponto de milhar e troca virgula por ponto
        $texto = str_replace(['.', ','], ['', '.'], $texto);
    }
    return (float) $texto;
}

// ---------------------------------------------------------------------
// ORDEM MANUAL (setinhas sobe / desce)
// $ids = lista de ids NA ORDEM QUE ESTA NA TELA (ex.: [7, 3, 9]).
// Troca o $id de lugar com o vizinho de cima ou de baixo e grava a
// posicao de cada um na coluna "ordem" (1, 2, 3...).
// $tabela vem sempre escrita no nosso codigo, nunca do formulario.
// ---------------------------------------------------------------------
function mover_item($pdo, $tabela, array $ids, $id, $direcao) {
    $pos = array_search($id, $ids);                     // posicao atual
    if ($pos === false) { return; }
    $vizinho = $direcao === 'subir' ? $pos - 1 : $pos + 1;
    if (!isset($ids[$vizinho])) { return; }             // ja e o primeiro / ultimo
    // Troca os dois de lugar na lista
    [$ids[$pos], $ids[$vizinho]] = [$ids[$vizinho], $ids[$pos]];
    // Grava a nova posicao de todos (1, 2, 3...)
    $sql = $pdo->prepare("UPDATE $tabela SET ordem = ? WHERE id = ?");
    foreach ($ids as $posicao => $cada_id) {
        $sql->execute([$posicao + 1, $cada_id]);
    }
}

// Classe CSS de cada pessoa (cor): "Juan/Vivian" -> "pessoa-juan-vivian"
function classe_pessoa($nome) {
    return 'pessoa-' . strtolower(str_replace([' ', '/'], '-', $nome));
}

// Endereco do css/js com a "versao" (data do arquivo): estilo.css?v=1733370000
// O Nginx manda o navegador guardar css/js por 30 dias. Quando o arquivo
// muda no deploy, a data muda, o endereco muda e o navegador baixa o novo.
function versao($arquivo) {
    return $arquivo . '?v=' . filemtime(__DIR__ . '/' . $arquivo);
}

// ---------------------------------------------------------------------
// PESSOAS DO CARTAO (cada usuario tem as suas, ate 3, nomes editaveis)
// Devolve [1 => 'Juan', 2 => 'Vivian', 3 => 'Tia Paula'] (so as vagas usadas).
// Conta nova sem nenhuma: cria a vaga 1 com o nome do proprio usuario.
// ---------------------------------------------------------------------
function pessoas_do_usuario($pdo, $uid) {
    $sql = $pdo->prepare('SELECT vaga, nome FROM pessoas_cartao WHERE usuario_id = ? ORDER BY vaga');
    $sql->execute([$uid]);
    $pessoas = [];
    foreach ($sql->fetchAll() as $p) {
        $pessoas[(int) $p['vaga']] = $p['nome'];
    }
    if (!isset($pessoas[1])) {
        $nome = ucfirst($_SESSION['logado'] ?? 'Eu');
        $pdo->prepare('INSERT INTO pessoas_cartao (usuario_id, vaga, nome) VALUES (?, 1, ?)')->execute([$uid, $nome]);
        $pessoas[1] = $nome;
        ksort($pessoas);
    }
    return $pessoas;
}

// Nome para mostrar de um codigo de pessoa: '2' -> 'Vivian', '1/2' -> 'Juan/Vivian'
function nome_pessoa($codigo, array $pessoas) {
    $nomes = [];
    foreach (explode('/', (string) $codigo) as $vaga) {
        $nomes[] = $pessoas[(int) $vaga] ?? '?';
    }
    return implode('/', $nomes);
}
