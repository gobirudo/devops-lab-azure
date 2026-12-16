<?php
// =====================================================================
// importar.php = SO A LOGICA da importacao por IA
// Fluxo em 3 passos (o HTML fica em importar_pagina.php):
//   1) LER:      sobe o PDF/foto -> ia.php le -> guarda o resultado na sessao
//   2) CONFERIR: a pagina mostra a previa; voce edita, marca e desmarca
//   3) GRAVAR:   so o que ficou marcado vai para o banco
// Nada e gravado antes do passo 3. Cancelar = joga a previa fora.
//
// Fatura do cartao -> tabela itens_cartao (aba Cartao), com parcelas futuras
// Conta de luz     -> tabela consumo_luz (grafico) + lancamento "Luz" em Contas
// =====================================================================

require __DIR__ . '/sessao.php';      // porteiro (login) + $uid
require __DIR__ . '/conexao.php';     // $pdo
require __DIR__ . '/funcoes.php';     // $mes, reais(), e(), ler_valor(), dividir(), gerar_parcelas()
require __DIR__ . '/ia.php';          // ia_ler_documento() = a unica parte que fala com a IA

// Pessoas do cartao (vaga 1, 2, 3) e opcoes do menu Pessoa (igual a aba Cartao)
$pessoas = pessoas_do_usuario($pdo, $uid);
$opcoes_pessoa = [];
foreach ($pessoas as $vaga => $nome) {
    $opcoes_pessoa[(string) $vaga] = $nome;
    if ($vaga === 2) { $opcoes_pessoa['ambos'] = 'Ambos'; }
}

// Grupos da fatura (as secoes da aba Cartao), na ordem da tela
$grupos_fixos = $pdo->query('SELECT nome FROM grupos_cartao ORDER BY ordem, id')->fetchAll(PDO::FETCH_COLUMN);

// Tipos de arquivo aceitos (o "mime" e o tipo real, lido do conteudo do arquivo)
$tipos_aceitos = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp', 'image/gif'];

// Mensagens de uma tela para a outra (aparecem uma vez so)
$aviso = $_SESSION['import_aviso'] ?? '';
$erro  = $_SESSION['import_erro'] ?? '';
unset($_SESSION['import_aviso'], $_SESSION['import_erro']);

// Volta para a propria pagina (F5 nao reenvia o formulario)
function voltar($aviso = '', $erro = '') {
    if ($aviso) { $_SESSION['import_aviso'] = $aviso; }
    if ($erro)  { $_SESSION['import_erro']  = $erro; }
    header('Location: importar.php');
    exit;
}

