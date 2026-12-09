<?php
// =====================================================================
// index.php = PAINEL (pagina inicial) - SO A LOGICA
// Resumo do mes num lugar so: gastos, salario, economia, falta pagar,
// fatura do cartao (Juan / Vivian / Tia Paula) e a linha do tempo
// (gasto x economia dos ultimos 12 meses).
// Aqui so LE o banco, nao grava nada. O HTML fica em painel_pagina.php.
//
// Como as contas sao feitas:
//   Gasto do mes = saidas (menos "Guardar" e "Investimento") + parte do Juan no cartao
//   Investido    = saidas na categoria "Investimento"
//   Economia     = salario - gasto  (= guardado + investido + sobra)
// =====================================================================

// Porteiro: sem login, vai para login.php (sessao.php)
require __DIR__ . '/sessao.php';

require __DIR__ . '/conexao.php';
require __DIR__ . '/funcoes.php';   // $mes, $mes_nome, reais(), e()...
$pessoas = pessoas_do_usuario($pdo, $uid);   // nomes das pessoas do cartao (vaga 1, 2, 3)

// ---------------------------------------------------------------------
// BLOCO 1: NUMEROS DE UM MES (funcao, porque a linha do tempo usa 12 meses)
// Devolve: salario, gasto (sem Guardar/Investimento, com cartao), guardado, investido, economia, falta pagar
// ---------------------------------------------------------------------
function numeros_do_mes($pdo, $mes) {
    global $uid;                                   // usuario logado (sessao.php)
    $inicio  = $mes . '-01';
    $proximo = date('Y-m-d', strtotime($inicio . ' +1 month'));

    // Soma das entradas, das saidas e do "Guardar" num SELECT so.
    // SUM(CASE ...) = soma so as linhas que batem com a condicao.
    $sql = $pdo->prepare(
        "SELECT
           COALESCE(SUM(CASE WHEN l.tipo = 'entrada' THEN l.valor END), 0) AS salario,
           COALESCE(SUM(CASE WHEN l.tipo = 'saida' AND c.nome NOT IN ('Guardar', 'Investimento') THEN l.valor END), 0) AS saidas,
           COALESCE(SUM(CASE WHEN l.tipo = 'saida' AND c.nome = 'Guardar' THEN l.valor END), 0) AS guardado,
           COALESCE(SUM(CASE WHEN l.tipo = 'saida' AND c.nome = 'Investimento' THEN l.valor END), 0) AS investido,
           COALESCE(SUM(CASE WHEN l.tipo = 'saida' AND l.pago = 0 THEN l.valor END), 0) AS falta_pagar
         FROM lancamentos l
         JOIN categorias c ON c.id = l.categoria_id
        WHERE l.data >= ? AND l.data < ? AND l.usuario_id = ?"
    );
    $sql->execute([$inicio, $proximo, $uid]);
    $n = $sql->fetch();

    // Parte do Juan na fatura deste mes (mesma conta da linha automatica)
    $sql = $pdo->prepare('SELECT COALESCE(SUM(valor_juan), 0) FROM itens_cartao WHERE mes = ? AND usuario_id = ?');
    $sql->execute([$mes, $uid]);
    $cartao_juan = (float) $sql->fetchColumn();

    // Cartao pendente neste mes tambem entra no "falta pagar" (igual Contas)
    $sql = $pdo->prepare('SELECT pago FROM cartao_pago WHERE mes = ? AND usuario_id = ?');
    $sql->execute([$mes, $uid]);
    $falta = (float) $n['falta_pagar'] + ($sql->fetchColumn() ? 0 : $cartao_juan);

    $gasto = (float) $n['saidas'] + $cartao_juan;
    return [
        'salario'     => (float) $n['salario'],
        'gasto'       => $gasto,
        'guardado'    => (float) $n['guardado'],
        'investido'   => (float) $n['investido'],
        'economia'    => (float) $n['salario'] - $gasto,
        'falta_pagar' => $falta,
        'contas'      => (float) $n['saidas'],     // gasto sem o cartao
        'cartao'      => $cartao_juan,             // parte do Juan no cartao
    ];
}

