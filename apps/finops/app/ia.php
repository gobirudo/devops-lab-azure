<?php
// =====================================================================
// ia.php = SO A CONVERSA COM A IA (API da Anthropic / Claude)
// Isolado de proposito: o resto do site nao sabe que existe IA.
// Entrada: o arquivo (PDF ou foto) + o tipo ('fatura' ou 'luz').
// Saida:   ['ok' => true, 'dados' => [...], 'teste' => false]
//      ou  ['ok' => false, 'erro' => 'mensagem para mostrar na tela']
//
// CHAVE DA API: NUNCA vai no codigo nem no git. O site procura, nesta ordem:
//   1) arquivo /etc/gobirudo-finops/anthropic.key (so a chave, 1 linha)
//   2) variavel de ambiente ANTHROPIC_API_KEY (ex.: no docker compose)
// Sem chave = MODO TESTE: devolve lancamentos de exemplo, sem gastar nada.
// Assim da para testar upload, previa e gravacao antes de ter credito.
// =====================================================================

// Modelo usado. Opus 5.5 = le melhor faturas baguncadas e fotos tortas.
// Mais barato (le bem documento simples): troque por 'claude-haiku-5-5'.
const IA_MODELO = 'claude-opus-5-5';

// Onde fica a chave (fora do git; permissao 0640 root:www-data)
const IA_ARQUIVO_CHAVE = '/etc/gobirudo-finops/anthropic.key';

// Le a chave: arquivo primeiro, depois variavel de ambiente. Sem chave = ''
function ia_chave() {
    if (is_readable(IA_ARQUIVO_CHAVE)) {
        $chave = trim((string) file_get_contents(IA_ARQUIVO_CHAVE));
        if ($chave !== '') { return $chave; }
    }
    return trim((string) getenv('ANTHROPIC_API_KEY'));
}

// ---------------------------------------------------------------------
// FORMATO DA RESPOSTA (JSON Schema)
// "Structured outputs": a API OBRIGA a IA a responder exatamente neste
// formato. Nada de texto solto: sempre um JSON que o PHP consegue ler.
// $grupos = grupos do cartao do usuario (a IA so pode escolher um deles).
// ---------------------------------------------------------------------
function ia_formato($tipo, array $grupos) {
    if ($tipo === 'luz') {
        return [
            'type' => 'object',
            'properties' => [
                'mes_referencia' => ['type' => 'string', 'description' => 'Mes de referencia do consumo, AAAA-MM'],
                'vencimento'     => ['type' => 'string', 'description' => 'Data de vencimento, AAAA-MM-DD'],
                'valor'          => ['type' => 'number', 'description' => 'Valor total a pagar em reais'],
                'consumo_kwh'    => ['type' => 'number', 'description' => 'Consumo do mes em kWh'],
            ],
            'required' => ['mes_referencia', 'vencimento', 'valor', 'consumo_kwh'],
            'additionalProperties' => false,
        ];
    }
    // Fatura do cartao: mes da fatura + lista de itens
    return [
        'type' => 'object',
        'properties' => [
            'mes_fatura' => ['type' => 'string', 'description' => 'Mes de vencimento da fatura, AAAA-MM'],
            'itens' => [
                'type' => 'array',
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'data'            => ['type' => 'string', 'description' => 'Data da compra, AAAA-MM-DD'],
                        'estabelecimento' => ['type' => 'string', 'description' => 'Nome como aparece na fatura'],
                        'valor'           => ['type' => 'number', 'description' => 'Valor em reais; estorno/credito negativo'],
                        'parcela'         => ['type' => 'string', 'description' => 'Ex.: 3/10. Vazio se nao parcelado'],
                        'grupo'           => ['type' => 'string', 'enum' => array_values($grupos)],
                    ],
                    'required' => ['data', 'estabelecimento', 'valor', 'parcela', 'grupo'],
                    'additionalProperties' => false,
                ],
            ],
        ],
        'required' => ['mes_fatura', 'itens'],
        'additionalProperties' => false,
    ];
}

// O pedido em texto (o que a IA deve fazer com o documento)
function ia_pedido($tipo, array $grupos) {
    if ($tipo === 'luz') {
        return "Este documento e uma conta de luz brasileira. Extraia o mes de referencia do consumo, "
             . "a data de vencimento, o valor total a pagar e o consumo do mes em kWh. "
             . "Datas no formato AAAA-MM-DD e mes no formato AAAA-MM.";
    }
    return "Este documento e uma fatura de cartao de credito brasileira (Pao de Acucar). "
         . "Liste TODAS as compras e lancamentos do periodo, uma linha cada, na ordem da fatura. "
         . "NAO inclua: pagamento da fatura anterior, saldo anterior, total da fatura, limite. "
         . "Estorno ou credito entra com valor negativo. Parcela no formato atual/total (ex.: 3/10), "
         . "vazio se nao for parcelado. Datas AAAA-MM-DD (use o ano da fatura). "
         . "Escolha o grupo mais provavel para cada item entre: " . implode(', ', $grupos) . ". "
         . "Se o documento tiver varios cartoes (titular e adicional), junte todos.";
}

