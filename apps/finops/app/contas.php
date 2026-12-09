<?php
// =====================================================================
// contas.php = SO A LOGICA da pagina de contas do mes
// Aqui: escolhe o mes, salva o formulario, busca no banco e faz as contas.
// O HTML (a "cara" da pagina) fica separado em contas_pagina.php.
// =====================================================================

// Porteiro: sem login, vai para login.php (sessao.php)
require __DIR__ . '/sessao.php';

// Abre a conexao com o banco. conexao.php cria a variavel $pdo.
require __DIR__ . '/conexao.php';

// ---------------------------------------------------------------------
// BLOCO 1: QUAL MES MOSTRAR + funcoes reais() e e()
// Fica em funcoes.php porque a pagina do cartao usa as mesmas coisas.
// ---------------------------------------------------------------------
require __DIR__ . '/funcoes.php';

// ---------------------------------------------------------------------
// BLOCO 2: QUANDO O FORMULARIO E ENVIADO (POST)
// Seis casos: (a) clicou no botao PG  (b) clicou no X (excluir)
//             (m) clicou numa setinha (mover)  (u) duplicar para o mes seguinte
//             (z) apagar todos do mes  (k) pago/pendente do cartao
//              (c) salvou uma EDICAO   (d) cadastrou um lancamento novo
// "Prepared statement" = o valor vai separado do SQL (?), assim ninguem
// consegue injetar comando no banco digitando no formulario.
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['alternar_pg'])) {
        // (a) Botao PG: se estava 0 vira 1, se estava 1 vira 0
        $sql = $pdo->prepare('UPDATE lancamentos SET pago = 1 - pago WHERE id = ? AND usuario_id = ?');
        $sql->execute([(int) $_POST['alternar_pg'], $uid]);

    } elseif (isset($_POST['excluir'])) {
        // (b) Botao X: apaga o lancamento (o navegador pede confirmacao antes)
        $sql = $pdo->prepare('DELETE FROM lancamentos WHERE id = ? AND usuario_id = ?');
        $sql->execute([(int) $_POST['excluir'], $uid]);

    } elseif (isset($_POST['alternar_cartao'])) {
        // (k) Botao Pago/Pendente da linha automatica do cartao (por mes).
        //     Se o mes ainda nao tem linha na tabela, cria ja como pago.
        $sql = $pdo->prepare('SELECT pago FROM cartao_pago WHERE mes = ? AND usuario_id = ?');
        $sql->execute([$mes, $uid]);
        $atual = $sql->fetchColumn();
        if ($atual === false) {
            $pdo->prepare('INSERT INTO cartao_pago (usuario_id, mes, pago) VALUES (?, ?, 1)')->execute([$uid, $mes]);
        } else {
            $pdo->prepare('UPDATE cartao_pago SET pago = 1 - pago WHERE mes = ? AND usuario_id = ?')->execute([$mes, $uid]);
        }

    } elseif (isset($_POST['apagar_selecionados'])) {
        // (s) Caixinhas marcadas: apaga so os ids escolhidos, e so deste mes
        //     (seguranca: nao apaga nada de outro mes mesmo se mexerem no form)
        $ids = array_map('intval', (array) ($_POST['selecionados'] ?? []));
        if ($ids) {
            $marcas = implode(',', array_fill(0, count($ids), '?'));   // ?,?,?
            $sql = $pdo->prepare("DELETE FROM lancamentos WHERE id IN ($marcas) AND data >= ? AND data < ? AND usuario_id = ?");
            $sql->execute(array_merge($ids, [$inicio, $proximo, $uid]));
        }

    } elseif (isset($_POST['apagar_mes'])) {
        // (z) Botao "Apagar todos": limpa os lancamentos DESTE mes
        //     (a pagina pergunta uma vez antes). Depois da para ir no mes
        //     anterior e usar "Duplicar para o proximo mes".
        $sql = $pdo->prepare('DELETE FROM lancamentos WHERE data >= ? AND data < ? AND usuario_id = ?');
        $sql->execute([$inicio, $proximo, $uid]);

    } elseif (isset($_POST['mover'])) {
        // (m) Setinha sobe/desce: pega a lista do mes na ordem da tela
        //     e troca o item com o vizinho (funcao mover_item em funcoes.php)
        $sql = $pdo->prepare(
            'SELECT id FROM lancamentos WHERE data >= ? AND data < ? AND usuario_id = ? ORDER BY ordem, data, id'
        );
        $sql->execute([$inicio, $proximo, $uid]);
        $ids = $sql->fetchAll(PDO::FETCH_COLUMN);
        mover_item($pdo, 'lancamentos', $ids, (int) $_POST['mover'], $_POST['direcao'] ?? '');

    } elseif (isset($_POST['duplicar'])) {
        // (u) DUPLICAR: copia os lancamentos deste mes para o mes SEGUINTE
        //     (botao "proximo mes") ou para o ANTERIOR (botao "mes anterior",
        //     serve para preencher meses passados). Mesmo dia, mesmo
        //     valor/categoria/ordem, e como "Pendente".
        //     Nao copia: "Cartao" (a linha do cartao e automatica) e o que
        //     ja existe no mes de destino (mesma descricao + categoria).
        $destino     = ($_POST['duplicar'] === 'anterior') ? $mes_anterior : $mes_seguinte;
        $ini_destino = $destino . '-01';
        $fim_destino = date('Y-m-d', strtotime($ini_destino . ' +1 month'));
        $dias_destino = (int) date('t', strtotime($ini_destino));   // quantos dias tem o mes de destino

        $sql = $pdo->prepare(
            "SELECT l.* FROM lancamentos l
               JOIN categorias c ON c.id = l.categoria_id
              WHERE l.data >= ? AND l.data < ? AND c.nome <> 'Cartao' AND l.usuario_id = ?
              ORDER BY l.ordem, l.data, l.id"
        );
        $sql->execute([$inicio, $proximo, $uid]);
        $copiar = $sql->fetchAll();

        $ja_existe = $pdo->prepare(
            'SELECT COUNT(*) FROM lancamentos
              WHERE data >= ? AND data < ? AND descricao = ? AND categoria_id = ? AND usuario_id = ?'
        );
        $inserir = $pdo->prepare(
            'INSERT INTO lancamentos (data, descricao, valor, tipo, categoria_id, pago, ordem, usuario_id)
             VALUES (?, ?, ?, ?, ?, 0, ?, ?)'
        );

        foreach ($copiar as $l) {
            $ja_existe->execute([$ini_destino, $fim_destino, $l['descricao'], $l['categoria_id'], $uid]);
            if ($ja_existe->fetchColumn() > 0) {
                continue;                                          // ja tem, pula
            }
            // Mesmo dia no mes de destino. Dia 31 em mes de 30 dias vira dia 30.
            $dia = min((int) substr($l['data'], 8, 2), $dias_destino);
            $nova_data = $destino . '-' . str_pad($dia, 2, '0', STR_PAD_LEFT);
            $inserir->execute([$nova_data, $l['descricao'], $l['valor'], $l['tipo'],
                               $l['categoria_id'], $l['ordem'], $uid]);
        }

        // Vai direto para o mes de destino, para conferir e editar
        header('Location: contas.php?mes=' . $destino);
        exit;

    } else {
        // (c) e (d): os campos do formulario sao os mesmos
        // Valor aceita virgula: "1.234,56" vira 1234.56 (funcao em funcoes.php)
        // Descricao vazia? Usa o nome da categoria escolhida (ex.: "Luz")
        $descricao = trim($_POST['descricao'] ?? '');
        if ($descricao === '') {
            $sql = $pdo->prepare('SELECT nome FROM categorias WHERE id = ?');
            $sql->execute([(int) $_POST['categoria_id']]);
            $descricao = (string) $sql->fetchColumn();
        }
        $dados = [
            $_POST['data'],
            $descricao,
            ler_valor($_POST['valor'] ?? ''),
            ($_POST['tipo'] ?? '') === 'entrada' ? 'entrada' : 'saida',
            (int) $_POST['categoria_id'],
            isset($_POST['pago']) ? 1 : 0,
        ];

        if (!empty($_POST['editar_id'])) {
            // (c) EDICAO: o formulario veio com o id escondido -> UPDATE
            $sql = $pdo->prepare(
                'UPDATE lancamentos
                    SET data = ?, descricao = ?, valor = ?, tipo = ?, categoria_id = ?, pago = ?
                  WHERE id = ? AND usuario_id = ?'
            );
            $dados[] = (int) $_POST['editar_id'];
            $dados[] = $uid;
            $sql->execute($dados);
        } else {
            // (d) Lancamento novo -> INSERT
            // Ordem: vai para o FIM da lista do mes dele (maior ordem + 1)
            $inicio_mes = substr($_POST['data'], 0, 7) . '-01';
            $sql = $pdo->prepare(
                'SELECT COALESCE(MAX(ordem), 0) + 1 FROM lancamentos WHERE data >= ? AND data < ? AND usuario_id = ?'
            );
            $sql->execute([$inicio_mes, date('Y-m-d', strtotime($inicio_mes . ' +1 month')), $uid]);
            $dados[] = (int) $sql->fetchColumn();
            $dados[] = $uid;

            $sql = $pdo->prepare(
                'INSERT INTO lancamentos (data, descricao, valor, tipo, categoria_id, pago, ordem, usuario_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $sql->execute($dados);
        }
    }

    // Volta para a pagina do mes (assim F5 nao salva de novo)
    header('Location: contas.php?mes=' . $mes);
    exit;
}

