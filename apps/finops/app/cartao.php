<?php
// =====================================================================
// cartao.php = SO A LOGICA da conferencia da fatura do cartao
// A Vivian le a fatura em voz alta e o Juan vai anotando cada item aqui.
// Igual a planilha: uma linha por item, com uma coluna de valor para
// cada pessoa (ate 3, nomes de cada usuario na tabela pessoas_cartao).
// O HTML fica separado em cartao_pagina.php.
// =====================================================================

// Conexao com o banco ($pdo) e funcoes comuns (mes, reais, e, ler_valor)
// Porteiro: sem login, vai para login.php (sessao.php)
require __DIR__ . '/sessao.php';

require __DIR__ . '/conexao.php';
require __DIR__ . '/funcoes.php';

// Pessoas deste usuario: [1 => 'Juan', 2 => 'Vivian', 3 => 'Tia Paula']
// (vaga 1 = o dono da conta; a parte dela entra na pagina Contas)
$pessoas = pessoas_do_usuario($pdo, $uid);

// Botoes de pessoa do formulario: codigo => nome.
// "ambos" = metade vaga 1, metade vaga 2, gravado numa linha so como "1/2".
$opcoes_pessoa = [];
foreach ($pessoas as $vaga => $nome) {
    $opcoes_pessoa[(string) $vaga] = $nome;
    if ($vaga === 2) {
        $opcoes_pessoa['ambos'] = 'Ambos';      // so existe se tiver a vaga 2
    }
}

// Grupos da fatura, na ordem em que aparecem na tela (as faixas da planilha).
// Vem da tabela grupos_cartao: a ordem muda pelas setinhas na faixa do grupo.
// $grupos_fixos = so os nomes, em ordem | $id_grupo = nome -> id (para as setinhas)
$grupos_fixos = [];
$id_grupo     = [];
foreach ($pdo->query('SELECT id, nome FROM grupos_cartao ORDER BY ordem, id') as $linha) {
    $grupos_fixos[] = $linha['nome'];
    $id_grupo[$linha['nome']] = $linha['id'];
}

// ---------------------------------------------------------------------
// BLOCO 1: "MEMORIA" DO FORMULARIO
// Depois de salvar um item, o grupo e a pessoa continuam escolhidos
// (vem na URL como g= e p=). Assim, enquanto ela le varios itens do
// mesmo grupo, voce so digita descricao e valor.
// ---------------------------------------------------------------------
$grupo_atual  = in_array($_GET['g'] ?? '', $grupos_fixos, true) ? $_GET['g'] : $grupos_fixos[0];
$pessoa_atual = isset($opcoes_pessoa[$_GET['p'] ?? '']) ? $_GET['p'] : '1';

