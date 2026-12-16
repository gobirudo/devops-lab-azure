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

// ---------------------------------------------------------------------
// ICONE DA CATEGORIA (desenho SVG pequeno ao lado do nome)
// icone_categoria('Saúde') -> <svg ...>coracao com cruz</svg>
// - A chave do mapa e SEM acento e minuscula: 'Saúde', 'SAUDE' e 'saude'
//   caem no mesmo desenho.
// - stroke="currentColor": o desenho pega a cor do texto, e o CSS
//   (.icone-cat) poe a cor do tema. Nada de imagem externa.
// - Categoria nova sem desenho no mapa: usa a "etiqueta" generica.
// ---------------------------------------------------------------------
function icone_categoria($nome) {
    // Desenhos 24x24 (so os "tracos"; o <svg> em volta e igual para todos)
    $mapa = [
        'aluguel'      => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
        'luz'          => '<path d="M13 2L4 14h7l-1 8 9-12h-7l1-8z"/>',
        'estudo'       => '<path d="M2 9l10-5 10 5-10 5-10-5z"/><path d="M6 11.5V16c0 1.5 3 3 6 3s6-1.5 6-3v-4.5"/><path d="M22 9v6"/>',
        'extra'        => '<path d="M12 3l2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3 6.4 20.2l1.1-6.2L3 9.6l6.2-.9L12 3z"/>',
        'guardar'      => '<path d="M19 12a7 5.5 0 1 1-14 0 7 5.5 0 0 1 14 0z"/><path d="M8 17v3M16 17v3"/><path d="M10 8.5h4"/><circle cx="16" cy="11" r=".6"/><path d="M19 11h2"/>',
        'investimento' => '<path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
        'salario'      => '<path d="M3 7h15a3 3 0 0 1 3 3v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7z"/><path d="M3 7l2-3h11"/><circle cx="17" cy="14" r="1"/>',
        'cartao'       => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/>',
        'internet'     => '<path d="M2 9a15 15 0 0 1 20 0"/><path d="M5 12.5a10 10 0 0 1 14 0"/><path d="M8.5 16a5 5 0 0 1 7 0"/><circle cx="12" cy="19.5" r=".8"/>',
        'agua'         => '<path d="M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11z"/>',
        'mercado'      => '<path d="M2 3h3l2.5 12h11l2-8H6"/><circle cx="9" cy="20" r="1.3"/><circle cx="17" cy="20" r="1.3"/>',
        'transporte'   => '<path d="M5 17H3v-5l2-5h14l2 5v5h-2"/><path d="M3 12h18"/><circle cx="7.5" cy="17" r="2"/><circle cx="16.5" cy="17" r="2"/><path d="M9.5 17h5"/>',
        'saude'        => '<path d="M12 20s-8-5-8-11a4.5 4.5 0 0 1 8-2.5A4.5 4.5 0 0 1 20 9c0 6-8 11-8 11z"/><path d="M12 9v5M9.5 11.5h5"/>',
        'assinaturas'  => '<path d="M17 2l4 4-4 4"/><path d="M3 11V9a3 3 0 0 1 3-3h15"/><path d="M7 22l-4-4 4-4"/><path d="M21 13v2a3 3 0 0 1-3 3H3"/>',
    ];
    // Generico (categoria sem desenho): etiqueta de preco com furinho
    $generico = '<path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9-9-9z"/><circle cx="8" cy="8" r="1.3"/>';

    // Tira acento e deixa minusculo: "Saúde" -> "saude", "ÁGUA" -> "agua"
    $chave = strtr(mb_strtolower(trim((string) $nome), 'UTF-8'),
        ['á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'é' => 'e', 'ê' => 'e',
         'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ç' => 'c']);

    return '<svg class="icone-cat" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor"'
         . ' stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
         . ($mapa[$chave] ?? $generico) . '</svg>';
}

// ---------------------------------------------------------------------
// PARCELAS AUTOMATICAS
// Pega um item (pelo id). Se a parcela for tipo "4/10", cria 5/10, 6/10...
// ate 10/10, uma em cada fatura dos meses seguintes (mesmos valores,
// grupo, descricao e pessoa).
// NAO DUPLICA: antes de criar, confere se aquele mes ja tem o mesmo item
// (mesma descricao + pessoa + parcela). Pode rodar quantas vezes quiser.
// ---------------------------------------------------------------------
function gerar_parcelas($pdo, $id) {
    global $uid;                                        // usuario logado (sessao.php)
    $sql = $pdo->prepare('SELECT * FROM itens_cartao WHERE id = ? AND usuario_id = ?');
    $sql->execute([(int) $id, $uid]);
    $item = $sql->fetch();
    // preg_match separa os dois numeros: $p[1] = atual, $p[2] = total
    if (!$item || !preg_match('/^(\d{1,2})\/(\d{1,2})$/', $item['parcela'], $p)) {
        return;
    }
    $atual = (int) $p[1];
    $total = (int) $p[2];

    $existe = $pdo->prepare(
        'SELECT COUNT(*) FROM itens_cartao WHERE mes = ? AND descricao = ? AND pessoa = ? AND parcela = ? AND usuario_id = ?'
    );
    $ordem = $pdo->prepare(
        'SELECT COALESCE(MAX(ordem), 0) + 1 FROM itens_cartao WHERE mes = ? AND grupo = ? AND usuario_id = ?'
    );
    $inserir = $pdo->prepare(
        'INSERT INTO itens_cartao
           (mes, grupo, descricao, pessoa, parcela, valor, valor_juan, valor_vivian, valor_tia, ordem, usuario_id)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    for ($n = $atual + 1; $n <= $total; $n++) {
        // Mes da parcela n: soma (n - atual) meses ao mes do item
        $mes_parcela = date('Y-m', strtotime($item['mes'] . '-01 +' . ($n - $atual) . ' month'));
        $existe->execute([$mes_parcela, $item['descricao'], $item['pessoa'], "$n/$total", $uid]);
        if ($existe->fetchColumn() > 0) {
            continue;                                   // ja tem, pula
        }
        $ordem->execute([$mes_parcela, $item['grupo'], $uid]);
        $inserir->execute([$mes_parcela, $item['grupo'], $item['descricao'], $item['pessoa'], "$n/$total",
                           $item['valor'], $item['valor_juan'], $item['valor_vivian'], $item['valor_tia'],
                           (int) $ordem->fetchColumn(), $uid]);
    }
}

// Divide o valor nas colunas de cada pessoa (vaga 1, 2, 3).
// Devolve: [codigo que vai para o banco, valor vaga 1, valor vaga 2, valor vaga 3]
// "ambos" = metade de cada, numa linha so com o codigo "1/2".
// Conta em centavos para nao perder 1 centavo: 60,01 -> vaga 1 30,01 + vaga 2 30,00
// (o centavo que sobra fica com a vaga 1).
function dividir($pessoa, $valor) {
    if ($pessoa === '2') { return ['2', 0, $valor, 0]; }
    if ($pessoa === '3') { return ['3', 0, 0, $valor]; }
    if ($pessoa === 'ambos') {
        $centavos = (int) round($valor * 100);
        $metade   = intdiv($centavos, 2);
        return ['1/2', ($centavos - $metade) / 100, $metade / 100, 0];
    }
    return ['1', $valor, 0, 0];
}