// ---------------------------------------------------------------------
// BLOCO 3: BUSCAR NO BANCO
// Categorias (para o menu do formulario) e lancamentos do mes.
// JOIN = junta a tabela lancamentos com categorias para pegar o NOME.
// ---------------------------------------------------------------------
// "Cartao" fica fora do menu: a linha do cartao agora e automatica
// (vem da aba Cartao), assim ninguem lanca em dobro sem querer.
// ---------------------------------------------------------------------
// MODO EDITAR: clicou numa linha -> URL vem com ?editar=ID
// Busca esse lancamento para encher o formulario. Se nao achar, fica null
// e o formulario volta a ser "Novo lancamento".
// ---------------------------------------------------------------------
$editando = null;
if (isset($_GET['editar'])) {
    $sql = $pdo->prepare('SELECT * FROM lancamentos WHERE id = ? AND usuario_id = ?');
    $sql->execute([(int) $_GET['editar'], $uid]);
    $editando = $sql->fetch() ?: null;
}

// Mostra um campo do formulario: valor do item em edicao, ou o padrao
function campo($nome, $padrao = '') {
    global $editando;
    return $editando ? $editando[$nome] : $padrao;
}

// (se estiver editando um lancamento antigo de "Cartao", a categoria dele aparece)
$sql = $pdo->prepare("SELECT id, nome FROM categorias WHERE nome <> 'Cartao' OR id = ? ORDER BY nome");
$sql->execute([$editando ? $editando['categoria_id'] : 0]);
$categorias = $sql->fetchAll();