// ---------------------------------------------------------------------
// FUNCAO PRINCIPAL: le o documento com a IA
// $caminho = arquivo temporario do upload | $mime = 'application/pdf', 'image/jpeg'...
// ---------------------------------------------------------------------
function ia_ler_documento($caminho, $mime, $tipo, array $grupos) {
    $chave = ia_chave();
    if ($chave === '') {
        return ['ok' => true, 'teste' => true, 'dados' => ia_exemplo($tipo, $grupos)];
    }

    // O arquivo vai junto na mensagem, em base64 (texto que representa o binario)
    $base64 = base64_encode((string) file_get_contents($caminho));
    $bloco_arquivo = $mime === 'application/pdf'
        ? ['type' => 'document', 'source' => ['type' => 'base64', 'media_type' => 'application/pdf', 'data' => $base64]]
        : ['type' => 'image',    'source' => ['type' => 'base64', 'media_type' => $mime, 'data' => $base64]];

    $corpo = [
        'model'      => IA_MODELO,
        'max_tokens' => 16000,
        // Se o filtro de seguranca recusar por engano, a API tenta outro modelo sozinha
        'fallbacks'  => 'default',
        'output_config' => [
            'effort' => 'medium',                                   // capricho x custo
            'format' => ['type' => 'json_schema', 'schema' => ia_formato($tipo, $grupos)],
        ],
        'messages' => [[
            'role'    => 'user',
            'content' => [$bloco_arquivo, ['type' => 'text', 'text' => ia_pedido($tipo, $grupos)]],
        ]],
    ];

    // Chamada HTTPS com curl (o PHP do container ja vem com curl)
    $curl = curl_init('https://api.anthropic.com/v1/messages');
    curl_setopt_array($curl, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 180,                          // fatura grande demora
        CURLOPT_HTTPHEADER     => [
            'content-type: application/json',
            'x-api-key: ' . $chave,
            'anthropic-version: 2023-06-01',
            'anthropic-beta: server-side-fallback-2026-07-01',  // libera o "fallbacks"
        ],
        CURLOPT_POSTFIELDS     => json_encode($corpo),
    ]);
    set_time_limit(200);
    $texto  = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $falha  = curl_error($curl);
    curl_close($curl);

    if ($texto === false) {
        return ['ok' => false, 'erro' => 'Sem conexao com a API: ' . $falha];
    }
    $resposta = json_decode($texto, true);
    if ($status !== 200) {
        // Ex.: 401 chave errada, 400 sem credito / arquivo grande, 429 limite
        $msg = $resposta['error']['message'] ?? substr($texto, 0, 200);
        return ['ok' => false, 'erro' => "A API respondeu $status: $msg"];
    }
    if (($resposta['stop_reason'] ?? '') === 'refusal') {
        return ['ok' => false, 'erro' => 'A IA recusou ler este documento.'];
    }
    if (($resposta['stop_reason'] ?? '') === 'max_tokens') {
        return ['ok' => false, 'erro' => 'A fatura e grande demais para uma leitura so. Tente por paginas.'];
    }

    // A resposta vem em blocos; o JSON fica no bloco do tipo "text"
    foreach ($resposta['content'] ?? [] as $bloco) {
        if (($bloco['type'] ?? '') === 'text') {
            $dados = json_decode($bloco['text'], true);
            if (is_array($dados)) {
                return ['ok' => true, 'teste' => false, 'dados' => $dados];
            }
        }
    }
    return ['ok' => false, 'erro' => 'A IA respondeu num formato inesperado.'];
}

// ---------------------------------------------------------------------
// MODO TESTE (sem chave): dados de exemplo no mesmo formato da IA
// ---------------------------------------------------------------------
function ia_exemplo($tipo, array $grupos) {
    $mes = date('Y-m');
    if ($tipo === 'luz') {
        return ['mes_referencia' => $mes, 'vencimento' => $mes . '-20', 'valor' => 187.43, 'consumo_kwh' => 212];
    }
    $g = fn($n) => $grupos[$n] ?? $grupos[0];
    return ['mes_fatura' => $mes, 'itens' => [
        ['data' => $mes . '-02', 'estabelecimento' => 'PAO DE ACUCAR 1234',  'valor' => 312.80, 'parcela' => '',     'grupo' => $g(1)],
        ['data' => $mes . '-05', 'estabelecimento' => 'NETFLIX.COM',         'valor' => 44.90,  'parcela' => '',     'grupo' => $g(0)],
        ['data' => $mes . '-08', 'estabelecimento' => 'DROGASIL 0456',       'valor' => 57.35,  'parcela' => '',     'grupo' => $g(2)],
        ['data' => $mes . '-11', 'estabelecimento' => 'MAGAZINE LUIZA',      'valor' => 129.90, 'parcela' => '3/10', 'grupo' => $g(3)],
        ['data' => $mes . '-14', 'estabelecimento' => 'ESTORNO DROGASIL',    'valor' => -12.00, 'parcela' => '',     'grupo' => $g(2)],
    ]];
}