// Numeros do mes aberto na tela
$atual = numeros_do_mes($pdo, $mes);

// Total JUNTADO desde o comeco ate o fim do mes aberto (acumulado):
// Guardar + Investimento (para ele os dois sao dinheiro guardado).
// E daqui que a projecao parte.
$sql = $pdo->prepare(
    "SELECT COALESCE(SUM(l.valor), 0)
       FROM lancamentos l
       JOIN categorias c ON c.id = l.categoria_id
      WHERE l.tipo = 'saida' AND c.nome IN ('Guardar', 'Investimento') AND l.data < ? AND l.usuario_id = ?"
);
$sql->execute([$proximo, $uid]);
$investido_total = (float) $sql->fetchColumn();

// ---------------------------------------------------------------------
// BLOCO 2: FATURA DO CARTAO DO MES
// Total da fatura e a coluna de cada pessoa. Tia Paula = quanto cobrar.
// ---------------------------------------------------------------------
$sql = $pdo->prepare(
    'SELECT COALESCE(SUM(valor), 0)        AS total,
            COALESCE(SUM(valor_juan), 0)   AS juan,
            COALESCE(SUM(valor_vivian), 0) AS vivian,
            COALESCE(SUM(valor_tia), 0)    AS tia,
            COUNT(*)                       AS itens,
            COALESCE(SUM(conferido), 0)    AS conferidos
       FROM itens_cartao WHERE mes = ? AND usuario_id = ?'
);
$sql->execute([$mes, $uid]);
$fatura = $sql->fetch();

// ---------------------------------------------------------------------
// BLOCO 2b: TOP 5 GASTOS EXTRAS (para se policiar: iFood, besteira...)
// So o grupo "Gastos extras" da fatura. Fixos, mensalidade e saude nao entram.
// LIMIT 5 = so os 5 maiores. Tambem soma o grupo e quanto foi de cada um.
// ---------------------------------------------------------------------
$sql = $pdo->prepare(
    "SELECT descricao, pessoa, parcela, valor
       FROM itens_cartao
      WHERE mes = ? AND grupo = 'Gastos extras' AND usuario_id = ?
      ORDER BY valor DESC
      LIMIT 5"
);
$sql->execute([$mes, $uid]);
$top_extras = $sql->fetchAll();

$sql = $pdo->prepare(
    "SELECT COALESCE(SUM(valor), 0)        AS total,
            COALESCE(SUM(valor_juan), 0)   AS juan,
            COALESCE(SUM(valor_vivian), 0) AS vivian,
            COUNT(*)                       AS itens
       FROM itens_cartao
      WHERE mes = ? AND grupo = 'Gastos extras' AND usuario_id = ?"
);
$sql->execute([$mes, $uid]);
$extras = $sql->fetch();

// ---------------------------------------------------------------------
// BLOCO 3: GASTOS POR CATEGORIA (barras do mes)
// Saidas por categoria (menos Guardar e Investimento) + a parte do Juan no cartao.
// ---------------------------------------------------------------------
$sql = $pdo->prepare(
    "SELECT c.nome, SUM(l.valor) AS total
       FROM lancamentos l
       JOIN categorias c ON c.id = l.categoria_id
      WHERE l.tipo = 'saida' AND c.nome NOT IN ('Guardar', 'Investimento') AND l.data >= ? AND l.data < ? AND l.usuario_id = ?
      GROUP BY c.nome"
);
$sql->execute([$inicio, $proximo, $uid]);
$por_categoria = [];
foreach ($sql->fetchAll() as $linha) {
    $por_categoria[$linha['nome']] = (float) $linha['total'];
}
// Cartao entra como categoria (soma com algum "Cartao" antigo lancado a mao)
$por_categoria['Cartao'] = ($por_categoria['Cartao'] ?? 0) + (float) $fatura['juan'];
$por_categoria = array_filter($por_categoria);   // tira as zeradas
arsort($por_categoria);                          // maior primeiro
$maior_categoria = $por_categoria ? max($por_categoria) : 0;