$sql = $pdo->prepare(
    'SELECT l.id, l.data, l.descricao, l.valor, l.tipo, l.pago, c.nome AS categoria
       FROM lancamentos l
       JOIN categorias c ON c.id = l.categoria_id
      WHERE l.data >= ? AND l.data < ? AND l.usuario_id = ?
      ORDER BY l.ordem, l.data, l.id'   // ordem manual primeiro (setinhas)
);
$sql->execute([$inicio, $proximo, $uid]);
$lancamentos = $sql->fetchAll();

// Quantos lancamentos o mes seguinte ja tem (para o aviso do botao Duplicar)
$sql = $pdo->prepare('SELECT COUNT(*) FROM lancamentos WHERE data >= ? AND data < ? AND usuario_id = ?');
$sql->execute([$proximo, date('Y-m-d', strtotime($proximo . ' +1 month')), $uid]);
$qtd_seguinte = (int) $sql->fetchColumn();
// ...e o mes anterior (aviso do botao "Duplicar para o mes anterior")
$sql->execute([date('Y-m-d', strtotime($inicio . ' -1 month')), $inicio, $uid]);
$qtd_anterior = (int) $sql->fetchColumn();

// ---------------------------------------------------------------------
// BLOCO 3b: MINHA PARTE NO CARTAO (vem da pagina do cartao, automatico)
// Soma a coluna da pessoa 1 (o dono da conta) na fatura deste mes
// (inclui a metade dos "Ambos"). Os nomes vem da tabela pessoas_cartao.
// Aparece na tabela como a linha "Cartao" e entra no TOTAL.
// COALESCE(..., 0) = se nao tiver nenhum item, devolve 0 em vez de vazio.
// ---------------------------------------------------------------------
$sql = $pdo->prepare(
    "SELECT COALESCE(SUM(valor_juan), 0) FROM itens_cartao WHERE mes = ? AND usuario_id = ?"
);
$sql->execute([$mes, $uid]);
$cartao_juan = (float) $sql->fetchColumn();
$pessoas = pessoas_do_usuario($pdo, $uid);     // [1 => 'Juan', 2 => 'Vivian', ...]