// ---------------------------------------------------------------------
// BLOCO 1: FORMULARIOS (POST)
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Arquivo maior que o post_max_size do PHP: o PHP joga TUDO fora e o
    // formulario chega vazio. Melhor avisar do que voltar calado.
    if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        voltar('', 'Arquivo grande demais para o PHP (limite post_max_size). Tente um PDF menor.');
    }
    $acao = $_POST['acao'] ?? '';

    // (c) CANCELAR: joga a previa fora, nada foi gravado
    if ($acao === 'cancelar') {
        unset($_SESSION['importacao']);
        voltar('Importacao cancelada. Nada foi gravado.');
    }

    // (l) LER: recebeu o arquivo -> manda para a IA -> guarda a previa
    if ($acao === 'ler') {
        $tipo = ($_POST['tipo'] ?? '') === 'luz' ? 'luz' : 'fatura';

        // Dois campos: "arquivo" (escolher arquivo) e "foto" (camera do celular)
        $arq = null;
        foreach (['foto', 'arquivo'] as $campo) {
            if (($_FILES[$campo]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $arq = $_FILES[$campo];
                break;
            }
        }
        if (!$arq) {
            voltar('', 'Escolha um arquivo ou tire uma foto.');
        }
        if ($arq['error'] === UPLOAD_ERR_INI_SIZE || $arq['error'] === UPLOAD_ERR_FORM_SIZE) {
            voltar('', 'Arquivo grande demais para o PHP (limite upload_max_filesize). Tente um PDF menor.');
        }
        if ($arq['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($arq['tmp_name'])) {
            voltar('', 'O envio do arquivo falhou (erro ' . (int) $arq['error'] . ').');
        }

        // Tipo REAL do arquivo (pelo conteudo, nao pelo nome)
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($arq['tmp_name']);
        if (!in_array($mime, $tipos_aceitos, true)) {
            voltar('', "Tipo de arquivo nao aceito ($mime). Use PDF ou foto (JPG/PNG).");
        }

        // Impressao digital do arquivo: mesmo arquivo = mesmo hash
        $hash = hash_file('sha256', $arq['tmp_name']);
        $sql = $pdo->prepare('SELECT criado_em, linhas FROM importacoes WHERE usuario_id = ? AND hash = ?');
        $sql->execute([$uid, $hash]);
        $ja = $sql->fetch() ?: null;

        // A IA le o documento (ou devolve exemplo, se nao tiver chave)
        $r = ia_ler_documento($arq['tmp_name'], $mime, $tipo, $grupos_fixos);
        if (!$r['ok']) {
            voltar('', $r['erro']);
        }

        // Guarda so o resultado (o arquivo em si e apagado pelo PHP no fim)
        $_SESSION['importacao'] = [
            'tipo'  => $tipo,
            'hash'  => $hash,
            'nome'  => substr(basename($arq['name']), 0, 150),
            'teste' => $r['teste'],
            'dados' => $r['dados'],
            'ja'    => $ja ? date('d/m/Y H:i', strtotime($ja['criado_em'])) : '',
        ];
        voltar();
    }

    // (g) GRAVAR: so o que veio marcado na previa
    if ($acao === 'gravar' && !empty($_SESSION['importacao'])) {
        $imp = $_SESSION['importacao'];
        $gravadas = 0;
        $puladas  = 0;

        if ($imp['tipo'] === 'fatura') {
            // Mes da fatura (o que estiver no campo da previa)
            $mes_fatura = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $_POST['mes_fatura'] ?? '') ? $_POST['mes_fatura'] : $mes;

            $existe = $pdo->prepare(
                'SELECT COUNT(*) FROM itens_cartao
                  WHERE usuario_id = ? AND mes = ? AND descricao = ? AND parcela = ? AND valor = ?'
            );
            $ordem = $pdo->prepare(
                'SELECT COALESCE(MAX(ordem), 0) + 1 FROM itens_cartao WHERE mes = ? AND grupo = ? AND usuario_id = ?'
            );
            $inserir = $pdo->prepare(
                'INSERT INTO itens_cartao
                   (mes, grupo, descricao, pessoa, parcela, valor, valor_juan, valor_vivian, valor_tia, ordem, conferido, usuario_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?)'
            );

            foreach ((array) ($_POST['linhas'] ?? []) as $l) {
                if (empty($l['incluir'])) { continue; }                     // desmarcada na previa
                $descricao = mb_substr(trim((string) ($l['descricao'] ?? '')), 0, 100);
                $parcela   = substr(str_replace(' ', '', (string) ($l['parcela'] ?? '')), 0, 10);
                $valor     = ler_valor($l['valor'] ?? '');
                $grupo     = in_array($l['grupo'] ?? '', $grupos_fixos, true) ? $l['grupo'] : $grupos_fixos[0];
                $pessoa    = isset($opcoes_pessoa[$l['pessoa'] ?? '']) ? (string) $l['pessoa'] : '1';
                if ($descricao === '' || $valor == 0) { continue; }

                // Trava final contra duplicata: mesmo mes + descricao + parcela + valor
                $existe->execute([$uid, $mes_fatura, $descricao, $parcela, $valor]);
                if ($existe->fetchColumn() > 0) { $puladas++; continue; }

                [$pessoa_banco, $v1, $v2, $v3] = dividir($pessoa, $valor);
                $ordem->execute([$mes_fatura, $grupo, $uid]);
                $inserir->execute([$mes_fatura, $grupo, $descricao, $pessoa_banco, $parcela,
                                   $valor, $v1, $v2, $v3, (int) $ordem->fetchColumn(), $uid]);
                gerar_parcelas($pdo, $pdo->lastInsertId());                 // 3/10 cria 4/10..10/10
                $gravadas++;
            }
            $destino = 'cartao.php?mes=' . $mes_fatura;

        } else {
            // CONTA DE LUZ
            $mes_ref    = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $_POST['mes_ref'] ?? '') ? $_POST['mes_ref'] : $mes;
            $vencimento = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['vencimento'] ?? '') ? $_POST['vencimento'] : $mes_ref . '-10';
            $valor      = ler_valor($_POST['valor'] ?? '');
            $kwh        = (int) round(ler_valor($_POST['kwh'] ?? ''));

            // 1) Consumo do mes (grafico). Ja tinha esse mes? So atualiza.
            $pdo->prepare(
                'INSERT INTO consumo_luz (usuario_id, mes, vencimento, valor, kwh) VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE vencimento = VALUES(vencimento), valor = VALUES(valor), kwh = VALUES(kwh)'
            )->execute([$uid, $mes_ref, $vencimento, $valor, $kwh]);
            $gravadas++;

            // 2) Lancamento "Luz" em Contas, no mes do vencimento
            $id_luz = (int) $pdo->query("SELECT id FROM categorias WHERE nome = 'Luz'")->fetchColumn();
            $ini = substr($vencimento, 0, 7) . '-01';
            $fim = date('Y-m-d', strtotime($ini . ' +1 month'));
            $contas = $_POST['contas'] ?? 'nada';
            if ($id_luz && $contas === 'criar') {
                $sql = $pdo->prepare('SELECT COALESCE(MAX(ordem), 0) + 1 FROM lancamentos WHERE data >= ? AND data < ? AND usuario_id = ?');
                $sql->execute([$ini, $fim, $uid]);
                $pdo->prepare(
                    "INSERT INTO lancamentos (data, descricao, valor, tipo, categoria_id, pago, ordem, usuario_id)
                     VALUES (?, 'Luz', ?, 'saida', ?, 0, ?, ?)"
                )->execute([$vencimento, $valor, $id_luz, (int) $sql->fetchColumn(), $uid]);
                $gravadas++;
            } elseif ($id_luz && $contas === 'atualizar') {
                // Atualiza o lancamento de Luz que ja existe naquele mes (o primeiro)
                $pdo->prepare(
                    'UPDATE lancamentos SET valor = ?, data = ?
                      WHERE usuario_id = ? AND categoria_id = ? AND data >= ? AND data < ?
                      ORDER BY id LIMIT 1'
                )->execute([$valor, $vencimento, $uid, $id_luz, $ini, $fim]);
                $gravadas++;
            }
            $destino = 'contas.php?mes=' . substr($vencimento, 0, 7);
        }

        // Carimbo "arquivo ja importado" (modo teste nao carimba)
        if (empty($imp['teste'])) {
            $pdo->prepare(
                'INSERT INTO importacoes (usuario_id, hash, tipo, nome_arquivo, linhas) VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE linhas = linhas + VALUES(linhas), criado_em = CURRENT_TIMESTAMP'
            )->execute([$uid, $imp['hash'], $imp['tipo'], $imp['nome'], $gravadas]);
        }

        unset($_SESSION['importacao']);
        $_SESSION['import_aviso'] = "Gravado: $gravadas linha(s)." . ($puladas ? " Puladas por ja existirem: $puladas." : '');
        // Fatura: abre a aba Cartao no mes da fatura para conferir
        if ($imp['tipo'] === 'fatura' && $gravadas > 0) {
            header('Location: ' . $destino);
            exit;
        }
        voltar($_SESSION['import_aviso']);
    }

    voltar();
}