// ---------------------------------------------------------------------
// BLOCO 2: QUANDO O FORMULARIO E ENVIADO (POST)
// Cinco casos: (a) botao conferido  (b) botao X (excluir)
//              (m) setinha do grupo  (g) gerar parcelas que faltam
//              (t) conferir todos do mes  (p) duplicar p/ mes anterior
//              (z) apagar todos do mes
//              (c) salvou uma EDICAO  (d) item novo
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['alternar_conferido'])) {
        // (a) Conferido: se estava 0 vira 1, se estava 1 vira 0
        $sql = $pdo->prepare('UPDATE itens_cartao SET conferido = 1 - conferido WHERE id = ? AND usuario_id = ?');
        $sql->execute([(int) $_POST['alternar_conferido'], $uid]);

    } elseif (isset($_POST['excluir'])) {
        // (b) Apaga SO este item (o navegador pede confirmacao antes).
        //     As outras parcelas, nos outros meses, continuam la.
        $sql = $pdo->prepare('DELETE FROM itens_cartao WHERE id = ? AND usuario_id = ?');
        $sql->execute([(int) $_POST['excluir'], $uid]);

    } elseif (isset($_POST['conferir_todos'])) {
        // (t) Botao "Conferir todos": marca Ok em todos os itens DESTE mes
        $sql = $pdo->prepare('UPDATE itens_cartao SET conferido = 1 WHERE mes = ? AND usuario_id = ?');
        $sql->execute([$mes, $uid]);

    } elseif (isset($_POST['apagar_selecionados'])) {
        // (s) Caixinhas marcadas: apaga so os itens escolhidos, e so deste mes
        $ids = array_map('intval', (array) ($_POST['selecionados'] ?? []));
        if ($ids) {
            $marcas = implode(',', array_fill(0, count($ids), '?'));   // ?,?,?
            $sql = $pdo->prepare("DELETE FROM itens_cartao WHERE id IN ($marcas) AND mes = ? AND usuario_id = ?");
            $sql->execute(array_merge($ids, [$mes, $uid]));
        }

    } elseif (isset($_POST['apagar_mes'])) {
        // (z) Botao "Apagar todos": limpa os itens SO deste mes (a pagina
        //     pergunta uma vez antes). Parcelas dos outros meses ficam.
        $sql = $pdo->prepare('DELETE FROM itens_cartao WHERE mes = ? AND usuario_id = ?');
        $sql->execute([$mes, $uid]);

    } elseif (isset($_POST['duplicar_anterior'])) {
        // (p) DUPLICAR PARA O MES ANTERIOR (preencher faturas passadas).
        //     Parcela volta uma: 2/3 vira 1/3. Item 1/N NAO vai (nao existia
        //     antes). Sem parcela vai igual. Entra sem conferir.
        //     Nao chama gerar_parcelas: nada muda nos meses seguintes.
        //     Pula o que ja existe la (mesma descricao + pessoa + parcela).
        $itens_mes = $pdo->prepare('SELECT * FROM itens_cartao WHERE mes = ? AND usuario_id = ? ORDER BY ordem, id');
        $itens_mes->execute([$mes, $uid]);
        $existe = $pdo->prepare(
            'SELECT COUNT(*) FROM itens_cartao WHERE mes = ? AND descricao = ? AND pessoa = ? AND parcela = ? AND usuario_id = ?'
        );
        $ordem = $pdo->prepare('SELECT COALESCE(MAX(ordem), 0) + 1 FROM itens_cartao WHERE mes = ? AND grupo = ? AND usuario_id = ?');
        $inserir = $pdo->prepare(
            'INSERT INTO itens_cartao
               (mes, grupo, descricao, pessoa, parcela, valor, valor_juan, valor_vivian, valor_tia, ordem, conferido, usuario_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?)'
        );
        foreach ($itens_mes->fetchAll() as $item) {
            $parcela = $item['parcela'];
            if (preg_match('#^(\d+)/(\d+)$#', $parcela, $p)) {
                if ((int) $p[1] <= 1) {
                    continue;                                  // 1/N: comecou neste mes
                }
                $parcela = ((int) $p[1] - 1) . '/' . $p[2];    // 2/3 -> 1/3
            }
            $existe->execute([$mes_anterior, $item['descricao'], $item['pessoa'], $parcela, $uid]);
            if ($existe->fetchColumn() > 0) {
                continue;                                      // ja tem, pula
            }
            $ordem->execute([$mes_anterior, $item['grupo'], $uid]);
            $inserir->execute([$mes_anterior, $item['grupo'], $item['descricao'], $item['pessoa'], $parcela,
                               $item['valor'], $item['valor_juan'], $item['valor_vivian'], $item['valor_tia'],
                               (int) $ordem->fetchColumn(), $uid]);
        }
        // Abre a fatura do mes anterior para conferir
        header('Location: cartao.php?mes=' . $mes_anterior);
        exit;

    } elseif (isset($_POST['gerar_parcelas'])) {
        // (g) Botao "Gerar parcelas que faltam": passa por todos os itens
        //     parcelados deste mes e cria o que falta nos meses seguintes
        $sql = $pdo->prepare("SELECT id FROM itens_cartao WHERE mes = ? AND parcela <> '' AND usuario_id = ?");
        $sql->execute([$mes, $uid]);
        foreach ($sql->fetchAll(PDO::FETCH_COLUMN) as $id_item) {
            gerar_parcelas($pdo, $id_item);
        }

    } elseif (isset($_POST['mover_grupo'])) {
        // (m) Setinha na faixa do grupo: troca a SECAO de lugar com a vizinha.
        //     Vale para todos os meses (a ordem fica na tabela grupos_cartao).
        $ids = array_values($id_grupo);                  // ids na ordem atual da tela
        mover_item($pdo, 'grupos_cartao', $ids, (int) $_POST['mover_grupo'], $_POST['direcao'] ?? '');

    } else {
        // (c) e (d): os campos do formulario sao os mesmos
        $grupo_atual  = in_array($_POST['grupo'] ?? '', $grupos_fixos, true) ? $_POST['grupo'] : $grupos_fixos[0];
        // Na edicao de item antigo, aceita o grupo antigo dele (fora da lista)
        if (!empty($_POST['editar_id']) && trim($_POST['grupo'] ?? '') !== '') {
            $grupo_atual = trim($_POST['grupo']);
        }
        $pessoa_atual = isset($opcoes_pessoa[$_POST['pessoa'] ?? '']) ? $_POST['pessoa'] : '1';
        $descricao    = trim($_POST['descricao'] ?? '');
        $parcela      = str_replace(' ', '', $_POST['parcela'] ?? '');   // ex.: "1/10"
        $valor        = ler_valor($_POST['valor'] ?? '');

        // Quanto vai para a coluna de cada pessoa (funcao dividir, la embaixo)
        [$pessoa_banco, $v_juan, $v_vivian, $v_tia] = dividir($pessoa_atual, $valor);

        // Caixinha "Ja conferido" do formulario (marcada = 1)
        $conferido = isset($_POST['conferido']) ? 1 : 0;

        if (!empty($_POST['editar_id'])) {
            // (c) EDICAO: muda SO este item (as outras parcelas ficam como estao)
            $sql = $pdo->prepare(
                'UPDATE itens_cartao
                    SET grupo = ?, descricao = ?, pessoa = ?, parcela = ?,
                        valor = ?, valor_juan = ?, valor_vivian = ?, valor_tia = ?, conferido = ?
                  WHERE id = ? AND usuario_id = ?'
            );
            $sql->execute([$grupo_atual, $descricao, $pessoa_banco, $parcela,
                           $valor, $v_juan, $v_vivian, $v_tia, $conferido, (int) $_POST['editar_id'], $uid]);
            // Se a parcela foi digitada/corrigida, cria as que faltam nos meses seguintes
            gerar_parcelas($pdo, (int) $_POST['editar_id']);

            header('Location: cartao.php?' . http_build_query([
                'mes' => $mes, 'g' => $grupo_atual, 'p' => $pessoa_atual,
            ]));
            exit;
        }

        // (d) Item novo
        // Ordem: o item novo vai para o FIM do grupo (maior ordem + 1 naquele mes)
        $sql_ordem = $pdo->prepare(
            'SELECT COALESCE(MAX(ordem), 0) + 1 FROM itens_cartao WHERE mes = ? AND grupo = ? AND usuario_id = ?'
        );
        $sql = $pdo->prepare(
            'INSERT INTO itens_cartao
               (mes, grupo, descricao, pessoa, parcela, valor, valor_juan, valor_vivian, valor_tia, ordem, conferido, usuario_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        // Grava o item no mes que esta aberto na tela.
        // "Ja conferido" vale so para ESTE item: as proximas parcelas nascem sem conferir.
        $sql_ordem->execute([$mes, $grupo_atual, $uid]);
        $sql->execute([$mes, $grupo_atual, $descricao, $pessoa_banco, $parcela,
                       $valor, $v_juan, $v_vivian, $v_tia, (int) $sql_ordem->fetchColumn(), $conferido, $uid]);
        $novo_id = $pdo->lastInsertId();

        // PARCELAS AUTOMATICAS: cria as proximas parcelas (funcao la embaixo)
        gerar_parcelas($pdo, $novo_id);
}

    // Volta para a pagina (F5 nao salva de novo) lembrando grupo, pessoa
    // e a caixinha "Ja conferido" (c=1), para lancar varios itens seguidos
    header('Location: cartao.php?' . http_build_query([
        'mes' => $mes, 'g' => $grupo_atual, 'p' => $pessoa_atual,
        'c' => !empty($conferido) ? 1 : null,
    ]));
    exit;
}

// ---------------------------------------------------------------------
// MODO EDITAR: clicou numa linha -> URL vem com ?editar=ID
// Busca o item para encher o formulario. Nao achou = formulario normal.
// ---------------------------------------------------------------------
$editando = null;
if (isset($_GET['editar'])) {
    $sql = $pdo->prepare('SELECT * FROM itens_cartao WHERE id = ? AND usuario_id = ?');
    $sql->execute([(int) $_GET['editar'], $uid]);
    $editando = $sql->fetch() ?: null;
}
if ($editando) {
    // O formulario mostra o grupo e a pessoa do item ("1/2" = botao Ambos)
    $grupo_atual  = $editando['grupo'];
    $pessoa_atual = $editando['pessoa'] === '1/2' ? 'ambos' : $editando['pessoa'];
    // Item antigo com grupo fora da lista? Entra no menu para nao se perder
    if (!in_array($grupo_atual, $grupos_fixos, true)) {
        $grupos_fixos[] = $grupo_atual;
    }
}

// ---------------------------------------------------------------------
// BLOCO 3: BUSCAR OS ITENS DO MES
// ---------------------------------------------------------------------
$sql = $pdo->prepare(
    'SELECT id, grupo, descricao, pessoa, parcela, valor,
            valor_juan, valor_vivian, valor_tia, conferido
       FROM itens_cartao
      WHERE mes = ? AND usuario_id = ?
      ORDER BY ordem, id'
);
$sql->execute([$mes, $uid]);
$itens = $sql->fetchAll();

// ---------------------------------------------------------------------
// BLOCO 4: AS CONTAS
// $grupos     = itens separados por grupo. Comeca com TODOS os grupos
//               vazios, assim cada um aparece como uma secao na tela
//               (igual as faixas da planilha), mesmo sem item.
// $por_pessoa = soma de cada coluna (para os cards)
// $conferidos = quantos itens ja foram conferidos
// ---------------------------------------------------------------------
$grupos = array_fill_keys($grupos_fixos, []);
$total_grupo = array_fill_keys($grupos_fixos, 0);
$por_pessoa = [1 => 0, 2 => 0, 3 => 0];      // vaga => soma da coluna
$total_fatura = 0;
$conferidos   = 0;

foreach ($itens as $i) {
    // Grupo antigo que nao esta na lista? Aparece como secao extra no fim
    $grupos[$i['grupo']][] = $i;
    $total_grupo[$i['grupo']] = ($total_grupo[$i['grupo']] ?? 0) + $i['valor'];
    $por_pessoa[1] += $i['valor_juan'];      // coluna da vaga 1
    $por_pessoa[2] += $i['valor_vivian'];    // coluna da vaga 2
    $por_pessoa[3] += $i['valor_tia'];       // coluna da vaga 3
    $total_fatura += $i['valor'];
    if ($i['conferido']) {
        $conferidos++;
    }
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


// Valor de uma coluna de pessoa: vazio quando e 0 (igual celula vazia na planilha)
function celula($numero) {
    return $numero > 0 ? reais($numero) : '';
}

// ---------------------------------------------------------------------
// BLOCO 5: MOSTRAR A PAGINA
// ---------------------------------------------------------------------
require __DIR__ . '/cartao_pagina.php';