// Status da linha do cartao neste mes (sem registro = Pendente)
$sql = $pdo->prepare('SELECT pago FROM cartao_pago WHERE mes = ? AND usuario_id = ?');
$sql->execute([$mes, $uid]);
$cartao_pago = (bool) $sql->fetchColumn();

// ---------------------------------------------------------------------
// BLOCO 4: AS CONTAS (igual o rodape da planilha)
// TOTAL = soma das saidas | SALARIO = soma das entradas | SOBRA = entradas - saidas
// ---------------------------------------------------------------------
$total     = 0;
$salario   = 0;
$guardado  = 0;     // Guardar + Investimento: dinheiro que NAO foi gasto
foreach ($lancamentos as $l) {
    if ($l['tipo'] === 'entrada') {
        $salario += $l['valor'];
    } elseif (in_array($l['categoria'], ['Guardar', 'Investimento'], true)) {
        $guardado += $l['valor'];
    } else {
        $total += $l['valor'];
    }
}
// Soma a parte do Juan no cartao junto com as outras saidas
$total += $cartao_juan;
// Sobra = salario - gastos - guardado/investido (o que ainda esta livre).
// Guardar/Investimento nao entram no Total gastos, mas saem da Sobra.
$sobra = $salario - $total - $guardado;

// ---------------------------------------------------------------------
// PIX PARA A PESSOA 2 (so aparece se a conta tiver a pessoa 2)
// A pessoa 2 paga a fatura cheia do cartao e a pessoa 1 paga o aluguel inteiro.
// Acerto do mes: parte da pessoa 1 no cartao - aluguel = PIX da 1 para a 2.
// Se der negativo, e a pessoa 2 quem manda a diferenca.
// ---------------------------------------------------------------------
$aluguel = 0;
foreach ($lancamentos as $l) {
    if ($l['tipo'] === 'saida' && $l['categoria'] === 'Aluguel') {
        $aluguel += $l['valor'];
    }
}
$pix_vivian = $cartao_juan - $aluguel;

// Quanto das saidas ainda falta pagar (linhas sem PG) - aparece num card
$falta_pagar = 0;
foreach ($lancamentos as $l) {
    if ($l['tipo'] === 'saida' && !$l['pago']) {
        $falta_pagar += $l['valor'];
    }
}
// Cartao pendente tambem falta pagar
if (!$cartao_pago) {
    $falta_pagar += $cartao_juan;
}

// ---------------------------------------------------------------------
// BLOCO 5: MOSTRAR A PAGINA
// Tudo pronto: as variaveis acima sao usadas dentro de contas_pagina.php
// ---------------------------------------------------------------------
require __DIR__ . '/contas_pagina.php';