// ---------------------------------------------------------------------
// BLOCO 2: MONTAR A PREVIA (se tem importacao lida esperando conferencia)
// ---------------------------------------------------------------------
$imp    = $_SESSION['importacao'] ?? null;
$linhas = [];      // fatura: uma linha por item, ja com sugestao e situacao
$luz    = null;    // luz: os campos + o que ja existe em Contas

if ($imp && $imp['tipo'] === 'fatura') {
    $d = $imp['dados'];
    $mes_fatura = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $d['mes_fatura'] ?? '') ? $d['mes_fatura'] : $mes;

    // Ja lancou essa descricao antes? Usa o mesmo grupo e pessoa (aprende com voce)
    $historico = $pdo->prepare(
        'SELECT grupo, pessoa FROM itens_cartao WHERE usuario_id = ? AND descricao = ? ORDER BY id DESC LIMIT 1'
    );
    // Igualzinho (mesmo mes + descricao + parcela + valor) = ja existe
    $igual = $pdo->prepare(
        'SELECT COUNT(*) FROM itens_cartao WHERE usuario_id = ? AND mes = ? AND descricao = ? AND parcela = ? AND valor = ?'
    );
    // Parecido (mesmo mes + parcela + valor, outro nome) = talvez voce ja anotou a mao
    $parecido = $pdo->prepare(
        'SELECT descricao FROM itens_cartao WHERE usuario_id = ? AND mes = ? AND parcela = ? AND valor = ? LIMIT 1'
    );

    foreach ((array) ($d['itens'] ?? []) as $item) {
        $descricao = mb_substr(trim((string) ($item['estabelecimento'] ?? '')), 0, 100);
        $valor     = round((float) ($item['valor'] ?? 0), 2);
        $parcela   = preg_match('#^\d{1,2}/\d{1,2}$#', (string) ($item['parcela'] ?? '')) ? $item['parcela'] : '';
        $grupo     = in_array($item['grupo'] ?? '', $grupos_fixos, true) ? $item['grupo'] : $grupos_fixos[0];
        $pessoa    = '1';
        $de_onde   = 'IA';

        $historico->execute([$uid, $descricao]);
        if ($h = $historico->fetch()) {
            if (in_array($h['grupo'], $grupos_fixos, true)) { $grupo = $h['grupo']; }
            $pessoa  = $h['pessoa'] === '1/2' ? 'ambos' : $h['pessoa'];
            if (!isset($opcoes_pessoa[$pessoa])) { $pessoa = '1'; }
            $de_onde = 'historico';
        }

        $situacao = 'nova';
        $obs = '';
        $igual->execute([$uid, $mes_fatura, $descricao, $parcela, $valor]);
        if ($igual->fetchColumn() > 0) {
            $situacao = 'existe';
        } else {
            $parecido->execute([$uid, $mes_fatura, $parcela, $valor]);
            if ($nome = $parecido->fetchColumn()) {
                $situacao = 'parecida';
                $obs = $nome;
            }
        }

        $linhas[] = [
            'data' => (string) ($item['data'] ?? ''), 'descricao' => $descricao, 'valor' => $valor,
            'parcela' => $parcela, 'grupo' => $grupo, 'pessoa' => $pessoa, 'de_onde' => $de_onde,
            'situacao' => $situacao, 'obs' => $obs,
            'incluir' => $situacao === 'nova',          // so as novas ja vem marcadas
        ];
    }
}