// ---------------------------------------------------------------------
// BLOCO 4: LINHA DO TEMPO (12 meses ate HOJE, nao depende do mes do topo;
// o botao 6m | 12m do quadro so recorta no painel.js)
// Vira JSON para o painel.js desenhar o grafico.
// ---------------------------------------------------------------------
$linha_tempo  = [];
$linha_cartao = [];                 // visao "Cartao": fatura do mes, por pessoa
$ultimos = [];                      // numeros completos de cada mes (para a projecao)
$sql_fatura = $pdo->prepare(
    'SELECT COALESCE(SUM(valor), 0), COALESCE(SUM(valor_juan), 0),
            COALESCE(SUM(valor_vivian), 0), COALESCE(SUM(valor_tia), 0)
       FROM itens_cartao WHERE mes = ? AND usuario_id = ?'
);
$mes_hoje = date('Y-m');
for ($k = 11; $k >= 0; $k--) {
    $m = date('Y-m', strtotime($mes_hoje . "-01 -$k month"));
    $rotulo = substr($nomes_meses[(int) substr($m, 5, 2) - 1], 0, 3) . '/' . substr($m, 2, 2);
    $n = numeros_do_mes($pdo, $m);
    $ultimos[] = $n;
    $linha_tempo[] = [
        'mes'      => $rotulo,
        'gasto'    => round($n['gasto'], 2),
        'economia' => round($n['economia'], 2),
        'investido'=> round($n['investido'], 2),
    ];
    $sql_fatura->execute([$m, $uid]);
    [$f_total, $f_juan, $f_vivian, $f_tia] = $sql_fatura->fetch(PDO::FETCH_NUM);
    $linha_cartao[] = [
        'mes'    => $rotulo,
        'fatura' => round((float) $f_total, 2),
        'juan'   => round((float) $f_juan, 2),
        'vivian' => round((float) $f_vivian, 2),
        'tia'    => round((float) $f_tia, 2),
    ];
}

// ---------------------------------------------------------------------
// BLOCO 4b: PROJECAO AUTOMATICA
// Media dos ultimos 3 meses que tem salario lancado:
//   salario - contas - cartao = sobra media (o quanto da para investir)
// Aporte sugerido = 80% da sobra media (fica 20% de folga), de 50 em 50.
// ---------------------------------------------------------------------
$com_salario = array_values(array_filter($ultimos, function ($n) { return $n['salario'] > 0; }));
$base_media  = array_slice($com_salario, -3);          // ate 3 meses mais recentes
$meses_media = count($base_media);
$media = ['salario' => 0, 'contas' => 0, 'cartao' => 0];
foreach ($base_media as $n) {
    $media['salario'] += $n['salario'] / $meses_media;
    $media['contas']  += $n['contas']  / $meses_media;
    $media['cartao']  += $n['cartao']  / $meses_media;
}
$media['sobra'] = $media['salario'] - $media['contas'] - $media['cartao'];
$aporte_sugerido = max(0, floor($media['sobra'] * 0.8 / 50) * 50);

// ---------------------------------------------------------------------
// BLOCO 4c: HISTORICO PARA OS CENARIOS (cenarios.js)
// Quanto sobrou DE VERDADE em cada mes com salario lancado:
//   salario - gasto = guardado + investido + o que sobrou na conta
// O cenarios.js usa: pior (media dos 3 piores), media, melhor (3 melhores),
// meio termo (alterna mes ruim e mes bom) e ritmo atual (ultimos 3 meses).
// ---------------------------------------------------------------------
$historico = [];
foreach ($ultimos as $k => $n) {
    if ($n['salario'] > 0) {
        $historico[] = ['mes' => $linha_tempo[$k]['mes'], 'valor' => round($n['economia'], 2)];
    }
}

// ---------------------------------------------------------------------
// BLOCO 5: MOSTRAR A PAGINA
// ---------------------------------------------------------------------
require __DIR__ . '/painel_pagina.php';