if ($imp && $imp['tipo'] === 'luz') {
    $d = $imp['dados'];
    $luz = [
        'mes_ref'    => preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $d['mes_referencia'] ?? '') ? $d['mes_referencia'] : $mes,
        'vencimento' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['vencimento'] ?? '') ? $d['vencimento'] : '',
        'valor'      => round((float) ($d['valor'] ?? 0), 2),
        'kwh'        => (int) round((float) ($d['consumo_kwh'] ?? 0)),
        'existente'  => null,
    ];
    // Ja tem lancamento "Luz" no mes do vencimento? Mostra para decidir
    if ($luz['vencimento']) {
        $ini = substr($luz['vencimento'], 0, 7) . '-01';
        $sql = $pdo->prepare(
            "SELECT l.valor, l.data FROM lancamentos l JOIN categorias c ON c.id = l.categoria_id
              WHERE l.usuario_id = ? AND c.nome = 'Luz' AND l.data >= ? AND l.data < ? ORDER BY l.id LIMIT 1"
        );
        $sql->execute([$uid, $ini, date('Y-m-d', strtotime($ini . ' +1 month'))]);
        $luz['existente'] = $sql->fetch() ?: null;
    }
    // Sugestao: nao tem = criar | tem com outro valor = atualizar | igual = nao mexer
    $luz['contas'] = !$luz['existente'] ? 'criar'
        : ((float) $luz['existente']['valor'] == $luz['valor'] ? 'nada' : 'atualizar');
}

// ---------------------------------------------------------------------
// BLOCO 3: GRAFICO DE CONSUMO DE LUZ (ultimos 12 meses)
// Alerta: ultimo mes mais de 10% acima da media dos meses anteriores
// ---------------------------------------------------------------------
// Se o sql/013_importar.sql ainda nao rodou, a tabela nao existe:
// a pagina abre mesmo assim e avisa (em vez de dar erro e quebrar).
try {
    $sql = $pdo->prepare('SELECT mes, valor, kwh FROM consumo_luz WHERE usuario_id = ? ORDER BY mes DESC LIMIT 12');
    $sql->execute([$uid]);
    $consumo = array_reverse($sql->fetchAll());      // do mais antigo para o mais novo
} catch (PDOException $falha) {
    $consumo = [];
    $erro = $erro ?: 'Falta criar as tabelas novas no banco: rode o sql/013_importar.sql.';
}

$media_kwh = 0;
$alerta_luz = '';
if (count($consumo) >= 2) {
    $anteriores = array_slice($consumo, 0, -1);
    $media_kwh  = array_sum(array_column($anteriores, 'kwh')) / count($anteriores);
    $ultimo     = end($consumo);
    if ($media_kwh > 0 && $ultimo['kwh'] > $media_kwh * 1.10) {
        $pct = round(($ultimo['kwh'] / $media_kwh - 1) * 100);
        $alerta_luz = "Consumo de " . nome_mes_curto($ultimo['mes']) . " esta $pct% acima da media ("
                    . $ultimo['kwh'] . ' kWh x ' . round($media_kwh) . ' kWh).';
    }
}
$maior_kwh = $consumo ? max(array_column($consumo, 'kwh')) : 0;

// "2026-12" -> "Dez/26" (rotulo curto do grafico)
function nome_mes_curto($mes_txt) {
    $curtos = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];
    return $curtos[(int) substr($mes_txt, 5, 2) - 1] . '/' . substr($mes_txt, 2, 2);
}

// ---------------------------------------------------------------------
// BLOCO 4: MOSTRAR A PAGINA
// ---------------------------------------------------------------------
require __DIR__ . '/importar_pagina.php';
